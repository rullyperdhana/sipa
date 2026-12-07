<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-cloud-arrow-down-fill text-primary"></i>
            Pembaruan Sistem &amp; Rollback (GitHub)
        </h1>
        <p class="page-subtitle text-muted mb-0">
            Mode Aman Tanpa Shell (GitHub API + ZIP + Auto Backup Snapshot) — tidak memerlukan <code>proc_open</code> / <code>exec</code> di VPS.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUpdaterSettings">
            <i class="bi bi-gear me-1"></i> Pengaturan Repo
        </button>
        <a href="<?= site_url('dokumentasi') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-journal-code me-1"></i> Changelog
        </a>
        <?php if (!empty($env['ready'])): ?>
        <button type="button" class="btn btn-primary btn-sm" id="btnCheckUpdate">
            <i class="bi bi-arrow-repeat me-1"></i> Cek Pembaruan GitHub
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($env['ready'])): ?>
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-start gap-3 p-3 mb-4">
    <i class="bi bi-exclamation-octagon-fill fs-4 mt-0.5"></i>
    <div>
        <h6 class="fw-bold mb-1">Lingkungan PHP Server Belum Siap</h6>
        <p class="mb-2 small"><?= e($env['error'] ?? 'Ekstensi PHP cURL / ZipArchive atau izin tulis direktori belum terpenuhi.') ?></p>
        <div class="small text-muted">
            Pastikan ekstensi PHP <code>curl</code> dan <code>zip</code> aktif, serta user web server memiliki izin tulis pada direktori aplikasi &amp; <code>application/backups/</code>.
        </div>
    </div>
</div>
<?php else: ?>

<!-- Ringkasan Status -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Versi Terpasang</small>
                <div class="d-flex align-items-baseline gap-2 mt-1">
                    <h4 class="mb-0 fw-bold text-primary">v<?= e($appVersion) ?></h4>
                    <code class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= e($localState['commit_short'] ?: '-') ?></code>
                </div>
                <small class="text-muted d-block mt-1 text-truncate">
                    Repo: <strong><?= e($cfg['repo']) ?></strong> (<?= e($cfg['branch']) ?>)
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-secondary" id="cardSyncStatus">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Status GitHub</small>
                <h5 class="mb-0 mt-1 fw-bold text-secondary" id="statSyncText">Belum Diperiksa</h5>
                <small class="text-muted d-block mt-1">
                    Remote HEAD: <code id="statRemoteShort">-</code>
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Backup Snapshot Lokal</small>
                <h5 class="mb-0 mt-1 fw-bold text-info"><?= count($snapshots) ?> Snapshot</h5>
                <small class="text-muted d-block mt-1">
                    Otomatis dibuat sebelum update (maks. 5)
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Mode Keamanan</small>
                <h6 class="mb-0 mt-1 fw-bold text-success">
                    <i class="bi bi-shield-check me-1"></i>Tanpa Shell (API+ZIP)
                </h6>
                <small class="text-muted d-block mt-1">
                    cURL &amp; ZipArchive aktif &bull; <?= $cfg['has_token'] ? 'Token terpasang' : 'Repo publik' ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Panel Aksi Update & Output Console -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-github text-dark"></i>
                    Panel Kontrol Pembaruan
                </h6>
                <span class="badge bg-light text-secondary border font-monospace"><?= e($cfg['repo']) ?>@<?= e($cfg['branch']) ?></span>
            </div>
            <div class="card-body">
                <div class="p-3 bg-light rounded border mb-3 small">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted fw-semibold">Status Terpasang di Server:</span>
                        <code class="text-primary fw-bold">v<?= e($appVersion) ?> (<?= e($localState['commit_short'] ?: '-') ?>)</code>
                    </div>
                    <div class="fw-semibold text-dark"><?= e($localState['commit_message']) ?></div>
                    <?php if (($localState['updated_at'] ?? '-') !== '-'): ?>
                    <div class="text-muted mt-1" style="font-size: 12px;">
                        <i class="bi bi-person me-1"></i><?= e($localState['updated_by']) ?>
                        <span class="mx-1">&bull;</span>
                        <i class="bi bi-clock me-1"></i><?= e($localState['updated_at']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Area hasil pengecekan update baru -->
                <div id="incomingContainer" class="d-none mb-3"></div>
                <div id="sqlWarningContainer" class="d-none mb-3"></div>

                <!-- Tombol Aksi -->
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-success fw-semibold" id="btnPullUpdate">
                        <i class="bi bi-cloud-download-fill me-1"></i> Tarik Update Sekarang
                    </button>

                    <?php if (!empty($snapshots)): $latestSnap = $snapshots[0]; ?>
                    <button type="button"
                            class="btn btn-outline-danger fw-semibold btn-rollback-snapshot"
                            data-file="<?= e($latestSnap['filename']) ?>"
                            data-label="<?= e($latestSnap['version'] . ' (' . $latestSnap['short_hash'] . ') - ' . $latestSnap['date']) ?>">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Rollback Cepat (<?= e($latestSnap['version']) ?>)
                    </button>
                    <?php endif; ?>
                </div>

                <div class="mt-3 pt-3 border-top small text-muted">
                    <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                    <strong>File Dilindungi (Tidak Pernah Ditimpa):</strong>
                    <span class="font-monospace" style="font-size: 11.5px;">database.php, database.local.php, .env, .htaccess, uploads/, logs/, cache/, backups/</span>.
                    <div class="mt-1">Rollback mengembalikan file kode aplikasi (PHP/JS/CSS), bukan perubahan struktur tabel database.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-dark text-light py-3 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-semibold font-monospace small d-flex align-items-center gap-2">
                    <i class="bi bi-terminal-fill text-success"></i>
                    Log Proses Pembaruan &amp; Rollback
                </h6>
                <button type="button" class="btn btn-outline-light btn-sm py-0 px-2" id="btnClearConsole" style="font-size: 11px;">
                    Bersihkan
                </button>
            </div>
            <div class="card-body bg-dark p-3 rounded-bottom">
                <pre id="updaterConsole" class="text-light font-monospace small mb-0" style="min-height: 230px; max-height: 310px; overflow-y: auto; white-space: pre-wrap; word-break: break-word;">Siap (Mode Aman GitHub API + ZIP).
Klik "Cek Pembaruan GitHub" untuk memeriksa commit terbaru dari <?= e($cfg['repo']) ?> (branch <?= e($cfg['branch']) ?>).</pre>
            </div>
        </div>
    </div>
</div>

<!-- Tab Snapshot Lokal, Commit GitHub, dan Riwayat Eksekusi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom-0 pt-3 px-3 pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-snapshots" type="button" role="tab">
                    <i class="bi bi-archive-fill text-primary me-1"></i>
                    Backup Snapshot Lokal (Rollback)
                    <span class="badge bg-primary-subtle text-primary ms-1"><?= count($snapshots) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-commits-btn" data-bs-toggle="tab" data-bs-target="#tab-commits" type="button" role="tab">
                    <i class="bi bi-github text-dark me-1"></i>
                    Riwayat Commit GitHub
                    <span class="badge bg-secondary-subtle text-secondary ms-1" id="badgeCommitCount">0</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-history" type="button" role="tab">
                    <i class="bi bi-list-check text-secondary me-1"></i>
                    Riwayat Eksekusi
                    <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($history) ?></span>
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content">
            <!-- Tab 1: Backup Snapshot Lokal -->
            <div class="tab-pane fade show active" id="tab-snapshots" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Nama File Snapshot</th>
                                <th style="width: 110px;">Versi</th>
                                <th style="width: 110px;">Commit</th>
                                <th style="width: 110px;">Ukuran</th>
                                <th style="width: 170px;">Waktu Backup</th>
                                <th class="text-end pe-3" style="width: 210px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($snapshots)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada backup snapshot lokal. Snapshot akan otomatis dibuat setiap kali Anda menarik update baru.
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($snapshots as $s): ?>
                                <tr>
                                    <td class="ps-3 font-monospace fw-semibold text-dark"><?= e($s['filename']) ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= e($s['version']) ?></span></td>
                                    <td><code><?= e($s['short_hash']) ?></code></td>
                                    <td class="text-muted"><?= e($s['size_human']) ?></td>
                                    <td class="text-muted font-monospace" style="font-size: 12px;"><?= e($s['date']) ?></td>
                                    <td class="text-end pe-3">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-rollback-snapshot"
                                                    data-file="<?= e($s['filename']) ?>"
                                                    data-label="<?= e($s['version'] . ' (' . $s['short_hash'] . ') - ' . $s['date']) ?>">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Pulihkan
                                            </button>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary btn-delete-snapshot"
                                                    data-file="<?= e($s['filename']) ?>"
                                                    title="Hapus Snapshot">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Daftar Commit GitHub (diisi lewat Cek Pembaruan) -->
            <div class="tab-pane fade" id="tab-commits" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 110px;">Commit</th>
                                <th>Pesan Perubahan</th>
                                <th style="width: 160px;">Author</th>
                                <th style="width: 170px;">Waktu</th>
                                <th class="text-end pe-3" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="githubCommitsBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Klik tombol <strong>"Cek Pembaruan GitHub"</strong> di atas untuk memuat daftar 15 commit terbaru dari GitHub.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 3: Riwayat Eksekusi -->
            <div class="tab-pane fade" id="tab-history" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 160px;">Waktu</th>
                                <th style="width: 110px;">Aksi</th>
                                <th>Perubahan Commit / Snapshot</th>
                                <th style="width: 160px;">Admin</th>
                                <th style="width: 100px;">Status</th>
                                <th class="text-end pe-3" style="width: 110px;">Log</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pembaruan atau rollback yang tercatat.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($history as $h): ?>
                                <tr>
                                    <td class="ps-3 font-monospace text-muted" style="font-size: 12px;"><?= e($h['timestamp'] ?? '-') ?></td>
                                    <td>
                                        <?php if (($h['action'] ?? '') === 'rollback'): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>ROLLBACK
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-cloud-download me-1"></i>PULL
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-monospace">
                                        <code><?= e(substr($h['from_hash'] ?? '', 0, 7) ?: 'init') ?></code>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                        <code><?= e(strlen($h['to_hash'] ?? '') > 20 ? substr($h['to_hash'], 0, 7) : ($h['to_hash'] ?: '-')) ?></code>
                                        <span class="text-muted ms-1">(<?= e($h['branch'] ?? 'main') ?>)</span>
                                    </td>
                                    <td><?= e($h['user_name'] ?? 'Admin') ?></td>
                                    <td>
                                        <?php if (!empty($h['success'])): ?>
                                            <span class="badge bg-success">Berhasil</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Gagal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary btn-view-log"
                                                data-log="<?= e($h['log'] ?? 'Tidak ada log.') ?>">
                                            <i class="bi bi-terminal"></i> Log
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Modal Pengaturan Repositori GitHub -->
<div class="modal fade" id="modalUpdaterSettings" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-github"></i> Pengaturan Repositori GitHub
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Repositori (<code>owner/repo</code>)</label>
                    <input type="text" class="form-control form-control-sm font-monospace" id="inpRepo" value="<?= e($cfg['repo']) ?>" placeholder="rullyperdhana/sipa">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Branch Target</label>
                    <input type="text" class="form-control form-control-sm font-monospace" id="inpBranch" value="<?= e($cfg['branch']) ?>" placeholder="main">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">
                        GitHub Personal Access Token <span class="text-muted fw-normal">(Opsional — wajib jika repo Private)</span>
                    </label>
                    <input type="password" class="form-control form-control-sm font-monospace" id="inpToken" placeholder="<?= $cfg['has_token'] ? '•••••••••••••••• (Token tersimpan — biarkan kosong jika tidak diubah)' : 'ghp_... atau github_pat_...' ?>" autocomplete="new-password">
                    <div class="form-text small">
                        Gunakan <em>Fine-grained PAT</em> dengan izin <strong>Contents: Read-only</strong> saja. Disimpan lokal di server (tidak ter-commit ke Git).
                    </div>
                </div>
                <?php if ($cfg['has_token']): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="chkClearToken" value="1">
                    <label class="form-check-label small text-danger" for="chkClearToken">Hapus token yang tersimpan</label>
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" id="btnSaveSettings">
                    <i class="bi bi-save me-1"></i> Simpan Pengaturan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const consoleEl = document.getElementById('updaterConsole');
    const incomingEl = document.getElementById('incomingContainer');
    const sqlWarnEl = document.getElementById('sqlWarningContainer');

    function setConsole(text) {
        if (consoleEl) {
            consoleEl.textContent = text;
            consoleEl.scrollTop = consoleEl.scrollHeight;
        }
    }

    function getCsrf() {
        const metaName = document.querySelector('meta[name="csrf-name"]');
        const metaHash = document.querySelector('meta[name="csrf-token"]');
        return {
            name: (window.appConfig && window.appConfig.csrfName) || (metaName ? metaName.getAttribute('content') : 'rkbmd_csrf_token'),
            hash: (window.appConfig && window.appConfig.csrfHash) || (metaHash ? metaHash.getAttribute('content') : '')
        };
    }

    function syncCsrf(data) {
        if (!data || !data.csrfHash) return;
        if (window.appConfig) {
            window.appConfig.csrfHash = data.csrfHash;
            if (data.csrfName) window.appConfig.csrfName = data.csrfName;
        }
        const metaHash = document.querySelector('meta[name="csrf-token"]');
        if (metaHash) metaHash.setAttribute('content', data.csrfHash);
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    async function postUpdater(url, payload) {
        const csrf = getCsrf();
        const formData = new FormData();
        formData.append(csrf.name, csrf.hash);
        Object.keys(payload || {}).forEach(function (k) {
            formData.append(k, payload[k]);
        });

        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const data = await res.json();
        syncCsrf(data);
        return data;
    }

    const btnClear = document.getElementById('btnClearConsole');
    if (btnClear) {
        btnClear.addEventListener('click', function () {
            setConsole('Console dibersihkan.');
        });
    }

    // 0. Simpan Pengaturan Repositori
    const btnSaveSettings = document.getElementById('btnSaveSettings');
    if (btnSaveSettings) {
        btnSaveSettings.addEventListener('click', async function () {
            btnSaveSettings.disabled = true;
            try {
                const data = await postUpdater('<?= site_url('updater/save_settings') ?>', {
                    repo: document.getElementById('inpRepo').value,
                    branch: document.getElementById('inpBranch').value,
                    token: document.getElementById('inpToken').value,
                    clear_token: (document.getElementById('chkClearToken') && document.getElementById('chkClearToken').checked) ? '1' : '0'
                });
                if (data.success) {
                    await Swal.fire('Tersimpan', data.message, 'success');
                    window.location.reload();
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            } catch (err) {
                Swal.fire('Kesalahan', 'Gagal menyimpan pengaturan.', 'error');
            } finally {
                btnSaveSettings.disabled = false;
            }
        });
    }

    // 1. Cek Pembaruan GitHub via REST API
    const btnCheck = document.getElementById('btnCheckUpdate');
    if (btnCheck) {
        btnCheck.addEventListener('click', async function () {
            const origHtml = btnCheck.innerHTML;
            btnCheck.disabled = true;
            btnCheck.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memeriksa...';
            setConsole('Menghubungi GitHub REST API...');
            if (typeof window.sipaShowLoading === 'function') {
                window.sipaShowLoading('Memeriksa Pembaruan...', 'Menghubungi repositori GitHub untuk memeriksa commit terbaru.');
            }

            try {
                const data = await postUpdater('<?= site_url('updater/check') ?>', {});
                if (typeof window.sipaHideLoading === 'function') window.sipaHideLoading();
                setConsole(data.log || data.message);

                if (!data.success) {
                    Swal.fire('Gagal Memeriksa', data.message, 'error');
                    return;
                }

                const syncText = document.getElementById('statSyncText');
                const remoteShort = document.getElementById('statRemoteShort');
                const syncCard = document.getElementById('cardSyncStatus');

                if (remoteShort && data.latest) remoteShort.textContent = data.latest.short_hash;
                if (syncText) {
                    syncCard.classList.remove('border-secondary', 'border-success', 'border-warning');
                    if (data.is_up_to_date) {
                        syncText.textContent = 'Sudah Terbaru';
                        syncText.className = 'mb-0 mt-1 fw-bold text-success';
                        syncCard.classList.add('border-success');
                    } else {
                        syncText.textContent = (data.behind > 0 ? data.behind + ' Update Tersedia' : 'Tersedia Update');
                        syncText.className = 'mb-0 mt-1 fw-bold text-warning';
                        syncCard.classList.add('border-warning');
                    }
                }

                if (incomingEl) {
                    if (!data.is_up_to_date && data.incoming && data.incoming.length > 0) {
                        let html = '<div class="alert alert-info py-2 px-3 small mb-0">';
                        html += '<div class="fw-bold mb-1"><i class="bi bi-stars me-1"></i> ' + data.incoming.length + ' Commit Baru Tersedia di GitHub:</div>';
                        html += '<ul class="mb-0 ps-3" style="max-height: 150px; overflow-y: auto;">';
                        data.incoming.forEach(function (c) {
                            html += '<li><code>' + escapeHtml(c.short_hash) + '</code> — ' + escapeHtml(c.message) + ' <span class="text-muted">(' + escapeHtml(c.author) + ')</span></li>';
                        });
                        html += '</ul></div>';
                        incomingEl.innerHTML = html;
                        incomingEl.classList.remove('d-none');
                    } else if (data.is_up_to_date) {
                        incomingEl.innerHTML = '<div class="alert alert-success py-2 px-3 small mb-0"><i class="bi bi-check-circle-fill me-1"></i> Aplikasi sudah menggunakan versi terbaru dari GitHub.</div>';
                        incomingEl.classList.remove('d-none');
                    }
                }

                if (sqlWarnEl) {
                    if (data.sql_changed && data.sql_changed.length > 0) {
                        let sHtml = '<div class="alert alert-warning py-2 px-3 small mb-0">';
                        sHtml += '<div class="fw-bold mb-1"><i class="bi bi-database-exclamation me-1"></i> Pembaruan Menyertakan File SQL:</div>';
                        sHtml += '<ul class="mb-0 ps-3 font-monospace" style="font-size: 11.5px;">';
                        data.sql_changed.forEach(function (f) {
                            sHtml += '<li>' + escapeHtml(f) + '</li>';
                        });
                        sHtml += '</ul><div class="mt-1">Jalankan migrasi database bila diperlukan setelah update.</div></div>';
                        sqlWarnEl.innerHTML = sHtml;
                        sqlWarnEl.classList.remove('d-none');
                    } else {
                        sqlWarnEl.classList.add('d-none');
                        sqlWarnEl.innerHTML = '';
                    }
                }

                // Isi tabel Riwayat Commit GitHub
                const commitsBody = document.getElementById('githubCommitsBody');
                const badgeCount = document.getElementById('badgeCommitCount');
                if (commitsBody && Array.isArray(data.commits)) {
                    if (badgeCount) badgeCount.textContent = data.commits.length;
                    let rows = '';
                    data.commits.forEach(function (c, idx) {
                        rows += '<tr class="' + (c.is_current ? 'table-primary' : '') + '">';
                        rows += '<td class="ps-3 font-monospace"><span class="badge ' + (c.is_current ? 'bg-primary' : 'bg-light text-dark border') + '">' + escapeHtml(c.short_hash) + '</span></td>';
                        rows += '<td><div class="fw-semibold text-dark">' + escapeHtml(c.message) + '</div>';
                        if (c.is_current) {
                            rows += '<span class="badge bg-success-subtle text-success border border-success-subtle mt-1" style="font-size:10.5px;"><i class="bi bi-check-circle-fill me-1"></i>Terpasang</span>';
                        } else if (idx === 0) {
                            rows += '<span class="badge bg-info-subtle text-info border border-info-subtle mt-1" style="font-size:10.5px;"><i class="bi bi-stars me-1"></i>Terbaru di GitHub</span>';
                        }
                        rows += '</td>';
                        rows += '<td class="text-muted">' + escapeHtml(c.author) + '</td>';
                        rows += '<td class="text-muted font-monospace" style="font-size:12px;">' + escapeHtml(c.date) + '</td>';
                        rows += '<td class="text-end pe-3">';
                        if (c.is_current) {
                            rows += '<span class="text-muted fst-italic">Aktif</span>';
                        } else {
                            const btnCls = idx === 0 ? 'btn-outline-primary' : 'btn-outline-danger';
                            const btnTxt = idx === 0 ? '<i class="bi bi-cloud-download me-1"></i> Pasang' : '<i class="bi bi-arrow-counterclockwise me-1"></i> Rollback';
                            rows += '<button type="button" class="btn btn-sm ' + btnCls + ' btn-rollback-commit" data-hash="' + escapeHtml(c.hash) + '" data-short="' + escapeHtml(c.short_hash) + '" data-label="' + escapeHtml(c.message) + '">' + btnTxt + '</button>';
                        }
                        rows += '</td></tr>';
                    });
                    commitsBody.innerHTML = rows || '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada commit.</td></tr>';
                    bindCommitRollbackButtons();
                }
            } catch (err) {
                setConsole('Error koneksi: ' + err.message);
                Swal.fire('Kesalahan', 'Gagal menghubungi endpoint pengecekan update.', 'error');
            } finally {
                btnCheck.disabled = false;
                btnCheck.innerHTML = origHtml;
            }
        });
    }

    // 2. Tarik Update Sekarang (Auto Backup Snapshot + Download ZIP)
    const btnPull = document.getElementById('btnPullUpdate');
    if (btnPull) {
        btnPull.addEventListener('click', async function () {
            const { value: password } = await Swal.fire({
                title: 'Konfirmasi Tarik Update',
                html: '<p class="small text-muted mb-2">Sistem akan otomatis membuat <strong>Backup Snapshot ZIP</strong> terlebih dahulu sebelum mengunduh dan menerapkan versi terbaru dari GitHub.</p><p class="small text-muted mb-0">Masukkan password administrator untuk melanjutkan:</p>',
                input: 'password',
                inputPlaceholder: 'Password Administrator',
                inputAttributes: { autocomplete: 'current-password' },
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-cloud-download me-1"></i> Backup &amp; Tarik Update',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#198754',
                inputValidator: function (value) {
                    if (!value) return 'Password wajib diisi!';
                }
            });

            if (!password) return;

            btnPull.disabled = true;
            setConsole('Membuat backup snapshot & mengunduh paket terbaru dari GitHub... Mohon tunggu.');
            if (typeof window.sipaShowLoading === 'function') {
                window.sipaShowLoading('Menarik Update dari GitHub...', 'Membuat backup snapshot lokal, mengunduh arsip ZIP, dan menerapkan pembaruan. Jangan tutup halaman ini.');
            }

            try {
                const data = await postUpdater('<?= site_url('updater/pull') ?>', { password: password });
                if (typeof window.sipaHideLoading === 'function') window.sipaHideLoading();
                setConsole(data.log || data.message);

                if (data.success) {
                    let extraMsg = '';
                    if (data.sql_changed && data.sql_changed.length > 0) {
                        extraMsg = '<div class="alert alert-warning small text-start mt-2 mb-0"><strong>Catatan SQL:</strong> Ada ' + data.sql_changed.length + ' file .sql di dalam paket update ini.</div>';
                    }
                    await Swal.fire({
                        title: 'Update Berhasil!',
                        html: '<p class="mb-1">' + escapeHtml(data.message) + '</p>' + extraMsg,
                        icon: 'success',
                        confirmButtonText: 'Muat Ulang Halaman'
                    });
                    window.location.reload();
                } else {
                    Swal.fire('Update Gagal', data.message, 'error');
                }
            } catch (err) {
                setConsole('Error: ' + err.message);
                Swal.fire('Kesalahan', 'Gagal menjalankan proses pembaruan.', 'error');
            } finally {
                btnPull.disabled = false;
            }
        });
    }

    // 3A. Rollback dari Backup Snapshot Lokal
    document.querySelectorAll('.btn-rollback-snapshot').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const filename = btn.getAttribute('data-file');
            const label = btn.getAttribute('data-label') || filename;

            const { value: password } = await Swal.fire({
                title: 'Konfirmasi Rollback Snapshot',
                html: '<div class="text-start small">'
                    + '<p class="mb-2">Aplikasi akan dipulihkan dari backup snapshot lokal:</p>'
                    + '<div class="p-2 bg-light rounded border mb-2 fw-semibold font-monospace">' + escapeHtml(label) + '</div>'
                    + '<p class="text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Rollback hanya mengembalikan file kode (PHP/JS/CSS), tidak mengubah data atau struktur tabel database.</p>'
                    + '<p class="text-muted mb-0">Masukkan password administrator untuk melanjutkan:</p>'
                    + '</div>',
                input: 'password',
                inputPlaceholder: 'Password Administrator',
                inputAttributes: { autocomplete: 'current-password' },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i> Ya, Pulihkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                inputValidator: function (value) {
                    if (!value) return 'Password wajib diisi!';
                }
            });

            if (!password) return;

            btn.disabled = true;
            setConsole('Memulihkan backup snapshot ' + filename + '...');
            if (typeof window.sipaShowLoading === 'function') {
                window.sipaShowLoading('Memulihkan Snapshot...', 'Mengembalikan berkas aplikasi dari backup snapshot ' + filename + '. Mohon tunggu.');
            }

            try {
                const data = await postUpdater('<?= site_url('updater/rollback') ?>', {
                    mode: 'snapshot',
                    snapshot_file: filename,
                    password: password
                });
                if (typeof window.sipaHideLoading === 'function') window.sipaHideLoading();
                setConsole(data.log || data.message);

                if (data.success) {
                    await Swal.fire('Rollback Berhasil!', data.message, 'success');
                    window.location.reload();
                } else {
                    Swal.fire('Rollback Gagal', data.message, 'error');
                }
            } catch (err) {
                setConsole('Error: ' + err.message);
                Swal.fire('Kesalahan', 'Gagal memulihkan snapshot.', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    });

    // 3B. Rollback / Pasang Commit Tertentu dari GitHub
    function bindCommitRollbackButtons() {
        document.querySelectorAll('.btn-rollback-commit').forEach(function (btn) {
            btn.addEventListener('click', async function () {
                const targetHash = btn.getAttribute('data-hash');
                const shortHash = btn.getAttribute('data-short');
                const label = btn.getAttribute('data-label') || '';

                const { value: password } = await Swal.fire({
                    title: 'Konfirmasi Pasang / Rollback Commit',
                    html: '<div class="text-start small">'
                        + '<p class="mb-2">Sistem akan membuat backup snapshot dulu, lalu mengunduh &amp; menerapkan commit <code>' + escapeHtml(shortHash) + '</code>:</p>'
                        + '<div class="p-2 bg-light rounded border mb-2 fw-semibold">' + escapeHtml(label) + '</div>'
                        + '<p class="text-muted mb-0">Masukkan password administrator untuk melanjutkan:</p>'
                        + '</div>',
                    input: 'password',
                    inputPlaceholder: 'Password Administrator',
                    inputAttributes: { autocomplete: 'current-password' },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Terapkan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545',
                    inputValidator: function (value) {
                        if (!value) return 'Password wajib diisi!';
                    }
                });

                if (!password) return;

                btn.disabled = true;
                setConsole('Mengunduh & menerapkan commit ' + shortHash + ' dari GitHub...');

                try {
                    const data = await postUpdater('<?= site_url('updater/rollback') ?>', {
                        mode: 'commit',
                        target_hash: targetHash,
                        password: password
                    });
                    setConsole(data.log || data.message);

                    if (data.success) {
                        await Swal.fire('Berhasil!', data.message, 'success');
                        window.location.reload();
                    } else {
                        Swal.fire('Gagal', data.message, 'error');
                    }
                } catch (err) {
                    setConsole('Error: ' + err.message);
                    Swal.fire('Kesalahan', 'Gagal menerapkan commit.', 'error');
                } finally {
                    btn.disabled = false;
                }
            });
        });
    }

    // 3C. Hapus Snapshot Lama
    document.querySelectorAll('.btn-delete-snapshot').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const filename = btn.getAttribute('data-file');
            const confirm = await Swal.fire({
                title: 'Hapus Snapshot?',
                text: 'File backup ' + filename + ' akan dihapus permanen dari server.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545'
            });
            if (!confirm.isConfirmed) return;

            try {
                const data = await postUpdater('<?= site_url('updater/delete_snapshot') ?>', { snapshot_file: filename });
                if (data.success) {
                    await Swal.fire('Terhapus', data.message, 'success');
                    window.location.reload();
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            } catch (err) {
                Swal.fire('Kesalahan', 'Gagal menghapus snapshot.', 'error');
            }
        });
    });

    // 4. Lihat Log Riwayat
    document.querySelectorAll('.btn-view-log').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const logText = btn.getAttribute('data-log') || 'Tidak ada log.';
            Swal.fire({
                title: 'Log Eksekusi Pembaruan',
                html: '<pre class="bg-dark text-light text-start p-3 rounded font-monospace small mb-0" style="max-height:360px;overflow:auto;white-space:pre-wrap;">' + escapeHtml(logText) + '</pre>',
                width: 680,
                confirmButtonText: 'Tutup'
            });
        });
    });
});
</script>
