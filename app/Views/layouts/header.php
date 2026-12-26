<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris Barang &bull; JWT &amp; File Storage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        .avatar-nav {
            width: 28px;
            height: 28px;
            object-fit: cover;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.4);
        }
        .thumb-produk {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .thumb-placeholder {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            background: #e9ecef;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
        }
        .jwt-box {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.82rem;
            word-break: break-all;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/">InventarisApp <span class="badge bg-primary fw-normal ms-1" style="font-size: 0.65rem;">JWT</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if (!empty($authUser)): ?>
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/produk">Data Produk</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/kategori">Kategori</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/storage">File Storage</a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= BASE_URL ?>/produk/create" class="btn btn-primary btn-sm">+ Tambah Produk</a>
                    <a href="<?= BASE_URL ?>/profil" class="btn btn-outline-light btn-sm d-flex align-items-center gap-2">
                        <?php if (!empty($authUser['foto_profil'])): ?>
                            <img src="<?= BASE_URL . '/' . htmlspecialchars($authUser['foto_profil']) ?>" alt="Avatar" class="avatar-nav">
                        <?php endif; ?>
                        <span><?= htmlspecialchars($authUser['nama'] ?? 'User') ?></span>
                        <span class="badge bg-info text-dark text-uppercase" style="font-size: 0.65rem;"><?= htmlspecialchars($authUser['role'] ?? 'staff') ?></span>
                    </a>
                    <form method="POST" action="<?= BASE_URL ?>/logout" class="d-inline m-0">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Logout</button>
                    </form>
                </div>
            <?php else: ?>
                <ul class="navbar-nav ms-auto gap-2">
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/login">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register">Register</a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container pb-5 flex-grow-1">
    <?php if (isset($_SESSION['pesan_sukses'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['pesan_sukses']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['pesan_sukses']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['pesan_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['pesan_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['pesan_error']); ?>
    <?php endif; ?>
