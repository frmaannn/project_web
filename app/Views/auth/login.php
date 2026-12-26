<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="row justify-content-center align-items-center py-4">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0">Login Sistem Inventaris</h5>
                <small class="text-white-50">Autentikasi stateless menggunakan JSON Web Token (HS256)</small>
            </div>
            <div class="card-body p-4">
                <?php if (isset($errors['auth'])): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($errors['auth']) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/login">
                    <div class="mb-3">
                        <label class="form-label">Alamat Email</label>
                        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" placeholder="admin@inventaris.com" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="Masukkan password" required>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Masuk &amp; Terbitkan JWT</button>
                </form>

                <div class="alert alert-light border mt-4 mb-2 small">
                    <div class="fw-semibold mb-1">Akun Demo (setelah import <code>database.sql</code>):</div>
                    <div>Admin: <code>admin@inventaris.com</code> / <code>password</code></div>
                    <div>Staff: <code>staff@inventaris.com</code> / <code>password</code></div>
                </div>

                <div class="text-center mt-3 small">
                    Belum punya akun? <a href="<?= BASE_URL ?>/register">Daftar akun baru</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
