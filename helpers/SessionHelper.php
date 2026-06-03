<?php
// ============================================
// helpers/SessionHelper.php
// Manajemen session & auth guard
// ============================================

require_once __DIR__ . '/../config/constants.php';

class SessionHelper {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => false,   // Set true jika menggunakan HTTPS
                'httponly' => true,    // Cegah akses JavaScript ke cookie session
                'samesite' => 'Strict'
            ]);
            session_start();
        }
    }

    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true); // Cegah session fixation attack
        $_SESSION[SK_USER_ID]   = $user['id_user'];
        $_SESSION[SK_USERNAME]  = $user['username'];
        $_SESSION[SK_ROLE]      = $user['role'];
        $_SESSION[SK_NAMA]      = $user['nama_lengkap'];
    }

    public static function isLoggedIn(): bool {
        self::start();
        return !empty($_SESSION[SK_USER_ID]);
    }

    public static function getUserId(): ?int {
        return self::isLoggedIn() ? (int)$_SESSION[SK_USER_ID] : null;
    }

    public static function getRole(): ?string {
        return self::isLoggedIn() ? $_SESSION[SK_ROLE] : null;
    }

    public static function logout(): void {
        self::start();
        session_unset();
        session_destroy();
        session_write_close();
        setcookie(SESSION_NAME, '', time() - 3600, '/');
    }

    // Guard: redirect / return error jika belum login
    public static function guard(): void {
        if (!self::isLoggedIn()) {
            Response::unauthorized();
        }
    }
}