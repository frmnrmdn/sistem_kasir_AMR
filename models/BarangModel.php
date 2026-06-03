<?php
// ============================================
// models/BarangModel.php
// ============================================

require_once __DIR__ . '/BaseModel.php';

class BarangModel extends BaseModel {

    // Ambil semua barang aktif
    public function getAll(): array {
        return $this->query(
            "SELECT id_barang, kode_barang, nama_barang, kategori, harga_jual, stok, satuan
             FROM tb_barang
             WHERE is_active = 1
             ORDER BY kategori, nama_barang"
        );
    }

    // Cari barang berdasarkan kata kunci (real-time search)
    public function search(string $keyword): array {
        $like = '%' . $keyword . '%';
        return $this->query(
            "SELECT id_barang, kode_barang, nama_barang, kategori, harga_jual, stok, satuan
             FROM tb_barang
             WHERE is_active = 1
               AND (nama_barang LIKE ? OR kode_barang LIKE ?)
             ORDER BY nama_barang",
            [$like, $like]
        );
    }

    // Cari barang berdasarkan ID
    public function findById(int $id): ?array {
        return $this->queryOne(
            "SELECT id_barang, kode_barang, nama_barang, kategori, harga_jual, stok, satuan
             FROM tb_barang WHERE id_barang = ? AND is_active = 1",
            [$id]
        );
    }

    public function tambah(array $data): array {
        $rows = $this->execSP('sp_tambah_barang', [
            $data['kode_barang'],
            $data['nama_barang'],
            $data['kategori'],
            (int)$data['harga_jual'],
            (int)$data['stok'],
            $data['satuan']
        ]);
        return $rows[0] ?? ['status' => 'ERROR', 'pesan' => 'Gagal menambahkan barang.'];
    }

    public function edit(int $id, array $data): array {
        $rows = $this->execSP('sp_edit_barang', [
            $id,
            $data['nama_barang'],
            $data['kategori'],
            (int)$data['harga_jual'],
            (int)$data['stok'],
            $data['satuan']
        ]);
        return $rows[0] ?? ['status' => 'ERROR', 'pesan' => 'Gagal mengedit barang.'];
    }

    public function hapus(int $id): array {
        $rows = $this->execSP('sp_hapus_barang', [$id]);
        return $rows[0] ?? ['status' => 'ERROR', 'pesan' => 'Gagal menghapus barang.'];
    }
}