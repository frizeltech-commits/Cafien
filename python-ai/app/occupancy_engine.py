"""Temporal smoothing and hysteresis occupancy state machine per coffee shop table."""

from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime, timezone
from typing import Sequence

from app.schemas import (
    OccupancyBatchPayload,
    OccupancyStatus,
    TableFrameEvaluation,
    TableOccupancyPayloadItem,
    TableOccupancyState,
)


@dataclass
class _TableTrackerState:
    status: OccupancyStatus = OccupancyStatus.UNKNOWN
    confidence: float | None = None
    consecutive_occupied: int = 0
    consecutive_available: int = 0
    last_frame_at: datetime | None = None
    last_source_timestamp: float = 0.0


class TemporalOccupancyEngine:
    """
    Stabilizes per-table occupancy using consecutive-frame hysteresis.

    Rules:
    - Tables start in `unknown` until enough consecutive evidence arrives.
    - Transition to `occupied` requires `confirm_occupied_frames` consecutive occupied frames.
    - Transition to `available` requires `confirm_available_frames` consecutive unoccupied frames.
    - Single-frame flickers reset the opposite streak without flipping confirmed status.
    - Video stop, pause beyond `stale_after_seconds`, or pipeline error transitions tables to `unknown`.
    """

    def __init__(
        self,
        *,
        camera_id: int,
        confirm_occupied_frames: int = 3,
        confirm_available_frames: int = 5,
        stale_after_seconds: float = 30.0,
    ) -> None:
        if camera_id <= 0:
            raise ValueError("camera_id must be positive")
        if confirm_occupied_frames < 1:
            raise ValueError("confirm_occupied_frames must be >= 1")
        if confirm_available_frames < 1:
            raise ValueError("confirm_available_frames must be >= 1")
        if stale_after_seconds <= 0:
            raise ValueError("stale_after_seconds must be > 0")

        self.camera_id = camera_id
        self.confirm_occupied_frames = confirm_occupied_frames
        self.confirm_available_frames = confirm_available_frames
        self.stale_after_seconds = stale_after_seconds
        self._states: dict[int, _TableTrackerState] = {}

    def register_tables(self, table_ids: Sequence[int]) -> None:
        """Ensure tracked table set matches active ROI table IDs."""
        active_set = set(table_ids)
        for tid in table_ids:
            self._states.setdefault(tid, _TableTrackerState())
        for stale_tid in [tid for tid in self._states if tid not in active_set]:
            del self._states[stale_tid]

    def update(
        self,
        evaluations: Sequence[TableFrameEvaluation],
        *,
        source_frame_timestamp: float,
        detected_at: datetime | None = None,
    ) -> list[TableOccupancyState]:
        """Apply one sampled frame's ROI evaluations and return smoothed table states."""
        now = detected_at or datetime.now(timezone.utc)
        results: list[TableOccupancyState] = []

        for ev in evaluations:
            state = self._states.setdefault(ev.table_id, _TableTrackerState())
            previous_status = state.status

            if ev.raw_occupied:
                state.consecutive_occupied += 1
                state.consecutive_available = 0
                if ev.confidence is not None:
                    state.confidence = ev.confidence
                if state.consecutive_occupied >= self.confirm_occupied_frames:
                    state.status = OccupancyStatus.OCCUPIED
            else:
                state.consecutive_available += 1
                state.consecutive_occupied = 0
                if state.consecutive_available >= self.confirm_available_frames:
                    state.status = OccupancyStatus.AVAILABLE
                    # High certainty of vacancy once hysteresis threshold is met
                    state.confidence = 1.0

            state.last_frame_at = now
            state.last_source_timestamp = source_frame_timestamp

            results.append(
                TableOccupancyState(
                    table_id=ev.table_id,
                    camera_id=self.camera_id,
                    status=state.status,
                    confidence=state.confidence if state.status != OccupancyStatus.UNKNOWN else None,
                    detected_at=now,
                    source_frame_timestamp=source_frame_timestamp,
                    consecutive_occupied=state.consecutive_occupied,
                    consecutive_available=state.consecutive_available,
                    changed=(state.status != previous_status),
                )
            )

        return results

    def mark_stale_as_unknown(self, now: datetime | None = None) -> list[TableOccupancyState]:
        """Transition any table whose last observation exceeded `stale_after_seconds` to `unknown`."""
        current = now or datetime.now(timezone.utc)
        results: list[TableOccupancyState] = []

        for table_id, state in sorted(self._states.items()):
            previous_status = state.status
            if state.last_frame_at is None or (current - state.last_frame_at).total_seconds() >= self.stale_after_seconds:
                state.status = OccupancyStatus.UNKNOWN
                state.confidence = None
                state.consecutive_occupied = 0
                state.consecutive_available = 0

            results.append(
                TableOccupancyState(
                    table_id=table_id,
                    camera_id=self.camera_id,
                    status=state.status,
                    confidence=state.confidence,
                    detected_at=current,
                    source_frame_timestamp=state.last_source_timestamp,
                    consecutive_occupied=state.consecutive_occupied,
                    consecutive_available=state.consecutive_available,
                    changed=(state.status != previous_status),
                )
            )

        return results

    def mark_all_unknown(self, now: datetime | None = None) -> list[TableOccupancyState]:
        """Reset all tracked tables to `unknown` (used when video stops or fails)."""
        current = now or datetime.now(timezone.utc)
        results: list[TableOccupancyState] = []

        for table_id, state in sorted(self._states.items()):
            previous_status = state.status
            state.status = OccupancyStatus.UNKNOWN
            state.confidence = None
            state.consecutive_occupied = 0
            state.consecutive_available = 0

            results.append(
                TableOccupancyState(
                    table_id=table_id,
                    camera_id=self.camera_id,
                    status=OccupancyStatus.UNKNOWN,
                    confidence=None,
                    detected_at=current,
                    source_frame_timestamp=state.last_source_timestamp,
                    consecutive_occupied=0,
                    consecutive_available=0,
                    changed=(previous_status != OccupancyStatus.UNKNOWN),
                )
            )

        return results

    def build_batch_payload(
        self,
        states: Sequence[TableOccupancyState],
        *,
        source_timestamp: datetime | None = None,
    ) -> OccupancyBatchPayload:
        """Convert current smoothed states into Laravel POST /api/internal/occupancy payload."""
        ts = source_timestamp or datetime.now(timezone.utc)
        return OccupancyBatchPayload(
            camera_id=self.camera_id,
            source_timestamp=ts,
            tables=[
                TableOccupancyPayloadItem(
                    table_id=item.table_id,
                    status=item.status,
                    confidence=item.confidence,
                )
                for item in states
            ],
        )
