<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/TransaksiController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Method tidak diizinkan.', 405);
}

$controller = new TransaksiController();
$controller->store();