<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="page-title d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-cloud-arrow-down-fill text-primary"></i>
            Pembaruan Sistem &amp; Rollback (GitHub)
        </h1>
        <p class="page-subtitle text-muted mb-0">
            Tarik pembaruan kode aplikasi langsung dari repositori GitHub tanpa SSH ke VPS, serta pulihkan ke versi sebelumnya jika terjadi bug.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="<?= site_url('dokumentasi') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-journal-code me-1"></i> Changelog &amp; Dokumentasi
        </a>
        <?php if (!empty($gitStatus['ready'])): ?>
        <button type="button" class="btn btn-primary btn-sm" id="btnCheckUpdate">
            <i class="bi bi-arrow-repeat me-1"></i> Cek Pembaruan GitHub
        </button>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($gitStatus['ready'])): ?>
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-start gap-3 p-3 mb-4">
    <i class="bi bi-exclamation-octagon-fill fs-4 mt-0.5"></i>
    <div>
        <h6 class="fw-bold mb-1">Lingkungan Git VPS Belum Siap</h6>
        <p class="mb-2 small"><?= e($gitStatus['error'] ?? 'Git CLI tidak tersedia.') ?></p>
        <div class="small text-muted">
            Pastikan aplikasi di-deploy via <code>git clone</code> di VPS, binary <code>git</code> terpasang, fungsi PHP <code>proc_open</code> aktif, dan user web server (mis. <code>www-data</code>) memiliki izin baca/tulis pada direktori proyek.
        </div>
    </div>
</div>
<?php else: ?>

<!-- Ringkasan Status Repositori -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Versi &amp; Commit Aktif</small>
                <div class="d-flex align-items-baseline gap-2 mt-1">
                    <h4 class="mb-0 fw-bold text-primary">v<?= e($appVersion) ?></h4>
                    <code class="badge bg-primary-subtle text-primary border border-primary-subtle" id="statHeadShort"><?= e($gitStatus['head_short']) ?></code>
                </div>
                <small class="text-muted d-block mt-1 text-truncate" title="<?= e($gitStatus['head_message']) ?>">
                    Branch: <strong><?= e($gitStatus['branch']) ?></strong>
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 <?= $gitStatus['behind'] > 0 ? 'border-warning' : 'border-success' ?>" id="cardSyncStatus">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Status Sinkronisasi</small>
                <h5 class="mb-0 mt-1 fw-bold <?= $gitStatus['behind'] > 0 ? 'text-warning' : 'text-success' ?>" id="statSyncText">
                    <?php if ($gitStatus['behind'] > 0): ?>
                        <?= (int) $gitStatus['behind'] ?> Update Tersedia
                    <?php else: ?>
                        Sudah Terbaru
                    <?php endif; ?>
                </h5>
                <small class="text-muted d-block mt-1">
                    Remote HEAD: <code id="statRemoteShort"><?= e($gitStatus['remote_short']) ?></code>
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 <?= $gitStatus['is_clean'] ? 'border-success' : 'border-danger' ?>">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Working Tree Server</small>
                <h5 class="mb-0 mt-1 fw-bold <?= $gitStatus['is_clean'] ? 'text-success' : 'text-danger' ?>">
                    <?= $gitStatus['is_clean'] ? 'Bersih (Clean)' : count($gitStatus['dirty_files']) . ' File Berubah' ?>
                </h5>
                <small class="text-muted d-block mt-1">
                    <?= $gitStatus['is_clean'] ? 'Siap tarik update dengan aman' : 'Perlu stash/rapikan sebelum pull' ?>
                </small>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body py-3">
                <small class="text-muted fw-semibold text-uppercase d-block">Git CLI (VPS)</small>
                <h6 class="mb-0 mt-1 fw-bold text-info text-truncate" title="<?= e($gitStatus['git_version']) ?>">
                    <?= e($gitStatus['git_version']) ?>
                </h6>
                <small class="text-muted d-block mt-1 text-truncate" title="<?= e($gitStatus['remote_url']) ?>">
                    <?= e($gitStatus['remote_url']) ?>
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
                <span class="badge bg-light text-secondary border font-monospace">origin/<?= e($gitStatus['branch']) ?></span>
            </div>
            <div class="card-body">
                <!-- Info commit lokal saat ini -->
                <div class="p-3 bg-light rounded border mb-3 small">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted fw-semibold">Commit Terpasang Saat Ini:</span>
                        <code class="text-primary fw-bold"><?= e($gitStatus['head_short']) ?></code>
                    </div>
                    <div class="fw-semibold text-dark"><?= e($gitStatus['head_message']) ?></div>
                    <div class="text-muted mt-1" style="font-size: 12px;">
                        <i class="bi bi-person me-1"></i><?= e($gitStatus['head_author']) ?>
                        <span class="mx-1">&bull;</span>
                        <i class="bi bi-clock me-1"></i><?= e($gitStatus['head_date']) ?>
                    </div>
                </div>

                <?php if (!$gitStatus['is_clean']): ?>
                <div class="alert alert-warning py-2 px-3 small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perubahan Lokal Terdeteksi:</div>
                    <ul class="mb-1 ps-3 font-monospace" style="font-size: 11.5px; max-height: 90px; overflow-y: auto;">
                        <?php foreach (array_slice($gitStatus['dirty_files'], 0, 10) as $df): ?>
                        <li><?= e($df) ?></li>
                        <?php endforeach; ?>
                        <?php if (count($gitStatus['dirty_files']) > 10): ?>
                        <li>... dan <?= count($gitStatus['dirty_files']) - 10 ?> file lainnya</li>
                        <?php endif; ?>
                    </ul>
                    <div class="form-check mt-2 mb-0">
                        <input class="form-check-input" type="checkbox" value="1" id="chkAutoStash">
                        <label class="form-check-label fw-semibold" for="chkAutoStash">
                            Simpan sementara perubahan lokal dengan <code>git stash</code> sebelum pull
                        </label>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Area hasil pengecekan update baru -->
                <div id="incomingContainer" class="d-none mb-3"></div>
                <div id="sqlWarningContainer" class="d-none mb-3"></div>

                <!-- Tombol Aksi -->
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-success fw-semibold" id="btnPullUpdate">
                        <i class="bi bi-cloud-download-fill me-1"></i> Tarik Update Sekarang
                    </button>

                    <?php if (!empty($lastBeforePull) && ($lastBeforePull['from_hash'] ?? '') !== $gitStatus['head_hash']): ?>
                    <button type="button"
                            class="btn btn-outline-danger fw-semibold btn-rollback-trigger"
                            data-hash="<?= e($lastBeforePull['from_hash']) ?>"
                            data-short="<?= e(substr($lastBeforePull['from_hash'], 0, 7)) ?>"
                            data-label="Versi sebelum update terakhir (<?= e($lastBeforePull['timestamp']) ?>)">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                        Rollback Cepat (<?= e(substr($lastBeforePull['from_hash'], 0, 7)) ?>)
                    </button>
                    <?php endif; ?>
                </div>

                <div class="mt-3 pt-3 border-top small text-muted">
                    <i class="bi bi-shield-lock-fill text-primary me-1"></i>
                    <strong>Keamanan &amp; Catatan:</strong>
                    Aksi <em>Pull</em> dan <em>Rollback</em> memerlukan konfirmasi password administrator. File lokal yang masuk <code>.gitignore</code> (seperti <code>database.local.php</code>, <code>.env</code>, dan folder <code>uploads/</code>) <strong>tidak akan tertimpa</strong>. Rollback hanya mengembalikan file kode, bukan perubahan struktur tabel database.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-dark text-light py-3 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-semibold font-monospace small d-flex align-items-center gap-2">
                    <i class="bi bi-terminal-fill text-success"></i>
                    Output Log Git VPS
                </h6>
                <button type="button" class="btn btn-outline-light btn-sm py-0 px-2" id="btnClearConsole" style="font-size: 11px;">
                    Bersihkan
                </button>
            </div>
            <div class="card-body bg-dark p-3 rounded-bottom">
                <pre id="updaterConsole" class="text-light font-monospace small mb-0" style="min-height: 230px; max-height: 310px; overflow-y: auto; white-space: pre-wrap; word-break: break-word;">Siap. Klik "Cek Pembaruan GitHub" untuk memeriksa commit terbaru dari remote origin/<?= e($gitStatus['branch']) ?>.</pre>
            </div>
        </div>
    </div>
</div>

<!-- Tab Daftar Versi (Rollback) & Riwayat Eksekusi -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom-0 pt-3 px-3 pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-commits" type="button" role="tab">
                    <i class="bi bi-clock-history text-primary me-1"></i>
                    Daftar Versi / Rollback
                    <span class="badge bg-primary-subtle text-primary ms-1"><?= count($commits) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-history" type="button" role="tab">
                    <i class="bi bi-list-check text-secondary me-1"></i>
                    Riwayat Eksekusi Update &amp; Rollback
                    <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($history) ?></span>
                </button>
            </li>
        </ul>
    </div>
    <div class="card-body p-0">
        <div class="tab-content">
            <!-- Tab 1: Daftar Commit & Rollback -->
            <div class="tab-pane fade show active" id="tab-commits" role="tabpanel">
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
                        <tbody>
                            <?php if (empty($commits)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat commit yang terbaca.</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($commits as $idx => $c): ?>
                                <tr class="<?= $c['is_current'] ? 'table-primary' : '' ?>">
                                    <td class="ps-3 font-monospace">
                                        <span class="badge <?= $c['is_current'] ? 'bg-primary' : 'bg-light text-dark border' ?>">
                                            <?= e($c['short_hash']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e($c['message']) ?></div>
                                        <?php if ($c['is_current']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle mt-1" style="font-size: 10.5px;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Sedang Aktif di Server
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($idx === 0 && !$c['is_current']): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle mt-1" style="font-size: 10.5px;">
                                                <i class="bi bi-stars me-1"></i>Versi Terbaru (Remote)
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= e($c['author']) ?></td>
                                    <td class="text-muted font-monospace" style="font-size: 12px;"><?= e(substr($c['date'], 0, 19)) ?></td>
                                    <td class="text-end pe-3">
                                        <?php if ($c['is_current']): ?>
                                            <span class="text-muted fst-italic">Aktif</span>
                                        <?php elseif ($idx === 0): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-rollback-trigger"
                                                    data-hash="<?= e($c['hash']) ?>"
                                                    data-short="<?= e($c['short_hash']) ?>"
                                                    data-label="<?= e($c['message']) ?>">
                                                <i class="bi bi-arrow-clockwise me-1"></i> Ke Terbaru
                                            </button>
                                        <?php else: ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-rollback-trigger"
                                                    data-hash="<?= e($c['hash']) ?>"
                                                    data-short="<?= e($c['short_hash']) ?>"
                                                    data-label="<?= e($c['message']) ?>">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Rollback
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab 2: Riwayat Eksekusi -->
            <div class="tab-pane fade" id="tab-history" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width: 160px;">Waktu</th>
                                <th style="width: 110px;">Aksi</th>
                                <th>Perubahan Commit</th>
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
                                <?php foreach ($history as $i => $h): ?>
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
                                        <code><?= e(substr($h['from_hash'] ?? '', 0, 7) ?: '-') ?></code>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                        <code><?= e(substr($h['to_hash'] ?? '', 0, 7) ?: '-') ?></code>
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

    // 1. Cek Pembaruan GitHub
    const btnCheck = document.getElementById('btnCheckUpdate');
    if (btnCheck) {
        btnCheck.addEventListener('click', async function () {
            const origHtml = btnCheck.innerHTML;
            btnCheck.disabled = true;
            btnCheck.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Memeriksa...';
            setConsole('Menjalankan git fetch origin dari GitHub...');

            try {
                const data = await postUpdater('<?= site_url('updater/check') ?>', {});
                setConsole(data.log || data.message);

                if (!data.success) {
                    Swal.fire('Gagal Memeriksa', data.message, 'error');
                    return;
                }

                if (data.status) {
                    const syncText = document.getElementById('statSyncText');
                    const remoteShort = document.getElementById('statRemoteShort');
                    const syncCard = document.getElementById('cardSyncStatus');
                    if (remoteShort && data.status.remote_short) remoteShort.textContent = data.status.remote_short;
                    if (syncText) {
                        if (data.status.behind > 0) {
                            syncText.textContent = data.status.behind + ' Update Tersedia';
                            syncText.className = 'mb-0 mt-1 fw-bold text-warning';
                            if (syncCard) {
                                syncCard.classList.remove('border-success');
                                syncCard.classList.add('border-warning');
                            }
                        } else {
                            syncText.textContent = 'Sudah Terbaru';
                            syncText.className = 'mb-0 mt-1 fw-bold text-success';
                            if (syncCard) {
                                syncCard.classList.remove('border-warning');
                                syncCard.classList.add('border-success');
                            }
                        }
                    }
                }

                if (incomingEl) {
                    if (data.incoming && data.incoming.length > 0) {
                        let html = '<div class="alert alert-info py-2 px-3 small mb-0">';
                        html += '<div class="fw-bold mb-1"><i class="bi bi-stars me-1"></i> ' + data.incoming.length + ' Commit Baru Tersedia di GitHub:</div>';
                        html += '<ul class="mb-0 ps-3" style="max-height: 150px; overflow-y: auto;">';
                        data.incoming.forEach(function (c) {
                            html += '<li><code>' + escapeHtml(c.short_hash) + '</code> — ' + escapeHtml(c.message) + ' <span class="text-muted">(' + escapeHtml(c.author) + ')</span></li>';
                        });
                        html += '</ul></div>';
                        incomingEl.innerHTML = html;
                        incomingEl.classList.remove('d-none');
                    } else {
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
                        sHtml += '</ul><div class="mt-1">Pastikan migrasi database dijalankan bila diperlukan setelah pull.</div></div>';
                        sqlWarnEl.innerHTML = sHtml;
                        sqlWarnEl.classList.remove('d-none');
                    } else {
                        sqlWarnEl.classList.add('d-none');
                        sqlWarnEl.innerHTML = '';
                    }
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

    // 2. Tarik Update Sekarang (dengan konfirmasi password admin)
    const btnPull = document.getElementById('btnPullUpdate');
    if (btnPull) {
        btnPull.addEventListener('click', async function () {
            const { value: password } = await Swal.fire({
                title: 'Konfirmasi Tarik Update',
                html: '<p class="small text-muted mb-2">Masukkan password administrator Anda untuk menarik pembaruan terbaru dari GitHub ke server VPS.</p>',
                input: 'password',
                inputPlaceholder: 'Password Administrator',
                inputAttributes: { autocomplete: 'current-password' },
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-cloud-download me-1"></i> Tarik Update',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#198754',
                inputValidator: function (value) {
                    if (!value) return 'Password wajib diisi!';
                }
            });

            if (!password) return;

            const autoStash = document.getElementById('chkAutoStash') && document.getElementById('chkAutoStash').checked ? '1' : '0';
            btnPull.disabled = true;
            setConsole('Menarik pembaruan dari GitHub (git pull --ff-only)...');

            try {
                const data = await postUpdater('<?= site_url('updater/pull') ?>', {
                    password: password,
                    auto_stash: autoStash
                });
                setConsole(data.log || data.message);

                if (data.success) {
                    let extraMsg = '';
                    if (data.sql_changed && data.sql_changed.length > 0) {
                        extraMsg = '<div class="alert alert-warning small text-start mt-2 mb-0"><strong>Catatan SQL:</strong> Ada ' + data.sql_changed.length + ' file .sql yang berubah pada update ini.</div>';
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
                Swal.fire('Kesalahan', 'Gagal menjalankan proses pull update.', 'error');
            } finally {
                btnPull.disabled = false;
            }
        });
    }

    // 3. Rollback ke Commit Tertentu
    document.querySelectorAll('.btn-rollback-trigger').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const targetHash = btn.getAttribute('data-hash');
            const shortHash = btn.getAttribute('data-short');
            const label = btn.getAttribute('data-label') || '';

            const { value: password } = await Swal.fire({
                title: 'Konfirmasi Rollback Versi',
                html: '<div class="text-start small">'
                    + '<p class="mb-2">Aplikasi akan dikembalikan ke commit <code>' + escapeHtml(shortHash) + '</code>:</p>'
                    + '<div class="p-2 bg-light rounded border mb-2 fw-semibold">' + escapeHtml(label) + '</div>'
                    + '<p class="text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>Rollback hanya mengembalikan file kode (PHP/JS/CSS), tidak membatalkan perubahan struktur tabel database.</p>'
                    + '<p class="text-muted mb-0">Masukkan password administrator untuk melanjutkan:</p>'
                    + '</div>',
                input: 'password',
                inputPlaceholder: 'Password Administrator',
                inputAttributes: { autocomplete: 'current-password' },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i> Ya, Rollback',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                inputValidator: function (value) {
                    if (!value) return 'Password wajib diisi!';
                }
            });

            if (!password) return;

            btn.disabled = true;
            setConsole('Menjalankan rollback ke commit ' + shortHash + '...');

            try {
                const data = await postUpdater('<?= site_url('updater/rollback') ?>', {
                    password: password,
                    target_hash: targetHash
                });
                setConsole(data.log || data.message);

                if (data.success) {
                    let extraMsg = '';
                    if (data.sql_changed && data.sql_changed.length > 0) {
                        extraMsg = '<div class="alert alert-warning small text-start mt-2 mb-0"><strong>Perhatian Database:</strong> Terdapat ' + data.sql_changed.length + ' file .sql yang berbeda antara versi sebelum dan sesudah rollback.</div>';
                    }
                    await Swal.fire({
                        title: 'Rollback Berhasil!',
                        html: '<p class="mb-1">' + escapeHtml(data.message) + '</p>' + extraMsg,
                        icon: 'success',
                        confirmButtonText: 'Muat Ulang Halaman'
                    });
                    window.location.reload();
                } else {
                    Swal.fire('Rollback Gagal', data.message, 'error');
                }
            } catch (err) {
                setConsole('Error: ' + err.message);
                Swal.fire('Kesalahan', 'Gagal menjalankan proses rollback.', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    });

    // 4. Lihat Log Riwayat
    document.querySelectorAll('.btn-view-log').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const logText = btn.getAttribute('data-log') || 'Tidak ada log.';
            Swal.fire({
                title: 'Log Eksekusi Git',
                html: '<pre class="bg-dark text-light text-start p-3 rounded font-monospace small mb-0" style="max-height:360px;overflow:auto;white-space:pre-wrap;">' + escapeHtml(logText) + '</pre>',
                width: 680,
                confirmButtonText: 'Tutup'
            });
        });
    });
});
</script>
