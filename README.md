# PPDB SD Islam Modern — Siap Pakai (`index.php` & GitHub Ready)

Aplikasi web **PPDB (Penerimaan Peserta Didik Baru)** untuk Sekolah Dasar (SD) berkonsep **Islamic Modern School**.  
Dirancang **langsung jalan** cukup dengan file `index.php` di hosting PHP/XAMPP/Laragon/cPanel, sekaligus dilengkapi skema **Supabase PostgreSQL** dan **Google Apps Script (Google Drive + Google Sheets gratis)**.

## Fitur Utama

- **Public Website Lengkap**: Beranda, Profil Sekolah, Informasi PPDB (status dinamis: `Akan Dibuka` / `Dibuka` / `Ditutup`), Persyaratan, Alur Pendaftaran 8 tahap, dan Pengumuman.
- **Pendaftaran Tanpa Akun (Multi-Step Form 4 Tahap)**:
  1. Data Calon Siswa (NIK 16 digit, NISN opsional, alamat lengkap).
  2. Data Orang Tua/Wali (validasi nomor HP Indonesia `08...` / `+628...`).
  3. Data Pendidikan Asal (TK/RA/PAUD, tidak mewajibkan ijazah SD).
  4. Upload Dokumen (`JPG`, `JPEG`, `PDF` maks. 5 MB/file).
- **Nomor Registrasi & Kode Akses Otomatis**: Orang tua dapat memantau status verifikasi dan hasil seleksi secara aman tanpa membuat akun.
- **Dashboard Administrator Lengkap**:
  - Login admin terproteksi password ter-hash (`password_hash` + CSRF token).
  - Statistik & grafik interaktif (Chart.js).
  - Pemeriksaan data, pratinjau dokumen, ubah status seleksi, catatan admin, dan ekspor CSV.
  - Kelola Pengumuman publik.
  - **Dynamic CMS & Tema**: Ubah nama sekolah, logo, warna utama/sekunder/aksen, status PPDB, kuota, biaya, jadwal gelombang, sambutan kepala sekolah, visi, misi, dan FAQ langsung dari dashboard tanpa mengedit kode.
- **Integrasi Google Gratis (`Code.gs`)**: Forward dokumen ke **Google Drive** & backup otomatis data ke **Google Sheets**.
- **Skema Database Supabase (`database/supabase-schema.sql`)**: Siap pakai bila ingin berpindah ke PostgreSQL + Supabase Auth + RLS.

## Cara Menjalankan Lokal / Hosting PHP (Langsung Jalan)

1. Pastikan PHP **>= 8.0** terpasang (ekstensi `pdo_sqlite` direkomendasikan; otomatis fallback ke file JSON jika `pdo_sqlite` nonaktif).
2. Jalankan perintah berikut di folder proyek:
   ```bash
   php -S localhost:8000
   ```
3. Buka browser ke `http://localhost:8000/index.php`.
4. **Login Admin Default**:
   - Username: `admin`
   - Password: `AdminPPDB2026!`
   - *Segera ubah password di menu **Pengaturan -> Keamanan Admin** setelah login pertama.*

## Cara Upload ke GitHub

```bash
git init
git add .
git commit -m "Initial commit: Aplikasi PPDB Islamic Modern School"
git branch -M main
git remote add origin https://github.com/USERNAME/ppdb-sd-islam-modern.git
git push -u origin main
```

> **Catatan Hosting GitHub**: GitHub berfungsi untuk menyimpan kode dan kolaborasi. GitHub Pages hanya menjalankan file statis (`HTML/CSS/JS`) dan **tidak menjalankan PHP**. Untuk menjalankan `index.php` secara online, deploy repositori GitHub ini ke hosting PHP (cPanel/shared hosting, Railway, Render, Fly.io, atau VPS).

## Struktur Repositori

```text
ppdb-islamic-modern-school/
├── index.php                           # Aplikasi full-stack (UI + API + SQLite/JSON auto-setup)
├── backend/
│   └── google-apps-script/
│       └── Code.gs                     # Server-side gratis: Upload Google Drive + Google Sheets
├── database/
│   └── supabase-schema.sql             # Skema Supabase PostgreSQL + Row Level Security (RLS)
├── data/                               # Database SQLite/JSON lokal (diabaikan git)
├── uploads/                            # Berkas upload lokal + proteksi .htaccess
├── .gitignore
└── README.md
```

## Menghubungkan Google Drive (Gratis)

1. Buka [Google Apps Script](https://script.google.com) lalu buat proyek baru.
2. Salin isi file `backend/google-apps-script/Code.gs`.
3. Ganti `DRIVE_FOLDER_ID` (dan `SPREADSHEET_ID` bila perlu backup Sheets).
4. Klik **Deploy -> New deployment -> Web app** (`Execute as: Me`, `Who has access: Anyone`).
5. Tempel URL Web App ke **Dashboard Admin -> Pengaturan Sekolah -> Integrasi Google Drive**.
