# Cafien Entity Relationship Diagram (ERD)

All 16 application tables (plus Laravel system tables `password_resets`, `failed_jobs`, `personal_access_tokens`):

```text
roles (1) ──────────< (N) users (1) ──────────< (N) reservations
                                 │                      │
                                 │                      ▼ (M:N via reservation_tables)
                                 └──< (N) activity_logs  tables (1) ──┬──< (N) table_regions
                                                                      ├── (1) occupancy_current
                                                                      └──< (N) occupancy_logs

categories (1) ─────< (N) products

cameras (1) ────────┬──< (N) table_regions (unique: camera_id, table_id)
                    ├──< (N) occupancy_current
                    ├──< (N) occupancy_logs
                    └──< (N) occupancy_snapshots

operating_hours     (7 rows: day_of_week 1..7)
galleries           (public showcase photos)
settings            (key-value store: shop identity, thresholds, reservation policy)
```

## Key Constraints & Indexes
- `users.role_id` -> `roles.id` (not mass-assignable in `User::$fillable`).
- `products.slug`, `categories.slug`, `tables.table_number`, `reservations.reservation_code`: `UNIQUE`.
- `table_regions`: `UNIQUE(camera_id, table_id)`, JSON `polygon_points` normalized `[0, 1]`.
- `occupancy_current`: `UNIQUE(table_id)`, stores latest state + `source_timestamp` for anti-out-of-order checks.
- `occupancy_logs`: records status transitions only (`INDEX(table_id, detected_at)`).
- `occupancy_snapshots`: periodic occupancy aggregates (`INDEX(recorded_at)`, `INDEX(crowd_level)`) used by historical reports.
- `activity_logs`: operational audit trail (`INDEX(created_at, action)`).
