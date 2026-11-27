# Cafien AI Computer Vision Pipeline

## 1. Module Structure (`python-ai/app/`)
- `config.py`: Centralized environment configuration (`AIServiceConfig`).
- `video_source.py`: OpenCV video reader with `start`, `pause`, `resume`, `restart`, `stop`, frame sampling (`FRAME_SAMPLE_INTERVAL`), optional looping, and graceful error handling.
- `detector.py`: Ultralytics YOLO wrapper hard-pinned to COCO class `0` (`person`) only.
- `tracker.py`: Ephemeral geometric `SimpleIoUTracker` (no appearance embeddings or biometric identifiers).
- `roi_engine.py`: Deterministic ray-casting `point_in_polygon`, bounding box overlap ratio, and `ROIMapper` (`bottom_center`, `bbox_overlap`, `hybrid`).
- `occupancy_engine.py`: `TemporalOccupancyEngine` applying consecutive-frame hysteresis and stale/stopped -> `unknown` transitions.
- `laravel_client.py`: Authenticated HTTP client for `/api/internal/camera-config`, `/api/internal/camera-status`, and `/api/internal/occupancy`.
- `preview.py`: Local developer/admin annotated preview renderer (never exposed publicly).
- `main.py`: CLI runner orchestrating the complete pipeline.

## 2. Coordinate Standard
All table ROI polygons use **normalized `[0.0, 1.0]` coordinates** (`x / frame_width`, `y / frame_height`). This guarantees identical geometric mapping between the browser ROI Editor and OpenCV inference regardless of display scaling or frame resolution.

## 3. Occupancy Matching (`hybrid` default)
Because seated guests frequently have their feet occluded beneath coffee tables, the default `hybrid` strategy marks a single-frame match when any of the following holds for a tracked person:
1. `bottom_center` falls inside the table ROI polygon, OR
2. `torso_center` (`y1 + 0.55 * height`) falls inside the table ROI polygon, OR
3. Estimated bbox-to-polygon overlap ratio `>= MIN_OVERLAP_RATIO` (`0.15`).

## 4. Temporal Smoothing & Hysteresis
- Initial state: `unknown`.
- `unknown`/`available` -> `occupied`: requires `CONFIRM_OCCUPIED_FRAMES` (default `3`) consecutive occupied frames.
- `occupied`/`unknown` -> `available`: requires `CONFIRM_AVAILABLE_FRAMES` (default `5`) consecutive unoccupied frames.
- Video stop, pause beyond `stale_after_seconds`, or runtime failure transitions tables cleanly to `unknown` and reports `offline` or `error` to Laravel.
