<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/BarangController.php';

$controller = new BarangController();
$controller->search();