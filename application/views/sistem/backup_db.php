<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-database-fill-down text-primary"></i>
            Backup &amp; Restore Database MySQL
        </h1>
        <p class="page-subtitle text-muted mb-0">
            Cadangkan, unduh, dan pulihkan seluruh tabel database SIPA secara instan (pure PHP MySQLi, tanpa perlu <code>exec</code> / <code>mysqldump</code>).
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-warning text-dark btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUploadRestore">
            <i class="bi bi-upload me-1"></i> Upload &amp; Restore SQL
        </button>
        <form method="post" action="<?= site_url('sistem/backup_db_create') ?>" class="d-inline" data-loading-text="Sedang mengekspor seluruh tabel database ke arsip backup...">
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
                <small class="text-muted fw-semibold text-uppercase d-block">Arsip Tersimpan</small>
                <h4 class="mb-0 mt-1 fw-bold text-warning"><?= count($backups) ?> / 12</h4>
                <small class="text-muted"><?= $hasGzip ? 'Kompresi GZIP aktif (.sql.gz)' : 'Format SQL (.sql)' ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Info Keamanan Restore -->
<div class="alert alert-info border-0 shadow-sm small d-flex align-items-start gap-2 mb-4">
    <i class="bi bi-shield-lock-fill fs-5 text-primary flex-shrink-0 mt-0.5"></i>
    <div>
        <strong>Proteksi Restore Database:</strong> Setiap aksi <em>Restore</em> wajib memasukkan kata konfirmasi <code>RESTORE</code> dan <strong>Password Administrator</strong>. Sebelum menimpa database, sistem otomatis membuat <strong>Safety Backup</strong> (<code>db_pre_restore_...</code>) terlebih dahulu.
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
                    <th class="text-end pe-3" style="width: 280px;">Aksi</th>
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
                            <?php if (strpos($b['filename'], 'db_pre_restore_') === 0): ?>
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle ms-1" style="font-size:10px;">Safety Backup</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><?= e($b['size_human']) ?></td>
                        <td class="text-muted font-monospace" style="font-size: 12px;"><?= e($b['date']) ?></td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-warning text-dark btn-restore-archive"
                                        data-filename="<?= e($b['filename']) ?>"
                                        data-date="<?= e($b['date']) ?>"
                                        title="Pulihkan Database dari Arsip Ini">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Restore
                                </button>
                                <a href="<?= site_url('sistem/backup_db_download/' . rawurlencode($b['filename'])) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download me-1"></i> Unduh
                                </a>
                                <form method="post" action="<?= site_url('sistem/backup_db_delete') ?>" class="d-inline" data-confirm="Hapus file backup <?= e($b['filename']) ?>?">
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

<!-- Form Tersembunyi untuk Restore Arsip -->
<form id="formRestoreArchive" method="post" action="<?= site_url('sistem/backup_db_restore') ?>" class="d-none" data-loading-text="Membuat safety backup & memulihkan database dari arsip... Jangan tutup halaman ini.">
    <?= csrf_input() ?>
    <input type="hidden" name="mode" value="archive">
    <input type="hidden" name="filename" id="restoreArchiveFilename" value="">
    <input type="hidden" name="confirm_text" id="restoreArchiveConfirm" value="">
    <input type="hidden" name="password" id="restoreArchivePassword" value="">
</form>

<!-- Modal Upload & Restore File SQL -->
<div class="modal fade" id="modalUploadRestore" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning-subtle">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-upload text-warning"></i> Upload &amp; Restore Database (.sql / .sql.gz)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formRestoreUpload" method="post" action="<?= site_url('sistem/backup_db_restore') ?>" enctype="multipart/form-data" data-loading-text="Mengunggah file, membuat safety backup, dan merestore database... Jangan tutup halaman ini.">
                <?= csrf_input() ?>
                <input type="hidden" name="mode" value="upload">
                <div class="modal-body">
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Perhatian:</strong> Restore akan menimpa tabel dan data database saat ini. Sistem akan otomatis membuat <em>Safety Backup</em> terlebih dahulu sebelum mengeksekusi file SQL.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih File Backup Database <span class="text-danger">*</span></label>
                        <input type="file" name="sql_file" id="inpUploadSql" class="form-control form-control-sm" accept=".sql,.gz,.sql.gz" required>
                        <div class="form-text small">Format didukung: <code>.sql</code> atau <code>.sql.gz</code> (batas server: <?= e(ini_get('upload_max_filesize') ?: 'N/A') ?>).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ketik <code>RESTORE</code> untuk Konfirmasi <span class="text-danger">*</span></label>
                        <input type="text" name="confirm_text" class="form-control form-control-sm font-monospace" placeholder="RESTORE" required autocomplete="off">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Password Administrator <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Masukkan password login Anda" required autocomplete="current-password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Jalankan Restore Database
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-restore-archive').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var filename = btn.getAttribute('data-filename');
            var dateStr  = btn.getAttribute('data-date') || '';

            var res = await Swal.fire({
                title: 'Konfirmasi Restore Database',
                html: '<div class="text-start small">'
                    + '<p class="mb-2">Database akan dipulihkan dari arsip:</p>'
                    + '<div class="p-2 bg-light border rounded font-monospace fw-semibold mb-2">' + filename + ' <span class="text-muted fw-normal">(' + dateStr + ')</span></div>'
                    + '<p class="text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Seluruh tabel saat ini akan ditimpa. Sistem otomatis membuat <strong>Safety Backup</strong> terlebih dahulu.</p>'
                    + '<label class="form-label fw-semibold mb-1">1. Ketik <code>RESTORE</code>:</label>'
                    + '<input id="swalRestoreConfirm" type="text" class="form-control form-control-sm font-monospace mb-2" placeholder="RESTORE" autocomplete="off">'
                    + '<label class="form-label fw-semibold mb-1">2. Password Administrator:</label>'
                    + '<input id="swalRestorePass" type="password" class="form-control form-control-sm" placeholder="Password login Anda" autocomplete="current-password">'
                    + '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i> Ya, Restore Sekarang',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                preConfirm: function () {
                    var c = (document.getElementById('swalRestoreConfirm').value || '').trim().toUpperCase();
                    var p = document.getElementById('swalRestorePass').value || '';
                    if (c !== 'RESTORE') {
                        Swal.showValidationMessage('Anda wajib mengetik kata RESTORE dengan benar.');
                        return false;
                    }
                    if (!p) {
                        Swal.showValidationMessage('Password administrator wajib diisi.');
                        return false;
                    }
                    return { confirm: c, password: p };
                }
            });

            if (!res.isConfirmed || !res.value) return;

            document.getElementById('restoreArchiveFilename').value = filename;
            document.getElementById('restoreArchiveConfirm').value  = res.value.confirm;
            document.getElementById('restoreArchivePassword').value = res.value.password;

            if (typeof window.sipaShowLoading === 'function') {
                window.sipaShowLoading('Sedang Merestore Database...', 'Membuat safety backup & memulihkan database dari ' + filename + '. Mohon tunggu dan jangan tutup halaman ini.');
            }
            document.getElementById('formRestoreArchive').submit();
        });
    });
});
</script>
