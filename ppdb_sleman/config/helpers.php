<?php
declare(strict_types=1);

/**
 * Helper sanitasi XSS, masking data publik, dan validasi input.
 */

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function sanitize_string(?string $value): string
{
    return trim(strip_tags((string)$value));
}

function is_valid_nik(string $nik): bool
{
    return preg_match('/^\d{16}$/', $nik) === 1;
}

function is_valid_kk(string $kk): bool
{
    return preg_match('/^\d{16}$/', $kk) === 1;
}

function is_valid_npsn(string $npsn): bool
{
    return preg_match('/^\d{8}$/', $npsn) === 1;
}

function is_valid_coordinates(mixed $lat, mixed $lng): bool
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return false;
    }
    $latF = (float)$lat;
    $lngF = (float)$lng;
    return $latF >= -90.0 && $latF <= 90.0 && $lngF >= -180.0 && $lngF <= 180.0;
}

function mask_nik(?string $nik): string
{
    $s = trim((string)$nik);
    if (strlen($s) < 10) {
        return $s;
    }
    return substr($s, 0, 6) . '******' . substr($s, -4);
}
