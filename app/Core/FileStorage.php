<?php
namespace App\Core;

/**
 * Layanan File Upload & File Storage terpusat.
 * Memisahkan penyimpanan publik (public/uploads/) dan penyimpanan privat (storage/dokumen/)
 * lengkap dengan validasi MIME asli (finfo), batas ukuran, dan sanitasi nama file.
 */
class FileStorage {
    // Batas ukuran file
    public const MAX_IMAGE_SIZE = 2 * 1024 * 1024;    // 2 MB
    public const MAX_DOCUMENT_SIZE = 5 * 1024 * 1024; // 5 MB

    // Daftar MIME & ekstensi yang diizinkan
    public const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    public const ALLOWED_DOC_MIMES = [
        'application/pdf' => 'pdf'
    ];

    private static function projectRoot(): string {
        return dirname(__DIR__, 2);
    }

    public static function publicUploadsDir(string $subFolder = ''): string {
        $base = self::projectRoot() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads';
        if ($subFolder !== '') {
            $base .= DIRECTORY_SEPARATOR . trim($subFolder, '/\\');
        }
        return $base;
    }

    public static function privateDokumenDir(): string {
        return self::projectRoot() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'dokumen';
    }

    /**
     * Validasi dan upload file gambar ke Public Storage (public/uploads/<subFolder>/).
     */
    public static function uploadImage(array $file, string $subFolder = 'produk'): array {
        $errorMsg = self::checkUploadError($file);
        if ($errorMsg !== null) {
            return ['success' => false, 'error' => $errorMsg];
        }

        if ($file['size'] > self::MAX_IMAGE_SIZE) {
            return ['success' => false, 'error' => 'Ukuran gambar maksimal 2 MB.'];
        }

        $mime = self::detectMimeType($file['tmp_name']);
        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            return ['success' => false, 'error' => 'Format gambar harus JPG, PNG, atau WebP.'];
        }

        $ext = self::ALLOWED_IMAGE_MIMES[$mime];
        $targetDir = self::publicUploadsDir($subFolder);
        self::ensureDirectory($targetDir);

        $safeName = $subFolder . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Gagal menyimpan file gambar ke storage publik.'];
        }

        return [
            'success'  => true,
            'filename' => $safeName,
            'path'     => 'uploads/' . trim($subFolder, '/') . '/' . $safeName,
            'size'     => (int) $file['size'],
            'mime'     => $mime
        ];
    }

    /**
     * Validasi dan upload dokumen PDF ke Private Storage (storage/dokumen/) di luar public/.
     */
    public static function uploadDocument(array $file): array {
        $errorMsg = self::checkUploadError($file);
        if ($errorMsg !== null) {
            return ['success' => false, 'error' => $errorMsg];
        }

        if ($file['size'] > self::MAX_DOCUMENT_SIZE) {
            return ['success' => false, 'error' => 'Ukuran dokumen PDF maksimal 5 MB.'];
        }

        $mime = self::detectMimeType($file['tmp_name']);
        if (!isset(self::ALLOWED_DOC_MIMES[$mime])) {
            return ['success' => false, 'error' => 'Format dokumen hanya mendukung file PDF.'];
        }

        $targetDir = self::privateDokumenDir();
        self::ensureDirectory($targetDir);

        $safeName = 'dokumen_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Gagal menyimpan dokumen ke private storage.'];
        }

        return [
            'success'  => true,
            'filename' => $safeName,
            'size'     => (int) $file['size'],
            'mime'     => $mime
        ];
    }

    /**
     * Menghapus file pada Public Storage dengan proteksi path traversal.
     */
    public static function deletePublic(?string $relativePath): bool {
        if (empty($relativePath)) {
            return false;
        }

        $publicRoot = realpath(self::projectRoot() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads');
        $fullPath = realpath(self::projectRoot() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\'));

        if ($publicRoot && $fullPath && strpos($fullPath, $publicRoot) === 0 && is_file($fullPath)) {
            return unlink($fullPath);
        }

        return false;
    }

    /**
     * Menghapus file pada Private Storage (storage/dokumen/).
     */
    public static function deletePrivate(?string $filename): bool {
        if (empty($filename)) {
            return false;
        }

        $fullPath = self::getPrivatePath($filename);
        if ($fullPath && is_file($fullPath)) {
            return unlink($fullPath);
        }

        return false;
    }

    /**
     * Mendapatkan path absolut aman untuk dokumen pada Private Storage.
     */
    public static function getPrivatePath(string $filename): ?string {
        $safeFilename = basename($filename);
        $fullPath = self::privateDokumenDir() . DIRECTORY_SEPARATOR . $safeFilename;
        return is_file($fullPath) ? $fullPath : null;
    }

    /**
     * Mengumpulkan statistik dan daftar file di Public & Private Storage.
     */
    public static function getStorageStats(): array {
        $publicProduk = self::scanStorageDir(self::publicUploadsDir('produk'), 'public', 'uploads/produk');
        $publicAvatars = self::scanStorageDir(self::publicUploadsDir('avatars'), 'public', 'uploads/avatars');
        $privateDocs = self::scanStorageDir(self::privateDokumenDir(), 'private', 'storage/dokumen');

        $allFiles = array_merge($publicProduk['files'], $publicAvatars['files'], $privateDocs['files']);
        usort($allFiles, function ($a, $b) {
            return $b['modified'] <=> $a['modified'];
        });

        $totalPublicBytes = $publicProduk['size'] + $publicAvatars['size'];
        $totalPrivateBytes = $privateDocs['size'];

        return [
            'public_count'   => count($publicProduk['files']) + count($publicAvatars['files']),
            'private_count'  => count($privateDocs['files']),
            'total_count'    => count($allFiles),
            'public_size'    => $totalPublicBytes,
            'private_size'   => $totalPrivateBytes,
            'total_size'     => $totalPublicBytes + $totalPrivateBytes,
            'files'          => $allFiles
        ];
    }

    public static function formatBytes(int $bytes): string {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / 1048576, 2) . ' MB';
    }

    private static function scanStorageDir(string $dir, string $visibility, string $prefix): array {
        $files = [];
        $totalSize = 0;

        if (!is_dir($dir)) {
            return ['files' => [], 'size' => 0];
        }

        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..' || $item === '.gitkeep' || $item === '.htaccess') {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_file($full)) {
                $size = filesize($full) ?: 0;
                $totalSize += $size;
                $files[] = [
                    'name'       => $item,
                    'path'       => $prefix . '/' . $item,
                    'visibility' => $visibility,
                    'size'       => $size,
                    'size_human' => self::formatBytes($size),
                    'ext'        => strtolower(pathinfo($item, PATHINFO_EXTENSION)),
                    'modified'   => filemtime($full) ?: time()
                ];
            }
        }

        return ['files' => $files, 'size' => $totalSize];
    }

    private static function checkUploadError(array $file): ?string {
        if (!isset($file['error']) || is_array($file['error'])) {
            return 'Parameter upload tidak valid.';
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                return null;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'Ukuran file melebihi batas maksimum yang diizinkan server.';
            case UPLOAD_ERR_PARTIAL:
                return 'File hanya terunggah sebagian. Silakan coba lagi.';
            case UPLOAD_ERR_NO_FILE:
                return 'Tidak ada file yang dipilih.';
            default:
                return 'Terjadi kesalahan saat mengunggah file (kode: ' . $file['error'] . ').';
        }
    }

    private static function detectMimeType(string $tmpPath): string {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
            if ($mime) {
                return $mime;
            }
        }
        return mime_content_type($tmpPath) ?: 'application/octet-stream';
    }

    private static function ensureDirectory(string $dir): void {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}
