# Cafien Python AI Service

Standalone Computer Vision service for **Cafien** that processes recorded CCTV simulation videos using OpenCV and a pretrained YOLO model (strictly COCO class `0` / `person` only, with no face recognition or visitor identification).

## Prerequisites

- **Python 3.10 to 3.13 (64-bit)** installed and added to `PATH` (verified on Python `3.13.3`).
- A local recorded simulation video placed in `../dataset/video-simulation/sample.mp4`.

## Local Setup (Windows PowerShell)

```powershell
cd python-ai
python -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
pip install -r requirements.txt
Copy-Item .env.example .env
```

Set `LARAVEL_INTERNAL_TOKEN` in `python-ai/.env` to match `AI_INTERNAL_API_TOKEN` in the root Laravel `.env`.

## Running Unit Tests

```powershell
cd python-ai
.\.venv\Scripts\pytest.exe -v
```

## Running Locally

Standalone person detection preview (developer/admin only):

```powershell
cd python-ai
.\.venv\Scripts\python.exe -m app.main --video ..\dataset\video-simulation\sample.mp4 --preview
```

With exported local ROI JSON file:

```powershell
.\.venv\Scripts\python.exe -m app.main --video ..\dataset\video-simulation\sample.mp4 --roi-config .\rois.json --preview
```

Synced live with Laravel Internal API (`/api/internal/*`):

```powershell
.\.venv\Scripts\python.exe -m app.main --sync-laravel --preview
```

Preview window controls:
- `p` : Pause / Resume playback
- `r` : Restart video from frame 0
- `q` : Quit cleanly

## Privacy & Security

- Detects anonymous human bounding boxes (`class_id = 0`) only.
- Performs no face detection, face recognition, or biometric tracking.
- Never exposes raw video streams or internal file paths to public website visitors.
