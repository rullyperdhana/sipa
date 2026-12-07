<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header mb-4">
    <h1 class="page-title d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-tools text-primary"></i>
        Mode Pemeliharaan &amp; Pengingat Jadwal
    </h1>
    <p class="page-subtitle text-muted mb-0">
        Kontrol akses aplikasi saat pemeliharaan sistem berlangsung serta kirim pengingat otomatis menjelang penutupan jadwal pengusulan.
    </p>
</div>

<div class="row g-4">
    <!-- Kolom 1: Mode Pemeliharaan -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-cone-striped text-warning me-1"></i> Mode Pemeliharaan (Maintenance Mode)</h6>
                <?php if ($maint_mode === '1'): ?>
                    <span class="badge bg-warning text-dark">AKTIF</span>
                <?php else: ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">NORMAL (ONLINE)</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('sistem/maintenance_save') ?>">
                    <?= csrf_input() ?>

                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" role="switch" name="maintenance_mode" id="chkMaintMode" value="1" <?= $maint_mode === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold" for="chkMaintMode">Aktifkan Mode Pemeliharaan</label>
                        </div>
                        <small class="text-muted">
                            Saat aktif, pengguna SKPD/Verifikator/Pimpinan akan melihat halaman informasi pemeliharaan (HTTP 503). <strong>Administrator tetap dapat login dan mengakses seluruh menu secara normal.</strong>
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pesan Informasi untuk Pengguna</label>
                        <textarea name="maintenance_message" rows="3" class="form-control form-control-sm"><?= e($maint_message) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Estimasi Waktu Selesai <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="maintenance_until" class="form-control form-control-sm" value="<?= e($maint_until) ?>" placeholder="Contoh: Hari ini pukul 22.00 WITA">
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan Pemeliharaan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom 2: Pengingat Jadwal Akan Tutup -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-alarm-fill text-danger me-1"></i> Pengingat Jadwal Pengusulan (TA <?= (int) $thAktif ?>)</h6>
                <span class="badge bg-info-subtle text-info border border-info-subtle"><?= count($pendingSkpds) ?> SKPD Tertunda</span>
            </div>
            <div class="card-body">
                <?php if (!empty($activeSchedules)): ?>
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-calendar-check me-1"></i> Jadwal Pengusulan Aktif:</div>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($activeSchedules as $sc):
                            $sisa = max(0, (int) ceil((strtotime($sc->tanggal_selesai . ' 23:59:59') - time()) / 86400));
                        ?>
                        <li>
                            <strong><?= e($sc->nama_jadwal ?? ($sc->tipe . ' TA ' . $sc->tahun_anggaran)) ?></strong> —
                            Tutup: <code><?= e($sc->tanggal_selesai) ?></code>
                            <span class="badge <?= $sisa <= 3 ? 'bg-danger' : 'bg-primary' ?> ms-1">Sisa <?= $sisa ?> hari</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php else: ?>
                <div class="alert alert-secondary py-2 px-3 small mb-3">
                    Saat ini tidak ada jadwal pengusulan SSH/SBU yang berstatus BUKA.
                </div>
                <?php endif; ?>

                <form method="post" action="<?= site_url('sistem/send_reminder_jadwal') ?>">
                    <?= csrf_input() ?>
                    <div class="p-3 bg-light rounded border mb-3 small">
                        <div class="fw-semibold mb-2">Pilih Kanal Pengiriman Pengingat:</div>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="send_inapp" id="chkRemInApp" value="1" checked>
                            <label class="form-check-label" for="chkRemInApp">
                                <strong>Notifikasi In-App SIPA</strong> — kirim ke seluruh operator SKPD yang masih memiliki usulan <em>Draft / Direvisi</em>.
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_telegram" id="chkRemTg" value="1" <?= !empty($telegramEnabled) ? 'checked' : 'disabled' ?>>
                            <label class="form-check-label" for="chkRemTg">
                                <strong>Ringkasan Bot Telegram BKAD</strong>
                                <?php if (empty($telegramEnabled)): ?>
                                    <span class="text-muted">(Telegram belum aktif — atur di <a href="<?= site_url('telegram/settings') ?>">Notifikasi Telegram</a>)</span>
                                <?php endif; ?>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold">
                        <i class="bi bi-send-fill me-1"></i> Kirim Pengingat Sekarang
                    </button>
                </form>

                <?php if (!empty($pendingSkpds)): ?>
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-semibold text-muted mb-2">SKPD dengan Usulan Belum Dikirim (TA <?= (int) $thAktif ?>):</div>
                    <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>SKPD</th>
                                    <th style="width: 65px;">Modul</th>
                                    <th class="text-center" style="width: 60px;">Draft</th>
                                    <th class="text-center" style="width: 65px;">Revisi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingSkpds as $p): ?>
                                <tr>
                                    <td><?= e($p->nama_skpd) ?></td>
                                    <td><span class="badge bg-secondary-subtle text-dark"><?= e($p->tipe) ?></span></td>
                                    <td class="text-center fw-bold text-primary"><?= (int) $p->jml_draft ?></td>
                                    <td class="text-center fw-bold text-warning"><?= (int) $p->jml_revisi ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
