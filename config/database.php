<?php
// ============================================
// config/database.php
// Koneksi PDO dengan driver SQLSRV
// ============================================

define('DB_SERVER',   'localhost');   // Ganti dengan nama/IP SQL Server Anda
define('DB_NAME',     'db_amr_aquarium');
define('DB_USER',     'sa');          // Ganti dengan user SQL Server Anda
define('DB_PASS',     'YourPassword123!'); // Ganti dengan password Anda

function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "sqlsrv:Server=" . DB_SERVER . ";Database=" . DB_NAME . ";TrustServerCertificate=1";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Jangan tampilkan detail error ke client di production
            http_response_code(500);
            echo json_encode(['status' => 'ERROR', 'pesan' => 'Koneksi database gagal.']);
            exit;
        }
    }

    return $pdo;
}