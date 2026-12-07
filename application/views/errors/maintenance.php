<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pemeliharaan Sistem - SIPA Kabupaten Tapin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<style>
body {
    min-height: 100vh;
    background: linear-gradient(135deg, #0f2a44 0%, #1e6091 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}
.maint-card {
    max-width: 560px;
    width: 100%;
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(0,0,0,.35);
    padding: 40px 36px;
    text-align: center;
}
.maint-icon {
    width: 76px;
    height: 76px;
    border-radius: 20px;
    background: #fef3c7;
    color: #d97706;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    margin-bottom: 20px;
}
</style>
</head>
<body>
<div class="maint-card">
    <div class="maint-icon">
        <i class="bi bi-tools"></i>
    </div>
    <h3 class="fw-bold text-dark mb-2">Sistem Sedang Dalam Pemeliharaan</h3>
    <p class="text-muted mb-3">
        <?= nl2br(htmlspecialchars($maint_message ?? 'Sistem SIPA sedang dalam pemeliharaan terjadwal oleh Administrator BKAD Kabupaten Tapin. Mohon coba kembali beberapa saat lagi.', ENT_QUOTES, 'UTF-8')) ?>
    </p>
    <?php if (!empty($maint_until)): ?>
    <div class="alert alert-warning py-2 px-3 small d-inline-block mb-3">
        <i class="bi bi-clock-history me-1"></i>
        Estimasi selesai: <strong><?= htmlspecialchars($maint_until, ENT_QUOTES, 'UTF-8') ?></strong>
    </div>
    <?php endif; ?>
    <div class="d-flex justify-content-center gap-2 mt-2">
        <a href="javascript:window.location.reload()" class="btn btn-primary btn-sm px-3">
            <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang
        </a>
        <a href="<?= site_url('login') ?>" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-shield-lock me-1"></i> Login Admin
        </a>
    </div>
    <div class="mt-4 pt-3 border-top text-muted small">
        SIPA &bull; BKAD Pemerintah Kabupaten Tapin
    </div>
</div>
</body>
</html>
