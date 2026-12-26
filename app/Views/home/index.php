<?php
use App\Core\FileStorage;
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Dashboard Inventaris</h4>
        <small class="text-muted">Selamat datang, <strong><?= htmlspecialchars($authUser['nama'] ?? 'User') ?></strong> &bull; Sesi terproteksi <code>JWT HS256</code></small>
    </div>
    <a href="<?= BASE_URL ?>/profil" class="btn btn-outline-dark btn-sm">Lihat Token JWT</a>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-primary text-white mb-3">
            <div class="card-body">
                <h6 class="card-title text-white-50">Total Jenis Produk</h6>
                <h2 class="fw-bold mb-0"><?= $ringkasan['total_produk'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-success text-white mb-3">
            <div class="card-body">
                <h6 class="card-title text-white-50">Total Stok Barang</h6>
                <h2 class="fw-bold mb-0"><?= $ringkasan['total_stok'] ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-secondary text-white mb-3">
            <div class="card-body">
                <h6 class="card-title text-white-50">Kategori Terdaftar</h6>
                <h2 class="fw-bold mb-0"><?= $totalKategori ?? 0 ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0 bg-dark text-white mb-3">
            <div class="card-body">
                <h6 class="card-title text-white-50">File Storage</h6>
                <h2 class="fw-bold mb-0"><?= $storageStats['total_count'] ?? 0 ?> <small class="fs-6 fw-normal">file</small></h2>
                <small class="text-white-50"><?= FileStorage::formatBytes($storageStats['total_size'] ?? 0) ?> terpakai</small>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Produk Terbaru</h5>
            <a href="<?= BASE_URL ?>/produk" class="btn btn-outline-primary btn-sm">Lihat Semua</a>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0 align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produkTerbaru)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-3">Belum ada data produk.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produkTerbaru as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <?php if (!empty($item['gambar'])): ?>
                                        <img src="<?= BASE_URL . '/' . htmlspecialchars($item['gambar']) ?>" alt="<?= htmlspecialchars($item['nama_produk']) ?>" class="thumb-produk">
                                    <?php else: ?>
                                        <span class="thumb-placeholder">No Img</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($item['nama_produk']) ?></strong></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($item['nama_kategori']) ?></span></td>
                                <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                                <td><?= $item['stok'] ?></td>
                                <td>
                                    <?php if (!empty($item['dokumen_file'])): ?>
                                        <a href="<?= BASE_URL ?>/storage/download?id=<?= $item['id'] ?>" target="_blank" class="btn btn-outline-danger btn-sm">PDF</a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
