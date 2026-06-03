<?php
// ============================================
// models/LaporanModel.php
// ============================================

require_once __DIR__ . '/BaseModel.php';

class LaporanModel extends BaseModel {

    public function laporanHarian(string $tanggal): array {
        $results = $this->execSPMultiple('sp_laporan_harian', [$tanggal]);
        return [
            'ringkasan'   => $results[0][0] ?? [],
            'transaksi'   => $results[1]    ?? []
        ];
    }

    public function laporanBulanan(int $tahun, int $bulan): array {
        $results = $this->execSPMultiple('sp_laporan_bulanan', [$tahun, $bulan]);
        return [
            'ringkasan'       => $results[0][0] ?? [],
            'per_hari'        => $results[1]    ?? [],
            'barang_terlaris' => $results[2]    ?? []
        ];
    }

    public function riwayatTransaksi(string $dari, string $sampai): array {
        return $this->query(
            "SELECT * FROM vw_ringkasan_transaksi
             WHERE tanggal_transaksi >= ? AND tanggal_transaksi < DATEADD(day, 1, CAST(? AS DATE))
             ORDER BY tanggal_transaksi DESC",
            [$dari, $sampai]
        );
    }
}