<?php
use App\Core\FileStorage;
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">Manajemen File Storage</h4>
        <small class="text-muted">Pemisahan <strong>Public Storage</strong> (<code>public/uploads/</code>) dan <strong>Private Storage</strong> (<code>storage/dokumen/</code> di luar webroot)</small>
    </div>
    <a href="<?= BASE_URL ?>/produk/create" class="btn btn-primary btn-sm">+ Upload via Produk Baru</a>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted small">Public Storage (<code>public/uploads/</code>)</div>
                <h3 class="fw-bold mb-0"><?= $storageStats['public_count'] ?> <small class="fs-6 text-muted">file</small></h3>
                <small class="text-success"><?= FileStorage::formatBytes($storageStats['public_size']) ?> &bull; Dapat diakses langsung via URL</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-4 border-dark">
            <div class="card-body">
                <div class="text-muted small">Private Storage (<code>storage/dokumen/</code>)</div>
                <h3 class="fw-bold mb-0"><?= $storageStats['private_count'] ?> <small class="fs-6 text-muted">file</small></h3>
                <small class="text-dark"><?= FileStorage::formatBytes($storageStats['private_size']) ?> &bull; Wajib token JWT untuk unduh</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0 border-start border-4 border-primary">
            <div class="card-body">
                <div class="text-muted small">Total Kapasitas Terpakai</div>
                <h3 class="fw-bold mb-0"><?= FileStorage::formatBytes($storageStats['total_size']) ?></h3>
                <small class="text-muted"><?= $storageStats['total_count'] ?> total file tersimpan di server</small>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Daftar File Tersimpan</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Preview</th>
                        <th>Nama File</th>
                        <th>Lokasi Storage</th>
                        <th>Tipe Akses</th>
                        <th>Ukuran</th>
                        <th>Waktu Modifikasi</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($storageStats['files'])): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada file yang diunggah ke storage. Tambahkan gambar/PDF pada menu Data Produk atau Profil.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($storageStats['files'] as $f): ?>
                            <tr>
                                <td>
                                    <?php if ($f['visibility'] === 'public' && in_array($f['ext'], ['jpg', 'jpeg', 'png', 'webp'])): ?>
                                        <img src="<?= BASE_URL . '/' . htmlspecialchars($f['path']) ?>" alt="Preview" class="thumb-produk">
                                    <?php else: ?>
                                        <span class="thumb-placeholder text-danger">PDF</span>
                                    <?php endif; ?>
                                </td>
                                <td><code><?= htmlspecialchars($f['name']) ?></code></td>
                                <td class="small text-muted"><code><?= htmlspecialchars($f['path']) ?></code></td>
                                <td>
                                    <?php if ($f['visibility'] === 'public'): ?>
                                        <span class="badge bg-success">Public</span>
                                    <?php else: ?>
                                        <span class="badge bg-dark">Private (JWT)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($f['size_human']) ?></td>
                                <td class="small text-muted"><?= date('d M Y H:i', $f['modified']) ?></td>
                                <td class="text-center">
                                    <?php if ($f['visibility'] === 'public'): ?>
                                        <a href="<?= BASE_URL . '/' . htmlspecialchars($f['path']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">Buka</a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/storage/download?file=<?= urlencode($f['name']) ?>" target="_blank" class="btn btn-outline-danger btn-sm">Unduh (JWT)</a>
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
