# Dokumentasi Teknis & Panduan Penggunaan Aplikasi SPK Kredit B2B (AHP & SAW)

Dokumen ini menjelaskan arsitektur kode, hak akses role (`admin` & `manager`), perintah operasional, alur demonstrasi aplikasi (sidang/presentasi), dan cara menjalankan pengujian otomatis (*automated testing*).

---

## 1. Prasyarat Lingkungan
- **PHP**: `8.3+` (wajib `^8.3` sesuai `composer.json`)
- **Composer**: `2.x` (sudah termasuk paket `barryvdh/laravel-dompdf` untuk ekspor laporan PDF)
- **Node.js & npm**: `Node v22+` & `npm`
- **Database**: `SQLite` (`database/database.sqlite`)

---

## 2. Panduan Menjalankan Aplikasi Secara Lokal

1. **Install Dependency PHP (mengikuti `composer.lock`)**:
   ```bash
   composer install
   ```
   *(Catatan: Pada laptop/mesin baru, salin `.env.example` menjadi `.env` lalu jalankan `php artisan key:generate`.)*
2. **Migrasi & Seeding Baseline Kriteria, Bobot AHP, serta Akun Awal**:
   ```bash
   php artisan migrate --seed
   ```
   *(Atur `SEED_ADMIN_*` untuk akun role `admin` dan `SEED_MANAGER_*` untuk akun role `manager` di `.env` sebelum seeding, atau daftar langsung melalui `/register` yang otomatis ber-role `manager`.)*
3. **Impor Dataset Pelanggan CSV & Hitung Peringkat SAW**:
   ```bash
   php artisan spk:import-csv
   ```
   *(Secara default membaca `Asets/Customer (3).csv` berisi 2.153 baris pelanggan. Anda dapat menyertakan argumen path khusus, misalnya dataset 50 pelanggan variatif: `php artisan spk:import-csv "Asets/Customer_50_Variatif.csv" --replace`.)*
4. **Kompilasi Asset Frontend (Vite + Tailwind CSS v4 + Alpine.js)**:
   ```bash
   npm install && npm run build
   ```
5. **Jalankan Server Pengembangan**:
   ```bash
   php artisan serve
   ```
   Buka browser dan akses: **`http://127.0.0.1:8000`** (`/` menampilkan Landing Page, `/login` untuk masuk ke aplikasi, dan `/dashboard` untuk ruang kerja SPK).

---

## 3. Struktur Direktori & Arsitektur Kode Utama

| Komponen | Lokasi File | Tanggung Jawab |
| :--- | :--- | :--- |
| **Rule Engine (`C1`–`C5`)** | `app/Services/Spk/CriteriaScoringRuleEngine.php` | Sanitasi nilai kosong CSV (`null`, nol berulang, bare domain URL) dan pemetaan skor $1..5$ beserta `evaluation_trace`. |
| **Engine AHP** | `app/Services/Spk/AhpCalculatorService.php` | Normalisasi matriks berpasangan, vektor bobot $w_i$, $\lambda_{\max}, CI, RI, CR$, serta deteksi sel penyumbang inkonsistensi. |
| **Engine SAW** | `app/Services/Spk/SawCalculatorService.php` | Normalisasi *Benefit* & *Cost*, skor preferensi $V_i$, peringkat deterministik, dan klasifikasi ToP (`NET_30`, `NET_14`, `CBD`). |
| **CSV Importer** | `app/Services/Spk/CsvCustomerImporterService.php` | Pembacaan CSV (BOM-safe, auto-delimiter) & *chunked upsert* ke tabel `customers`. |
| **Assessment Orchestrator** | `app/Services/Spk/SpkAssessmentOrchestratorService.php` | Orkestrasi evaluasi massal populasi pelanggan serta penyimpanan sesi AHP baru. |
| **History Service & Models** | `app/Services/Spk/SpkHistoryService.php`, `app/Models/SpkCalculationHistory.php`, `SpkCalculationHistoryItem.php` | Penyimpanan & pemanggilan snapshot independen perhitungan AHP–SAW khusus Dashboard SAW. |
| **Artisan Command** | `app/Console/Commands/ImportSpkCustomersCommand.php` | CLI `php artisan spk:import-csv`. |
| **Controller Auth & RBAC** | `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `RegisteredUserController.php`, `app/Http/Middleware/EnsureUserHasRole.php` | Endpoint autentikasi (`/login`, `/register`, `/logout`) dan proteksi middleware `auth` & `role:admin`. |
| **Controller Dashboard** | `app/Http/Controllers/Spk/SpkDashboardController.php` | Endpoint Level 0–3 (`/dashboard`), Simpan/Hapus/Dossier History (`/dashboard/histories*`), Dossier JSON (`/customers/{customer}/dossier`), Impor (`/import-csv`), Ekspor CSV (`/export-csv`), dan Ekspor PDF (`/export-pdf`). |
| **Controller AHP Inspector** | `app/Http/Controllers/Spk/AhpInspectorController.php` | Endpoint halaman inspeksi AHP (`/ahp-inspector`), pratinjau real-time (`/ahp-inspector/preview`), simpan (`/apply`), dan reset (`/reset`). |
| **Controller Master & What-If** | `app/Http/Controllers/Spk/SpkMasterController.php`, `WhatIfAnalysisController.php` | Pengelolaan kriteria fleksibel, threshold ToP, CRUD pelanggan (`/master`), serta simulasi *What-If Analysis* (`/what-if-analysis`). |
| **Views Publik & Auth** | `resources/views/landing.blade.php`, `layouts/guest.blade.php`, `auth/login.blade.php`, `register.blade.php`, `partials/showcase-panel.blade.php` | Landing Page serta halaman Login & Register *split-screen* responsif dengan 3 ilustrasi vektor *auto-rotating* dan aksen hijau pastel (`#eef7ef`). |
| **Views Workspace & PDF** | `resources/views/layouts/app.blade.php`, `spk/dashboard.blade.php`, `ahp-inspector.blade.php`, `master.blade.php`, `what-if.blade.php`, `report-pdf.blade.php` | Antarmuka sidebar *Botanical Sage*, badge role, tombol `Logout` merah pastel, serta template laporan PDF `barryvdh/laravel-dompdf`. |
| **Design Contract** | `DESIGN.md` | Spesifikasi token warna, tipografi (`Plus Jakarta Sans` + `JetBrains Mono` `.font-mono-tabular`), dan aturan *Anti-AI-Slop*. |

---

## 4. Alur Demonstrasi Web Dashboard & Hak Akses Role

### 0. Autentikasi & Role-Based Access Control (`admin` vs `manager`)
- Akses `/register` untuk membuat akun baru (otomatis ber-role **`manager`**), atau masuk melalui `/login` dengan akun yang sudah terdaftar.
- Panel vektor pada `/login` dan `/register` menampilkan 3 ilustrasi tema SPK Kredit B2B yang berganti otomatis setiap 4 detik.
- Ringkasan hak akses kedua role:

| Fitur / Halaman | Role `admin` | Role `manager` |
| :--- | :--- | :--- |
| **01 Portfolio & Drilldown (`/dashboard`)** | Akses penuh | Lihat data aktif, filter, compare, dossier, & ekspor *(tanpa Impor CSV)* |
| **History Perhitungan Dashboard SAW** | Simpan, pilih/lihat, & hapus history | Hanya pilih & lihat history *(tombol Simpan/Hapus disembunyikan, endpoint `403`)* |
| **Ekspor Hasil (CSV & Laporan PDF)** | Diizinkan | Diizinkan |
| **02 AHP Inspector (`/ahp-inspector`)** | Edit matriks Saaty, simulasi, apply, reset, kelola kriteria | **Mode Read-Only** *(hanya melihat matriks, bobot, & CR; edit diblokir `403`)* |
| **03 Master & Konfigurasi (`/master`)** | Akses penuh | Diblokir (`403 Forbidden`) & disembunyikan dari menu |
| **04 What-If Analysis (`/what-if-analysis`)** | Akses penuh | Diizinkan |

### A. Demonstrasi Drilldown Level 0 $\to$ Level 3 (`/dashboard`)
1. **Level 0 (Executive Portfolio Overview)**:
   - Tunjukkan ringkasan populasi, distribusi `NET_30`, `NET_14`, `CBD`, serta kotak **Audit Gap Kebijakan** (*Kandidat Upgrade* & *Eksposur Risiko*).
   - Klik salah satu sel pada **Drilldown Kohort A** (`C1 × ToP`) atau **Drilldown Kohort B** (`C4 × C5`) untuk memperlihatkan filter otomatis pada tabel Level 1 beserta *breadcrumb* aktifnya.
2. **Level 1 (Master Ranking Matrix)**:
   - Ubah pengalih mode sel di kanan atas tabel: **Skor $x_{ij}$** $\to$ **Norm $r_{ij}$** $\to$ **Terbobot $w_j \cdot r_{ij}$**.
   - Centang kotak `Cmp` pada 2–3 pelanggan lalu klik tombol **Bandingkan** untuk membandingkan profil matematis pelanggan secara berdampingan.
   - Tekan tombol `/` untuk memfokuskan kotak pencarian secara instan.
3. **Level 2 (Slide-Over Customer Credit Underwriting Dossier)**:
   - Klik baris pelanggan untuk membuka *Slide-Over Dossier* di sisi kanan layar (*Stacked Contribution Bar*, narasi *Faktor Penguat* dan *Faktor Risiko*, serta navigasi `←` / `→` dan `ESC`).
4. **Level 3 (Atomic CSV & Formula Trace)**:
   - Klik salah satu kriteria di dalam *Dossier* untuk menampilkan bukti kolom CSV asli sekaligus substitusi angka rumus SAW ($r_{ij}$ dan $w_j \cdot r_{ij}$).

### B. Demonstrasi AHP Calculation Inspector (`/ahp-inspector`)
1. Buka menu **02 AHP Inspector** di sidebar kiri.
2. Bagi **Admin**: ubah nilai perbandingan pada segitiga atas untuk melihat pembaruan otomatis matriks resiprokal $1/a_{ij}$, matriks normalisasi, vektor bobot $w_i$, $\lambda_{\max}$, $CI$, dan $CR$; uji tombol **Simulasi Matriks Tidak Konsisten (Uji CR > 0.10)**; lalu gunakan **Reset Baseline Default** untuk mengembalikan bobot awal.
3. Bagi **Manager**: tampil banner **Mode Lihat Saja (Manager)** dengan seluruh matriks dan nilai konsistensi bersifat statis (*read-only*).

### C. Ekspor (CSV & PDF), Impor CSV, dan History Perhitungan SAW
- **Dropdown Ekspor Hasil**: Klik **Ekspor Hasil** pada bar atas dashboard untuk memilih:
  1. **Ekspor Hasil CSV (.csv)** — mengunduh data peringkat & matriks SAW sesuai filter (atau history) aktif.
  2. **Ekspor Laporan PDF (.pdf)** — mengunduh laporan PDF terstruktur berisi ringkasan eksekutif, tahapan AHP lengkap (definisi kriteria, matriks perbandingan, matriks normalisasi, uji konsistensi), tahapan SAW (rumus, nilai ekstremum, contoh perhitungan Rank #1), serta tabel hasil perankingan dengan waktu cetak **WIB**.
- **Simpan & Pilih History Perhitungan (Khusus Dashboard SAW)**:
  - **Admin** dapat menekan tombol **Simpan History** untuk menyimpan snapshot independen AHP & SAW saat ini ke database.
  - **Admin & Manager** dapat memilih snapshot melalui inputan dropdown **History** di bagian atas Dashboard SAW; seluruh metrik Level 0–3, Dossier, dan ekspor CSV/PDF akan langsung terganti mengikuti history yang dipilih **tanpa memengaruhi** sesi aktif di *AHP Inspector*, *Master*, maupun *What-If Analysis*.
- **Impor / Sinkronkan CSV (Khusus Admin)**: Klik **Impor / Sinkronkan CSV** untuk mengunggah file CSV baru (mode *Replace* atau *Upsert*).

### D. Master & Konfigurasi (`/master` — Khusus Admin)
- Kelola **Kriteria Fleksibel** (tambah/ubah/aktifkan kriteria 2–10 buah), atur **Threshold ToP** (`NET_30` & `NET_14`), dan kelola **Master Pelanggan** secara langsung.

### E. Simulasi What-If Analysis (`/what-if-analysis` — Admin & Manager)
- Uji simulasi perubahan bobot kriteria, skor pelanggan individual, maupun ambang batas ToP secara interaktif tanpa mengubah data aktif di database.

---

## 5. Pengujian Otomatis (*Automated Testing*)
Jalankan seluruh **57** *unit test* dan *feature test* (**487 assertions**) menggunakan perintah:
```bash
php artisan test
```
Cakupan pengujian meliputi:
- `tests/Feature/Auth/AuthenticationTest.php` — uji proteksi middleware `auth`, render halaman Login & Register, registrasi akun baru, validasi login, seeder berbasis `.env`, dan logout.
- `tests/Feature/RoleAccessControlTest.php` — uji hak akses penuh `admin`, pembatasan akses `manager` (`403 Forbidden` pada Master, Impor CSV, Simpan/Hapus History, edit/reset AHP), mode *read-only* AHP Inspector, serta akses What-If Analysis.
- `tests/Feature/SpkHistoryFeatureTest.php` — uji penyimpanan snapshot history AHP–SAW ke database, isolasi pemilihan history khusus Dashboard SAW, filter/dossier/ekspor history, dan penghapusan history.
- `tests/Unit/Spk/CriteriaScoringRuleEngineTest.php` — validasi aturan konversi `C1`–`C5` dan sanitasi data kotor CSV.
- `tests/Unit/Spk/AhpCalculatorServiceTest.php` — verifikasi eigenvector, $\lambda_{\max}, CI, CR$, deteksi ketidakkonsistenan, dan validasi matriks resiprokal.
- `tests/Unit/Spk/SawCalculatorServiceTest.php` — verifikasi normalisasi *Benefit* & *Cost*, skor preferensi $V_i$, perankingan, serta ambang batas ToP.
- `tests/Feature/SpkManualCalculationVerificationTest.php` — uji kecocokan perhitungan manual vs sistem pada 6 arketipe pelanggan nyata serta endpoint ekspor CSV & PDF.
- `tests/Feature/SpkDashboardAndAhpWebTest.php` — uji endpoint Web Dashboard, filter drilldown, JSON Dossier, pratinjau/simpan AHP, dan unggah CSV.
- `tests/Feature/SpkMasterAndFlexibleCriteriaTest.php` — uji CRUD kriteria fleksibel, pengaturan threshold ToP, dan sinkronisasi matriks AHP dinamis.
- `tests/Feature/WhatIfAnalysisTest.php` — uji halaman dan endpoint simulasi *What-If Analysis*.
- `tests/Feature/SpkDatabaseSeederTest.php` — uji integrasi seeder kriteria, sesi AHP, dan relasi model Eloquent.

---

## 6. Panduan Deploy Gratis di Render (Docker + SQLite)
Repositori ini sudah dilengkapi `Dockerfile`, `docker/entrypoint.sh`, `.dockerignore`, dan `render.yaml` sehingga dapat langsung di-deploy gratis ke **Render** tanpa kartu kredit menggunakan database **SQLite**.

1. **Push seluruh perubahan ke GitHub** (`Dockerfile`, `docker/entrypoint.sh`, `.dockerignore`, `render.yaml`, dll.).
2. **Buat Web Service di Render** ([dashboard.render.com](https://dashboard.render.com)):
   - Pilih **New +** $\to$ **Web Service** (atau **Blueprint** jika ingin membaca `render.yaml` otomatis).
   - Hubungkan repositori GitHub `spk-kelayakan-kredit-ahp-saw`.
   - Pada kolom **Name**, isi nama link website yang diinginkan (contoh: `spk-kredit-ahp-saw` $\to$ URL menjadi `https://spk-kredit-ahp-saw.onrender.com`).
   - Pastikan **Language / Runtime** = **Docker** dan **Instance Type** = **Free**.
3. **Isi Environment Variables** (bila membuat Web Service manual, atau lengkapi variabel `sync: false` dari Blueprint):
   - `APP_ENV` = `production`
   - `APP_DEBUG` = `false`
   - `APP_KEY` = *(klik **Generate** di Render, atau salin dari `php artisan key:generate --show`)*
   - `APP_URL` = `https://<nama-service-anda>.onrender.com`
   - `DB_CONNECTION` = `sqlite`
   - `SESSION_DRIVER` = `database`
   - `CACHE_STORE` = `database`
   - `LOG_CHANNEL` = `stderr`
   - `SPK_DEFAULT_CSV` = `Asets/Customer_50_Variatif.csv` *(atau `Asets/Customer (3).csv` untuk 2.153 baris penuh)*
   - `SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD` *(akun Admin)*
   - `SEED_MANAGER_NAME`, `SEED_MANAGER_EMAIL`, `SEED_MANAGER_PASSWORD` *(akun Manager)*
4. **Deploy**:
   - Saat container menyala, `docker/entrypoint.sh` otomatis membuat `database/database.sqlite`, menjalankan `php artisan migrate --force`, `php artisan db:seed --force`, dan mengimpor CSV awal bila tabel `customers` masih kosong.
   - *(Catatan Free Tier Render: karena disk bersifat ephemeral, data baru yang dibuat setelah deploy akan kembali ke kondisi awal seeder + CSV setiap kali server sleep/redeploy.)*
