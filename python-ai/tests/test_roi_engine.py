"""Unit tests for ROI polygon mapping, point-in-polygon, and overlap strategies."""

from __future__ import annotations

import json
from pathlib import Path

import pytest

from app.roi_engine import (
    ROIMapper,
    compute_bbox_polygon_overlap_ratio,
    load_rois_from_json,
    load_rois_from_payload,
    point_in_polygon,
)
from app.schemas import BoundingBox, NormalizedPoint, TableROI, TrackedPerson


def _square_roi(table_id: int = 1, x1: float = 0.2, y1: float = 0.2, x2: float = 0.5, y2: float = 0.5) -> TableROI:
    return TableROI(
        table_id=table_id,
        camera_id=1,
        label=f"T-0{table_id}",
        polygon_points=(
            NormalizedPoint(x1, y1),
            NormalizedPoint(x2, y1),
            NormalizedPoint(x2, y2),
            NormalizedPoint(x1, y2),
        ),
    )


def test_point_in_polygon_handles_convex_concave_and_boundary() -> None:
    # Concave L-shaped polygon
    l_shape = [
        (0.0, 0.0),
        (100.0, 0.0),
        (100.0, 40.0),
        (40.0, 40.0),
        (40.0, 100.0),
        (0.0, 100.0),
    ]

    assert point_in_polygon((20.0, 20.0), l_shape) is True
    assert point_in_polygon((20.0, 80.0), l_shape) is True
    assert point_in_polygon((80.0, 80.0), l_shape) is False  # Concave cutout outside
    assert point_in_polygon((0.0, 50.0), l_shape) is True    # On polygon boundary
    assert point_in_polygon((150.0, 10.0), l_shape) is False


def test_hybrid_strategy_detects_seated_person_when_legs_occluded_outside_roi() -> None:
    # Table ROI occupies pixels [200..500, 200..500] on a 1000x1000 frame
    roi = _square_roi(table_id=1, x1=0.2, y1=0.2, x2=0.5, y2=0.5)

    # Person seated at edge: torso is inside ROI (y ~ 420), but bottom_center extends below ROI (y = 580)
    seated_person = TrackedPerson(
        track_id=1,
        bbox=BoundingBox(x1=280.0, y1=260.0, x2=420.0, y2=580.0),
        confidence=0.91,
    )

    bottom_only = ROIMapper(strategy="bottom_center")
    ev_bottom = bottom_only.evaluate_frame([roi], [seated_person], frame_width=1000, frame_height=1000)
    assert ev_bottom[0].raw_occupied is False

    hybrid = ROIMapper(strategy="hybrid", min_overlap_ratio=0.15)
    ev_hybrid = hybrid.evaluate_frame([roi], [seated_person], frame_width=1000, frame_height=1000)
    assert ev_hybrid[0].raw_occupied is True
    assert ev_hybrid[0].confidence == pytest.approx(0.91)
    assert ev_hybrid[0].matched_track_ids == (1,)


def test_bbox_overlap_ratio_distinguishes_overlap_from_far_person() -> None:
    poly = [(200.0, 200.0), (500.0, 200.0), (500.0, 500.0), (200.0, 500.0)]

    inside_box = BoundingBox(x1=250.0, y1=250.0, x2=450.0, y2=450.0)
    far_box = BoundingBox(x1=700.0, y1=700.0, x2=850.0, y2=900.0)

    assert compute_bbox_polygon_overlap_ratio(inside_box, poly) == pytest.approx(1.0)
    assert compute_bbox_polygon_overlap_ratio(far_box, poly) == 0.0


def test_load_rois_from_json_matches_laravel_export_contract(tmp_path: Path) -> None:
    payload = {
        "camera_id": 2,
        "camera_name": "Main Hall",
        "coordinate_system": "normalized_0_1",
        "regions": [
            {
                "region_id": 10,
                "table_id": 4,
                "table_number": "T-04",
                "label": "Window T-04",
                "is_active": True,
                "polygon_points": [
                    {"x": 0.1, "y": 0.1},
                    {"x": 0.4, "y": 0.1},
                    {"x": 0.4, "y": 0.4},
                ],
            }
        ],
    }

    json_file = tmp_path / "rois.json"
    json_file.write_text(json.dumps(payload), encoding="utf-8")

    loaded = load_rois_from_json(json_file)
    assert len(loaded) == 1
    assert loaded[0].camera_id == 2
    assert loaded[0].table_id == 4
    assert loaded[0].label == "Window T-04"
    assert len(loaded[0].polygon_points) == 3

    # Also verify direct dict loader skips invalid <3-point entries safely
    bad_payload = {"camera_id": 1, "regions": [{"table_id": 1, "polygon_points": [{"x": 0.1, "y": 0.1}]}]}
    assert load_rois_from_payload(bad_payload) == []
