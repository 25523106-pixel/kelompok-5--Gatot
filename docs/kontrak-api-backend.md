# Kontrak API Backend untuk Integrasi Frontend

Dokumen ini disiapkan agar tim **Backend (`backend/`)** dapat langsung menyambungkan API PHP/MySQL ke **Frontend (`frontend/js/api-client.js`)** tanpa mengubah tampilan HTML/CSS.

> Selama folder `backend/` masih kosong, `frontend/js/api-client.js` otomatis menggunakan data fallback dari `frontend/js/data-sekolah.js` dan `localStorage` agar demo tampilan tetap berjalan penuh.

## Endpoint Utama yang Diharapkan di `backend/api/`

### 1. `GET ../backend/api/sekolah.php`
Query opsional: `kapanewon`, `q`, `filter=kosong`, `lat`, `lon`, `id`.

Respons JSON:
```json
{
  "ok": true,
  "count": 54,
  "summary": {
    "total_sekolah": 54,
    "total_kapanewon": 17,
    "kuota": {
      "Zonasi": 3218,
      "Afirmasi": 1618,
      "Prestasi": 2770,
      "Perpindahan Orang Tua": 362,
      "total": 7968
    },
    "pendaftaran": { "total": 6, "terverifikasi": 4, "terseleksi": 4 }
  },
  "kapanewon_list": ["Berbah", "Cangkringan", "..."],
  "data": [
    {
      "sekolah_id": 43,
      "npsn": "20401067",
      "nama_sekolah": "SMP Negeri 1 Sleman",
      "kapanewon": "Sleman",
      "latitude": -7.683898,
      "longitude": 110.339338,
      "kuota_zonasi": 90,
      "kuota_afirmasi": 46,
      "kuota_prestasi": 76,
      "kuota_perpindahan": 12,
      "total_kuota": 224,
      "total_pendaftar": 3,
      "jarak_km": 0.14
    }
  ]
}
```

### 2. `POST / PUT / DELETE ../backend/api/sekolah.php` (P26 Bearer Token)
- Header: `Authorization: Bearer <API_TOKEN_ADMIN>`
- Body JSON: `{ npsn, nama_sekolah, kapanewon, latitude, longitude }`

### 3. `GET ../backend/api/seleksi.php`
Query opsional: `sekolah_id`, `kapanewon`, `jalur`, `status_seleksi`, `q`.

Respons JSON:
```json
{
  "ok": true,
  "count": 6,
  "data": [
    {
      "pendaftaran_id": 1,
      "peringkat": 1,
      "nik": "340401******0001",
      "nama_lengkap": "Dian Krisna",
      "sekolah_id": 43,
      "nama_sekolah": "SMP Negeri 1 Sleman",
      "kapanewon": "Sleman",
      "jalur_pendaftaran": "Zonasi",
      "jarak_km": 0.142,
      "kuota_jalur_sekolah": 90,
      "status_berkas": "Terverifikasi",
      "status_seleksi": "Terseleksi"
    }
  ]
}
```

### 4. Endpoint Lanjutan (Auth, Pendaftaran, Dokumen, Verifikasi KK, Kuota, Seleksi)
Saat tim backend siap menambahkan endpoint di `backend/api/` (mis. `auth.php`, `pendaftaran.php`, `dokumen.php`, `verifikasi.php`, `kuota.php`), cukup arahkan fungsi-fungsi di **`frontend/js/api-client.js`** ke endpoint tersebut.
