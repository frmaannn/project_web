<?php
namespace App\Controllers;

use App\Config\JwtConfig;
use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\FileStorage;
use App\Core\JWT;
use App\Models\User;

class AuthController extends Controller {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    // [GET /login]
    public function showLogin() {
        if (AuthMiddleware::check()) {
            $this->redirect('/');
        }

        $this->view('auth/login', [
            'errors' => [],
            'old'    => []
        ]);
    }

    // [POST /login]
    public function login() {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        }

        if (!empty($errors)) {
            $this->view('auth/login', ['errors' => $errors, 'old' => $_POST]);
            return;
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            $this->view('auth/login', [
                'errors' => ['auth' => 'Email atau password salah.'],
                'old'    => ['email' => $email]
            ]);
            return;
        }

        $token = $this->issueToken($user);
        AuthMiddleware::setAuthCookie($token);

        $_SESSION['pesan_sukses'] = 'Login berhasil! Token JWT aktif untuk ' . $user['nama'] . '.';
        $this->redirect('/');
    }

    // [GET /register]
    public function showRegister() {
        if (AuthMiddleware::check()) {
            $this->redirect('/');
        }

        $this->view('auth/register', [
            'errors' => [],
            'old'    => []
        ]);
    }

    // [POST /register]
    public function register() {
        $nama            = trim($_POST['nama'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role            = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';

        $errors = [];
        if ($nama === '' || strlen($nama) < 3) {
            $errors['nama'] = 'Nama lengkap minimal 3 karakter.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        } elseif ($this->userModel->findByEmail($email)) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        }
        if ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Konfirmasi password tidak cocok.';
        }

        // Opsional upload foto profil saat registrasi
        $fotoPath = null;
        if (empty($errors) && isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = FileStorage::uploadImage($_FILES['foto_profil'], 'avatars');
            if (!$upload['success']) {
                $errors['foto_profil'] = $upload['error'];
            } else {
                $fotoPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            $this->view('auth/register', ['errors' => $errors, 'old' => $_POST]);
            return;
        }

        $userId = $this->userModel->create([
            'nama'        => $nama,
            'email'       => $email,
            'password'    => $password,
            'role'        => $role,
            'foto_profil' => $fotoPath
        ]);

        $newUser = $this->userModel->findById($userId);
        $token = $this->issueToken($newUser);
        AuthMiddleware::setAuthCookie($token);

        $_SESSION['pesan_sukses'] = 'Registrasi berhasil! Anda telah masuk dengan autentikasi JWT.';
        $this->redirect('/');
    }

    // [POST /logout] & [GET /logout]
    public function logout() {
        AuthMiddleware::clearAuthCookie();
        $_SESSION['pesan_sukses'] = 'Anda telah logout dan token JWT telah dihapus.';
        $this->redirect('/login');
    }

    // [GET /profil] Halaman Profil + JWT Token Inspector
    public function profil() {
        $payload = AuthMiddleware::requireWebAuth();
        $user = $this->userModel->findById((int) $payload['sub']);
        $rawToken = AuthMiddleware::extractToken();
        $inspected = $rawToken ? JWT::inspect($rawToken) : null;

        $this->view('auth/profil', [
            'user'      => $user,
            'rawToken'  => $rawToken,
            'inspected' => $inspected
        ]);
    }

    // [POST /profil/foto] Upload / ganti foto profil
    public function updateFotoProfil() {
        $payload = AuthMiddleware::requireWebAuth();
        $user = $this->userModel->findById((int) $payload['sub']);

        if (!isset($_FILES['foto_profil']) || $_FILES['foto_profil']['error'] === UPLOAD_ERR_NO_FILE) {
            $_SESSION['pesan_error'] = 'Pilih file gambar terlebih dahulu.';
            $this->redirect('/profil');
        }

        $upload = FileStorage::uploadImage($_FILES['foto_profil'], 'avatars');
        if (!$upload['success']) {
            $_SESSION['pesan_error'] = $upload['error'];
            $this->redirect('/profil');
        }

        // Hapus foto lama jika ada
        if (!empty($user['foto_profil'])) {
            FileStorage::deletePublic($user['foto_profil']);
        }

        $this->userModel->updateFotoProfil((int) $user['id'], $upload['path']);

        // Perbarui token JWT agar foto terbaru ikut tercermin
        $updatedUser = $this->userModel->findById((int) $user['id']);
        AuthMiddleware::setAuthCookie($this->issueToken($updatedUser));

        $_SESSION['pesan_sukses'] = 'Foto profil berhasil diperbarui!';
        $this->redirect('/profil');
    }

    // [POST /api/login] Endpoint REST API untuk mendapatkan JWT Bearer Token
    public function apiLogin() {
        $rawBody = file_get_contents('php://input');
        $input = json_decode($rawBody, true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $email    = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';

        if ($email === '' || $password === '') {
            $this->json([
                'status'  => 'error',
                'message' => 'Email dan password wajib diisi.'
            ], 422);
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            $this->json([
                'status'  => 'error',
                'message' => 'Kredensial tidak valid.'
            ], 401);
        }

        $token = $this->issueToken($user);

        $this->json([
            'status'     => 'success',
            'message'    => 'Autentikasi JWT berhasil.',
            'token_type' => 'Bearer',
            'expires_in' => JwtConfig::EXPIRATION_SECONDS,
            'token'      => $token,
            'user'       => [
                'id'    => (int) $user['id'],
                'nama'  => $user['nama'],
                'email' => $user['email'],
                'role'  => $user['role']
            ]
        ]);
    }

    // [GET /api/me] Endpoint REST API terproteksi JWT
    public function apiMe() {
        $payload = AuthMiddleware::requireApiAuth();
        $user = $this->userModel->findById((int) $payload['sub']);

        $this->json([
            'status' => 'success',
            'user'   => [
                'id'          => (int) $user['id'],
                'nama'        => $user['nama'],
                'email'       => $user['email'],
                'role'        => $user['role'],
                'foto_profil' => $user['foto_profil'] ? BASE_URL . '/' . $user['foto_profil'] : null
            ],
            'jwt_claims' => $payload
        ]);
    }

    private function issueToken(array $user): string {
        return JWT::encode([
            'sub'         => (int) $user['id'],
            'nama'        => $user['nama'],
            'email'       => $user['email'],
            'role'        => $user['role'],
            'foto_profil' => $user['foto_profil'] ?? null
        ]);
    }
}
