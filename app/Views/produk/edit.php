<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Edit Data Produk</h5>
                <small class="text-muted">Mengunggah file baru akan mengganti &amp; menghapus file lama di storage secara otomatis</small>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/produk/update" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $produk['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control <?= isset($errors['nama_produk']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['nama_produk'] ?? '') ?>">
                        <?php if (isset($errors['nama_produk'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['nama_produk']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori_id" class="form-select <?= isset($errors['kategori_id']) ? 'is-invalid' : '' ?>">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($daftarKategori as $kat): ?>
                                <option value="<?= $kat['id'] ?>" <?= ((isset($old['kategori_id']) ? $old['kategori_id'] : '') == $kat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['kategori_id'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['kategori_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control <?= isset($errors['harga']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['harga'] ?? '') ?>">
                            <?php if (isset($errors['harga'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['harga']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stok</label>
                            <input type="number" name="stok" class="form-control <?= isset($errors['stok']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['stok'] ?? '') ?>">
                            <?php if (isset($errors['stok'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['stok']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= htmlspecialchars($old['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="p-3 bg-light border rounded mb-4">
                        <h6 class="mb-3">Manajemen File Lampiran</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-semibold">Gambar Produk <span class="badge bg-success">Public</span></label>
                                <?php if (!empty($produk['gambar'])): ?>
                                    <div class="mb-2 d-flex align-items-center gap-2">
                                        <img src="<?= BASE_URL . '/' . htmlspecialchars($produk['gambar']) ?>" alt="Gambar saat ini" class="thumb-produk">
                                        <div class="form-check small">
                                            <input class="form-check-input" type="checkbox" name="hapus_gambar" value="1" id="hapusGambar">
                                            <label class="form-check-label text-danger" for="hapusGambar">Hapus gambar saat ini</label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['gambar']) ? 'is-invalid' : '' ?>">
                                <div class="form-text">Kosongkan jika tidak ingin mengganti gambar (maks 2 MB).</div>
                                <?php if (isset($errors['gambar'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['gambar']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Dokumen PDF <span class="badge bg-dark">Private</span></label>
                                <?php if (!empty($produk['dokumen_file'])): ?>
                                    <div class="mb-2 d-flex align-items-center gap-2">
                                        <a href="<?= BASE_URL ?>/storage/download?id=<?= $produk['id'] ?>" target="_blank" class="btn btn-outline-danger btn-sm">Lihat PDF</a>
                                        <div class="form-check small">
                                            <input class="form-check-input" type="checkbox" name="hapus_dokumen" value="1" id="hapusDokumen">
                                            <label class="form-check-label text-danger" for="hapusDokumen">Hapus PDF saat ini</label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" name="dokumen_file" accept="application/pdf" class="form-control <?= isset($errors['dokumen_file']) ? 'is-invalid' : '' ?>">
                                <div class="form-text">Kosongkan jika tidak ingin mengganti PDF (maks 5 MB).</div>
                                <?php if (isset($errors['dokumen_file'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['dokumen_file']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= BASE_URL ?>/produk" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Update Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
