<?php
namespace App\Core;

use App\Config\JwtConfig;
use Exception;

/**
 * Middleware autentikasi berbasis JWT.
 * Mendukung header Authorization: Bearer <token> (REST API)
 * dan cookie HttpOnly jwt_token (aplikasi Web MVC).
 */
class AuthMiddleware {
    private static ?array $cachedUser = null;
    private static bool $resolved = false;

    /**
     * Mengambil token JWT dari Authorization header atau cookie HttpOnly.
     */
    public static function extractToken(): ?string {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        if ($authHeader === null && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $value;
                    break;
                }
            }
        }

        if ($authHeader && preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            return $matches[1];
        }

        if (!empty($_COOKIE[JwtConfig::COOKIE_NAME])) {
            return $_COOKIE[JwtConfig::COOKIE_NAME];
        }

        return null;
    }

    /**
     * Mengembalikan payload user jika token JWT valid, atau null jika tidak.
     */
    public static function user(): ?array {
        if (self::$resolved) {
            return self::$cachedUser;
        }

        self::$resolved = true;
        $token = self::extractToken();

        if (!$token) {
            self::$cachedUser = null;
            return null;
        }

        try {
            self::$cachedUser = JWT::decode($token);
            return self::$cachedUser;
        } catch (Exception $e) {
            self::$cachedUser = null;
            return null;
        }
    }

    public static function check(): bool {
        return self::user() !== null;
    }

    /**
     * Proteksi rute halaman web. Redirect ke /login jika JWT tidak valid/kosong.
     */
    public static function requireWebAuth(): array {
        $token = self::extractToken();
        if (!$token) {
            $_SESSION['pesan_error'] = 'Silakan login terlebih dahulu untuk mengakses halaman ini.';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        try {
            self::$cachedUser = JWT::decode($token);
            self::$resolved = true;
            return self::$cachedUser;
        } catch (Exception $e) {
            self::clearAuthCookie();
            $_SESSION['pesan_error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
    }

    /**
     * Proteksi rute REST API. Mengembalikan HTTP 401 JSON jika JWT tidak valid.
     */
    public static function requireApiAuth(): array {
        $token = self::extractToken();
        if (!$token) {
            self::sendUnauthorized('Token JWT tidak ditemukan. Sertakan header Authorization: Bearer <token>.');
        }

        try {
            self::$cachedUser = JWT::decode($token);
            self::$resolved = true;
            return self::$cachedUser;
        } catch (Exception $e) {
            self::sendUnauthorized($e->getMessage());
        }
    }

    /**
     * Menyimpan JWT ke cookie HttpOnly dengan SameSite=Lax.
     */
    public static function setAuthCookie(string $token): void {
        setcookie(JwtConfig::COOKIE_NAME, $token, [
            'expires'  => time() + JwtConfig::EXPIRATION_SECONDS,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        $_COOKIE[JwtConfig::COOKIE_NAME] = $token;
        self::$resolved = false;
    }

    /**
     * Menghapus cookie JWT saat logout atau token kedaluwarsa.
     */
    public static function clearAuthCookie(): void {
        setcookie(JwtConfig::COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        unset($_COOKIE[JwtConfig::COOKIE_NAME]);
        self::$cachedUser = null;
        self::$resolved = true;
    }

    private static function sendUnauthorized(string $message): void {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
