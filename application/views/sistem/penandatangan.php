<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header mb-4">
    <h1 class="page-title d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-file-earmark-richtext-fill text-primary"></i>
        Pengaturan Kop Surat, Logo &amp; Penandatangan
    </h1>
    <p class="page-subtitle text-muted mb-0">
        Atur kop surat, logo instansi, serta pejabat penandatangan yang otomatis tampil pada cetakan <strong>Master Data SSH</strong>, <strong>Master Data SBU</strong>, dan <strong>Laporan Rekapitulasi</strong>.
    </p>
</div>

<form method="post" action="<?= site_url('sistem/penandatangan_save') ?>" enctype="multipart/form-data" data-loading-text="Menyimpan pengaturan Kop Surat, Logo & Penandatangan...">
    <?= csrf_input() ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Formulir -->
        <div class="col-lg-7">
            <!-- Kartu 1: Kop Surat & Logo -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-image-fill text-info me-1"></i> Kop Surat &amp; Logo Instansi</h6>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="kop_show_logo" id="chkShowLogo" value="1" <?= !empty($kop['show_logo']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="chkShowLogo">Tampilkan Logo</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-center mb-3 p-3 bg-light rounded border">
                        <div class="col-auto">
                            <div class="bg-white border rounded p-2 d-flex align-items-center justify-content-center" style="width: 76px; height: 76px;">
                                <img id="thumbKopLogo" src="<?= e($kop['logo_url']) ?>" alt="Logo Kop" style="max-width: 62px; max-height: 62px; object-fit: contain;">
                            </div>
                        </div>
                        <div class="col">
                            <label class="form-label small fw-semibold mb-1">Unggah Logo Baru <span class="text-muted fw-normal">(PNG/JPG/WEBP, maks. 2 MB)</span></label>
                            <input type="file" name="kop_logo_file" id="inpKopLogo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                            <div class="form-text small">
                                Logo aktif saat ini: <code><?= e($kop['logo_rel']) ?></code>
                                <?php if (!empty($kop['is_custom'])): ?>
                                    <span class="badge bg-info-subtle text-info border ms-1">Kustom</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary border ms-1">Default Kab. Tapin</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($kop['is_custom'])): ?>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="reset_kop_logo" id="chkResetLogo" value="1">
                                <label class="form-check-label small text-danger" for="chkResetLogo">Kembalikan ke logo default (<code>logo_tapin.png</code>)</label>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kop Baris 1 (Pemerintah Daerah)</label>
                        <input type="text" name="kop_instansi_1" id="inpKop1" class="form-control form-control-sm" value="<?= e($kop['instansi_1'] ?? '') ?>" placeholder="PEMERINTAH KABUPATEN TAPIN">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kop Baris 2 (Nama Instansi / SKPD)</label>
                        <input type="text" name="kop_instansi_2" id="inpKop2" class="form-control form-control-sm fw-semibold" value="<?= e($kop['instansi_2'] ?? '') ?>" placeholder="BADAN KEUANGAN DAN ASET DAERAH">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Instansi</label>
                        <input type="text" name="kop_alamat" id="inpKopAlamat" class="form-control form-control-sm" value="<?= e($kop['alamat'] ?? '') ?>" placeholder="Kawasan Rantau Baru, Jl. Datu Nuraya, Rantau...">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Website / Email / Kontak</label>
                        <input type="text" name="kop_kontak" id="inpKopKontak" class="form-control form-control-sm" value="<?= e($kop['kontak'] ?? '') ?>" placeholder="Laman Resmi: https://sipa.bkadtapinkab.online • Pos-el: bkad@tapinkab.go.id">
                    </div>
                </div>
            </div>

            <!-- Kartu 2: Pejabat Penandatangan -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-person-badge-fill text-primary me-1"></i> Pejabat Penandatangan</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kota / Tempat Penandatanganan <span class="text-danger">*</span></label>
                        <input type="text" name="ttd_kota" id="inpTtdKota" class="form-control form-control-sm" value="<?= e($ttd['kota'] ?? 'Rantau') ?>" required placeholder="Contoh: Rantau">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan Baris 1 <span class="text-danger">*</span></label>
                            <input type="text" name="ttd_jabatan_1" id="inpTtdJab1" class="form-control form-control-sm" value="<?= e($ttd['jabatan_1'] ?? '') ?>" required placeholder="Contoh: KEPALA BADAN KEUANGAN">
                            <div class="form-text small">Bisa diawali Plt. / a.n. bila diperlukan.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan Baris 2</label>
                            <input type="text" name="ttd_jabatan_2" id="inpTtdJab2" class="form-control form-control-sm" value="<?= e($ttd['jabatan_2'] ?? '') ?>" placeholder="Contoh: DAN ASET DAERAH KABUPATEN TAPIN">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="ttd_nama" id="inpTtdNama" class="form-control form-control-sm fw-semibold" value="<?= e($ttd['nama'] ?? '') ?>" required placeholder="Contoh: HARVEY, S.E., M.M.">
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pangkat / Golongan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="ttd_pangkat" id="inpTtdPangkat" class="form-control form-control-sm" value="<?= e($ttd['pangkat'] ?? '') ?>" placeholder="Contoh: Pembina Utama Muda (IV/c)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIP</label>
                            <input type="text" name="ttd_nip" id="inpTtdNip" class="form-control form-control-sm font-monospace" value="<?= e($ttd['nip'] ?? '') ?>" placeholder="Contoh: 19740512 199803 1 005">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Kop Surat &amp; Penandatangan
                    </button>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Live Preview Kop Surat & Blok Tanda Tangan -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm sticky-top" style="top: 76px;">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-eye-fill text-info me-1"></i> Pratinjau Dokumen Cetak</h6>
                </div>
                <div class="card-body bg-light">
                    <!-- Preview Kop -->
                    <div class="bg-white border rounded p-3 shadow-sm mb-3" style="font-family: 'Times New Roman', Times, serif; color: #000;">
                        <div class="d-flex align-items-center gap-2">
                            <div id="prevLogoWrap" class="<?= empty($kop['show_logo']) ? 'd-none' : '' ?>" style="width: 54px; flex-shrink: 0;">
                                <img id="prevKopLogo" src="<?= e($kop['logo_url']) ?>" alt="Logo" style="max-width: 52px; max-height: 56px; object-fit: contain;">
                            </div>
                            <div class="text-center flex-grow-1">
                                <div class="fw-bold" id="prevKop1" style="font-size: 10.5pt; line-height: 1.2;"><?= e($kop['instansi_1']) ?></div>
                                <div class="fw-bold" id="prevKop2" style="font-size: 12pt; line-height: 1.2;"><?= e($kop['instansi_2']) ?></div>
                                <div id="prevKopAlamat" style="font-size: 7.5pt; line-height: 1.3; margin-top: 2px;"><?= e($kop['alamat']) ?></div>
                                <div id="prevKopKontak" class="fst-italic" style="font-size: 7pt; line-height: 1.3;"><?= e($kop['kontak']) ?></div>
                            </div>
                        </div>
                        <div style="border-bottom: 3px double #000; margin-top: 6px;"></div>
                        <div class="text-center text-muted small fst-italic py-3" style="font-family: sans-serif; font-size: 11px;">
                            [ Isi Tabel Katalog SSH / SBU / Laporan ]
                        </div>

                        <!-- Preview TTD -->
                        <div class="d-flex justify-content-end">
                            <div class="text-center" style="min-width: 200px; font-size: 9pt;">
                                <p class="mb-0"><span id="prevKota"><?= e($ttd['kota'] ?? 'Rantau') ?></span>, <?= tanggal_id(date('Y-m-d')) ?></p>
                                <p class="mb-0 fw-bold" id="prevJab1"><?= e($ttd['jabatan_1'] ?? '') ?></p>
                                <p class="mb-2 fw-bold" id="prevJab2"><?= e($ttd['jabatan_2'] ?? '') ?></p>
                                <div style="height: 40px;" class="d-flex align-items-center justify-content-center text-muted fst-italic" style="font-size: 8pt;">
                                    (Tanda Tangan)
                                </div>
                                <p class="mb-0 text-decoration-underline fw-bold" id="prevNama"><?= e($ttd['nama'] ?? '') ?></p>
                                <p class="mb-0 <?= empty($ttd['pangkat']) ? 'd-none' : '' ?>" id="prevPangkat"><?= e($ttd['pangkat'] ?? '') ?></p>
                                <p class="mb-0 <?= empty($ttd['nip']) ? 'd-none' : '' ?>" id="prevNipWrap">NIP. <span id="prevNip"><?= e($ttd['nip'] ?? '') ?></span></p>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block text-center">
                        Pratinjau langsung berubah saat Anda mengetik atau memilih file logo baru.
                    </small>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function bindPreview(inpId, prevId, wrapId) {
        var inp = document.getElementById(inpId);
        var prev = document.getElementById(prevId);
        var wrap = wrapId ? document.getElementById(wrapId) : prev;
        if (!inp || !prev) return;
        inp.addEventListener('input', function () {
            var val = inp.value.trim();
            prev.textContent = val;
            if (wrapId && wrap) {
                wrap.classList.toggle('d-none', val === '');
            } else if (inpId === 'inpTtdPangkat') {
                prev.classList.toggle('d-none', val === '');
            }
        });
    }
    bindPreview('inpKop1', 'prevKop1');
    bindPreview('inpKop2', 'prevKop2');
    bindPreview('inpKopAlamat', 'prevKopAlamat');
    bindPreview('inpKopKontak', 'prevKopKontak');
    bindPreview('inpTtdKota', 'prevKota');
    bindPreview('inpTtdJab1', 'prevJab1');
    bindPreview('inpTtdJab2', 'prevJab2');
    bindPreview('inpTtdNama', 'prevNama');
    bindPreview('inpTtdPangkat', 'prevPangkat');
    bindPreview('inpTtdNip', 'prevNip', 'prevNipWrap');

    var chkLogo = document.getElementById('chkShowLogo');
    var logoWrap = document.getElementById('prevLogoWrap');
    if (chkLogo && logoWrap) {
        chkLogo.addEventListener('change', function () {
            logoWrap.classList.toggle('d-none', !chkLogo.checked);
        });
    }

    var inpLogo = document.getElementById('inpKopLogo');
    if (inpLogo) {
        inpLogo.addEventListener('change', function () {
            var file = inpLogo.files && inpLogo.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (e) {
                var thumb = document.getElementById('thumbKopLogo');
                var prev  = document.getElementById('prevKopLogo');
                if (thumb) thumb.src = e.target.result;
                if (prev) prev.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
