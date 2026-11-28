"""Cafien Python AI Service entrypoint — Simulated CCTV Person Detection, ROI Occupancy & Laravel Sync."""

from __future__ import annotations

import argparse
import logging
import threading
import time
from datetime import datetime, timezone
from pathlib import Path

from app.config import AIServiceConfig
from app.detector import YoloPersonDetector
from app.laravel_client import LaravelApiError, LaravelInternalClient
from app.occupancy_engine import TemporalOccupancyEngine
from app.preview import annotate_frame, encode_frame_jpeg, render_public_feed_frame, save_debug_snapshot
from app.roi_engine import ROIMapper, load_rois_from_json
from app.schemas import (
    FramePacket,
    OccupancyBatchPayload,
    TableOccupancyState,
    TableROI,
    TrackedPerson,
    VideoPlaybackState,
)
from app.tracker import SimpleIoUTracker
from app.video_source import VideoSource

logger = logging.getLogger("cafien.ai")

HEARTBEAT_PUSH_SECONDS = 5.0
LIVE_FRAME_PUSH_SECONDS = 2.0


class AsyncLaravelDispatcher:
    """
    Single-worker background thread with latest-only slots for Laravel uploads.
    Prevents HTTP latency or JPEG encoding from blocking the YOLO detection loop,
    and automatically drops superseded frames when the server is busy.
    """

    def __init__(self, client: LaravelInternalClient, camera_id: int) -> None:
        self._client = client
        self._camera_id = camera_id
        self._cond = threading.Condition()
        self._stopped = False
        self._pending_batch: OccupancyBatchPayload | None = None
        self._pending_frame_job: tuple[
            FramePacket,
            list[TrackedPerson],
            list[TableROI],
            list[TableOccupancyState],
        ] | None = None
        self._thread = threading.Thread(
            target=self._run,
            name="cafien-laravel-sync",
            daemon=True,
        )
        self._thread.start()

    def enqueue_occupancy(self, batch: OccupancyBatchPayload) -> None:
        with self._cond:
            if self._stopped:
                return
            self._pending_batch = batch
            self._cond.notify()

    def enqueue_live_frame(
        self,
        packet: FramePacket,
        tracked: list[TrackedPerson],
        rois: list[TableROI],
        states: list[TableOccupancyState],
    ) -> None:
        frame_snapshot = FramePacket(
            frame=packet.frame.copy(),
            frame_index=packet.frame_index,
            source_timestamp_seconds=packet.source_timestamp_seconds,
            captured_at=packet.captured_at,
            width=packet.width,
            height=packet.height,
        )
        with self._cond:
            if self._stopped:
                return
            self._pending_frame_job = (frame_snapshot, list(tracked), list(rois), list(states))
            self._cond.notify()

    def stop(self, timeout: float = 2.0) -> None:
        with self._cond:
            self._stopped = True
            self._pending_frame_job = None
            self._cond.notify_all()
        self._thread.join(timeout=timeout)

    def _run(self) -> None:
        while True:
            batch: OccupancyBatchPayload | None = None
            frame_job: tuple[
                FramePacket,
                list[TrackedPerson],
                list[TableROI],
                list[TableOccupancyState],
            ] | None = None

            with self._cond:
                while not self._stopped and self._pending_batch is None and self._pending_frame_job is None:
                    self._cond.wait(timeout=0.5)

                if self._stopped and self._pending_batch is None:
                    return

                # Prioritize occupancy state sync over video frame upload
                if self._pending_batch is not None:
                    batch = self._pending_batch
                    self._pending_batch = None
                elif self._pending_frame_job is not None:
                    frame_job = self._pending_frame_job
                    self._pending_frame_job = None

            if batch is not None:
                try:
                    self._client.send_occupancy_batch(batch)
                except LaravelApiError as exc:
                    logger.warning("Failed to push occupancy batch to Laravel: %s", exc)
            elif frame_job is not None:
                pkt, tracked_list, roi_list, state_list = frame_job
                try:
                    public_frame = render_public_feed_frame(
                        pkt,
                        tracked_list,
                        rois=roi_list,
                        occupancy_states=state_list,
                    )
                    jpeg_bytes = encode_frame_jpeg(public_frame, quality=58)
                    self._client.send_live_frame(self._camera_id, jpeg_bytes)
                except Exception as exc:
                    logger.warning("Failed to push anonymized live frame to Laravel: %s", exc)


def configure_logging(level: str) -> None:
    logging.basicConfig(
        level=getattr(logging, level.upper(), logging.INFO),
        format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    )


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Cafien Simulated CCTV Person Detection & ROI Occupancy Service")
    parser.add_argument("--video", type=str, default=None, help="Override path to local simulation video file")
    parser.add_argument("--roi-config", type=str, default=None, help="Path to exported ROI JSON config file")
    parser.add_argument("--sync-laravel", action="store_true", help="Fetch ROIs from and push occupancy updates to Laravel internal API")
    parser.add_argument("--preview", action="store_true", help="Enable local OpenCV preview window (developer/admin only)")
    parser.add_argument("--no-loop", action="store_true", help="Stop automatically when the video ends")
    parser.add_argument("--max-frames", type=int, default=0, help="Stop after N sampled frames (0 = unlimited)")
    parser.add_argument("--env", type=str, default=None, help="Path to custom .env file")
    return parser.parse_args()


def _should_enable_sync(config: AIServiceConfig, sync_flag: bool) -> bool:
    if sync_flag:
        return True
    token = config.laravel_internal_token.strip()
    return bool(token and token != "replace-with-shared-secret-token")


def run_pipeline(
    config: AIServiceConfig,
    *,
    video_override: str | None = None,
    roi_config_path: str | None = None,
    sync_laravel: bool = False,
    preview_override: bool = False,
    loop_override: bool | None = None,
    max_frames: int = 0,
) -> int:
    """Execute the simulated video person detection, ROI mapping, temporal smoothing, and Laravel API sync loop."""
    client: LaravelInternalClient | None = None
    rois: list[TableROI] = []
    camera_id = config.camera_id
    resolved_video_str = video_override or config.video_source_path

    if _should_enable_sync(config, sync_laravel):
        client = LaravelInternalClient(
            base_url=config.laravel_api_base_url,
            token=config.laravel_internal_token,
            timeout_seconds=config.api_timeout_seconds,
        )
        if not roi_config_path:
            try:
                cam_meta, fetched_rois = client.fetch_camera_config(camera_id=camera_id)
                camera_id = int(cam_meta["camera_id"])
                rois = fetched_rois
                if not video_override and cam_meta.get("source_path"):
                    resolved_video_str = str(cam_meta["source_path"])
                logger.info("Synced %d active ROIs for camera_id=%d from Laravel.", len(rois), camera_id)
            except LaravelApiError as exc:
                logger.error("Failed to load camera config from Laravel: %s", exc)
                raise

    if roi_config_path:
        rois = load_rois_from_json(roi_config_path)
        logger.info("Loaded %d table ROIs from %s", len(rois), roi_config_path)

    video_path = Path(resolved_video_str)
    if not video_path.is_absolute():
        video_path = (Path(__file__).resolve().parent.parent / video_path).resolve()

    loop = config.loop_video if loop_override is None else loop_override
    show_preview = preview_override or config.enable_preview_window

    detector = YoloPersonDetector(
        model_path=config.yolo_model_path,
        confidence_threshold=config.yolo_confidence_threshold,
        iou_threshold=config.yolo_iou_threshold,
        device=config.yolo_device,
    )
    tracker = SimpleIoUTracker(
        iou_threshold=config.tracker_iou_threshold,
        max_missed_frames=config.tracker_max_missed_frames,
    )
    roi_mapper = ROIMapper(
        strategy=config.occupancy_strategy,
        min_overlap_ratio=config.min_overlap_ratio,
    )
    occupancy_engine = TemporalOccupancyEngine(
        camera_id=camera_id,
        confirm_occupied_frames=config.confirm_occupied_frames,
        confirm_available_frames=config.confirm_available_frames,
    )
    if rois:
        occupancy_engine.register_tables([r.table_id for r in rois if r.is_active])

    frame_budget_seconds = 1.0 / max(0.2, config.target_fps)
    processed = 0
    latest_states: list[TableOccupancyState] = []
    last_push_monotonic = 0.0
    last_frame_push_monotonic = 0.0
    had_error = False
    error_detail: str | None = None

    logger.info(
        "Starting Cafien AI Service (camera_id=%d, video=%s, rois=%d, sync=%s, strategy=%s)",
        camera_id,
        video_path,
        len(rois),
        client is not None,
        config.occupancy_strategy,
    )

    dispatcher: AsyncLaravelDispatcher | None = None

    try:
        if client is not None:
            try:
                client.send_camera_status(camera_id, "processing")
            except LaravelApiError as exc:
                logger.warning("Initial camera status report failed: %s", exc)
            dispatcher = AsyncLaravelDispatcher(client=client, camera_id=camera_id)

        with VideoSource(video_path, sample_interval=config.frame_sample_interval, loop=loop) as source:
            detector.load()

            while source.state in {VideoPlaybackState.PLAYING, VideoPlaybackState.PAUSED}:
                loop_started = time.perf_counter()

                if source.state == VideoPlaybackState.PLAYING:
                    packet = source.read_next_sampled_frame()
                    if packet is None:
                        if rois:
                            latest_states = occupancy_engine.mark_all_unknown()
                            logger.info("Video ended; marked %d tables as unknown.", len(latest_states))
                        break

                    detections = detector.detect_persons(packet.frame)
                    tracked = tracker.update(detections)
                    processed += 1

                    if rois:
                        evaluations = roi_mapper.evaluate_frame(
                            rois,
                            tracked,
                            frame_width=packet.width,
                            frame_height=packet.height,
                        )
                        latest_states = occupancy_engine.update(
                            evaluations,
                            source_frame_timestamp=packet.source_timestamp_seconds,
                            detected_at=packet.captured_at,
                        )

                        any_changed = any(s.changed for s in latest_states)
                        due_heartbeat = (time.monotonic() - last_push_monotonic) >= HEARTBEAT_PUSH_SECONDS

                        if dispatcher is not None and latest_states and (any_changed or due_heartbeat):
                            batch = occupancy_engine.build_batch_payload(
                                latest_states,
                                source_timestamp=datetime.now(timezone.utc),
                            )
                            dispatcher.enqueue_occupancy(batch)
                            last_push_monotonic = time.monotonic()

                    logger.info(
                        "frame=%d t=%.2fs detections=%d active_tracks=%d rois=%d",
                        packet.frame_index,
                        packet.source_timestamp_seconds,
                        len(detections),
                        len(tracked),
                        len(latest_states),
                    )

                    # Queue anonymized privacy-blurred live frame on background thread (non-blocking, latest-only)
                    if (
                        dispatcher is not None
                        and (time.monotonic() - last_frame_push_monotonic) >= LIVE_FRAME_PUSH_SECONDS
                    ):
                        dispatcher.enqueue_live_frame(packet, tracked, rois, latest_states)
                        last_frame_push_monotonic = time.monotonic()

                    if show_preview or config.save_debug_snapshot_path:
                        annotated = annotate_frame(
                            packet,
                            tracked,
                            rois=rois,
                            occupancy_states=latest_states,
                        )

                        if config.save_debug_snapshot_path:
                            save_debug_snapshot(annotated, config.save_debug_snapshot_path)

                        if show_preview:
                            import cv2  # type: ignore[import-not-found]

                            cv2.imshow("Cafien AI Person Detection Preview", annotated)
                            key = cv2.waitKey(1) & 0xFF
                            if key == ord("q"):
                                logger.info("Preview quit requested by operator.")
                                break
                            if key == ord("p"):
                                source.pause()
                            elif key == ord("r"):
                                tracker.reset()
                                if rois:
                                    occupancy_engine.mark_all_unknown()
                                source.restart()
                else:
                    if rois:
                        latest_states = occupancy_engine.mark_stale_as_unknown()

                    if show_preview:
                        import cv2  # type: ignore[import-not-found]

                        key = cv2.waitKey(50) & 0xFF
                        if key == ord("q"):
                            break
                        if key == ord("p"):
                            source.resume()
                        elif key == ord("r"):
                            tracker.reset()
                            if rois:
                                occupancy_engine.mark_all_unknown()
                            source.restart()
                    else:
                        time.sleep(0.1)

                if max_frames > 0 and processed >= max_frames:
                    logger.info("Reached max_frames=%d; exiting cleanly.", max_frames)
                    break

                elapsed = time.perf_counter() - loop_started
                if elapsed < frame_budget_seconds:
                    time.sleep(frame_budget_seconds - elapsed)
    except Exception as exc:
        had_error = True
        error_detail = str(exc)
        raise
    finally:
        if dispatcher is not None:
            dispatcher.stop(timeout=2.0)

        if client is not None:
            final_status = "error" if had_error else "offline"
            try:
                client.send_camera_status(camera_id, final_status, error=error_detail)
            except LaravelApiError as exc:
                logger.warning("Final camera status report failed: %s", exc)

        if show_preview:
            import cv2  # type: ignore[import-not-found]

            cv2.destroyAllWindows()

    logger.info("Cafien AI Service stopped cleanly after %d sampled frames.", processed)
    return processed


def main() -> None:
    args = parse_args()
    config = AIServiceConfig.from_env(args.env)
    configure_logging(config.log_level)

    run_pipeline(
        config,
        video_override=args.video,
        roi_config_path=args.roi_config,
        sync_laravel=bool(args.sync_laravel),
        preview_override=bool(args.preview),
        loop_override=False if args.no_loop else None,
        max_frames=max(0, int(args.max_frames)),
    )


if __name__ == "__main__":
    main()
