<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');   // Sesuaikan di production
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$controller = new AuthController();
$controller->login();