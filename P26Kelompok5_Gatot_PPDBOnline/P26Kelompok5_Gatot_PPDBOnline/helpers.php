<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function validasi_sekolah(array $input): array
{
    $errors = [];

    $npsn = trim((string) ($input['npsn'] ?? ''));
    if ($npsn === '') {
        $errors['npsn'] = 'NPSN wajib diisi.';
    } elseif (!preg_match('/^\d{8}$/', $npsn)) {
        $errors['npsn'] = 'NPSN harus terdiri dari 8 digit angka.';
    }

    $namaSekolah = trim((string) ($input['nama_sekolah'] ?? ''));
    if ($namaSekolah === '') {
        $errors['nama_sekolah'] = 'Nama sekolah wajib diisi.';
    } elseif (mb_strlen($namaSekolah) > 150) {
        $errors['nama_sekolah'] = 'Nama sekolah maksimal 150 karakter.';
    }

    $kapanewon = trim((string) ($input['kapanewon'] ?? ''));
    if ($kapanewon === '') {
        $errors['kapanewon'] = 'Kapanewon wajib diisi.';
    } elseif (mb_strlen($kapanewon) > 100) {
        $errors['kapanewon'] = 'Kapanewon maksimal 100 karakter.';
    }

    $latRaw = trim((string) ($input['latitude'] ?? ''));
    if ($latRaw === '' || !is_numeric($latRaw)) {
        $errors['latitude'] = 'Latitude wajib diisi berupa angka.';
    } else {
        $lat = (float) $latRaw;
        if ($lat < -90 || $lat > 90) {
            $errors['latitude'] = 'Latitude harus di antara -90 dan 90.';
        }
    }

    $lngRaw = trim((string) ($input['longitude'] ?? ''));
    if ($lngRaw === '' || !is_numeric($lngRaw)) {
        $errors['longitude'] = 'Longitude wajib diisi berupa angka.';
    } else {
        $lng = (float) $lngRaw;
        if ($lng < -180 || $lng > 180) {
            $errors['longitude'] = 'Longitude harus di antara -180 dan 180.';
        }
    }

    return $errors;
}