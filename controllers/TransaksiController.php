<?php
// ============================================
// controllers/TransaksiController.php
// ============================================

require_once __DIR__ . '/../models/TransaksiModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class TransaksiController {

    private TransaksiModel $model;

    public function __construct() {
        SessionHelper::guard();
        $this->model = new TransaksiModel();
    }

    public function store(): void {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input)) {
            Response::error('Body request tidak valid atau kosong.', 400);
        }

        // Validasi header transaksi
        $v = new Validator($input);
        $v->required('total_pembayaran', 'Total Pembayaran')
          ->required('nominal_bayar', 'Nominal Bayar')
          ->required('kembalian', 'Kembalian')
          ->required('metode_pembayaran', 'Metode Pembayaran')
          ->integer('total_pembayaran', 'Total Pembayaran')
          ->integer('nominal_bayar', 'Nominal Bayar')
          ->integer('kembalian', 'Kembalian')
          ->min('total_pembayaran', 1, 'Total Pembayaran')
          ->inArray('metode_pembayaran', ['Tunai', 'Transfer', 'QRIS'], 'Metode Pembayaran');

        if (!$v->passes()) {
            Response::error(implode(' ', $v->getErrors()), 422);
        }

        // Validasi detail item
        if (empty($input['detail']) || !is_array($input['detail'])) {
            Response::error('Detail item transaksi tidak boleh kosong.', 422);
        }

        foreach ($input['detail'] as $idx => $item) {
            if (empty($item['id_barang']) || empty($item['jumlah']) || empty($item['harga'])) {
                Response::error("Item ke-" . ($idx + 1) . " tidak valid: id_barang, jumlah, dan harga wajib ada.", 422);
            }
            if ((int)$item['jumlah'] < 1) {
                Response::error("Jumlah item ke-" . ($idx + 1) . " harus minimal 1.", 422);
            }
        }

        // Verifikasi kembalian (untuk pembayaran tunai)
        $clean            = $v->getClean();
        $total_pembayaran = (int)$clean['total_pembayaran'];
        $nominal_bayar    = (int)$clean['nominal_bayar'];
        $kembalian        = (int)$clean['kembalian'];

        if ($clean['metode_pembayaran'] === 'Tunai') {
            if ($nominal_bayar < $total_pembayaran) {
                Response::error('Nominal bayar kurang dari total pembayaran.', 422);
            }
            if ($kembalian !== ($nominal_bayar - $total_pembayaran)) {
                Response::error('Nilai kembalian tidak sesuai.', 422);
            }
        }

        $result = $this->model->simpan(
            SessionHelper::getUserId(),
            $total_pembayaran,
            $nominal_bayar,
            $kembalian,
            $clean['metode_pembayaran'],
            $input['catatan'] ?? '',
            $input['detail']
        );

        if ($result['status'] === 'OK') {
            Response::ok($result['pesan'], ['id_transaksi' => $result['id_transaksi']]);
        } else {
            Response::error($result['pesan']);
        }
    }

    public function show(string $id_transaksi): void {
        $data = $this->model->findById($id_transaksi);
        if (!$data) {
            Response::error('Transaksi tidak ditemukan.', 404);
        }
        Response::ok('Detail transaksi.', $data);
    }
}