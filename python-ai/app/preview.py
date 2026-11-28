"""Developer/admin local preview rendering for anonymous person detections and table ROI overlays."""

from __future__ import annotations

from pathlib import Path
from typing import Any, Sequence

from app.schemas import (
    FramePacket,
    OccupancyStatus,
    TableOccupancyState,
    TableROI,
    TrackedPerson,
)


def annotate_frame(
    packet: FramePacket,
    tracked_persons: list[TrackedPerson],
    *,
    rois: Sequence[TableROI] = (),
    occupancy_states: Sequence[TableOccupancyState] = (),
) -> Any:
    """
    Draw table ROI polygons, occupancy states, anonymous bounding boxes, and
    reference points on a copy of the sampled frame for local developer/admin diagnostics.
    """
    import cv2  # type: ignore[import-not-found]
    import numpy as np  # type: ignore[import-not-found]

    canvas = packet.frame.copy()

    # Palette in BGR matching Cafien identity
    box_color = (69, 121, 183)       # #B77945 caramel
    dot_color = (52, 101, 22)        # #166534 green
    header_bg = (24, 36, 59)         # #3B2418 espresso
    text_color = (247, 252, 255)     # #FFFCF7 offwhite

    status_colors = {
        OccupancyStatus.OCCUPIED: (24, 35, 180),   # #B42318 red-terracotta
        OccupancyStatus.AVAILABLE: (52, 101, 22),  # #166534 green
        OccupancyStatus.UNKNOWN: (109, 121, 136),  # #88796D muted
    }

    state_by_table = {s.table_id: s for s in occupancy_states}

    # Draw Table ROI polygons first so person boxes remain visible on top
    if rois:
        overlay = canvas.copy()
        for roi in rois:
            if not roi.is_active:
                continue
            pts = roi.to_pixel_polygon(packet.width, packet.height)
            poly_np = np.array([[int(x), int(y)] for x, y in pts], dtype=np.int32)
            state = state_by_table.get(roi.table_id)
            status = state.status if state else OccupancyStatus.UNKNOWN
            color = status_colors[status]

            cv2.fillPoly(overlay, [poly_np], color)
            cv2.polylines(canvas, [poly_np], isClosed=True, color=color, thickness=2)

            cx = int(sum(p[0] for p in pts) / len(pts))
            cy = int(sum(p[1] for p in pts) / len(pts))
            tag = f"{roi.label or f'T-{roi.table_id}'}: {status.value.upper()}"
            cv2.putText(
                canvas,
                tag,
                (max(8, cx - 55), max(22, cy)),
                cv2.FONT_HERSHEY_SIMPLEX,
                0.48,
                text_color,
                2,
                cv2.LINE_AA,
            )
        cv2.addWeighted(overlay, 0.22, canvas, 0.78, 0.0, canvas)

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
    occupied_count = sum(1 for s in occupancy_states if s.status == OccupancyStatus.OCCUPIED)
    hud_suffix = f" | Occupied: {occupied_count}/{len(occupancy_states)}" if occupancy_states else ""
    hud = (
        f"Cafien AI Preview | Frame {packet.frame_index} | "
        f"t={packet.source_timestamp_seconds:.1f}s | Persons: {len(tracked_persons)}{hud_suffix}"
    )
    cv2.rectangle(canvas, (10, 10), (min(packet.width - 10, 620), 46), header_bg, -1)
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


def render_public_feed_frame(
    packet: FramePacket,
    tracked_persons: list[TrackedPerson],
    *,
    rois: Sequence[TableROI] = (),
    occupancy_states: Sequence[TableOccupancyState] = (),
    max_width: int = 640,
) -> Any:
    """
    Render a privacy-safe public room frame for customer live view:
    - Applies strong Gaussian blur over the upper-body/head region of every detected person
      so visitor faces are never identifiable.
    - Overlays clean Red (Occupied) / Green (Available) ROI table boundaries matching the floor sketch.
    - Never includes internal file paths, RTSP URLs, or track IDs.
    """
    import cv2  # type: ignore[import-not-found]
    import numpy as np  # type: ignore[import-not-found]

    canvas = packet.frame.copy()
    frame_h, frame_w = canvas.shape[:2]

    # 1. Privacy anonymization: blur head & upper-body region of every detected person
    for person in tracked_persons:
        x1 = max(0, int(person.bbox.x1))
        y1 = max(0, int(person.bbox.y1))
        x2 = min(frame_w, int(person.bbox.x2))
        # Upper 48% of person bounding box reliably covers face/head even when seated
        head_y2 = min(frame_h, int(person.bbox.y1 + max(24.0, person.bbox.height * 0.48)))

        if x2 > x1 + 4 and head_y2 > y1 + 4:
            roi_crop = canvas[y1:head_y2, x1:x2]
            kernel_w = max(15, ((x2 - x1) // 3) | 1)
            kernel_h = max(15, ((head_y2 - y1) // 3) | 1)
            canvas[y1:head_y2, x1:x2] = cv2.GaussianBlur(roi_crop, (kernel_w, kernel_h), 0)

    # 2. Draw clean Red (Occupied) / Green (Available) table ROI outlines
    status_colors = {
        OccupancyStatus.OCCUPIED: (24, 35, 180),   # #B42318 terracotta red (BGR)
        OccupancyStatus.AVAILABLE: (52, 101, 22),  # #166534 botanical green (BGR)
        OccupancyStatus.UNKNOWN: (109, 121, 136),  # #88796D sandstone (BGR)
    }
    state_by_table = {s.table_id: s for s in occupancy_states}

    if rois:
        overlay = canvas.copy()
        for roi in rois:
            if not roi.is_active:
                continue
            pts = roi.to_pixel_polygon(frame_w, frame_h)
            poly_np = np.array([[int(x), int(y)] for x, y in pts], dtype=np.int32)
            state = state_by_table.get(roi.table_id)
            status = state.status if state else OccupancyStatus.UNKNOWN
            color = status_colors[status]

            cv2.fillPoly(overlay, [poly_np], color)
            cv2.polylines(canvas, [poly_np], isClosed=True, color=color, thickness=2)

            cx = int(sum(p[0] for p in pts) / len(pts))
            cy = int(sum(p[1] for p in pts) / len(pts))
            label = roi.label or f"T-{roi.table_id}"
            cv2.putText(
                canvas,
                label,
                (max(8, cx - 22), max(22, cy + 5)),
                cv2.FONT_HERSHEY_SIMPLEX,
                0.55,
                (247, 252, 255),
                2,
                cv2.LINE_AA,
            )
        cv2.addWeighted(overlay, 0.24, canvas, 0.76, 0.0, canvas)

    # 3. Downscale cleanly for fast, bandwidth-friendly web refresh
    if max_width > 0 and frame_w > max_width:
        scale = max_width / float(frame_w)
        new_h = max(1, int(frame_h * scale))
        canvas = cv2.resize(canvas, (max_width, new_h), interpolation=cv2.INTER_AREA)

    # 4. Subtle public privacy watermark (no internal paths)
    out_h, out_w = canvas.shape[:2]
    cv2.rectangle(canvas, (12, out_h - 36), (min(out_w - 12, 330), out_h - 10), (24, 36, 59), -1)
    cv2.putText(
        canvas,
        "Cafien Live | Privacy Blur Aktif",
        (20, out_h - 18),
        cv2.FONT_HERSHEY_SIMPLEX,
        0.46,
        (247, 252, 255),
        1,
        cv2.LINE_AA,
    )

    return canvas


def encode_frame_jpeg(frame: Any, *, quality: int = 58) -> bytes:
    """Encode an OpenCV BGR image into compressed JPEG bytes."""
    import cv2  # type: ignore[import-not-found]

    clamped = max(30, min(95, int(quality)))
    ok, buffer = cv2.imencode(".jpg", frame, [int(cv2.IMWRITE_JPEG_QUALITY), clamped])
    if not ok:
        raise RuntimeError("Failed to encode live feed frame to JPEG.")
    return bytes(buffer.tobytes())
