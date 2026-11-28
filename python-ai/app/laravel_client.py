"""Authenticated HTTP client for Cafien Laravel Internal AI API."""

from __future__ import annotations

import logging
from datetime import datetime, timezone
from typing import Any

import requests

from app.roi_engine import load_rois_from_payload
from app.schemas import OccupancyBatchPayload, TableROI

logger = logging.getLogger(__name__)


class LaravelApiError(RuntimeError):
    """Raised when communication with the Laravel internal AI API fails."""


class LaravelInternalClient:
    """
    Service-to-service client targeting Cafien's protected `/api/internal/*` endpoints.

    Security notes:
    - Uses Bearer token from environment config (`LARAVEL_INTERNAL_TOKEN`).
    - Never logs or exposes the token.
    - Sends only anonymous table occupancy states and camera lifecycle status.
    """

    def __init__(
        self,
        base_url: str,
        token: str,
        *,
        timeout_seconds: float = 5.0,
        session: requests.Session | None = None,
    ) -> None:
        cleaned_url = base_url.strip().rstrip("/")
        if not cleaned_url.startswith(("http://", "https://")):
            raise ValueError(f"Invalid Laravel API base URL: {base_url}")
        if not token.strip():
            raise ValueError("LARAVEL_INTERNAL_TOKEN must not be empty when Laravel sync is enabled.")

        self.base_url = cleaned_url
        self._token = token.strip()
        self.timeout_seconds = max(1.0, float(timeout_seconds))
        self._session = session or requests.Session()

    def _headers(self) -> dict[str, str]:
        return {
            "Accept": "application/json",
            "Content-Type": "application/json",
            "Authorization": f"Bearer {self._token}",
        }

    def fetch_camera_config(self, camera_id: int | None = None) -> tuple[dict[str, Any], list[TableROI]]:
        """Retrieve active camera metadata and normalized table ROIs from Laravel."""
        params = {"camera_id": camera_id} if camera_id is not None else None
        url = f"{self.base_url}/api/internal/camera-config"

        try:
            response = self._session.get(
                url,
                params=params,
                headers=self._headers(),
                timeout=self.timeout_seconds,
            )
        except requests.RequestException as exc:
            raise LaravelApiError(f"Network error fetching camera config: {exc}") from exc

        if response.status_code != 200:
            raise LaravelApiError(
                f"Failed to fetch camera config (HTTP {response.status_code}): {response.text[:250]}"
            )

        payload = response.json()
        rois = load_rois_from_payload(payload)
        return payload, rois

    def send_camera_status(
        self,
        camera_id: int,
        status: str,
        *,
        error: str | None = None,
        source_timestamp: datetime | None = None,
    ) -> dict[str, Any]:
        """Report camera health/lifecycle state (`online`, `processing`, `offline`, `error`)."""
        url = f"{self.base_url}/api/internal/camera-status"
        body: dict[str, Any] = {
            "camera_id": int(camera_id),
            "status": status,
            "source_timestamp": (source_timestamp or datetime.now(timezone.utc)).isoformat(),
        }
        if error:
            body["error"] = error[:1000]

        try:
            response = self._session.post(
                url,
                json=body,
                headers=self._headers(),
                timeout=self.timeout_seconds,
            )
        except requests.RequestException as exc:
            raise LaravelApiError(f"Network error sending camera status: {exc}") from exc

        if response.status_code != 200:
            raise LaravelApiError(
                f"Failed to update camera status (HTTP {response.status_code}): {response.text[:250]}"
            )

        return response.json()

    def send_occupancy_batch(self, payload: OccupancyBatchPayload) -> dict[str, Any]:
        """Push smoothed per-table occupancy batch to Laravel `POST /api/internal/occupancy`."""
        url = f"{self.base_url}/api/internal/occupancy"

        try:
            response = self._session.post(
                url,
                json=payload.to_dict(),
                headers=self._headers(),
                timeout=self.timeout_seconds,
            )
        except requests.RequestException as exc:
            raise LaravelApiError(f"Network error pushing occupancy batch: {exc}") from exc

        if response.status_code != 200:
            raise LaravelApiError(
                f"Failed to send occupancy batch (HTTP {response.status_code}): {response.text[:250]}"
            )

        return response.json()

    def send_live_frame(self, camera_id: int, jpeg_bytes: bytes) -> dict[str, Any]:
        """Upload a privacy-blurred JPEG frame to Laravel `POST /api/internal/live-frame`."""
        url = f"{self.base_url}/api/internal/live-frame"
        headers = {
            "Accept": "application/json",
            "Authorization": f"Bearer {self._token}",
        }

        try:
            response = self._session.post(
                url,
                data={"camera_id": str(int(camera_id))},
                files={"frame": ("live.jpg", jpeg_bytes, "image/jpeg")},
                headers=headers,
                timeout=self.timeout_seconds,
            )
        except requests.RequestException as exc:
            raise LaravelApiError(f"Network error uploading live frame: {exc}") from exc

        if response.status_code != 200:
            raise LaravelApiError(
                f"Failed to upload live frame (HTTP {response.status_code}): {response.text[:250]}"
            )

        return response.json()
