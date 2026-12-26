<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Profil Pengguna</h5>
            </div>
            <div class="card-body text-center">
                <?php if (!empty($user['foto_profil'])): ?>
                    <img src="<?= BASE_URL . '/' . htmlspecialchars($user['foto_profil']) ?>" alt="Foto Profil" class="rounded-circle mb-3 border shadow-sm" style="width: 110px; height: 110px; object-fit: cover;">
                <?php else: ?>
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fs-2 fw-bold" style="width: 110px; height: 110px;">
                        <?= strtoupper(substr($user['nama'] ?? 'U', 0, 1)) ?>
                    </div>
                <?php endif; ?>

                <h5 class="mb-1"><?= htmlspecialchars($user['nama'] ?? '-') ?></h5>
                <p class="text-muted small mb-2"><?= htmlspecialchars($user['email'] ?? '-') ?></p>
                <span class="badge bg-info text-dark text-uppercase mb-3"><?= htmlspecialchars($user['role'] ?? 'staff') ?></span>

                <hr>

                <form method="POST" action="<?= BASE_URL ?>/profil/foto" enctype="multipart/form-data" class="text-start">
                    <label class="form-label small fw-semibold">Perbarui Foto Profil (Public Storage)</label>
                    <input type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm mb-2" required>
                    <button type="submit" class="btn btn-dark btn-sm w-100">Upload Foto Baru</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">JWT Token Inspector</h5>
                    <small class="text-muted">Token aktif tersimpan di HttpOnly Cookie &amp; dapat digunakan sebagai Bearer Token API</small>
                </div>
                <span class="badge bg-success">Token Valid (HS256)</span>
            </div>
            <div class="card-body">
                <label class="form-label small fw-semibold">Raw JWT Token</label>
                <div class="input-group mb-3">
                    <textarea id="jwtTokenInput" class="form-control jwt-box bg-light" rows="3" readonly><?= htmlspecialchars($rawToken ?? '') ?></textarea>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm mb-4" onclick="navigator.clipboard.writeText(document.getElementById('jwtTokenInput').value); this.textContent='Token Disalin!';">Salin Bearer Token</button>

                <?php if (!empty($inspected)): ?>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <div class="fw-semibold small text-danger mb-1">Header (Algorithm &amp; Type)</div>
                            <pre class="bg-dark text-light p-3 rounded jwt-box mb-0"><?= htmlspecialchars(json_encode($inspected['header'], JSON_PRETTY_PRINT)) ?></pre>
                        </div>
                        <div class="col-md-7">
                            <div class="fw-semibold small text-primary mb-1">Payload (Claims)</div>
                            <pre class="bg-dark text-light p-3 rounded jwt-box mb-0"><?= htmlspecialchars(json_encode($inspected['payload'], JSON_PRETTY_PRINT)) ?></pre>
                        </div>
                    </div>
                    <?php if (!empty($inspected['payload']['exp'])): ?>
                        <div class="mt-3 small text-muted">
                            Diterbitkan: <strong><?= date('d M Y H:i:s', $inspected['payload']['iat']) ?></strong> &bull;
                            Kedaluwarsa: <strong><?= date('d M Y H:i:s', $inspected['payload']['exp']) ?></strong>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0">Contoh Pengujian REST API dengan Bearer Token</h6>
            </div>
            <div class="card-body">
                <pre class="bg-light border p-3 rounded jwt-box mb-0">curl -X GET <?= BASE_URL ?>/api/produk \
  -H "Authorization: Bearer <?= htmlspecialchars(substr($rawToken ?? '<TOKEN>', 0, 40)) ?>..."</pre>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
