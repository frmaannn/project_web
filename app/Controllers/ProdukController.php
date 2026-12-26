<?php
namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Core\FileStorage;
use App\Models\Produk;
use App\Models\Kategori;

class ProdukController extends Controller {
    private $produkModel;
    private $kategoriModel;

    public function __construct() {
        $this->produkModel = new Produk();
        $this->kategoriModel = new Kategori();
    }

    // [GET /produk] Daftar semua produk
    public function index() {
        AuthMiddleware::requireWebAuth();
        $cari = isset($_GET['cari']) ? trim($_GET['cari']) : null;
        $daftarProduk = $this->produkModel->getAll($cari);

        $this->view('produk/index', [
            'daftarProduk' => $daftarProduk,
            'cari'         => $cari
        ]);
    }

    // [GET /produk/create] Halaman form tambah produk
    public function create() {
        AuthMiddleware::requireWebAuth();
        $daftarKategori = $this->kategoriModel->getAll();

        $this->view('produk/create', [
            'daftarKategori' => $daftarKategori,
            'errors'         => [],
            'old'            => []
        ]);
    }

    // [POST /produk/store] Proses simpan produk baru + File Upload
    public function store() {
        AuthMiddleware::requireWebAuth();

        $nama      = trim($_POST['nama_produk'] ?? '');
        $kategori  = $_POST['kategori_id'] ?? '';
        $harga     = trim($_POST['harga'] ?? '');
        $stok      = trim($_POST['stok'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        $errors = $this->validateInput($nama, $kategori, $harga, $stok);

        // Proses File Upload Gambar (Public Storage) & Dokumen PDF (Private Storage)
        $gambarPath = null;
        $dokumenFile = null;

        if (empty($errors) && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadGambar = FileStorage::uploadImage($_FILES['gambar'], 'produk');
            if (!$uploadGambar['success']) {
                $errors['gambar'] = $uploadGambar['error'];
            } else {
                $gambarPath = $uploadGambar['path'];
            }
        }

        if (empty($errors) && isset($_FILES['dokumen_file']) && $_FILES['dokumen_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadDok = FileStorage::uploadDocument($_FILES['dokumen_file']);
            if (!$uploadDok['success']) {
                $errors['dokumen_file'] = $uploadDok['error'];
                // Rollback gambar jika dokumen gagal
                if ($gambarPath) {
                    FileStorage::deletePublic($gambarPath);
                    $gambarPath = null;
                }
            } else {
                $dokumenFile = $uploadDok['filename'];
            }
        }

        if (!empty($errors)) {
            $daftarKategori = $this->kategoriModel->getAll();
            $this->view('produk/create', [
                'daftarKategori' => $daftarKategori,
                'errors'         => $errors,
                'old'            => $_POST
            ]);
            return;
        }

        $this->produkModel->tambah([
            'kategori_id'  => $kategori,
            'nama_produk'  => $nama,
            'harga'        => $harga,
            'stok'         => $stok,
            'deskripsi'    => $deskripsi,
            'gambar'       => $gambarPath,
            'dokumen_file' => $dokumenFile
        ]);

        $_SESSION['pesan_sukses'] = 'Produk berhasil ditambahkan!';
        $this->redirect('/produk');
    }

    // [GET /produk/edit] Halaman form edit produk
    public function edit() {
        AuthMiddleware::requireWebAuth();

        $id = $_GET['id'] ?? null;
        if (!$id) {
            $this->redirect('/produk');
        }

        $produk = $this->produkModel->getById($id);
        if (!$produk) {
            $this->redirect('/produk');
        }

        $daftarKategori = $this->kategoriModel->getAll();

        $this->view('produk/edit', [
            'produk'         => $produk,
            'daftarKategori' => $daftarKategori,
            'errors'         => [],
            'old'            => $produk
        ]);
    }

    // [POST /produk/update] Proses update data produk + manajemen file storage
    public function update() {
        AuthMiddleware::requireWebAuth();

        $id        = $_POST['id'] ?? null;
        $nama      = trim($_POST['nama_produk'] ?? '');
        $kategori  = $_POST['kategori_id'] ?? '';
        $harga     = trim($_POST['harga'] ?? '');
        $stok      = trim($_POST['stok'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!$id) {
            $this->redirect('/produk');
        }

        $existing = $this->produkModel->getById($id);
        if (!$existing) {
            $this->redirect('/produk');
        }

        $errors = $this->validateInput($nama, $kategori, $harga, $stok);

        $gambarPath = $existing['gambar'] ?? null;
        $dokumenFile = $existing['dokumen_file'] ?? null;
        $newGambarPath = null;
        $newDokumenFile = null;

        if (empty($errors) && isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadGambar = FileStorage::uploadImage($_FILES['gambar'], 'produk');
            if (!$uploadGambar['success']) {
                $errors['gambar'] = $uploadGambar['error'];
            } else {
                $newGambarPath = $uploadGambar['path'];
            }
        }

        if (empty($errors) && isset($_FILES['dokumen_file']) && $_FILES['dokumen_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadDok = FileStorage::uploadDocument($_FILES['dokumen_file']);
            if (!$uploadDok['success']) {
                $errors['dokumen_file'] = $uploadDok['error'];
                if ($newGambarPath) {
                    FileStorage::deletePublic($newGambarPath);
                    $newGambarPath = null;
                }
            } else {
                $newDokumenFile = $uploadDok['filename'];
            }
        }

        if (!empty($errors)) {
            $daftarKategori = $this->kategoriModel->getAll();
            $this->view('produk/edit', [
                'produk'         => $existing,
                'daftarKategori' => $daftarKategori,
                'errors'         => $errors,
                'old'            => array_merge($existing, $_POST)
            ]);
            return;
        }

        // Hapus file lama jika diganti atau dicentang hapus
        if ($newGambarPath) {
            FileStorage::deletePublic($gambarPath);
            $gambarPath = $newGambarPath;
        } elseif (!empty($_POST['hapus_gambar'])) {
            FileStorage::deletePublic($gambarPath);
            $gambarPath = null;
        }

        if ($newDokumenFile) {
            FileStorage::deletePrivate($dokumenFile);
            $dokumenFile = $newDokumenFile;
        } elseif (!empty($_POST['hapus_dokumen'])) {
            FileStorage::deletePrivate($dokumenFile);
            $dokumenFile = null;
        }

        $this->produkModel->update($id, [
            'kategori_id'  => $kategori,
            'nama_produk'  => $nama,
            'harga'        => $harga,
            'stok'         => $stok,
            'deskripsi'    => $deskripsi,
            'gambar'       => $gambarPath,
            'dokumen_file' => $dokumenFile
        ]);

        $_SESSION['pesan_sukses'] = 'Data produk berhasil diperbarui!';
        $this->redirect('/produk');
    }

    // [POST /produk/delete] Hapus data produk beserta file di storage
    public function delete() {
        AuthMiddleware::requireWebAuth();

        $id = $_POST['id'] ?? null;
        if ($id) {
            $existing = $this->produkModel->getById($id);
            if ($existing) {
                FileStorage::deletePublic($existing['gambar'] ?? null);
                FileStorage::deletePrivate($existing['dokumen_file'] ?? null);
                $this->produkModel->delete($id);
                $_SESSION['pesan_sukses'] = 'Produk dan file lampirannya berhasil dihapus!';
            }
        }
        $this->redirect('/produk');
    }

    // [GET /api/produk] Endpoint REST API terproteksi JWT Bearer Token
    public function apiIndex() {
        $authUser = AuthMiddleware::requireApiAuth();
        $cari = isset($_GET['cari']) ? trim($_GET['cari']) : null;
        $daftarProduk = $this->produkModel->getAll($cari);

        $data = array_map(function ($row) {
            return [
                'id'            => (int) $row['id'],
                'nama_produk'   => $row['nama_produk'],
                'kategori'      => $row['nama_kategori'],
                'harga'         => (int) $row['harga'],
                'stok'          => (int) $row['stok'],
                'deskripsi'     => $row['deskripsi'],
                'gambar_url'    => !empty($row['gambar']) ? BASE_URL . '/' . $row['gambar'] : null,
                'dokumen_url'   => !empty($row['dokumen_file']) ? BASE_URL . '/storage/download?id=' . $row['id'] : null
            ];
        }, $daftarProduk);

        $this->json([
            'status'          => 'success',
            'authenticated_as' => $authUser['email'] ?? null,
            'total'           => count($data),
            'data'            => $data
        ]);
    }

    private function validateInput($nama, $kategori, $harga, $stok): array {
        $errors = [];

        if ($nama === '') {
            $errors['nama_produk'] = 'Nama produk wajib diisi.';
        } elseif (strlen($nama) < 3) {
            $errors['nama_produk'] = 'Nama produk minimal 3 karakter.';
        }

        if ($kategori === '' || !$this->kategoriModel->getById($kategori)) {
            $errors['kategori_id'] = 'Pilih kategori yang valid.';
        }

        if ($harga === '') {
            $errors['harga'] = 'Harga tidak boleh kosong.';
        } elseif (!is_numeric($harga) || $harga < 0) {
            $errors['harga'] = 'Harga harus berupa angka dan tidak boleh minus.';
        }

        if ($stok === '') {
            $errors['stok'] = 'Stok tidak boleh kosong.';
        } elseif (!is_numeric($stok) || $stok < 0) {
            $errors['stok'] = 'Stok harus berupa angka dan minimal 0.';
        }

        return $errors;
    }
}
