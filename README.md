# Cafien

**Cafien** adalah platform web *specialty coffee shop* satu lokasi yang menggabungkan website publik, pemantauan okupansi meja secara live berbasis Computer Vision (YOLO + OpenCV), reservasi meja dengan proteksi *anti double-booking*, serta dashboard operasional berbasis role (`owner`, `admin`, `staff`, `customer`).

> **Catatan Privasi:** Layanan AI Cafien hanya mendeteksi keberadaan manusia secara anonim (`COCO class 0 / person`). Sistem tidak melakukan *face recognition*, tidak menyimpan identitas pengunjung, dan tidak menayangkan rekaman CCTV mentah ke halaman publik.

---

## Daftar Isi

1. [Fitur Utama](#fitur-utama)
2. [Arsitektur Sistem](#arsitektur-sistem)
3. [Teknologi & Prasyarat](#teknologi--prasyarat)
4. [Instalasi Step-by-Step](#instalasi-step-by-step)
5. [Cara Menjalankan Aplikasi](#cara-menjalankan-aplikasi)
6. [Panduan Penggunaan](#panduan-penggunaan)
7. [Akun Demo (Khusus Lokal)](#akun-demo-khusus-lokal)
8. [Role & Hak Akses](#role--hak-akses)
9. [Pengujian Otomatis](#pengujian-otomatis)
10. [Struktur Direktori](#struktur-direktori)
11. [Dokumentasi Teknis](#dokumentasi-teknis)

---

## Fitur Utama

### Website Publik & Customer
- **Denah Live Meja (`/` dan `/occupancy`):** Langsung menampilkan sketsa arsitektural meja per area (`Window Bar`, `Indoor Main`, `Lounge Corner`, `Patio`) sesuai kapasitas kursi. Meja berwarna **Merah** menandakan ada pengunjung, **Hijau** menandakan kosong/tersedia, **Amber** untuk *maintenance*, dan status **Offline/Stale** ditampilkan jujur bila kamera tidak aktif.
- **Katalog Menu (`/menu` & `/menu/{slug}`):** Filter kategori, pencarian, status tersedia/habis, serta detail produk.
- **Reservasi Meja (`/reservation`):** Cek ketersediaan meja berdasarkan jam operasional, kapasitas tamu, transaksi database dengan *row locking* (`lockForUpdate`) untuk mencegah *double booking*, dan auto-expire untuk reservasi *pending*.
- **Portal Customer (`/customer/dashboard`):** Melihat status dan riwayat reservasi serta membatalkan reservasi milik sendiri.
- **Informasi Coffee Shop (`/about`, `/contact`):** Cerita brand, galeri, jam operasional, kontak, dan peta dari pengaturan database.

### Dashboard Internal (Owner, Admin, Staff)
- **Manajemen Menu & Kategori (`/manage/categories`, `/manage/products`):** CRUD lengkap dengan validasi harga dan upload gambar aman.
- **Manajemen Meja (`/manage/tables`):** Pengelolaan meja yang memisahkan secara ketat **Status Operasional**, **Okupansi AI**, dan **Jadwal Reservasi**.
- **Manajemen Reservasi (`/manage/reservations`):** Konfirmasi, selesaikan, batalkan, atau tandai *no-show*.
- **Kamera & ROI Calibration Editor (`/manage/cameras`):** Pendaftaran sumber video simulasi/RTSP, unggah frame kalibrasi privat (hanya dapat diakses `owner`/`admin`), serta editor polygon ROI ternormalisasi (`0..1`) langsung di atas frame.
- **Live Occupancy Monitoring (`/manage/monitoring`):** Pantau kesehatan worker kamera, matriks status meja, confidence deteksi, dan riwayat perubahan status.
- **Laporan & Audit Trail (`/manage/reports`):** Ringkasan okupansi harian aktual, jam ramai aktual (hanya tampil setelah data historis mencukupi), metrik pembatalan/no-show reservasi, serta log aktivitas admin.
- **Manajemen User & Role (`/manage/users`) & Pengaturan (`/manage/settings`):** Pengelolaan akun tim, profil coffee shop, upload logo, jam operasional, galeri, serta ambang keramaian (`Sepi` / `Normal` / `Ramai`).

### Python AI Service (`python-ai/`)
- Membaca file video rekaman CCTV simulasi menggunakan OpenCV dengan *frame sampling*.
- Deteksi manusia menggunakan model YOLO pretrained (`yolov8n.pt`, dikunci pada class `0` / `person`).
- Pelacakan anonim (`SimpleIoUTracker`), pemetaan ROI (`point-in-polygon` + *bbox overlap* / `hybrid`), dan *temporal smoothing* dengan *hysteresis* agar status meja tidak berkedip.
- Sinkronisasi aman ke Laravel melalui Internal API ber-token (`/api/internal/*`).

---

## Arsitektur Sistem

```mermaid
flowchart TD
    A["Recorded CCTV Video (.mp4)"] --> B["Python + OpenCV (Frame Sampler)"]
    B --> C["YOLO Pretrained (Person Only, Class 0)"]
    C --> D["Anonymous IoU Tracker + ROI Polygon Mapper"]
    D --> E["Temporal Smoothing & Hysteresis Engine"]
    E -->|"HTTP JSON + Bearer Token"| F["Laravel Internal API (/api/internal/*)"]
    F --> G["OccupancyService + MySQL / MariaDB"]
    G -->|"Inertia + Controlled Polling"| H["Vue 3 Public Floor Plan & Admin Monitoring"]
```

---

## Teknologi & Prasyarat

| Komponen | Teknologi | Versi yang Disarankan |
| :--- | :--- | :--- |
| Backend | Laravel `9.x`, Inertia Laravel `0.6.x` | **PHP 8.3** (atau **PHP 8.2**) |
| Frontend | Vue 3, `@inertiajs/vue3`, TypeScript, Tailwind CSS, Vite | **Node.js 20+** & npm |
| Database | MySQL / MariaDB | MySQL `8.0+` / MariaDB `10.4+` |
| AI Service | Python, OpenCV, Ultralytics YOLO, PyTorch | **Python 3.10 sampai 3.13 (64-bit)** |

> **Penting soal versi PHP:** Gunakan **PHP 8.2 atau PHP 8.3** (dengan ekstensi aktif: `pdo_mysql`, `pdo_sqlite`, `gd`, `fileinfo`, `mbstring`, `openssl`, `curl`, `intl`, `zip`). Jangan gunakan PHP 8.4 karena `inertiajs/inertia-laravel v0.6.x` hanya mendukung hingga PHP 8.3 dan Laravel 9 akan memunculkan pesan *deprecation* pada PHP 8.4.

---

## Instalasi Step-by-Step

### 1. Clone Repository

```bash
git clone https://github.com/frizeltech-commits/Cafien.git
cd Cafien
```

### 2. Setup Backend Laravel & Frontend Vue

Pastikan layanan **MySQL / MariaDB** sudah aktif (misalnya melalui XAMPP / Laragon / MySQL Service), lalu buat database kosong bernama `cafien`:

```sql
CREATE DATABASE IF NOT EXISTS cafien CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Salin file environment dan pasang dependensi:

```powershell
Copy-Item .env.example .env
composer install
npm ci
php artisan key:generate
```

Buka file `.env` dan sesuaikan koneksi database serta isi token internal AI (buat string acak yang kuat, misalnya 32+ karakter):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cafien
DB_USERNAME=root
DB_PASSWORD=

AI_INTERNAL_API_TOKEN=ganti-dengan-token-rahasia-acak-anda
AI_OCCUPANCY_STALE_SECONDS=45
AI_SNAPSHOT_INTERVAL_SECONDS=300
```

Jalankan migrasi, seeder awal, symlink storage, dan build aset frontend:

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
```

### 3. Setup Python AI Service

```powershell
cd python-ai
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install --upgrade pip
.\.venv\Scripts\pip.exe install -r requirements.txt
Copy-Item .env.example .env
```

Buka `python-ai\.env` dan pastikan nilai `LARAVEL_INTERNAL_TOKEN` **sama persis** dengan `AI_INTERNAL_API_TOKEN` pada `.env` Laravel:

```env
CAMERA_ID=1
VIDEO_SOURCE_PATH=../dataset/video-simulation/sample.mp4
LARAVEL_API_BASE_URL=http://127.0.0.1:8000
LARAVEL_INTERNAL_TOKEN=ganti-dengan-token-rahasia-acak-anda
```

---

## Cara Menjalankan Aplikasi

Jalankan layanan berikut pada terminal terpisah:

### Terminal 1: Laravel Web Server
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```
Akses aplikasi di **`http://127.0.0.1:8000`**.

*(Tips Windows: jika di perangkat Anda terpasang PHP 8.4 dan PHP 8.3 bersamaan, pastikan PHP 8.3 berada di urutan atas `PATH` atau jalankan `php -v` terlebih dahulu).*

### Terminal 2: Vite Dev Server (Opsional, hanya saat mengedit frontend)
```powershell
npm run dev
```

### Terminal 3: Python AI Service (Simulasi CCTV Live)
Letakkan file video rekaman ruangan Anda di `dataset/video-simulation/sample.mp4`, lalu jalankan:

```powershell
cd python-ai
.\.venv\Scripts\python.exe -m app.main --sync-laravel --preview
```

> Saat pertama kali dijalankan, Ultralytics akan mengunduh bobot pretrained `yolov8n.pt` (~6 MB) secara otomatis.

**Kontrol keyboard pada jendela preview OpenCV:**
- `p` : Pause / Resume video
- `r` : Restart video dari frame awal
- `q` : Keluar dengan rapi (otomatis mengirim status `offline` ke Laravel)

---

## Panduan Penggunaan

### A. Untuk Pengunjung & Customer
1. Buka **`http://127.0.0.1:8000/`** untuk langsung melihat **Denah Live Meja** Cafien.
   - Jika kamera belum menyala, Anda dapat menekan tombol **Pratinjau Warna (Demo)** untuk melihat simulasi tampilan sketsa meja **Merah (Ada Orang)** dan **Hijau (Kosong)**.
   - Klik salah satu sketsa meja untuk melihat detail kapasitas, area, dan status jadwal reservasi.
2. Buka **Menu** (`/menu`) untuk melihat daftar sajian, filter kategori, dan ketersediaan.
3. Daftar akun di `/register` atau login di `/login`, lalu buka **Reservasi** (`/reservation`) untuk memilih tanggal, jam, durasi, jumlah tamu, dan meja yang tersedia.
4. Pantau status reservasi di `/customer/dashboard`.

### B. Untuk Owner & Admin (Setup Kamera & ROI Pertama Kali)
1. Siapkan 1 gambar frame (`.jpg`) dari video `dataset/video-simulation/sample.mp4`:
   ```powershell
   cd python-ai
   .\.venv\Scripts\python.exe -c "import cv2; cap=cv2.VideoCapture('../dataset/video-simulation/sample.mp4'); ok,f=cap.read(); assert ok; cv2.imwrite('../dataset/video-simulation/calibration_frame.jpg', f); cap.release()"
   ```
2. Login sebagai **Owner** atau **Admin** di `/login`.
3. Buka menu **Cameras & ROI** (`/manage/cameras`), klik **Add Camera**:
   - Isi nama kamera, pilih `Recorded Video File`, masukkan path `../dataset/video-simulation/sample.mp4`, dan unggah `calibration_frame.jpg`.
4. Klik **Draw New ROI**, klik sudut-sudut area meja pada gambar preview, pilih meja yang dipetakan (`T-01`, `T-02`, dst.), lalu klik **Save ROI**.
5. Jalankan Python AI Service (`--sync-laravel --preview`). Status meja di `/` dan `/manage/monitoring` akan otomatis terbarui secara live.

---

## Akun Demo (Khusus Lokal)

Seeder otomatis membuat akun sampel berikut **hanya saat `APP_ENV=local` atau `development`** (dilewati otomatis pada `production`):

| Role | Email | Password |
| :--- | :--- | :--- |
| Owner | `owner@cafien.test` | `CafienOwner!2026` |
| Admin | `admin@cafien.test` | `CafienAdmin!2026` |
| Staff | `staff@cafien.test` | `CafienStaff!2026` |
| Customer | `customer@cafien.test` | `CafienGuest!2026` |

---

## Role & Hak Akses

| Modul | Owner | Admin | Staff | Customer | Publik |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Denah Live Meja (`/` & `/occupancy`) | Ya | Ya | Ya | Ya | Ya |
| Menu, About, Contact | Ya | Ya | Ya | Ya | Ya |
| Reservasi Meja | Ya | Ya | Ya | Ya | Wajib login |
| Monitoring Live (`/manage/monitoring`) | Ya | Ya | Ya | Tidak | Tidak |
| Kelola Reservasi (`/manage/reservations`) | Ya | Ya | Ya | Milik sendiri | Tidak |
| Lihat / CRUD Meja (`/manage/tables`) | CRUD | CRUD | Baca saja | Tidak | Tidak |
| CRUD Menu & Kategori | Ya | Ya | Tidak | Tidak | Tidak |
| Kamera & ROI Editor (`/manage/cameras`) | Ya | Ya | Tidak | Tidak | Tidak |
| Laporan & Audit Trail (`/manage/reports`) | Penuh | Penuh | Terbatas | Tidak | Tidak |
| Kelola User & Role (`/manage/users`) | Penuh | Staff/Customer | Tidak | Tidak | Tidak |
| Pengaturan, Logo & Jam Operasional | Ya | Ya | Tidak | Tidak | Tidak |

---

## Pengujian Otomatis

```powershell
# 1. Laravel Feature & Unit Tests (PHPUnit)
php artisan test

# 2. Cek TypeScript & Production Build Frontend
npm run typecheck
npm run build

# 3. Python AI Unit Tests (Pytest)
cd python-ai
.\.venv\Scripts\pytest.exe -v
```

---

## Struktur Direktori

```text
Cafien/
├── app/                     # Backend Laravel (Controllers, Models, Services, Middleware)
├── config/                  # Konfigurasi Laravel & internal AI service
├── database/                # Migrations, Seeders, Factories
├── dataset/video-simulation/# Tempat video simulasi lokal (.mp4 diabaikan oleh .gitignore)
├── documentation/           # Dokumen PRD, System Design, ERD, AI Pipeline
├── python-ai/               # Service Python Computer Vision (OpenCV + YOLO + Pytest)
├── resources/js/            # Frontend Vue 3 + Inertia + TypeScript + Tailwind CSS
├── routes/                  # web.php, auth.php, api.php
├── tests/                   # PHPUnit Feature & Unit tests
└── .env.example             # Template environment (tanpa kredensial asli)
```

### Catatan Sebelum Upload ke GitHub
File sensitif dan file biner besar sudah otomatis dikecualikan di [.gitignore](.gitignore):
- `.env` dan `python-ai/.env`
- `/vendor`, `/node_modules`, `/python-ai/.venv`
- Bobot model (`*.pt`, `*.onnx`) dan file video simulasi (`dataset/video-simulation/*.mp4`, `*.avi`, `*.mov`, `*.mkv`)
- Frame kalibrasi privat di `storage/app/camera-previews/`

---

## Dokumentasi Teknis

- [Product Requirements Document (PRD)](documentation/PRD.md)
- [System Design](documentation/SYSTEM_DESIGN.md)
- [Entity Relationship Diagram (ERD)](documentation/ERD.md)
- [AI Computer Vision Pipeline](documentation/AI_PIPELINE.md)
- [Panduan Python AI Service](python-ai/README.md)
