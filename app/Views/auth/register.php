<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center py-3">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0">Registrasi Akun Baru</h5>
                <small class="text-white-50">Daftar pengguna baru dengan hash password bcrypt &amp; upload foto profil</small>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/register" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['nama'] ?? '') ?>" required>
                        <?php if (isset($errors['nama'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['nama']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Peran (Role)</label>
                            <select name="role" class="form-select">
                                <option value="staff" <?= (($old['role'] ?? '') === 'staff') ? 'selected' : '' ?>>Staff Gudang</option>
                                <option value="admin" <?= (($old['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Foto Profil (Opsional, JPG/PNG/WebP maks 2 MB)</label>
                            <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['foto_profil']) ? 'is-invalid' : '' ?>">
                            <?php if (isset($errors['foto_profil'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['foto_profil']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Daftar &amp; Masuk</button>
                </form>

                <div class="text-center mt-3 small">
                    Sudah punya akun? <a href="<?= BASE_URL ?>/login">Login di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
