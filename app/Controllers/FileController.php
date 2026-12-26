<?php
namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\FileStorage;
use App\Models\Produk;

/**
 * Mengelola tampilan File Storage (Public & Private) serta unduhan dokumen
 * privat yang hanya dapat diakses dengan token JWT yang sah.
 */
class FileController extends Controller {
    // [GET /storage] Halaman Manajemen File Storage
    public function index() {
        AuthMiddleware::requireWebAuth();

        $storageStats = FileStorage::getStorageStats();

        $this->view('storage/index', [
            'storageStats' => $storageStats
        ]);
    }

    // [GET /storage/download?id=<produk_id>] Unduh dokumen PDF dari Private Storage
    public function downloadDokumen() {
        AuthMiddleware::requireWebAuth();

        $produkId = $_GET['id'] ?? null;
        $filename = $_GET['file'] ?? null;

        if ($produkId) {
            $produkModel = new Produk();
            $produk = $produkModel->getById($produkId);
            if (!$produk || empty($produk['dokumen_file'])) {
                http_response_code(404);
                die('Dokumen produk tidak ditemukan.');
            }
            $filename = $produk['dokumen_file'];
            $downloadName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $produk['nama_produk']) . '.pdf';
        } elseif ($filename) {
            $filename = basename($filename);
            $downloadName = $filename;
        } else {
            http_response_code(400);
            die('Parameter dokumen tidak valid.');
        }

        $fullPath = FileStorage::getPrivatePath($filename);
        if (!$fullPath) {
            http_response_code(404);
            die('File fisik tidak ditemukan di private storage.');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('X-Content-Type-Options: nosniff');
        readfile($fullPath);
        exit;
    }
}
