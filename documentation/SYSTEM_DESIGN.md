# Cafien System Design

## 1. High-Level Architecture

```text
Recorded CCTV Video (Local Simulation)
        |
        v
Python AI Worker (OpenCV + Ultralytics YOLO Person-Only)
        |
        v
Anonymous IoU Tracker -> ROI Polygon Mapper -> Temporal Smoothing Engine
        |
        v  (Bearer AI_INTERNAL_API_TOKEN over HTTP JSON)
Laravel Internal API (/api/internal/camera-config, /camera-status, /occupancy)
        |
        v
OccupancyService -> MySQL/MariaDB (occupancy_current, occupancy_logs, occupancy_snapshots)
        |
        v  (Inertia SSR + Controlled Polling Fallback)
Vue 3 Public Storefront (/occupancy) & Internal Monitoring (/manage/monitoring)
```

## 2. Real-Time Update Strategy (Laravel 9 Compatibility)
Because the project runs Laravel `9.52.x` (where Laravel Reverb is unsupported, as Reverb requires Laravel `>= 10.47`), Cafien implements a clean, single-mechanism controlled polling strategy:
- Public `/occupancy` polls `GET /occupancy/live-data` every `10s` while the browser tab is visible, with explicit user **Pause / Resume** and **Refresh** controls.
- Internal `/manage/monitoring` polls `GET /manage/monitoring/live-data` every `5s` while visible, with Pause/Resume and Refresh controls.

## 3. Security Architecture
- **Server-Side RBAC:** Enforced via `EnsureUserHasRole` middleware (`role:...`) and controller-level governance guards (e.g., Admin cannot modify Owner accounts; Owner cannot demote the last Owner).
- **Private Calibration Frames:** Uploaded camera preview images are stored on the private `local` disk (`storage/app/camera-previews/`) and streamed exclusively via `GET /manage/cameras/{camera}/preview` behind `auth` + `role:owner,admin` with `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`.
- **Internal Service Auth:** `VerifyInternalAiToken` fails closed (`503`) if `AI_INTERNAL_API_TOKEN` is unset, validates tokens in constant time (`hash_equals`), and applies dedicated rate limiting (`internal-ai`).
- **Out-of-Order Protection:** `OccupancyService::ingestBatch` ignores incoming table updates whose `source_timestamp` is older than the stored `occupancy_current.source_timestamp`.
- **Audit Logging:** Critical mutations write structured records into `activity_logs`.
