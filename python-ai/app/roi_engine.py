"""ROI polygon mapping engine: point-in-polygon, bbox-polygon overlap, and hybrid matching."""

from __future__ import annotations

import json
from pathlib import Path
from typing import Iterable, Sequence

from app.schemas import (
    BoundingBox,
    NormalizedPoint,
    TableFrameEvaluation,
    TableROI,
    TrackedPerson,
)


def _point_on_segment(
    px: float,
    py: float,
    x1: float,
    y1: float,
    x2: float,
    y2: float,
    eps: float = 1e-6,
) -> bool:
    cross = (py - y1) * (x2 - x1) - (px - x1) * (y2 - y1)
    if abs(cross) > eps * max(1.0, abs(x2 - x1) + abs(y2 - y1)):
        return False
    return (
        min(x1, x2) - eps <= px <= max(x1, x2) + eps
        and min(y1, y2) - eps <= py <= max(y1, y2) + eps
    )


def point_in_polygon(point: tuple[float, float], polygon: Sequence[tuple[float, float]]) -> bool:
    """
    Deterministic ray-casting point-in-polygon check (inclusive of polygon edges).
    Works identically on both convex and concave polygons.
    """
    n = len(polygon)
    if n < 3:
        return False

    px, py = point
    inside = False

    j = n - 1
    for i in range(n):
        xi, yi = polygon[i]
        xj, yj = polygon[j]

        if _point_on_segment(px, py, xi, yi, xj, yj):
            return True

        intersects = ((yi > py) != (yj > py)) and (
            px < (xj - xi) * (py - yi) / ((yj - yi) if (yj - yi) != 0 else 1e-12) + xi
        )
        if intersects:
            inside = not inside
        j = i

    return inside


def polygon_area(polygon: Sequence[tuple[float, float]]) -> float:
    """Compute unsigned polygon area via Shoelace formula."""
    n = len(polygon)
    if n < 3:
        return 0.0
    total = 0.0
    for i in range(n):
        x1, y1 = polygon[i]
        x2, y2 = polygon[(i + 1) % n]
        total += (x1 * y2) - (x2 * y1)
    return abs(total) / 2.0


def compute_bbox_polygon_overlap_ratio(
    bbox: BoundingBox,
    polygon: Sequence[tuple[float, float]],
    *,
    grid_resolution: int = 8,
) -> float:
    """
    Estimate fraction of the person's bounding box (or ROI if smaller) overlapping
    the table polygon using a fast deterministic sub-grid over the intersected AABB.
    """
    if bbox.area <= 0.0 or len(polygon) < 3:
        return 0.0

    poly_xs = [p[0] for p in polygon]
    poly_ys = [p[1] for p in polygon]
    poly_min_x, poly_max_x = min(poly_xs), max(poly_xs)
    poly_min_y, poly_max_y = min(poly_ys), max(poly_ys)

    inter_x1 = max(bbox.x1, poly_min_x)
    inter_y1 = max(bbox.y1, poly_min_y)
    inter_x2 = min(bbox.x2, poly_max_x)
    inter_y2 = min(bbox.y2, poly_max_y)

    if inter_x2 <= inter_x1 or inter_y2 <= inter_y1:
        return 0.0

    aabb_inter_area = (inter_x2 - inter_x1) * (inter_y2 - inter_y1)
    steps = max(4, grid_resolution)
    step_x = (inter_x2 - inter_x1) / steps
    step_y = (inter_y2 - inter_y1) / steps

    hits = 0
    total_samples = steps * steps
    for row in range(steps):
        sy = inter_y1 + (row + 0.5) * step_y
        for col in range(steps):
            sx = inter_x1 + (col + 0.5) * step_x
            if point_in_polygon((sx, sy), polygon):
                hits += 1

    approx_inter_area = aabb_inter_area * (hits / total_samples)
    ref_area = min(bbox.area, max(polygon_area(polygon), 1e-6))
    if ref_area <= 0.0:
        return 0.0

    return min(1.0, max(0.0, approx_inter_area / ref_area))


class ROIMapper:
    """
    Maps anonymous tracked persons in a video frame onto configured table ROI polygons.

    Strategies:
    - `bottom_center`: checks whether the person's foot/bottom-center point falls inside the ROI.
    - `bbox_overlap`: checks whether bounding box intersection ratio >= `min_overlap_ratio`.
    - `hybrid` (default): treats table as matched if bottom_center OR torso_center is inside the
      ROI, OR bbox overlap ratio >= `min_overlap_ratio` (handles seated leg occlusion under tables).
    """

    VALID_STRATEGIES = {"bottom_center", "bbox_overlap", "hybrid"}

    def __init__(self, *, strategy: str = "hybrid", min_overlap_ratio: float = 0.15) -> None:
        normalized = strategy.strip().lower()
        if normalized not in self.VALID_STRATEGIES:
            raise ValueError(f"Unsupported ROI occupancy strategy: {strategy}")
        if not (0.01 <= min_overlap_ratio <= 1.0):
            raise ValueError("min_overlap_ratio must be within [0.01, 1.0]")

        self.strategy = normalized
        self.min_overlap_ratio = min_overlap_ratio

    def evaluate_frame(
        self,
        rois: Sequence[TableROI],
        tracked_persons: Iterable[TrackedPerson],
        *,
        frame_width: int,
        frame_height: int,
    ) -> list[TableFrameEvaluation]:
        persons = list(tracked_persons)
        evaluations: list[TableFrameEvaluation] = []

        for roi in rois:
            if not roi.is_active:
                continue

            pixel_poly = roi.to_pixel_polygon(frame_width, frame_height)
            matched_tracks: list[int] = []
            max_confidence: float | None = None
            max_overlap = 0.0

            for person in persons:
                matched, overlap = self._matches_person(person, pixel_poly)
                if overlap > max_overlap:
                    max_overlap = overlap
                if matched:
                    matched_tracks.append(person.track_id)
                    if max_confidence is None or person.confidence > max_confidence:
                        max_confidence = person.confidence

            evaluations.append(
                TableFrameEvaluation(
                    table_id=roi.table_id,
                    raw_occupied=len(matched_tracks) > 0,
                    confidence=max_confidence,
                    matched_track_ids=tuple(matched_tracks),
                    overlap_ratio=round(max_overlap, 4),
                )
            )

        return evaluations

    def _matches_person(
        self,
        person: TrackedPerson,
        pixel_polygon: Sequence[tuple[float, float]],
    ) -> tuple[bool, float]:
        if self.strategy == "bottom_center":
            return point_in_polygon(person.bbox.bottom_center, pixel_polygon), 0.0

        overlap = compute_bbox_polygon_overlap_ratio(person.bbox, pixel_polygon)
        if self.strategy == "bbox_overlap":
            return overlap >= self.min_overlap_ratio, overlap

        # Hybrid: accounts for seated patrons whose legs are occluded beneath the table
        in_bottom = point_in_polygon(person.bbox.bottom_center, pixel_polygon)
        in_torso = point_in_polygon(person.bbox.torso_center, pixel_polygon)
        matched = in_bottom or in_torso or (overlap >= self.min_overlap_ratio)
        return matched, overlap


def load_rois_from_payload(payload: dict) -> list[TableROI]:
    """Parse camera ROI config dictionary (Laravel ROI export or internal API format)."""
    camera_id = int(payload["camera_id"])
    raw_regions = payload.get("regions", [])
    rois: list[TableROI] = []

    for entry in raw_regions:
        raw_points = entry.get("polygon_points", [])
        if len(raw_points) < 3:
            continue
        points = tuple(
            NormalizedPoint(x=float(pt["x"]), y=float(pt["y"]))
            for pt in raw_points
        )
        rois.append(
            TableROI(
                table_id=int(entry["table_id"]),
                camera_id=camera_id,
                polygon_points=points,
                label=str(entry.get("label") or entry.get("table_number") or f"T-{entry['table_id']}"),
                is_active=bool(entry.get("is_active", True)),
            )
        )

    return rois


def load_rois_from_json(json_path: str | Path) -> list[TableROI]:
    """Load table ROI polygons from a local JSON file exported by Cafien admin."""
    path = Path(json_path)
    if not path.exists():
        raise FileNotFoundError(f"ROI config JSON not found: {path}")
    data = json.loads(path.read_text(encoding="utf-8"))
    return load_rois_from_payload(data)
