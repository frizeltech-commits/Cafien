"""Data schemas shared across video source, detector, tracker, and API payload layers."""

from __future__ import annotations

from dataclasses import dataclass, field
from datetime import datetime, timezone
from enum import Enum
from typing import Any


class VideoPlaybackState(str, Enum):
    IDLE = "idle"
    PLAYING = "playing"
    PAUSED = "paused"
    ENDED = "ended"
    STOPPED = "stopped"
    ERROR = "error"


class OccupancyStatus(str, Enum):
    OCCUPIED = "occupied"
    AVAILABLE = "available"
    UNKNOWN = "unknown"


@dataclass(frozen=True)
class BoundingBox:
    """Pixel-space axis-aligned bounding box [x1, y1, x2, y2]."""

    x1: float
    y1: float
    x2: float
    y2: float

    def __post_init__(self) -> None:
        if self.x2 < self.x1 or self.y2 < self.y1:
            raise ValueError(f"Invalid bounding box coordinates: ({self.x1}, {self.y1}, {self.x2}, {self.y2})")

    @property
    def width(self) -> float:
        return max(0.0, self.x2 - self.x1)

    @property
    def height(self) -> float:
        return max(0.0, self.y2 - self.y1)

    @property
    def area(self) -> float:
        return self.width * self.height

    @property
    def center(self) -> tuple[float, float]:
        return ((self.x1 + self.x2) / 2.0, (self.y1 + self.y2) / 2.0)

    @property
    def bottom_center(self) -> tuple[float, float]:
        return ((self.x1 + self.x2) / 2.0, self.y2)

    @property
    def torso_center(self) -> tuple[float, float]:
        """Upper-mid point useful when lower legs are occluded by a coffee table."""
        return ((self.x1 + self.x2) / 2.0, self.y1 + self.height * 0.55)

    def normalized(self, frame_width: int, frame_height: int) -> "BoundingBox":
        if frame_width <= 0 or frame_height <= 0:
            raise ValueError("Frame dimensions must be positive.")
        return BoundingBox(
            x1=max(0.0, min(1.0, self.x1 / frame_width)),
            y1=max(0.0, min(1.0, self.y1 / frame_height)),
            x2=max(0.0, min(1.0, self.x2 / frame_width)),
            y2=max(0.0, min(1.0, self.y2 / frame_height)),
        )


@dataclass(frozen=True)
class PersonDetection:
    """Anonymous person detection output from YOLO pretrained model."""

    bbox: BoundingBox
    confidence: float
    class_id: int = 0  # COCO person class only

    def __post_init__(self) -> None:
        if not (0.0 <= self.confidence <= 1.0):
            raise ValueError(f"Confidence must be in [0, 1], got {self.confidence}")
        if self.class_id != 0:
            raise ValueError("Cafien detector only permits anonymous person detections (class_id=0).")


@dataclass(frozen=True)
class TrackedPerson:
    """Ephemeral, non-biometric tracked person in the current camera session."""

    track_id: int
    bbox: BoundingBox
    confidence: float
    missed_frames: int = 0


@dataclass(frozen=True)
class FramePacket:
    """Sampled video frame with playback metadata."""

    frame_index: int
    frame: Any  # numpy.ndarray (BGR image)
    width: int
    height: int
    source_timestamp_seconds: float
    captured_at: datetime = field(default_factory=lambda: datetime.now(timezone.utc))


@dataclass(frozen=True)
class TableOccupancyPayloadItem:
    """Per-table occupancy state prepared for Laravel internal API."""

    table_id: int
    status: OccupancyStatus
    confidence: float | None = None

    def to_dict(self) -> dict[str, Any]:
        payload: dict[str, Any] = {
            "table_id": self.table_id,
            "status": self.status.value,
        }
        if self.confidence is not None:
            payload["confidence"] = round(float(self.confidence), 4)
        return payload


@dataclass(frozen=True)
class OccupancyBatchPayload:
    """Batch occupancy update matching Laravel POST /api/internal/occupancy schema."""

    camera_id: int
    source_timestamp: datetime
    tables: list[TableOccupancyPayloadItem]

    def to_dict(self) -> dict[str, Any]:
        return {
            "camera_id": self.camera_id,
            "source_timestamp": self.source_timestamp.isoformat(),
            "tables": [item.to_dict() for item in self.tables],
        }
