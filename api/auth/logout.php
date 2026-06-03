<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../helpers/Response.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$controller = new AuthController();
$controller->logout();