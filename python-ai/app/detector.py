"""Pretrained YOLO person-only detector for Cafien occupancy pipeline."""

from __future__ import annotations

import logging
from typing import Any, Callable

from app.schemas import BoundingBox, PersonDetection

logger = logging.getLogger(__name__)

COCO_PERSON_CLASS_ID = 0


class DetectorError(RuntimeError):
    """Raised when the YOLO model cannot be loaded or executed."""


class YoloPersonDetector:
    """
    Wrapper around a pretrained YOLO model strictly filtering for COCO class `0` (person).

    Privacy guarantee:
    - Detects anonymous human presence bounding boxes only.
    - Performs no face detection, face recognition, or visitor identification.
    """

    def __init__(
        self,
        model_path: str = "yolov8n.pt",
        *,
        confidence_threshold: float = 0.45,
        iou_threshold: float = 0.45,
        device: str = "cpu",
        model_loader: Callable[[str], Any] | None = None,
    ) -> None:
        if not (0.05 <= confidence_threshold <= 0.99):
            raise ValueError("confidence_threshold must be within [0.05, 0.99]")

        self.model_path = model_path
        self.confidence_threshold = confidence_threshold
        self.iou_threshold = iou_threshold
        self.device = device
        self._model_loader = model_loader
        self._model: Any = None

    def load(self) -> None:
        """Lazily load the pretrained YOLO weights into memory."""
        if self._model is not None:
            return

        if self._model_loader is not None:
            self._model = self._model_loader(self.model_path)
            return

        try:
            from ultralytics import YOLO  # type: ignore[import-not-found]
        except ImportError as exc:
            raise DetectorError(
                "Ultralytics YOLO is not installed. Run `pip install -r requirements.txt`."
            ) from exc

        try:
            logger.info("Loading pretrained YOLO model %s on device=%s", self.model_path, self.device)
            self._model = YOLO(self.model_path)
        except Exception as exc:
            raise DetectorError(f"Unable to load YOLO model '{self.model_path}': {exc}") from exc

    def detect_persons(self, frame: Any) -> list[PersonDetection]:
        """Run person-only inference on a single BGR frame."""
        if frame is None:
            return []

        if self._model is None:
            self.load()

        results = self._model.predict(
            source=frame,
            classes=[COCO_PERSON_CLASS_ID],
            conf=self.confidence_threshold,
            iou=self.iou_threshold,
            device=self.device,
            verbose=False,
        )

        detections: list[PersonDetection] = []
        if not results:
            return detections

        first = results[0]
        boxes = getattr(first, "boxes", None)
        if boxes is None:
            return detections

        for box in boxes:
            cls_val = int(self._scalar(box.cls))
            if cls_val != COCO_PERSON_CLASS_ID:
                continue

            conf_val = float(self._scalar(box.conf))
            if conf_val < self.confidence_threshold:
                continue

            coords = self._coords(box.xyxy)
            if len(coords) != 4:
                continue

            x1, y1, x2, y2 = (float(coords[0]), float(coords[1]), float(coords[2]), float(coords[3]))
            if x2 <= x1 or y2 <= y1:
                continue

            detections.append(
                PersonDetection(
                    bbox=BoundingBox(x1=x1, y1=y1, x2=x2, y2=y2),
                    confidence=min(1.0, max(0.0, conf_val)),
                    class_id=COCO_PERSON_CLASS_ID,
                )
            )

        return detections

    @staticmethod
    def _scalar(value: Any) -> float:
        if hasattr(value, "item"):
            return float(value.item())
        if isinstance(value, (list, tuple)) and value:
            return float(value[0])
        return float(value)

    @staticmethod
    def _coords(value: Any) -> list[float]:
        if hasattr(value, "tolist"):
            raw = value.tolist()
            if raw and isinstance(raw[0], (list, tuple)):
                return [float(v) for v in raw[0]]
            return [float(v) for v in raw]
        if isinstance(value, (list, tuple)) and value and isinstance(value[0], (list, tuple)):
            return [float(v) for v in value[0]]
        return [float(v) for v in value]
