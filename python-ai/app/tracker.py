"""Lightweight IoU-based anonymous tracker for stabilizing person detections across frames."""

from __future__ import annotations

from dataclasses import dataclass

from app.schemas import BoundingBox, PersonDetection, TrackedPerson


def compute_iou(a: BoundingBox, b: BoundingBox) -> float:
    """Calculate Intersection-over-Union between two axis-aligned bounding boxes."""
    inter_x1 = max(a.x1, b.x1)
    inter_y1 = max(a.y1, b.y1)
    inter_x2 = min(a.x2, b.x2)
    inter_y2 = min(a.y2, b.y2)

    inter_w = max(0.0, inter_x2 - inter_x1)
    inter_h = max(0.0, inter_y2 - inter_y1)
    inter_area = inter_w * inter_h

    if inter_area <= 0.0:
        return 0.0

    union_area = a.area + b.area - inter_area
    if union_area <= 0.0:
        return 0.0

    return inter_area / union_area


@dataclass
class _TrackState:
    track_id: int
    bbox: BoundingBox
    confidence: float
    missed_frames: int = 0


class SimpleIoUTracker:
    """
    Assigns ephemeral, session-scoped numeric track IDs purely from box geometry.
    Stores no appearance embeddings or personal identifiers.
    """

    def __init__(self, iou_threshold: float = 0.30, max_missed_frames: int = 10) -> None:
        if not (0.05 <= iou_threshold <= 0.95):
            raise ValueError("iou_threshold must be within [0.05, 0.95]")
        if max_missed_frames < 1:
            raise ValueError("max_missed_frames must be >= 1")

        self.iou_threshold = iou_threshold
        self.max_missed_frames = max_missed_frames
        self._next_id = 1
        self._tracks: dict[int, _TrackState] = {}

    def reset(self) -> None:
        self._next_id = 1
        self._tracks.clear()

    def update(self, detections: list[PersonDetection]) -> list[TrackedPerson]:
        """Match current frame detections to existing tracks and return active tracked persons."""
        matched_tracks: set[int] = set()
        matched_detections: set[int] = set()

        # Build greedy IoU pairs sorted highest-first
        pairs: list[tuple[float, int, int]] = []
        for track_id, track in self._tracks.items():
            for det_idx, det in enumerate(detections):
                score = compute_iou(track.bbox, det.bbox)
                if score >= self.iou_threshold:
                    pairs.append((score, track_id, det_idx))

        pairs.sort(key=lambda item: item[0], reverse=True)

        for _, track_id, det_idx in pairs:
            if track_id in matched_tracks or det_idx in matched_detections:
                continue
            det = detections[det_idx]
            self._tracks[track_id] = _TrackState(
                track_id=track_id,
                bbox=det.bbox,
                confidence=det.confidence,
                missed_frames=0,
            )
            matched_tracks.add(track_id)
            matched_detections.add(det_idx)

        # Age unmatched tracks and prune expired ones
        stale_ids: list[int] = []
        for track_id, track in self._tracks.items():
            if track_id not in matched_tracks:
                track.missed_frames += 1
                if track.missed_frames > self.max_missed_frames:
                    stale_ids.append(track_id)

        for stale_id in stale_ids:
            del self._tracks[stale_id]

        # Register new tracks for unmatched detections
        for det_idx, det in enumerate(detections):
            if det_idx in matched_detections:
                continue
            track_id = self._next_id
            self._next_id += 1
            self._tracks[track_id] = _TrackState(
                track_id=track_id,
                bbox=det.bbox,
                confidence=det.confidence,
                missed_frames=0,
            )

        # Return only tracks observed on the current frame (missed_frames == 0)
        return [
            TrackedPerson(
                track_id=t.track_id,
                bbox=t.bbox,
                confidence=t.confidence,
                missed_frames=t.missed_frames,
            )
            for t in sorted(self._tracks.values(), key=lambda x: x.track_id)
            if t.missed_frames == 0
        ]
