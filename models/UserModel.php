<?php
// ============================================
// models/UserModel.php
// ============================================

require_once __DIR__ . '/BaseModel.php';

class UserModel extends BaseModel {

    public function findByUsername(string $username): ?array {
        $rows = $this->execSP('sp_login', [$username]);
        return $rows[0] ?? null;
    }

    public function updateLastLogin(int $id_user): void {
        $this->execSP('sp_update_last_login', [$id_user]);
    }
}