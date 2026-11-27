"""Centralized environment-driven configuration for Cafien Python AI Service."""

from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path

from dotenv import load_dotenv


def _env_bool(name: str, default: bool) -> bool:
    raw = os.getenv(name)
    if raw is None:
        return default
    return raw.strip().lower() in {"1", "true", "yes", "on"}


def _env_int(name: str, default: int, minimum: int = 0) -> int:
    raw = os.getenv(name)
    if raw is None or raw.strip() == "":
        return default
    value = int(raw)
    if value < minimum:
        raise ValueError(f"{name} must be >= {minimum}, got {value}")
    return value


def _env_float(name: str, default: float, minimum: float = 0.0, maximum: float = 1.0) -> float:
    raw = os.getenv(name)
    if raw is None or raw.strip() == "":
        return default
    value = float(raw)
    if not (minimum <= value <= maximum):
        raise ValueError(f"{name} must be between {minimum} and {maximum}, got {value}")
    return value


@dataclass(frozen=True)
class AIServiceConfig:
    """Immutable runtime settings loaded from environment variables."""

    # Camera / simulated video source
    camera_id: int = 1
    video_source_path: str = "../dataset/video-simulation/sample.mp4"
    loop_video: bool = True
    frame_sample_interval: int = 3
    target_fps: float = 5.0

    # YOLO pretrained person detector (COCO class 0 = person only)
    yolo_model_path: str = "yolov8n.pt"
    yolo_confidence_threshold: float = 0.45
    yolo_iou_threshold: float = 0.45
    yolo_device: str = "cpu"
    person_class_id: int = 0

    # Lightweight anonymous tracker (no biometric / identity features)
    tracker_iou_threshold: float = 0.30
    tracker_max_missed_frames: int = 10

    # Temporal smoothing defaults (used in Phase 6 ROI Occupancy Engine)
    confirm_occupied_frames: int = 3
    confirm_available_frames: int = 5
    occupancy_strategy: str = "hybrid"  # bottom_center | bbox_overlap | hybrid
    min_overlap_ratio: float = 0.15

    # Developer preview / diagnostics (never exposed to public web users)
    enable_preview_window: bool = False
    save_debug_snapshot_path: str = ""

    # Laravel internal API integration (used in Phase 7)
    laravel_api_base_url: str = "http://127.0.0.1:8000"
    laravel_internal_token: str = ""
    api_timeout_seconds: float = 5.0

    # Logging
    log_level: str = "INFO"

    @classmethod
    def from_env(cls, env_file: str | Path | None = None) -> "AIServiceConfig":
        """Load configuration from optional .env file and OS environment."""
        if env_file is not None:
            load_dotenv(dotenv_path=env_file, override=False)
        else:
            default_env = Path(__file__).resolve().parent.parent / ".env"
            if default_env.exists():
                load_dotenv(dotenv_path=default_env, override=False)

        strategy = os.getenv("OCCUPANCY_STRATEGY", "hybrid").strip().lower()
        if strategy not in {"bottom_center", "bbox_overlap", "hybrid"}:
            raise ValueError(f"Unsupported OCCUPANCY_STRATEGY: {strategy}")

        return cls(
            camera_id=_env_int("CAMERA_ID", 1, minimum=1),
            video_source_path=os.getenv("VIDEO_SOURCE_PATH", "../dataset/video-simulation/sample.mp4").strip(),
            loop_video=_env_bool("LOOP_VIDEO", True),
            frame_sample_interval=_env_int("FRAME_SAMPLE_INTERVAL", 3, minimum=1),
            target_fps=_env_float("TARGET_FPS", 5.0, minimum=0.2, maximum=60.0),
            yolo_model_path=os.getenv("YOLO_MODEL_PATH", "yolov8n.pt").strip(),
            yolo_confidence_threshold=_env_float("YOLO_CONFIDENCE_THRESHOLD", 0.45, 0.05, 0.99),
            yolo_iou_threshold=_env_float("YOLO_IOU_THRESHOLD", 0.45, 0.05, 0.99),
            yolo_device=os.getenv("YOLO_DEVICE", "cpu").strip(),
            person_class_id=0,  # Hard-pinned to COCO person class only
            tracker_iou_threshold=_env_float("TRACKER_IOU_THRESHOLD", 0.30, 0.05, 0.95),
            tracker_max_missed_frames=_env_int("TRACKER_MAX_MISSED_FRAMES", 10, minimum=1),
            confirm_occupied_frames=_env_int("CONFIRM_OCCUPIED_FRAMES", 3, minimum=1),
            confirm_available_frames=_env_int("CONFIRM_AVAILABLE_FRAMES", 5, minimum=1),
            occupancy_strategy=strategy,
            min_overlap_ratio=_env_float("MIN_OVERLAP_RATIO", 0.15, 0.01, 1.0),
            enable_preview_window=_env_bool("ENABLE_PREVIEW_WINDOW", False),
            save_debug_snapshot_path=os.getenv("SAVE_DEBUG_SNAPSHOT_PATH", "").strip(),
            laravel_api_base_url=os.getenv("LARAVEL_API_BASE_URL", "http://127.0.0.1:8000").rstrip("/"),
            laravel_internal_token=os.getenv("LARAVEL_INTERNAL_TOKEN", "").strip(),
            api_timeout_seconds=_env_float("API_TIMEOUT_SECONDS", 5.0, minimum=1.0, maximum=60.0),
            log_level=os.getenv("LOG_LEVEL", "INFO").strip().upper(),
        )
