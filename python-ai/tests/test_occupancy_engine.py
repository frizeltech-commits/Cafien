"""Unit tests for temporal smoothing, hysteresis, stale/unknown handling, and payload output."""

from __future__ import annotations

from datetime import datetime, timedelta, timezone

from app.occupancy_engine import TemporalOccupancyEngine
from app.schemas import OccupancyStatus, TableFrameEvaluation


def test_temporal_smoothing_requires_consecutive_frames_and_resists_flicker() -> None:
    engine = TemporalOccupancyEngine(
        camera_id=1,
        confirm_occupied_frames=3,
        confirm_available_frames=4,
    )
    engine.register_tables([1])
    t0 = datetime(2026, 11, 27, 13, 0, 0, tzinfo=timezone.utc)

    # Frame 1 & 2 occupied: still UNKNOWN until 3rd consecutive occupied frame
    s1 = engine.update([TableFrameEvaluation(1, True, 0.90)], source_frame_timestamp=1.0, detected_at=t0)
    assert s1[0].status == OccupancyStatus.UNKNOWN
    s2 = engine.update([TableFrameEvaluation(1, True, 0.92)], source_frame_timestamp=2.0, detected_at=t0 + timedelta(seconds=1))
    assert s2[0].status == OccupancyStatus.UNKNOWN

    # Frame 3 occupied: transitions to OCCUPIED
    s3 = engine.update([TableFrameEvaluation(1, True, 0.94)], source_frame_timestamp=3.0, detected_at=t0 + timedelta(seconds=2))
    assert s3[0].status == OccupancyStatus.OCCUPIED
    assert s3[0].changed is True
    assert s3[0].confidence == 0.94

    # Single-frame detection drop (flicker) must NOT flip back to AVAILABLE
    s4 = engine.update([TableFrameEvaluation(1, False, None)], source_frame_timestamp=4.0, detected_at=t0 + timedelta(seconds=3))
    assert s4[0].status == OccupancyStatus.OCCUPIED
    assert s4[0].changed is False

    # Person detected again resets available streak
    s5 = engine.update([TableFrameEvaluation(1, True, 0.88)], source_frame_timestamp=5.0, detected_at=t0 + timedelta(seconds=4))
    assert s5[0].status == OccupancyStatus.OCCUPIED
    assert s5[0].consecutive_available == 0

    # 3 consecutive empty frames still hold OCCUPIED (hysteresis threshold = 4)
    for step in range(3):
        st = engine.update(
            [TableFrameEvaluation(1, False, None)],
            source_frame_timestamp=6.0 + step,
            detected_at=t0 + timedelta(seconds=5 + step),
        )
        assert st[0].status == OccupancyStatus.OCCUPIED

    # 4th consecutive empty frame confirms AVAILABLE
    s_avail = engine.update(
        [TableFrameEvaluation(1, False, None)],
        source_frame_timestamp=9.0,
        detected_at=t0 + timedelta(seconds=8),
    )
    assert s_avail[0].status == OccupancyStatus.AVAILABLE
    assert s_avail[0].changed is True


def test_stale_and_stopped_video_transitions_tables_to_unknown() -> None:
    engine = TemporalOccupancyEngine(
        camera_id=1,
        confirm_occupied_frames=1,
        confirm_available_frames=1,
        stale_after_seconds=10.0,
    )
    engine.register_tables([1, 2])
    t0 = datetime(2026, 11, 27, 13, 0, 0, tzinfo=timezone.utc)

    engine.update(
        [
            TableFrameEvaluation(1, True, 0.95),
            TableFrameEvaluation(2, False, None),
        ],
        source_frame_timestamp=1.0,
        detected_at=t0,
    )

    # Not stale after 5s
    fresh = engine.mark_stale_as_unknown(now=t0 + timedelta(seconds=5))
    assert [s.status for s in fresh] == [OccupancyStatus.OCCUPIED, OccupancyStatus.AVAILABLE]

    # Becomes UNKNOWN after 12s without new frames
    stale = engine.mark_stale_as_unknown(now=t0 + timedelta(seconds=12))
    assert [s.status for s in stale] == [OccupancyStatus.UNKNOWN, OccupancyStatus.UNKNOWN]
    assert all(s.changed is True for s in stale)


def test_mark_all_unknown_and_batch_payload_serialization() -> None:
    engine = TemporalOccupancyEngine(camera_id=3, confirm_occupied_frames=1, confirm_available_frames=1)
    engine.register_tables([10])
    t0 = datetime(2026, 11, 27, 13, 5, 0, tzinfo=timezone.utc)

    states = engine.update([TableFrameEvaluation(10, True, 0.87)], source_frame_timestamp=2.5, detected_at=t0)
    payload = engine.build_batch_payload(states, source_timestamp=t0).to_dict()

    assert payload == {
        "camera_id": 3,
        "source_timestamp": "2026-11-27T13:05:00+00:00",
        "tables": [{"table_id": 10, "status": "occupied", "confidence": 0.87}],
    }

    reset_states = engine.mark_all_unknown(now=t0 + timedelta(seconds=1))
    assert reset_states[0].status == OccupancyStatus.UNKNOWN
    assert reset_states[0].confidence is None
