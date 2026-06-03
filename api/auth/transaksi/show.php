<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/TransaksiController.php';

$id = $_GET['id'] ?? '';
if (empty($id)) {
    Response::error('ID transaksi tidak boleh kosong.', 400);
}

$controller = new TransaksiController();
$controller->show($id);