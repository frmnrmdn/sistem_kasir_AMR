<?php
// ============================================
// RINGKASAN KEAMANAN YANG SUDAH DITERAPKAN
// ============================================

/*
 * 1. PREPARED STATEMENT PDO
 *    Semua query menggunakan parameter binding (?).
 *    SQL Injection tidak mungkin karena nilai tidak pernah
 *    di-concatenate langsung ke string SQL.
 *
 * 2. PASSWORD HASHING
 *    Password disimpan menggunakan password_hash($pass, PASSWORD_BCRYPT).
 *    Verifikasi menggunakan password_verify() di PHP, bukan di SQL.
 *    Hash TIDAK PERNAH di-compare langsung di query WHERE.
 *
 * 3. SESSION SECURITY
 *    - session_regenerate_id(true) setelah login → cegah session fixation.
 *    - HttpOnly cookie → cegah akses JavaScript ke session ID.
 *    - SameSite=Strict → cegah CSRF dasar.
 *    - SessionHelper::guard() di setiap controller yang butuh auth.
 *
 * 4. INPUT VALIDATION
 *    - Semua input divalidasi tipe, panjang, dan nilai di kelas Validator.
 *    - htmlspecialchars() diterapkan ke semua string input.
 *    - Type casting (int) untuk semua nilai numerik.
 *
 * 5. SOFT DELETE
 *    - Barang yang pernah dipakai di transaksi tidak dihapus permanen.
 *    - Data histori tetap terjaga integritas referensialnya.
 *
 * 6. SNAPSHOT HARGA
 *    - Kolom harga_saat_transaksi & nama_barang_snapshot di tb_detail_transaksi
 *      memastikan laporan historis akurat meski harga master diubah.
 *
 * 7. TRANSACTION INTEGRITY
 *    - beginTransaction() / commit() / rollBack() di setiap operasi multi-step.
 *    - Validasi stok dilakukan DALAM transaction sebelum INSERT.
 */