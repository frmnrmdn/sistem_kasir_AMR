<?php
// ============================================
// helpers/Response.php
// Standarisasi format JSON response
// ============================================

class Response {

    public static function json(
        string $status,
        string $pesan,
        mixed  $data   = null,
        int    $code   = 200
    ): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');

        $response = ['status' => $status, 'pesan' => $pesan];
        if ($data !== null) {
            $response['data'] = $data;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function ok(string $pesan, mixed $data = null): void {
        self::json('OK', $pesan, $data, 200);
    }

    public static function error(string $pesan, int $code = 400): void {
        self::json('ERROR', $pesan, null, $code);
    }

    public static function unauthorized(): void {
        self::json('ERROR', 'Anda tidak memiliki izin akses.', null, 401);
    }
}