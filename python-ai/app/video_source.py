"""OpenCV simulated CCTV video source with lifecycle controls and frame sampling."""

from __future__ import annotations

import logging
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Callable

from app.schemas import FramePacket, VideoPlaybackState

logger = logging.getLogger(__name__)


class VideoSourceError(RuntimeError):
    """Raised when a simulated video source cannot be opened or decoded."""


class VideoSource:
    """
    Manages reading frames from a local recorded CCTV simulation file via OpenCV.

    Supports start, pause, resume, stop, restart, configurable frame sampling,
    optional looping, and graceful error handling for missing/corrupted files.
    """

    def __init__(
        self,
        source_path: str | Path,
        *,
        sample_interval: int = 1,
        loop: bool = False,
        capture_factory: Callable[[str], Any] | None = None,
    ) -> None:
        if sample_interval < 1:
            raise ValueError("sample_interval must be >= 1")

        self.source_path = Path(source_path)
        self.sample_interval = sample_interval
        self.loop = loop
        self._capture_factory = capture_factory
        self._capture: Any = None
        self._state: VideoPlaybackState = VideoPlaybackState.IDLE
        self._frame_index: int = 0
        self._fps: float = 0.0
        self._last_error: str | None = None

    @property
    def state(self) -> VideoPlaybackState:
        return self._state

    @property
    def frame_index(self) -> int:
        return self._frame_index

    @property
    def fps(self) -> float:
        return self._fps

    @property
    def last_error(self) -> str | None:
        return self._last_error

    def _open_capture(self) -> Any:
        if not self.source_path.exists():
            raise VideoSourceError(f"Simulation video file not found: {self.source_path}")
        if not self.source_path.is_file():
            raise VideoSourceError(f"Video source path is not a file: {self.source_path}")

        factory = self._capture_factory
        if factory is None:
            try:
                import cv2  # type: ignore[import-not-found]
            except ImportError as exc:
                raise VideoSourceError(
                    "OpenCV (opencv-python) is not installed. Run `pip install -r requirements.txt`."
                ) from exc
            factory = cv2.VideoCapture

        cap = factory(str(self.source_path))
        if cap is None or not cap.isOpened():
            if cap is not None:
                cap.release()
            raise VideoSourceError(f"Failed to open or decode video file: {self.source_path}")

        return cap

    def start(self) -> None:
        """Open video source and transition to PLAYING state."""
        self.stop()
        try:
            self._capture = self._open_capture()
            self._fps = self._read_fps(self._capture)
            self._frame_index = 0
            self._last_error = None
            self._state = VideoPlaybackState.PLAYING
            logger.info("Opened video source %s (fps=%.2f)", self.source_path.name, self._fps)
        except Exception as exc:
            self._state = VideoPlaybackState.ERROR
            self._last_error = str(exc)
            logger.error("Could not start video source: %s", exc)
            raise

    def pause(self) -> None:
        """Pause reading frames while retaining current playback position."""
        if self._state == VideoPlaybackState.PLAYING:
            self._state = VideoPlaybackState.PAUSED
            logger.info("Video source paused at frame %d", self._frame_index)

    def resume(self) -> None:
        """Resume playback from a paused state."""
        if self._state == VideoPlaybackState.PAUSED and self._capture is not None:
            self._state = VideoPlaybackState.PLAYING
            logger.info("Video source resumed at frame %d", self._frame_index)

    def restart(self) -> None:
        """Restart playback cleanly from frame 0."""
        logger.info("Restarting video source %s", self.source_path.name)
        self.start()

    def stop(self) -> None:
        """Release underlying OpenCV VideoCapture handle cleanly."""
        if self._capture is not None:
            try:
                self._capture.release()
            finally:
                self._capture = None
        if self._state not in {VideoPlaybackState.IDLE, VideoPlaybackState.ERROR}:
            self._state = VideoPlaybackState.STOPPED

    def read_next_sampled_frame(self) -> FramePacket | None:
        """
        Advance the video stream and return the next sampled FramePacket.

        Returns None when paused, stopped, or when a non-looping video reaches EOF.
        """
        if self._state != VideoPlaybackState.PLAYING or self._capture is None:
            return None

        while True:
            ok, frame = self._capture.read()
            if not ok or frame is None:
                if self.loop:
                    logger.info("Reached end of %s; looping simulation video.", self.source_path.name)
                    self._capture.set(1, 0)  # cv2.CAP_PROP_POS_FRAMES == 1
                    self._frame_index = 0
                    ok, frame = self._capture.read()
                    if not ok or frame is None:
                        self._state = VideoPlaybackState.ERROR
                        self._last_error = "Failed to loop video source after reaching EOF."
                        return None
                else:
                    self._state = VideoPlaybackState.ENDED
                    logger.info("Reached end of simulation video %s.", self.source_path.name)
                    return None

            current_index = self._frame_index
            self._frame_index += 1

            if current_index % self.sample_interval != 0:
                continue

            height, width = frame.shape[:2]
            source_ts = current_index / self._fps if self._fps > 0 else 0.0

            return FramePacket(
                frame_index=current_index,
                frame=frame,
                width=int(width),
                height=int(height),
                source_timestamp_seconds=round(source_ts, 3),
                captured_at=datetime.now(timezone.utc),
            )

    @staticmethod
    def _read_fps(cap: Any) -> float:
        try:
            fps = float(cap.get(5))  # cv2.CAP_PROP_FPS == 5
            return fps if fps > 0 else 25.0
        except Exception:
            return 25.0

    def __enter__(self) -> "VideoSource":
        self.start()
        return self

    def __exit__(self, exc_type: Any, exc: Any, tb: Any) -> None:
        self.stop()
