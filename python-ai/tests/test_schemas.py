from __future__ import annotations

from datetime import datetime, timezone

import pytest

from app.schemas import (
    BoundingBox,
    OccupancyBatchPayload,
    OccupancyStatus,
    PersonDetection,
    TableOccupancyPayloadItem,
)


def test_bounding_box_geometry_and_normalization() -> None:
    box = BoundingBox(x1=100, y1=50, x2=300, y2=250)
    assert box.width == 200
    assert box.height == 200
    assert box.area == 40000
    assert box.bottom_center == (200.0, 250.0)
    assert box.torso_center == (200.0, 160.0)

    norm = box.normalized(1000, 500)
    assert norm == BoundingBox(x1=0.1, y1=0.1, x2=0.3, y2=0.5)


def test_person_detection_rejects_non_person_class() -> None:
    box = BoundingBox(0, 0, 10, 20)
    with pytest.raises(ValueError, match="class_id=0"):
        PersonDetection(bbox=box, confidence=0.9, class_id=2)


def test_occupancy_batch_payload_serialization() -> None:
    ts = datetime(2026, 11, 27, 6, 0, 0, tzinfo=timezone.utc)
    payload = OccupancyBatchPayload(
        camera_id=1,
        source_timestamp=ts,
        tables=[
            TableOccupancyPayloadItem(table_id=1, status=OccupancyStatus.OCCUPIED, confidence=0.94567),
            TableOccupancyPayloadItem(table_id=2, status=OccupancyStatus.AVAILABLE, confidence=0.91),
        ],
    )
    data = payload.to_dict()
    assert data["camera_id"] == 1
    assert data["tables"][0] == {"table_id": 1, "status": "occupied", "confidence": 0.9457}
    assert data["tables"][1] == {"table_id": 2, "status": "available", "confidence": 0.91}
