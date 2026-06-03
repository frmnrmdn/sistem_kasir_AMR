<?php
// Jalankan file ini SEKALI untuk mendapatkan hash yang benar,
// lalu update tabel tb_user di SSMS

$passwords = [
    'admin'  => 'password123',
    'kasir1' => 'password123',
];

foreach ($passwords as $user => $pass) {
    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
    echo "$user: $hash\n";
}

// Lalu jalankan UPDATE di SSMS:
// UPDATE tb_user SET password_hash = 'HASH_DI_SINI' WHERE username = 'admin';