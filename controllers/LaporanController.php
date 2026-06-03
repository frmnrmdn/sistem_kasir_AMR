<?php
// ============================================
// controllers/LaporanController.php
// ============================================

require_once __DIR__ . '/../models/LaporanModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class LaporanController {

    private LaporanModel $model;

    public function __construct() {
        SessionHelper::guard();
        $this->model = new LaporanModel();
    }

    public function harian(): void {
        $tanggal = $_GET['tanggal'] ?? date('Y-m-d');

        // Validasi format tanggal
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            Response::error('Format tanggal tidak valid. Gunakan YYYY-MM-DD.', 422);
        }

        $data = $this->model->laporanHarian($tanggal);
        Response::ok("Laporan harian tanggal $tanggal.", $data);
    }

    public function bulanan(): void {
        $tahun = (int)($_GET['tahun'] ?? date('Y'));
        $bulan = (int)($_GET['bulan'] ?? date('n'));

        if ($bulan < 1 || $bulan > 12) {
            Response::error('Bulan tidak valid (1-12).', 422);
        }
        if ($tahun < 2000 || $tahun > 2099) {
            Response::error('Tahun tidak valid.', 422);
        }

        $data = $this->model->laporanBulanan($tahun, $bulan);
        Response::ok("Laporan bulan $bulan/$tahun.", $data);
    }
}