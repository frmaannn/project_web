<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Tambah Produk Baru</h5>
                <small class="text-muted">Mendukung File Upload gambar (Public Storage) &amp; spesifikasi PDF (Private Storage)</small>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/produk/store" enctype="multipart/form-data">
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
                                <option value="<?= $kat['id'] ?>" <?= (isset($old['kategori_id']) && $old['kategori_id'] == $kat['id']) ? 'selected' : '' ?>>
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
                        <h6 class="mb-3">File Upload &amp; File Storage</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-semibold">Gambar Produk <span class="badge bg-success">Public Storage</span></label>
                                <input type="file" name="gambar" id="inputGambar" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['gambar']) ? 'is-invalid' : '' ?>">
                                <div class="form-text">Format: JPG, PNG, WebP. Maksimal 2 MB. Disimpan di <code>public/uploads/produk/</code>.</div>
                                <?php if (isset($errors['gambar'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['gambar']) ?></div>
                                <?php endif; ?>
                                <img id="previewGambar" src="" alt="Preview" class="img-thumbnail mt-2 d-none" style="max-height: 120px;">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Dokumen Spesifikasi (PDF) <span class="badge bg-dark">Private Storage</span></label>
                                <input type="file" name="dokumen_file" accept="application/pdf" class="form-control <?= isset($errors['dokumen_file']) ? 'is-invalid' : '' ?>">
                                <div class="form-text">Format: PDF. Maksimal 5 MB. Disimpan di <code>storage/dokumen/</code> (akses wajib JWT).</div>
                                <?php if (isset($errors['dokumen_file'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['dokumen_file']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= BASE_URL ?>/produk" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('inputGambar')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('previewGambar');
    if (file) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    } else {
        preview.classList.add('d-none');
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
