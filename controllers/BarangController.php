<?php
// ============================================
// controllers/BarangController.php
// ============================================

require_once __DIR__ . '/../models/BarangModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class BarangController {

    private BarangModel $model;

    public function __construct() {
        SessionHelper::guard();
        $this->model = new BarangModel();
    }

    public function index(): void {
        $barang = $this->model->getAll();
        Response::ok('Data barang berhasil diambil.', $barang);
    }

    public function search(): void {
        $keyword = trim($_GET['q'] ?? '');
        if (empty($keyword)) {
            Response::error('Parameter pencarian q tidak boleh kosong.', 422);
        }
        $barang = $this->model->search($keyword);
        Response::ok('Hasil pencarian.', $barang);
    }

    public function store(): void {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $v = new Validator($input);
        $v->required('kode_barang', 'Kode Barang')
          ->required('nama_barang', 'Nama Barang')
          ->required('kategori', 'Kategori')
          ->required('harga_jual', 'Harga Jual')
          ->required('stok', 'Stok')
          ->required('satuan', 'Satuan')
          ->maxLength('kode_barang', 20, 'Kode Barang')
          ->maxLength('nama_barang', 100, 'Nama Barang')
          ->integer('harga_jual', 'Harga Jual')
          ->integer('stok', 'Stok')
          ->min('harga_jual', 0, 'Harga Jual')
          ->min('stok', 0, 'Stok')
          ->inArray('kategori', ['Ikan Hias', 'Aksesoris'], 'Kategori')
          ->inArray('satuan', ['ekor', 'pcs', 'pack'], 'Satuan');

        if (!$v->passes()) {
            Response::error(implode(' ', $v->getErrors()), 422);
        }

        $result = $this->model->tambah($v->getClean());

        if ($result['status'] === 'OK') {
            Response::ok($result['pesan'], ['id_baru' => $result['id_baru'] ?? null]);
        } else {
            Response::error($result['pesan']);
        }
    }

    public function update(int $id): void {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $v = new Validator($input);
        $v->required('nama_barang', 'Nama Barang')
          ->required('kategori', 'Kategori')
          ->required('harga_jual', 'Harga Jual')
          ->required('stok', 'Stok')
          ->required('satuan', 'Satuan')
          ->integer('harga_jual', 'Harga Jual')
          ->integer('stok', 'Stok')
          ->min('harga_jual', 0, 'Harga Jual')
          ->min('stok', 0, 'Stok')
          ->inArray('kategori', ['Ikan Hias', 'Aksesoris'], 'Kategori')
          ->inArray('satuan', ['ekor', 'pcs', 'pack'], 'Satuan');

        if (!$v->passes()) {
            Response::error(implode(' ', $v->getErrors()), 422);
        }

        $result = $this->model->edit($id, $v->getClean());

        if ($result['status'] === 'OK') {
            Response::ok($result['pesan']);
        } else {
            Response::error($result['pesan']);
        }
    }

    public function destroy(int $id): void {
        $result = $this->model->hapus($id);
        if ($result['status'] === 'OK') {
            Response::ok($result['pesan']);
        } else {
            Response::error($result['pesan']);
        }
    }
}