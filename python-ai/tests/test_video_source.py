from __future__ import annotations

from pathlib import Path
from typing import Any

import pytest

from app.schemas import VideoPlaybackState
from app.video_source import VideoSource, VideoSourceError


class _DummyFrame:
    def __init__(self, idx: int, h: int = 480, w: int = 640) -> None:
        self.idx = idx
        self.shape = (h, w, 3)


class _FakeCapture:
    def __init__(self, total_frames: int = 6, opened: bool = True, fps: float = 20.0) -> None:
        self.total_frames = total_frames
        self._opened = opened
        self._fps = fps
        self.pos = 0
        self.released = False

    def isOpened(self) -> bool:
        return self._opened

    def get(self, prop_id: int) -> float:
        return self._fps if prop_id == 5 else 0.0

    def set(self, prop_id: int, value: float) -> bool:
        if prop_id == 1:
            self.pos = int(value)
        return True

    def read(self) -> tuple[bool, Any]:
        if self.pos >= self.total_frames:
            return False, None
        frame = _DummyFrame(self.pos)
        self.pos += 1
        return True, frame

    def release(self) -> None:
        self.released = True


def test_missing_video_file_raises_and_sets_error_state(tmp_path: Path) -> None:
    src = VideoSource(tmp_path / "does_not_exist.mp4")
    with pytest.raises(VideoSourceError, match="not found"):
        src.start()
    assert src.state == VideoPlaybackState.ERROR
    assert src.last_error is not None


def test_broken_video_capture_sets_error_state(tmp_path: Path) -> None:
    fake_file = tmp_path / "corrupted.mp4"
    fake_file.write_bytes(b"not a real mp4")

    src = VideoSource(fake_file, capture_factory=lambda _: _FakeCapture(opened=False))
    with pytest.raises(VideoSourceError, match="Failed to open"):
        src.start()
    assert src.state == VideoPlaybackState.ERROR


def test_sampling_pause_resume_restart_and_eof(tmp_path: Path) -> None:
    fake_file = tmp_path / "sim.mp4"
    fake_file.write_bytes(b"dummy")

    src = VideoSource(
        fake_file,
        sample_interval=2,
        loop=False,
        capture_factory=lambda _: _FakeCapture(total_frames=6, fps=10.0),
    )
    src.start()
    assert src.state == VideoPlaybackState.PLAYING

    f0 = src.read_next_sampled_frame()
    assert f0 is not None and f0.frame_index == 0 and f0.source_timestamp_seconds == 0.0

    src.pause()
    assert src.state == VideoPlaybackState.PAUSED
    assert src.read_next_sampled_frame() is None

    src.resume()
    f2 = src.read_next_sampled_frame()
    assert f2 is not None and f2.frame_index == 2 and f2.source_timestamp_seconds == 0.2

    f4 = src.read_next_sampled_frame()
    assert f4 is not None and f4.frame_index == 4

    # EOF reached on non-looping source
    assert src.read_next_sampled_frame() is None
    assert src.state == VideoPlaybackState.ENDED

    # Restart resets cleanly to frame 0
    src.restart()
    assert src.state == VideoPlaybackState.PLAYING
    restarted = src.read_next_sampled_frame()
    assert restarted is not None and restarted.frame_index == 0

    src.stop()
    assert src.state == VideoPlaybackState.STOPPED


def test_looping_video_restarts_automatically_at_eof(tmp_path: Path) -> None:
    fake_file = tmp_path / "loop.mp4"
    fake_file.write_bytes(b"dummy")

    src = VideoSource(
        fake_file,
        sample_interval=1,
        loop=True,
        capture_factory=lambda _: _FakeCapture(total_frames=2),
    )
    with src:
        assert src.read_next_sampled_frame().frame_index == 0  # type: ignore[union-attr]
        assert src.read_next_sampled_frame().frame_index == 1  # type: ignore[union-attr]
        looped = src.read_next_sampled_frame()
        assert looped is not None and looped.frame_index == 0
