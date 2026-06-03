<?php
// ============================================
// controllers/AuthController.php
// ============================================

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../helpers/SessionHelper.php';

class AuthController {

    private UserModel $model;

    public function __construct() {
        $this->model = new UserModel();
    }

    public function login(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan.', 405);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $v = new Validator($input);
        $v->required('username', 'Username')
          ->required('password', 'Password')
          ->minLength('username', 3, 'Username')
          ->maxLength('username', 50, 'Username');

        if (!$v->passes()) {
            Response::error(implode(' ', $v->getErrors()), 422);
        }

        $clean = $v->getClean();
        $user  = $this->model->findByUsername($clean['username']);

        if (!$user || !password_verify($clean['password'], $user['password_hash'])) {
            Response::error('Username atau password salah.', 401);
        }

        if (!$user['is_active']) {
            Response::error('Akun Anda telah dinonaktifkan.', 403);
        }

        SessionHelper::login($user);
        $this->model->updateLastLogin($user['id_user']);

        Response::ok('Login berhasil.', [
            'nama_lengkap' => $user['nama_lengkap'],
            'role'         => $user['role']
        ]);
    }

    public function logout(): void {
        SessionHelper::logout();
        Response::ok('Logout berhasil.');
    }
}