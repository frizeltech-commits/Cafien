"""Unit tests for Cafien Python-to-Laravel internal API client."""

from __future__ import annotations

from datetime import datetime, timezone
from typing import Any

import pytest

from app.laravel_client import LaravelApiError, LaravelInternalClient
from app.schemas import OccupancyBatchPayload, OccupancyStatus, TableOccupancyPayloadItem


class _FakeResponse:
    def __init__(self, status_code: int, payload: dict[str, Any]) -> None:
        self.status_code = status_code
        self._payload = payload
        self.text = str(payload)

    def json(self) -> dict[str, Any]:
        return self._payload


class _FakeSession:
    def __init__(self, responses: list[_FakeResponse]) -> None:
        self.responses = list(responses)
        self.calls: list[dict[str, Any]] = []

    def get(self, url: str, *, params: Any = None, headers: Any = None, timeout: float = 5.0) -> _FakeResponse:
        self.calls.append({"method": "GET", "url": url, "params": params, "headers": headers})
        return self.responses.pop(0)

    def post(
        self,
        url: str,
        *,
        json: Any = None,
        data: Any = None,
        files: Any = None,
        headers: Any = None,
        timeout: float = 5.0,
    ) -> _FakeResponse:
        self.calls.append({"method": "POST", "url": url, "json": json, "data": data, "files": files, "headers": headers})
        return self.responses.pop(0)


def test_laravel_client_fetches_camera_config_and_sends_status_and_occupancy() -> None:
    session = _FakeSession(
        [
            _FakeResponse(
                200,
                {
                    "camera_id": 1,
                    "camera_name": "Main Hall",
                    "source_path": "../dataset/video-simulation/sample.mp4",
                    "regions": [
                        {
                            "table_id": 3,
                            "label": "T-03",
                            "is_active": True,
                            "polygon_points": [
                                {"x": 0.1, "y": 0.1},
                                {"x": 0.4, "y": 0.1},
                                {"x": 0.4, "y": 0.4},
                            ],
                        }
                    ],
                },
            ),
            _FakeResponse(200, {"ok": True, "status": "processing"}),
            _FakeResponse(200, {"ok": True, "result": {"updated": 1}}),
        ]
    )

    client = LaravelInternalClient(
        "http://127.0.0.1:8000",
        "secret-service-token",
        session=session,  # type: ignore[arg-type]
    )

    meta, rois = client.fetch_camera_config(camera_id=1)
    assert meta["camera_id"] == 1
    assert len(rois) == 1
    assert rois[0].table_id == 3
    assert session.calls[0]["headers"]["Authorization"] == "Bearer secret-service-token"

    status_res = client.send_camera_status(1, "processing")
    assert status_res["ok"] is True
    assert session.calls[1]["url"] == "http://127.0.0.1:8000/api/internal/camera-status"

    batch = OccupancyBatchPayload(
        camera_id=1,
        source_timestamp=datetime(2026, 11, 27, 13, 0, 0, tzinfo=timezone.utc),
        tables=[TableOccupancyPayloadItem(table_id=3, status=OccupancyStatus.OCCUPIED, confidence=0.92)],
    )
    occ_res = client.send_occupancy_batch(batch)
    assert occ_res["ok"] is True
    assert session.calls[2]["json"]["tables"][0]["status"] == "occupied"


def test_laravel_client_rejects_empty_token_and_raises_on_http_error() -> None:
    with pytest.raises(ValueError):
        LaravelInternalClient("http://127.0.0.1:8000", "")

    session = _FakeSession([_FakeResponse(401, {"message": "Unauthorized"})])
    client = LaravelInternalClient("http://127.0.0.1:8000", "bad-token", session=session)  # type: ignore[arg-type]

    with pytest.raises(LaravelApiError):
        client.fetch_camera_config(camera_id=1)


def test_public_live_frame_blurs_person_head_encodes_jpeg_and_uploads() -> None:
    import numpy as np

    from app.preview import encode_frame_jpeg, render_public_feed_frame
    from app.schemas import BoundingBox, FramePacket, TrackedPerson

    # Build a synthetic high-contrast checkerboard in the head region so blur measurably lowers variance
    frame = np.zeros((240, 320, 3), dtype=np.uint8)
    for y in range(40, 120):
        for x in range(100, 180):
            frame[y, x] = (255, 255, 255) if (x + y) % 2 == 0 else (0, 0, 0)

    packet = FramePacket(frame_index=1, frame=frame, width=320, height=240, source_timestamp_seconds=0.5)
    person = TrackedPerson(track_id=1, bbox=BoundingBox(100.0, 40.0, 180.0, 200.0), confidence=0.92)

    blurred = render_public_feed_frame(packet, [person])
    assert float(blurred[50:100, 110:170].std()) < float(frame[50:100, 110:170].std())

    jpeg_bytes = encode_frame_jpeg(blurred, quality=72)
    assert jpeg_bytes.startswith(b"\xff\xd8")

    session = _FakeSession([_FakeResponse(200, {"ok": True, "camera_id": 1})])
    client = LaravelInternalClient("http://127.0.0.1:8000", "secret-token", session=session)  # type: ignore[arg-type]
    res = client.send_live_frame(1, jpeg_bytes)

    assert res["ok"] is True
    assert session.calls[0]["url"] == "http://127.0.0.1:8000/api/internal/live-frame"
    assert session.calls[0]["data"]["camera_id"] == "1"
    assert "frame" in session.calls[0]["files"]


def test_async_dispatcher_is_non_blocking_and_drops_superseded_frames() -> None:
    import threading
    import time

    import numpy as np

    from app.main import AsyncLaravelDispatcher
    from app.schemas import FramePacket

    started = threading.Event()
    release = threading.Event()
    sent_frames: list[int] = []
    sent_batches: list[int] = []

    class _SlowClient:
        def send_occupancy_batch(self, payload: OccupancyBatchPayload) -> dict[str, object]:
            sent_batches.append(payload.camera_id)
            return {"ok": True}

        def send_live_frame(self, camera_id: int, jpeg_bytes: bytes) -> dict[str, object]:
            started.set()
            release.wait(timeout=2.0)
            sent_frames.append(len(jpeg_bytes))
            return {"ok": True}

    dispatcher = AsyncLaravelDispatcher(client=_SlowClient(), camera_id=1)  # type: ignore[arg-type]
    try:
        img = np.zeros((120, 160, 3), dtype=np.uint8)
        pkt1 = FramePacket(frame_index=1, frame=img, width=160, height=120, source_timestamp_seconds=0.1)
        pkt2 = FramePacket(frame_index=2, frame=img, width=160, height=120, source_timestamp_seconds=0.2)
        pkt3 = FramePacket(frame_index=3, frame=img, width=160, height=120, source_timestamp_seconds=0.3)

        t0 = time.perf_counter()
        dispatcher.enqueue_live_frame(pkt1, [], [], [])
        assert started.wait(timeout=1.5)
        # Enqueue two more frames while first upload is blocked -> only latest replaces slot (non-blocking)
        dispatcher.enqueue_live_frame(pkt2, [], [], [])
        dispatcher.enqueue_live_frame(pkt3, [], [], [])
        batch = OccupancyBatchPayload(
            camera_id=1,
            source_timestamp=datetime(2026, 11, 28, 4, 0, 0, tzinfo=timezone.utc),
            tables=[TableOccupancyPayloadItem(table_id=1, status=OccupancyStatus.OCCUPIED, confidence=0.9)],
        )
        dispatcher.enqueue_occupancy(batch)
        elapsed_enqueue = time.perf_counter() - t0
        assert elapsed_enqueue < 1.0

        release.set()
        deadline = time.perf_counter() + 2.0
        while (len(sent_batches) < 1 or len(sent_frames) < 2) and time.perf_counter() < deadline:
            time.sleep(0.02)

        assert sent_batches == [1]
        # Only frame 1 (already in flight) + latest frame 3 should have been uploaded (frame 2 dropped)
        assert len(sent_frames) == 2
    finally:
        release.set()
        dispatcher.stop(timeout=2.0)
