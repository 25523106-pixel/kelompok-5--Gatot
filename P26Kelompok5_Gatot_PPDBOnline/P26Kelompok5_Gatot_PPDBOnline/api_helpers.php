<?php
declare(strict_types=1);

function kirim_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function baca_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        kirim_json(['error' => 'Body JSON kosong'], 400);
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        kirim_json(['error' => 'JSON tidak valid'], 400);
    }

    return $decoded;
}

set_exception_handler(function (Throwable $e): void {
    kirim_json(['error' => 'Terjadi galat di server'], 500);
});

function ambil_bearer_token(): ?string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($auth === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (!preg_match('/^Bearer\s+(\S+)$/i', trim((string) $auth), $matches)) {
        return null;
    }

    return $matches[1];
}

function peran_dari_token(): string
{
    $token = ambil_bearer_token();
    if ($token === null || $token === '') {
        kirim_json(['error' => 'Token tidak ada'], 401);
    }

    $adminToken = (string) ($_ENV['API_TOKEN_ADMIN'] ?? '');
    $bacaToken  = (string) ($_ENV['API_TOKEN_BACA'] ?? '');

    if ($adminToken !== '' && hash_equals($adminToken, $token)) {
        return 'admin';
    }

    if ($bacaToken !== '' && hash_equals($bacaToken, $token)) {
        return 'baca';
    }

    kirim_json(['error' => 'Token tidak valid'], 401);
}