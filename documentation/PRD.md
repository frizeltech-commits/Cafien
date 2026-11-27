# Cafien Product Requirements Document (PRD)

## 1. Product Goal
Cafien is a single-location specialty coffee shop web platform that integrates a public storefront, online table reservations, role-based internal management, and privacy-safe computer vision table occupancy monitoring.

## 2. User Roles & Access Matrix

| Module | Owner | Admin | Staff | Customer | Public |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Public Storefront (`/`, `/about`, `/menu`, `/contact`) | Yes | Yes | Yes | Yes | Yes |
| Public Live Occupancy (`/occupancy`) | Yes | Yes | Yes | Yes | Yes |
| Create Reservation (`/reservation`) | Yes | Yes | Yes | Yes | Login required |
| Internal Dashboards | Owner | Admin | Staff | Customer portal | No |
| Menu & Categories CRUD | Yes | Yes | No | No | No |
| Tables View / CRUD | CRUD | CRUD | Read-only | No | No |
| Reservations Management | Yes | Yes | Yes | Own bookings only | No |
| Cameras & ROI Calibration | Yes | Yes | No | No | No |
| Live Occupancy Monitoring Console | Yes | Yes | Yes | No | No |
| Operational Reports & Audit Logs | Full | Full | Limited (no audit) | No | No |
| Users & Role Governance | Full | Staff/Customer | No | No | No |
| Shop Settings, Hours, Logo, Gallery | Yes | Yes | No | No | No |

## 3. Core Domain Rules
1. **Strict Separation of Table States:**
   - Operational status (`active`, `inactive`, `maintenance`) is managed by admins.
   - AI occupancy status (`occupied`, `available`, `unknown`) reflects vision worker observations only.
   - Reservation status (`pending`, `confirmed`, `cancelled`, `completed`, `no_show`) reflects scheduled bookings only.
2. **Double-Booking Prevention:** Reservations run inside database transactions with deterministic row-level locks (`lockForUpdate()`) and automatic expiry of stale pending holds.
3. **Honest Monitoring & Analytics:** When cameras are offline or heartbeat exceeds `AI_OCCUPANCY_STALE_SECONDS`, the UI displays `offline` or `stale` instead of showing stale readings as live. Busy-hour reports require at least 10 recorded snapshots before showing observed peak hours.
4. **Privacy by Design:** Zero face recognition, zero visitor identification, and zero public CCTV video streaming.
