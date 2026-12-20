# PPDB / SPMB Online Kabupaten Sleman

Aplikasi web Penerimaan Peserta Didik Baru (PPDB / SPMB) Online tingkat SMP Negeri di Kabupaten Sleman berbasis **PHP Native (PDO)**, **MySQL/MariaDB**, **REST API JSON**, dan peta **Leaflet.js**.

Proyek ini mendukung 3 peran pengguna:

* **Pendaftar (Calon Siswa / Orang Tua)**: registrasi akun NIK & KK, pilih sekolah dan jalur pendaftaran, tentukan titik koordinat domisili, unggah dokumen persyaratan, dan pantau status seleksi.

* **Operator Sekolah**: lihat profil sekolah, kelola pendaftaran siswa di sekolahnya, dan pantau hasil verifikasi KK serta pemeringkatan jarak.

* **Admin Dinas Pendidikan**: kelola data sekolah, akun operator (`dashboard.php?page=operator`), pendaftaran & verifikasi KK, jalur & kuota, kalkulasi jarak Haversine & seleksi, serta jadwal & teks beranda (`dashboard.php?page=jadwal`).

## Prasyarat

* **XAMPP / Laragon** (atau web server lokal lainnya) dengan **PHP 8.0+** dan ekstensi `pdo_mysql` aktif.

* **MySQL / MariaDB** berjalan di `127.0.0.1:3306`.

* Koneksi internet (opsional) untuk memuat Google Fonts dan peta interaktif Leaflet.js.

## Cara Menjalankan Aplikasi di Localhost

### 1. Letakkan Folder Proyek

Ekstrak / salin folder `ppdb_sleman` ke dalam direktori web server:

* **XAMPP (Windows)**: `C:\xampp\htdocs\ppdb_sleman`

* **Laragon (Windows)**: `C:\laragon\www\ppdb_sleman`

Pastikan layanan **Apache** dan **MySQL** sudah berstatus **Running** pada panel kontrol XAMPP/Laragon.

### 2. Impor Berkas Database (`.sql`)

1. Buka **phpMyAdmin** di browser: `http://localhost/phpmyadmin`.

2. Klik tab **Import** (tidak perlu membuat database manual terlebih dahulu karena `01_skema.sql` otomatis membuat database `ppdb_sleman`).

3. Impor berkas secara berurutan dari folder `ppdb_sleman/database/`:

   * **Pertama**: `01_skema.sql` — membuat database `ppdb_sleman` beserta seluruh tabel dan relasinya.

   * **Kedua**: `02_data.sql` — mengisi data awal sekolah, kuota, operator, pendaftar, dan hasil seleksi.

   * *(Opsional)*: `03_query.sql` — berisi kumpulan query referensi untuk analisis/pengujian di tab SQL.

Alternatif via terminal / CLI MySQL:

```bash
mysql -u root -p < database/01_skema.sql
mysql -u root -p ppdb_sleman < database/02_data.sql
```

### 3. Salin `.env.example` Menjadi `.env`

Di folder paling luar (root proyek `ppdb_sleman/`), **duplikat/salin** berkas `.env.example` menjadi `.env` (jangan hapus `.env.example` dan jangan taruh `.env` di dalam `uploads/`).

Sesuaikan isinya agar cocok dengan nama folder dan konfigurasi MySQL lokal:

```ini
# Konfigurasi Aplikasi PPDB / SPMB Kabupaten Sleman
APP_NAME="SPMB SMP Negeri Kabupaten Sleman"
APP_URL="/ppdb_sleman"
APP_ENV=local

# Konfigurasi Database MySQL / MariaDB
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=ppdb_sleman
DB_USER=root
DB_PASS=

# Kode Akses Demo Operator & Admin Dinas (ubah di produksi)
OPERATOR_PASSCODE=sleman2026
```

Catatan penting:

* Ubah `APP_URL="/ppdb-sleman"` menjadi `APP_URL="/ppdb_sleman"` (sesuai nama folder di `htdocs`).

* Jika MySQL lokalmu memakai password, isi nilainya pada `DB_PASS=`.

* Berkas `.env` sudah tercantum di `.gitignore` agar kredensial lokal tidak ikut ter-commit ke Git.

### 4. Alamat yang Dibuka di Browser

| Halaman | URL |
| --- | --- |
| **Beranda Publik & Informasi Sekolah** | `http://localhost/ppdb_sleman/` (atau `http://localhost/ppdb_sleman/index.html`) |
| **Registrasi Akun Pendaftar** | `http://localhost/ppdb_sleman/auth/register_pendaftar.php` |
| **Login Pendaftar (Siswa / Orang Tua)** | `http://localhost/ppdb_sleman/auth/login_pendaftar.php` |
| **Login Operator / Admin Dinas** | `http://localhost/ppdb_sleman/auth/login_operator.php` |
| **Dashboard Admin Dinas / Operator** | `http://localhost/ppdb_sleman/admin/dashboard.php` |
| **API Publik Data Sekolah (JSON)** | `http://localhost/ppdb_sleman/api/sekolah.php` |
| **API Publik Hasil Seleksi (JSON)** | `http://localhost/ppdb_sleman/api/seleksi.php` |

*(Jika menggunakan port selain 80, misalnya 8080, sesuaikan menjadi `http://localhost:8080/ppdb_sleman/`.)*

## Dokumentasi REST API (JSON)

Seluruh endpoint mengembalikan respons berformat `application/json; charset=utf-8`.

### 1. Endpoint Data Sekolah — `/api/sekolah.php`

| Metode | URL / Parameter | Keterangan |
| --- | --- | --- |
| `GET` | `/api/sekolah.php` | Mengambil daftar seluruh SMP Negeri beserta rincian kuota 4 jalur dan total pendaftar. |
| `GET` | `/api/sekolah.php?id={sekolah_id}` | Mengambil detail satu sekolah berdasarkan `sekolah_id` beserta kuota per jalur (`404` jika tidak ditemukan). |
| `GET` | `/api/sekolah.php?tanpa_pendaftar=1` | Mengambil daftar sekolah yang belum memiliki pendaftar. |
| `GET` | `/api/sekolah.php?jadwal=1` | Mengambil data tahapan jadwal & ringkasan beranda (tabel `pengaturan_beranda` atau default). |
| `GET` | `/api/sekolah.php?session=1` | Mengambil status sesi login aktif (`logged_in`, `type`, `nama`, `role`) untuk sinkronisasi navbar publik. |
| `POST` | `/api/sekolah.php` | Menambahkan data sekolah baru (JSON body, mengembalikan `201 Created` atau `422` jika validasi gagal). |
| `PUT` | `/api/sekolah.php?id={sekolah_id}` | Memperbarui data sekolah berdasarkan ID (`404` jika tidak ditemukan, `422` jika validasi gagal). |
| `DELETE` | `/api/sekolah.php?id={sekolah_id}` | Menghapus data sekolah berdasarkan ID (`404` jika tidak ditemukan). |

### 2. Endpoint Hasil Seleksi — `/api/seleksi.php`

| Metode | URL / Parameter | Keterangan |
| --- | --- | --- |
| `GET` | `/api/seleksi.php` | Mengambil seluruh data pendaftar beserta jarak Haversine, status berkas, dan status seleksi. |
| `GET` | `/api/seleksi.php?sekolah_id={id}&jalur={nama_jalur}` | Mengambil hasil pemeringkatan dan kuota untuk satu sekolah dan jalur tertentu (`400`/`404` bila parameter tidak valid). |

Contoh pengujian cepat dengan `curl`:

```bash
curl http://localhost/ppdb_sleman/api/sekolah.php
curl "http://localhost/ppdb_sleman/api/sekolah.php?id=1"
curl "http://localhost/ppdb_sleman/api/seleksi.php?sekolah_id=43&jalur=Zonasi"
```

---

## Akun Demo (Bawaan `02_data.sql`)

### Pendaftar (Siswa / Orang Tua)

| Nama | NIK | Status | Password |
| --- | --- | --- | --- |
| Dian Krisna | `3404010000000001` | Terseleksi | `password123` |
| Nabila Putri | `3404010000000005` | Proses | `password123` |
| Fajar Nugroho | `3404010000000006` | Baru Daftar | `password123` |

### Operator & Admin Dinas

| Peran | Email | Kode Akses (`OPERATOR_PASSCODE`) |
| --- | --- | --- |
| Admin Dinas Sleman | `admin.ppdb@slemankab.go.id` | `sleman2026` |
| Operator SMP Negeri 1 Sleman | `op.smpn1sleman@slemankab.go.id` | `sleman2026` |

## Struktur Proyek

```text
ppdb_sleman/
├── .env.example          # Template konfigurasi environment
├── .gitignore            # Daftar berkas yang diabaikan Git (.env, dll.)
├── README.md             # Dokumentasi cara menjalankan aplikasi
├── index.html            # Portal publik (beranda, peta, hasil seleksi, direktori sekolah)
├── config/               # Konfigurasi aplikasi, koneksi PDO, CSRF, autentikasi, helper
├── database/
│   ├── 01_skema.sql      # Skema database & tabel
│   ├── 02_data.sql       # Data seed awal
│   └── 03_query.sql      # Query referensi / pengujian
├── repositories/         # Lapisan akses data (PDO)
├── auth/                 # Login, registrasi, dan logout
├── pendaftar/            # Dashboard, formulir, dan unggah dokumen siswa
├── admin/                # Panel Admin Dinas & Operator Sekolah
├── api/                  # Endpoint REST JSON (sekolah, jadwal, sesi, seleksi)
├── assets/               # CSS, JS, logo, dan ilustrasi
└── uploads/              # Penyimpanan berkas unggahan siswa (.gitkeep)
```

## Penyelesaian Masalah Singkat

* **Redirect mengarah ke `/ppdb-sleman/...` (404)**: pastikan `.env` sudah ada di root proyek dan `APP_URL="/ppdb_sleman"` sesuai nama folder di `htdocs`.

* **Gagal terhubung ke database**: periksa layanan MySQL di XAMPP/Laragon, nilai `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, dan pastikan `01_skema.sql` sudah diimpor.

* **Tampilan CSS/JS lama masih muncul**: lakukan hard refresh di browser dengan `Ctrl + F5`.

* **Folder `uploads/`**: pastikan memiliki izin tulis (write permission) agar proses unggah berkas siswa berjalan lancar.
