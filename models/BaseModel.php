<?php
// ============================================
// models/BaseModel.php
// Base model: koneksi + helper eksekusi SP
// ============================================

require_once __DIR__ . '/../config/database.php';

abstract class BaseModel {

    protected PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // Eksekusi Stored Procedure dan kembalikan semua baris
    protected function execSP(string $sp, array $params = []): array {
        $placeholders = implode(', ', array_fill(0, count($params), '?'));
        $sql  = empty($params) ? "EXEC $sp" : "EXEC $sp $placeholders";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($params));
        return $stmt->fetchAll();
    }

    // Eksekusi SP yang mengembalikan multiple result set
    protected function execSPMultiple(string $sp, array $params = []): array {
        $placeholders = implode(', ', array_fill(0, count($params), '?'));
        $sql  = empty($params) ? "EXEC $sp" : "EXEC $sp $placeholders";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($params));

        $results = [];
        do {
            $rows = $stmt->fetchAll();
            if (!empty($rows)) {
                $results[] = $rows;
            }
        } while ($stmt->nextRowset());

        return $results;
    }

    // Query langsung dengan Prepared Statement
    protected function query(string $sql, array $params = []): array {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    protected function queryOne(string $sql, array $params = []): ?array {
        $result = $this->query($sql, $params);
        return $result[0] ?? null;
    }

    protected function execute(string $sql, array $params = []): bool {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}