from __future__ import annotations

from dataclasses import dataclass

from app.detector import YoloPersonDetector
from app.schemas import BoundingBox, PersonDetection
from app.tracker import SimpleIoUTracker, compute_iou


@dataclass
class _FakeBox:
    cls: list[int]
    conf: list[float]
    xyxy: list[list[float]]


@dataclass
class _FakeResult:
    boxes: list[_FakeBox]


class _FakeYoloModel:
    def __init__(self, boxes: list[_FakeBox]) -> None:
        self._boxes = boxes
        self.last_classes: list[int] | None = None

    def predict(self, *, source, classes, conf, iou, device, verbose):  # type: ignore[no-untyped-def]
        self.last_classes = classes
        return [_FakeResult(boxes=self._boxes)]


def test_detector_filters_strictly_to_person_class_and_confidence() -> None:
    fake_model = _FakeYoloModel(
        boxes=[
            _FakeBox(cls=[0], conf=[0.85], xyxy=[[10, 20, 110, 220]]),  # person >= 0.5
            _FakeBox(cls=[0], conf=[0.30], xyxy=[[15, 25, 80, 150]]),   # person below threshold
            _FakeBox(cls=[56], conf=[0.95], xyxy=[[0, 0, 50, 50]]),     # chair (must ignore)
        ]
    )

    detector = YoloPersonDetector(
        model_path="yolov8n.pt",
        confidence_threshold=0.50,
        model_loader=lambda _: fake_model,
    )

    detections = detector.detect_persons(frame=object())
    assert fake_model.last_classes == [0]
    assert len(detections) == 1
    assert detections[0].class_id == 0
    assert detections[0].confidence == 0.85
    assert detections[0].bbox == BoundingBox(10, 20, 110, 220)


def test_iou_and_anonymous_tracker_keep_consistent_track_ids() -> None:
    b1 = BoundingBox(0, 0, 100, 100)
    b2 = BoundingBox(10, 10, 110, 110)
    assert compute_iou(b1, b2) > 0.6

    tracker = SimpleIoUTracker(iou_threshold=0.3, max_missed_frames=2)

    frame1 = tracker.update([PersonDetection(bbox=b1, confidence=0.9)])
    assert len(frame1) == 1
    first_id = frame1[0].track_id

    # Slight movement keeps same ephemeral ID
    frame2 = tracker.update([PersonDetection(bbox=b2, confidence=0.88)])
    assert len(frame2) == 1
    assert frame2[0].track_id == first_id

    # Occlusion for 1 frame keeps track alive, re-appearing keeps same ID
    assert tracker.update([]) == []
    frame4 = tracker.update([PersonDetection(bbox=b2, confidence=0.91)])
    assert len(frame4) == 1
    assert frame4[0].track_id == first_id

    # Disappearing past max_missed_frames expires track and assigns a new ID
    tracker.update([])
    tracker.update([])
    tracker.update([])
    frame8 = tracker.update([PersonDetection(bbox=b2, confidence=0.92)])
    assert frame8[0].track_id != first_id
