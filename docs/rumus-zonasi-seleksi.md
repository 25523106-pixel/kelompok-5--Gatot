# Rumus Perhitungan Jarak Zonasi & Algoritma Seleksi SPMB Sleman

Dokumentasi teknis **Kelompok 5 Gatot (PABW Informatika UII)** untuk sistem SPMB / PPDB 54 SMP Negeri Kabupaten Sleman 2026/2027.

## 1. Rumus Jarak Lurus (Haversine / Spherical Law of Cosines)

Digunakan pada **Query #6**, halaman simulasi publik (`frontend/index.html`), formulir domisili (`frontend/pendaftar/daftar_form.php`), serta mesin seleksi (`backend/repositories/pendaftaran_repo.php`):

```sql
ROUND(6371 * ACOS(
    LEAST(1.0, GREATEST(-1.0,
        COS(RADIANS(s.latitude)) * COS(RADIANS(pd.lat_domisili)) *
        COS(RADIANS(pd.long_domisili) - RADIANS(s.longitude)) +
        SIN(RADIANS(s.latitude)) * SIN(RADIANS(pd.lat_domisili))
    ))
), 3) AS jarak_km
```

- **6371 km**: jari-jari rata-rata bumi.
- **`LEAST(1.0, GREATEST(-1.0, ...))`**: menjaga stabilitas numerik agar `ACOS()` tidak menghasilkan `NULL` saat titik domisili berimpit dengan titik sekolah.

## 2. Alokasi Kuota 4 Jalur Resmi (Tabel 4 Juknis SPMB Sleman 2026/2027)

Total daya tampung seluruh **54 SMP Negeri Kabupaten Sleman** (17 Kapanewon): **7.968 kursi**.

| Jalur Pendaftaran | Total Kuota Kabupaten | Persyaratan Utama |
| :--- | ---: | :--- |
| **Zonasi** | 3.218 | KK (validasi hierarki), SKL, koordinat domisili |
| **Afirmasi** | 1.618 | KK, SKL, Kartu KIP / PKH |
| **Prestasi** | 2.770 | KK, SKL, Sertifikat Prestasi |
| **Perpindahan Orang Tua** | 362 | KK, SKL, Surat Penugasan Orang Tua |

## 3. Alur Pemeringkatan Otomatis (`pendaftaran_run_seleksi`)

1. **Verifikasi Berkas & Hierarki KK (`verifikasi_kk`):**
   - Jika `status_berkas = 'Ditolak'` &rarr; `status_seleksi = 'Tidak Lolos'`.
   - Jika `status_berkas = 'Dalam Verifikasi'` &rarr; `status_seleksi = 'Proses'`.
2. **Pemeringkatan Pendaftar `Terverifikasi`** per kelompok `(sekolah_id, jalur_pendaftaran)`:
   - Diurutkan berdasarkan **`jarak_km ASC`** (terdekat), lalu **`waktu_daftar ASC`** (lebih awal mendaftar).
3. **Pemotongan Kuota Jalur (`kuota_jalur.jumlah_kuota`):**
   - Peringkat `1 .. jumlah_kuota` &rarr; **`Terseleksi`**.
   - Peringkat `> jumlah_kuota` &rarr; **`Tidak Lolos`**.
