<?php
namespace App\Core;

use App\Config\JwtConfig;
use Exception;

/**
 * Implementasi Native PHP JSON Web Token (RFC 7519) menggunakan HS256 (HMAC-SHA256).
 */
class JWT {
    /**
     * Membuat token JWT dari payload.
     */
    public static function encode(array $payload, ?int $ttl = null): string {
        $header = [
            'typ' => 'JWT',
            'alg' => JwtConfig::ALGORITHM
        ];

        $now = time();
        $payload['iss'] = $payload['iss'] ?? JwtConfig::ISSUER;
        $payload['iat'] = $payload['iat'] ?? $now;
        $payload['exp'] = $payload['exp'] ?? ($now + ($ttl ?? JwtConfig::EXPIRATION_SECONDS));

        $headerEncoded  = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload));

        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $signature = hash_hmac('sha256', $signingInput, JwtConfig::SECRET_KEY, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return $signingInput . '.' . $signatureEncoded;
    }

    /**
     * Memverifikasi dan mendekode token JWT.
     *
     * @throws Exception jika format, algoritma, tanda tangan, atau masa berlaku tidak valid.
     */
    public static function decode(string $token): array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new Exception('Format token JWT tidak valid.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $header = json_decode(self::base64UrlDecode($headerEncoded), true);
        $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);

        if (!is_array($header) || !is_array($payload)) {
            throw new Exception('Data header atau payload JWT rusak.');
        }

        if (($header['alg'] ?? '') !== JwtConfig::ALGORITHM) {
            throw new Exception('Algoritma JWT tidak didukung.');
        }

        $expectedSignature = self::base64UrlEncode(
            hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, JwtConfig::SECRET_KEY, true)
        );

        if (!hash_equals($expectedSignature, $signatureEncoded)) {
            throw new Exception('Tanda tangan (signature) JWT tidak valid.');
        }

        if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
            throw new Exception('Token JWT sudah kedaluwarsa. Silakan login kembali.');
        }

        return $payload;
    }

    /**
     * Mendekode header & payload tanpa verifikasi (hanya untuk inspeksi tampilan).
     */
    public static function inspect(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        return [
            'header'    => json_decode(self::base64UrlDecode($parts[0]), true),
            'payload'   => json_decode(self::base64UrlDecode($parts[1]), true),
            'signature' => $parts[2]
        ];
    }

    public static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
