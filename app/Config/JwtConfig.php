<?php
namespace App\Config;

class JwtConfig {
    // Secret key untuk menandatangani token HMAC-SHA256
    public const SECRET_KEY = 'InventarisApp_MVC_JWT_SecretKey_2026!@#';

    // Algoritma tanda tangan JWT
    public const ALGORITHM = 'HS256';

    // Masa berlaku token dalam detik (3600 detik = 1 jam)
    public const EXPIRATION_SECONDS = 3600;

    // Nama cookie HttpOnly untuk autentikasi browser
    public const COOKIE_NAME = 'jwt_token';

    // Issuer token
    public const ISSUER = 'InventarisApp-MVC';
}
