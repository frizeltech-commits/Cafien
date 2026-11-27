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

    def post(self, url: str, *, json: Any = None, headers: Any = None, timeout: float = 5.0) -> _FakeResponse:
        self.calls.append({"method": "POST", "url": url, "json": json, "headers": headers})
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
