# PPDB / SPMB Online Kabupaten Sleman

Aplikasi web penerimaan murid baru SMP Negeri Kabupaten Sleman berbasis **PHP Native (PDO) + MySQL/MariaDB + REST API JSON + Leaflet.js**.

## Prasyarat
- PHP 8.1+ (disarankan lewat XAMPP / Laragon) dengan ekstensi `pdo_mysql` aktif
- MySQL 8.0+ atau MariaDB 10.4+
- Browser modern (dengan koneksi internet untuk Google Fonts dan peta OpenStreetMap/Leaflet)

## Langkah Setup

1. **Letakkan folder proyek**
   Salin folder `ppdb-sleman/` ke dalam direktori web server:
   - XAMPP: `C:\xampp\htdocs\ppdb-sleman`
   - Laragon: `C:\laragon\www\ppdb-sleman`

2. **Impor Database**
   Buat database MySQL (mis. `ppdb_sleman`), lalu impor file SQL secara berurutan melalui phpMyAdmin atau CLI:
   - `database/01_skema.sql` (DDL 7 tabel)
   - `database/02_data.sql` (data contoh sekolah, kuota, operator, dan pendaftar)
   - `database/03_query.sql` (referensi kueri bisnis & pemeringkatan zonasi)

3. **Salin Konfigurasi `.env`**
   Salin `.env.example` menjadi `.env`, lalu sesuaikan nilai `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `APP_URL`.
   ```bash
   cp .env.example .env
   ```

4. **Akses Aplikasi**
   Jalankan Apache & MySQL, lalu buka di browser:
   - Portal Publik: `http://localhost/ppdb-sleman/index.html`
   - Login Siswa: `http://localhost/ppdb-sleman/auth/login_pendaftar.php`
   - Registrasi Siswa: `http://localhost/ppdb-sleman/auth/register_pendaftar.php`
   - Login Operator / Admin Dinas: `http://localhost/ppdb-sleman/auth/login_operator.php`
   - REST API Sekolah & Kuota: `http://localhost/ppdb-sleman/api/sekolah.php`
   - REST API Pemeringkatan Seleksi: `http://localhost/ppdb-sleman/api/seleksi.php`

## Akun Contoh Operator & Admin
- Admin Dinas: `admin.ppdb@slemankab.go.id`
- Operator SMPN 1 Sleman: `op.smpn1sleman@slemankab.go.id`
- Kode Akses Default: `sleman2026` (konfigurasi di `.env` → `OPERATOR_PASSCODE`)
