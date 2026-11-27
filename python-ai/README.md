# Cafien Python AI Service

Standalone Computer Vision service for **Cafien** that processes recorded CCTV simulation videos using OpenCV and a pretrained YOLO model (strictly COCO class `0` / `person` only — no face recognition or visitor identification).

## Prerequisites

- **Python 3.10 or 3.11 (64-bit)** installed and added to `PATH`.
- A local recorded simulation video placed in `../dataset/video-simulation/sample.mp4`.

## Local Setup (Windows PowerShell)

```powershell
cd d:\Cafein\python-ai
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install --upgrade pip
pip install -r requirements.txt
Copy-Item .env.example .env
```

## Running Unit Tests

```powershell
cd d:\Cafein\python-ai
pytest -v
```

## Running Person Detection Preview (Developer / Admin Only)

```powershell
cd d:\Cafein\python-ai
python -m app.main --video ..\dataset\video-simulation\sample.mp4 --preview
```

Preview window controls:
- `p` — Pause / Resume playback
- `r` — Restart video from frame 0
- `q` — Quit cleanly

## Privacy & Security

- Detects anonymous human bounding boxes (`class_id = 0`) only.
- Performs no face detection, face recognition, or biometric tracking.
- Never exposes raw video streams or internal file paths to public website visitors.
