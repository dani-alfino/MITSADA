# Portal Peserta Didik Online — MI Tsamrotul Huda

Paket siap unggah ke **GitHub Pages** (tanpa perlu server/hosting berbayar).

## Isi Paket
- `index.html` — Aplikasi web utama (Beranda, Profil, Pendaftaran/PPDB, Pengumuman Video/PDF Drive, Prestasi Siswa, Data Guru, Panel Admin & Super Admin).
- `Code.gs` — Skrip backend Google Apps Script untuk menyimpan semua data di Google Sheets beserta Snapshot Pemulihan.
- `.nojekyll` — Penanda agar GitHub Pages menyajikan file statis secara langsung.

## Cara Upload ke GitHub & Aktifkan GitHub Pages
1. Login ke [github.com](https://github.com) lalu klik **New repository**.
2. Beri nama repositori (misalnya `portal-peserta-didik`), pilih **Public**, lalu klik **Create repository**.
3. Klik **uploading an existing file**, lalu seret dan lepas semua isi paket ini (`index.html`, `Code.gs`, `.nojekyll`, dan `README.md`).
4. Klik **Commit changes**.
5. Buka tab **Settings → Pages**.
6. Pada bagian **Build and deployment → Source**, pilih **Deploy from a branch**, pilih branch **main** dan folder **/ (root)**, lalu klik **Save**.
7. Tunggu 1–2 menit. Situs web Anda siap diakses melalui alamat:
   `https://<username-github>.github.io/<nama-repositori>/`

## Akun Default Panel Admin
- **Super Admin:** `superadmin` / `SuperAdmin2026!`
- **Admin Biasa:** `admin` / `AdminPPDB2026!`

*(Segera ubah password dan buat akun operator melalui menu **Super Admin → Akun Admin** setelah web aktif.)*

## Cara Menghubungkan Google Sheets (Apps Script)
1. Buat Google Spreadsheet baru di Google Drive → buka **Ekstensi → Apps Script**.
2. Hapus isi lama lalu tempel seluruh isi file `Code.gs`.
3. Klik **Terapkan → Deployment baru → Jenis: Aplikasi web**.
4. Atur **Jalankan sebagai: Saya (Me)** dan **Yang memiliki akses: Siapa saja (Anyone)** → klik **Terapkan** → salin URL berakhiran `/exec`.
5. Buka web Anda → login sebagai **Super Admin** → masuk ke **Super Admin → Sinkron Google Sheets** → tempel URL pada kolom **3. Tautan Apps Script Terpadu (Semua Data)** (atau kolom PPDB/Prestasi terpisah bila Anda membuat spreadsheet terpisah).
