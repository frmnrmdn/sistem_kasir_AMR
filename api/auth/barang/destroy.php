<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/BarangController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method tidak diizinkan.', 405);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) {
    Response::error('ID barang tidak valid.', 400);
}

$controller = new BarangController();
$controller->destroy($id);