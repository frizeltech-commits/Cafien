"""Cafien Python AI Service entrypoint — Phase 5 Simulated CCTV Person Detection runner."""

from __future__ import annotations

import argparse
import logging
import time
from pathlib import Path

from app.config import AIServiceConfig
from app.detector import YoloPersonDetector
from app.preview import annotate_frame, save_debug_snapshot
from app.schemas import VideoPlaybackState
from app.tracker import SimpleIoUTracker
from app.video_source import VideoSource

logger = logging.getLogger("cafien.ai")


def configure_logging(level: str) -> None:
    logging.basicConfig(
        level=getattr(logging, level.upper(), logging.INFO),
        format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    )


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Cafien Simulated CCTV Person Detection Service")
    parser.add_argument("--video", type=str, default=None, help="Override path to local simulation video file")
    parser.add_argument("--preview", action="store_true", help="Enable local OpenCV preview window (developer/admin only)")
    parser.add_argument("--no-loop", action="store_true", help="Stop automatically when the video ends")
    parser.add_argument("--max-frames", type=int, default=0, help="Stop after N sampled frames (0 = unlimited)")
    parser.add_argument("--env", type=str, default=None, help="Path to custom .env file")
    return parser.parse_args()


def run_pipeline(
    config: AIServiceConfig,
    *,
    video_override: str | None = None,
    preview_override: bool = False,
    loop_override: bool | None = None,
    max_frames: int = 0,
) -> int:
    """Execute the simulated video person detection & anonymous tracking loop."""
    video_path = Path(video_override or config.video_source_path)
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

    frame_budget_seconds = 1.0 / max(0.2, config.target_fps)
    processed = 0

    logger.info(
        "Starting Cafien AI Service (camera_id=%d, video=%s, sample_interval=%d, target_fps=%.1f)",
        config.camera_id,
        video_path,
        config.frame_sample_interval,
        config.target_fps,
    )

    with VideoSource(video_path, sample_interval=config.frame_sample_interval, loop=loop) as source:
        detector.load()

        while source.state in {VideoPlaybackState.PLAYING, VideoPlaybackState.PAUSED}:
            loop_started = time.perf_counter()

            if source.state == VideoPlaybackState.PLAYING:
                packet = source.read_next_sampled_frame()
                if packet is None:
                    break

                detections = detector.detect_persons(packet.frame)
                tracked = tracker.update(detections)
                processed += 1

                logger.info(
                    "frame=%d t=%.2fs detections=%d active_tracks=%d",
                    packet.frame_index,
                    packet.source_timestamp_seconds,
                    len(detections),
                    len(tracked),
                )

                if show_preview or config.save_debug_snapshot_path:
                    annotated = annotate_frame(packet, tracked)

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
                            source.restart()
            else:
                if show_preview:
                    import cv2  # type: ignore[import-not-found]

                    key = cv2.waitKey(50) & 0xFF
                    if key == ord("q"):
                        break
                    if key == ord("p"):
                        source.resume()
                    elif key == ord("r"):
                        tracker.reset()
                        source.restart()
                else:
                    time.sleep(0.1)

            if max_frames > 0 and processed >= max_frames:
                logger.info("Reached max_frames=%d; exiting cleanly.", max_frames)
                break

            elapsed = time.perf_counter() - loop_started
            if elapsed < frame_budget_seconds:
                time.sleep(frame_budget_seconds - elapsed)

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
        preview_override=bool(args.preview),
        loop_override=False if args.no_loop else None,
        max_frames=max(0, int(args.max_frames)),
    )


if __name__ == "__main__":
    main()
