<?php
namespace App\Core;

class Controller {
    protected function view($namaView, $data = []) {
        if (!array_key_exists('authUser', $data)) {
            $data['authUser'] = AuthMiddleware::user();
        }
        extract($data);
        $file = __DIR__ . '/../Views/' . $namaView . '.php';
        if (file_exists($file)) {
            require_once $file;
        } else {
            die("File view {$namaView} tidak ditemukan.");
        }
    }

    protected function redirect($url) {
        header("Location: " . BASE_URL . $url);
        exit;
    }

    protected function json($data, int $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
