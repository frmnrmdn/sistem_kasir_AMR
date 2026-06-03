<?php
// ============================================
// models/TransaksiModel.php
// ============================================

require_once __DIR__ . '/BaseModel.php';

class TransaksiModel extends BaseModel {

    public function simpan(
        int    $id_user,
        int    $total_pembayaran,
        int    $nominal_bayar,
        int    $kembalian,
        string $metode_pembayaran,
        string $catatan,
        array  $detail_items   // Array of item keranjang
    ): array {

        // Konversi detail ke JSON untuk dikirim ke SP
        $detail_json = json_encode($detail_items, JSON_UNESCAPED_UNICODE);

        // SP menggunakan OUTPUT parameter — kita perlu approach berbeda
        $sql = "DECLARE @id_out NVARCHAR(25);
                EXEC sp_simpan_transaksi ?, ?, ?, ?, ?, ?, ?, @id_out OUTPUT;
                SELECT @id_out AS id_transaksi_baru;";

        // Karena PDO SQLSRV terbatas untuk OUTPUT parameter di SP kompleks,
        // kita pisah langkah: generate ID dulu, lalu insert manual dengan BEGIN TRANSACTION
        return $this->simpanManual(
            $id_user, $total_pembayaran, $nominal_bayar,
            $kembalian, $metode_pembayaran, $catatan, $detail_items
        );
    }

    private function simpanManual(
        int    $id_user,
        int    $total_pembayaran,
        int    $nominal_bayar,
        int    $kembalian,
        string $metode_pembayaran,
        string $catatan,
        array  $detail_items
    ): array {

        try {
            $this->db->beginTransaction();

            // 1. Generate ID Transaksi
            $id_transaksi = $this->generateIdTransaksi();

            // 2. Validasi stok semua item
            foreach ($detail_items as $item) {
                $barang = $this->queryOne(
                    "SELECT stok, is_active FROM tb_barang WHERE id_barang = ?",
                    [(int)$item['id_barang']]
                );
                if (!$barang || !$barang['is_active']) {
                    throw new Exception("Barang ID {$item['id_barang']} tidak ditemukan atau tidak aktif.");
                }
                if ($barang['stok'] < (int)$item['jumlah']) {
                    throw new Exception("Stok barang '{$item['nama_barang']}' tidak mencukupi. Stok tersedia: {$barang['stok']}.");
                }
            }

            // 3. Insert header transaksi
            $this->execute(
                "INSERT INTO tb_transaksi
                    (id_transaksi, id_user, total_pembayaran, nominal_bayar, kembalian, metode_pembayaran, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$id_transaksi, $id_user, $total_pembayaran, $nominal_bayar, $kembalian, $metode_pembayaran, $catatan ?: null]
            );

            // 4. Insert detail & kurangi stok
            foreach ($detail_items as $item) {
                $jumlah   = (int)$item['jumlah'];
                $harga    = (int)$item['harga'];
                $subtotal = $jumlah * $harga;

                $this->execute(
                    "INSERT INTO tb_detail_transaksi
                        (id_transaksi, id_barang, nama_barang_snapshot, harga_saat_transaksi, jumlah, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [$id_transaksi, (int)$item['id_barang'], $item['nama_barang'], $harga, $jumlah, $subtotal]
                );

                // Kurangi stok
                $this->execute(
                    "UPDATE tb_barang SET stok = stok - ?, updated_at = GETDATE() WHERE id_barang = ?",
                    [$jumlah, (int)$item['id_barang']]
                );
            }

            $this->db->commit();

            return ['status' => 'OK', 'pesan' => 'Transaksi berhasil disimpan.', 'id_transaksi' => $id_transaksi];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['status' => 'ERROR', 'pesan' => $e->getMessage()];
        }
    }

    private function generateIdTransaksi(): string {
        $tanggal = date('Ymd');
        $prefix  = "TRX-{$tanggal}-";

        $row = $this->queryOne(
            "SELECT MAX(CAST(RIGHT(id_transaksi, 3) AS INT)) AS max_urut
             FROM tb_transaksi
             WHERE id_transaksi LIKE ?",
            [$prefix . '%']
        );

        $urutan = ($row['max_urut'] ?? 0) + 1;
        return $prefix . str_pad($urutan, 3, '0', STR_PAD_LEFT);
    }

    public function findById(string $id_transaksi): ?array {
        $header = $this->queryOne(
            "SELECT t.*, u.nama_lengkap AS kasir
             FROM tb_transaksi t
             JOIN tb_user u ON u.id_user = t.id_user
             WHERE t.id_transaksi = ?",
            [$id_transaksi]
        );

        if (!$header) return null;

        $detail = $this->query(
            "SELECT d.*, b.kode_barang
             FROM tb_detail_transaksi d
             JOIN tb_barang b ON b.id_barang = d.id_barang
             WHERE d.id_transaksi = ?",
            [$id_transaksi]
        );

        $header['detail'] = $detail;
        return $header;
    }
}