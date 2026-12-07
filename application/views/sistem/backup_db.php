<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-database-fill-down text-primary"></i>
            Backup Database MySQL
        </h1>
        <p class="page-subtitle text-muted mb-0">
            Cadangkan &amp; unduh seluruh tabel database SIPA secara instan (pure PHP MySQLi, tanpa perlu <code>exec</code> / <code>mysqldump</code>).
        </p>
    </div>
    <div>
        <form method="post" action="<?= site_url('sistem/backup_db_create') ?>" class="d-inline" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerHTML='<span class=\'spinner-border spinner-border-sm me-1\'></span> Memproses Backup...';">
            <?= csrf_input() ?>
            <button type="submit" class="btn btn-primary btn-sm fw-semibold" <?= empty($writable) ? 'disabled' : '' ?>>
                <i class="bi bi-cloud-arrow-down-fill me-1"></i> Buat Backup Database Sekarang
            </button>
        </form>
    </div>
</div>

<?php if (empty($writable)): ?>
<div class="alert alert-danger border-0 shadow-sm small mb-4">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>
    Direktori <code>application/backups/db/</code> belum dapat ditulisi oleh user web server. Pastikan izin folder <code>application/backups/</code> dimiliki oleh user web server (mis. <code>www</code>).
</div>
<?php endif; ?>

<!-- Statistik Database -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Nama Database</small>
                <h5 class="mb-0 mt-1 fw-bold text-primary font-monospace"><?= e($dbStats['db_name'] ?: '-') ?></h5>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Jumlah Tabel</small>
                <h4 class="mb-0 mt-1 fw-bold text-info"><?= (int) $dbStats['tables'] ?> Tabel</h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Ukuran Database</small>
                <h4 class="mb-0 mt-1 fw-bold text-success"><?= e($dbStats['size_human']) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">File Tersimpan</small>
                <h4 class="mb-0 mt-1 fw-bold text-warning"><?= count($backups) ?> / 10</h4>
                <small class="text-muted"><?= $hasGzip ? 'Kompresi GZIP aktif (.sql.gz)' : 'Format SQL (.sql)' ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Daftar File Backup -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-archive me-1 text-primary"></i> Daftar Arsip Backup Database</h6>
        <small class="text-muted">Disimpan aman di <code>application/backups/db/</code> (terproteksi .htaccess)</small>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Nama File</th>
                    <th style="width: 120px;">Ukuran</th>
                    <th style="width: 180px;">Waktu Dibuat</th>
                    <th class="text-end pe-3" style="width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        Belum ada arsip backup database. Klik <strong>"Buat Backup Database Sekarang"</strong> di atas.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($backups as $b): ?>
                    <tr>
                        <td class="ps-3 font-monospace fw-semibold text-dark">
                            <i class="bi bi-file-earmark-zip-fill text-primary me-1"></i><?= e($b['filename']) ?>
                        </td>
                        <td class="text-muted"><?= e($b['size_human']) ?></td>
                        <td class="text-muted font-monospace" style="font-size: 12px;"><?= e($b['date']) ?></td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1">
                                <a href="<?= site_url('sistem/backup_db_download/' . rawurlencode($b['filename'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download me-1"></i> Unduh
                                </a>
                                <form method="post" action="<?= site_url('sistem/backup_db_delete') ?>" class="d-inline" onsubmit="return confirm('Hapus file backup <?= e($b['filename']) ?>?');">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
