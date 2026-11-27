from __future__ import annotations

import pytest

from app.config import AIServiceConfig


def test_config_loads_safe_defaults(monkeypatch: pytest.MonkeyPatch) -> None:
    for key in [
        "CAMERA_ID",
        "FRAME_SAMPLE_INTERVAL",
        "YOLO_CONFIDENCE_THRESHOLD",
        "OCCUPANCY_STRATEGY",
    ]:
        monkeypatch.delenv(key, raising=False)

    cfg = AIServiceConfig.from_env(env_file=None)
    assert cfg.camera_id == 1
    assert cfg.person_class_id == 0
    assert cfg.yolo_model_path == "yolov8n.pt"
    assert 0.05 <= cfg.yolo_confidence_threshold <= 0.99
    assert cfg.occupancy_strategy == "hybrid"


def test_config_rejects_invalid_strategy(monkeypatch: pytest.MonkeyPatch) -> None:
    monkeypatch.setenv("OCCUPANCY_STRATEGY", "invalid_mode")
    with pytest.raises(ValueError, match="Unsupported OCCUPANCY_STRATEGY"):
        AIServiceConfig.from_env(env_file=None)
