<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-activity text-primary"></i>
            Log Aktivitas &amp; Audit Trail
        </h1>
        <p class="page-subtitle text-muted mb-0">
            Pemantauan jejak audit seluruh aktivitas pengguna, login, verifikasi, perubahan pengaturan, dan pemeliharaan sistem.
        </p>
    </div>
    <div>
        <?php
        $qs = http_build_query(array_filter($filters));
        $exportUrl = site_url('sistem/audit_log_export') . ($qs ? '?' . $qs : '');
        ?>
        <a href="<?= $exportUrl ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
        </a>
    </div>
</div>

<!-- Ringkasan KPI -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Total Catatan (Filter)</small>
                <h4 class="mb-0 mt-1 fw-bold text-primary"><?= number_format($total) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Aktivitas Hari Ini</small>
                <h4 class="mb-0 mt-1 fw-bold text-success"><?= number_format($todayCount) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Login Gagal (7 Hari Terakhir)</small>
                <h4 class="mb-0 mt-1 fw-bold text-danger"><?= number_format($failCount) ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?= site_url('sistem/audit_log') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Cari (User / Keterangan / IP)</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Ketik kata kunci...">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Aksi</label>
                <select name="aksi" class="form-select form-select-sm">
                    <option value="">Semua Aksi</option>
                    <?php foreach ($aksiList as $a): ?>
                        <option value="<?= e($a->aksi) ?>" <?= $filters['aksi'] === $a->aksi ? 'selected' : '' ?>><?= e($a->aksi) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Modul</label>
                <select name="modul" class="form-select form-select-sm">
                    <option value="">Semua Modul</option>
                    <?php foreach ($modulList as $m): ?>
                        <option value="<?= e($m->modul) ?>" <?= $filters['modul'] === $m->modul ? 'selected' : '' ?>><?= e($m->modul) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm w-100" title="Filter"><i class="bi bi-search"></i></button>
                <a href="<?= site_url('sistem/audit_log') ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Audit Log -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" style="width: 155px;">Waktu</th>
                    <th style="width: 175px;">Pengguna</th>
                    <th style="width: 140px;">Aksi</th>
                    <th style="width: 105px;">Modul</th>
                    <th>Keterangan</th>
                    <th class="pe-3" style="width: 125px;">IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Tidak ada catatan audit log sesuai filter.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($rows as $r):
                        $aksiLower = strtolower((string) $r->aksi);
                        $badgeCls = 'bg-secondary-subtle text-secondary';
                        if (strpos($aksiLower, 'fail') !== FALSE || strpos($aksiLower, 'delete') !== FALSE || strpos($aksiLower, 'hapus') !== FALSE || strpos($aksiLower, 'rollback') !== FALSE) {
                            $badgeCls = 'bg-danger-subtle text-danger';
                        } elseif (strpos($aksiLower, 'login') !== FALSE || strpos($aksiLower, 'approve') !== FALSE || strpos($aksiLower, 'pull') !== FALSE || strpos($aksiLower, 'backup') !== FALSE) {
                            $badgeCls = 'bg-success-subtle text-success';
                        } elseif (strpos($aksiLower, 'update') !== FALSE || strpos($aksiLower, 'maintenance') !== FALSE || strpos($aksiLower, 'reset') !== FALSE) {
                            $badgeCls = 'bg-warning-subtle text-dark';
                        }
                    ?>
                    <tr>
                        <td class="ps-3 font-monospace text-muted" style="font-size: 12px;"><?= e($r->created_at) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= e($r->nama_lengkap ?: ($r->username ?: 'Sistem/Tamu')) ?></div>
                            <?php if (!empty($r->username)): ?>
                                <small class="text-muted">@<?= e($r->username) ?><?= !empty($r->role) ? ' &bull; ' . e($r->role) : '' ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $badgeCls ?> border"><?= e($r->aksi) ?></span></td>
                        <td class="text-muted"><?= e($r->modul ?: '-') ?></td>
                        <td><?= e($r->keterangan ?: '-') ?></td>
                        <td class="pe-3 font-monospace text-muted" style="font-size: 12px;"><?= e($r->ip_address ?: '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2.5 px-3 small">
        <div class="text-muted">Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= number_format($total) ?> log)</div>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php
                $baseParams = array_filter($filters);
                $prevUrl = site_url('sistem/audit_log') . '?' . http_build_query(array_merge($baseParams, ['page' => max(1, $page - 1)]));
                $nextUrl = site_url('sistem/audit_log') . '?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $page + 1)]));
                ?>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $prevUrl ?>">&laquo; Sebelumnya</a></li>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $nextUrl ?>">Berikutnya &raquo;</a></li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>
