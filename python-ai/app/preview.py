"""Developer/admin local preview rendering for anonymous person detections."""

from __future__ import annotations

from pathlib import Path
from typing import Any

from app.schemas import FramePacket, TrackedPerson


def annotate_frame(
    packet: FramePacket,
    tracked_persons: list[TrackedPerson],
) -> Any:
    """
    Draw anonymous bounding boxes, ephemeral track IDs, and reference points
    on a copy of the sampled frame for local developer/admin diagnostics.
    """
    import cv2  # type: ignore[import-not-found]

    canvas = packet.frame.copy()

    # Palette in BGR matching Cafien identity (caramel / dark brown / warm cream)
    box_color = (69, 121, 183)  # #B77945 in BGR
    dot_color = (52, 101, 22)   # green accent
    header_bg = (24, 36, 59)    # #3B2418 in BGR
    text_color = (247, 252, 255)

    for person in tracked_persons:
        x1, y1 = int(person.bbox.x1), int(person.bbox.y1)
        x2, y2 = int(person.bbox.x2), int(person.bbox.y2)

        cv2.rectangle(canvas, (x1, y1), (x2, y2), box_color, 2)

        label = f"Person #{person.track_id} ({person.confidence:.2f})"
        cv2.putText(
            canvas,
            label,
            (x1, max(18, y1 - 8)),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.52,
            box_color,
            2,
            cv2.LINE_AA,
        )

        # Draw torso-center and bottom-center reference points for ROI calibration diagnostics
        bc_x, bc_y = person.bbox.bottom_center
        tc_x, tc_y = person.bbox.torso_center
        cv2.circle(canvas, (int(bc_x), int(bc_y)), 4, dot_color, -1)
        cv2.circle(canvas, (int(tc_x), int(tc_y)), 4, (190, 145, 70), -1)

    # Top-left HUD strip
    cv2.rectangle(canvas, (10, 10), (410, 46), header_bg, -1)
    hud = f"Cafien AI Preview | Frame {packet.frame_index} | t={packet.source_timestamp_seconds:.1f}s | Persons: {len(tracked_persons)}"
    cv2.putText(
        canvas,
        hud,
        (18, 33),
        cv2.FONT_HERSHEY_SIMPLEX,
        0.5,
        text_color,
        1,
        cv2.LINE_AA,
    )

    return canvas


def save_debug_snapshot(frame: Any, output_path: str | Path) -> Path:
    """Save an annotated diagnostic JPEG snapshot locally (overwrites single file to avoid disk bloat)."""
    import cv2  # type: ignore[import-not-found]

    target = Path(output_path)
    target.parent.mkdir(parents=True, exist_ok=True)
    cv2.imwrite(str(target), frame)
    return target
