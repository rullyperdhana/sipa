<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Verifikasi Dokumen SIPA') ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<style>
body {
    min-height: 100vh;
    background: linear-gradient(135deg, #0f2a44 0%, #1e6091 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}
.verify-card {
    max-width: 560px;
    width: 100%;
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(0,0,0,.35);
    overflow: hidden;
}
</style>
</head>
<body>
<div class="verify-card">
    <div class="p-4 text-center <?= !empty($valid) ? 'bg-success' : 'bg-danger' ?> text-white">
        <i class="bi <?= !empty($valid) ? 'bi-patch-check-fill' : 'bi-x-octagon-fill' ?>" style="font-size: 48px;"></i>
        <h4 class="fw-bold mt-2 mb-1">
            <?= !empty($valid) ? 'DOKUMEN ASLI &amp; TERVERIFIKASI' : 'DOKUMEN TIDAK VALID' ?>
        </h4>
        <div class="small opacity-75">Sistem Integrasi Perencanaan Aset (SIPA) &bull; BKAD Kabupaten Tapin</div>
    </div>

    <div class="p-4">
        <?php if (!empty($valid) && !empty($payload)): ?>
        <div class="alert alert-success py-2 px-3 small mb-3">
            <i class="bi bi-shield-fill-check me-1"></i>
            Tanda tangan digital QR cocok dan dokumen ini diterbitkan secara resmi melalui aplikasi SIPA Pemerintah Kabupaten Tapin.
        </div>

        <table class="table table-sm table-bordered small mb-3">
            <tbody>
                <tr>
                    <th class="bg-light" style="width: 38%;">Kode Verifikasi</th>
                    <td class="font-monospace fw-bold text-primary"><?= e($codeId) ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Modul / Jenis</th>
                    <td class="fw-semibold"><?= e($payload['m'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Judul / Nomor Dokumen</th>
                    <td><?= e($payload['j'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Tahun Anggaran</th>
                    <td>TA <?= (int) ($payload['t'] ?? date('Y')) ?></td>
                </tr>
                <?php if (!empty($payload['s'])): ?>
                <tr>
                    <th class="bg-light">SKPD / Unit Kerja</th>
                    <td><?= e($payload['s']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($payload['x'])): ?>
                <tr>
                    <th class="bg-light">Keterangan</th>
                    <td><?= e($payload['x']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th class="bg-light">Waktu Penerbitan Cetak</th>
                    <td class="font-monospace"><?= e($payload['d'] ?? '-') ?> WITA</td>
                </tr>
            </tbody>
        </table>
        <?php else: ?>
        <div class="alert alert-danger py-2 px-3 small mb-3">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Tautan QR Code tidak valid, tidak lengkap, atau telah dimodifikasi. Pastikan Anda memindai QR Code langsung dari dokumen resmi yang dicetak melalui SIPA Kabupaten Tapin.
        </div>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="<?= site_url('login') ?>" class="btn btn-outline-primary btn-sm px-4">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke SIPA
            </a>
        </div>
    </div>
</div>
</body>
</html>
