<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="page-header mb-4">
    <h1 class="page-title d-flex align-items-center gap-2 mb-1">
        <i class="bi bi-pen-fill text-primary"></i>
        Pengaturan Penandatangan Dokumen Resmi
    </h1>
    <p class="page-subtitle text-muted mb-0">
        Atur pejabat penandatangan yang otomatis tampil pada cetakan <strong>Master Data SSH</strong>, <strong>Master Data SBU</strong>, dan <strong>Laporan Rekapitulasi</strong>.
    </p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-person-badge-fill text-primary me-1"></i> Formulir Pejabat Penandatangan</h6>
            </div>
            <div class="card-body">
                <form method="post" action="<?= site_url('sistem/penandatangan_save') ?>" data-loading-text="Menyimpan pengaturan penandatangan dokumen...">
                    <?= csrf_input() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kota / Tempat Penandatanganan <span class="text-danger">*</span></label>
                        <input type="text" name="ttd_kota" id="inpTtdKota" class="form-control" value="<?= e($ttd['kota'] ?? 'Rantau') ?>" required placeholder="Contoh: Rantau">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan Baris 1 <span class="text-danger">*</span></label>
                            <input type="text" name="ttd_jabatan_1" id="inpTtdJab1" class="form-control" value="<?= e($ttd['jabatan_1'] ?? '') ?>" required placeholder="Contoh: KEPALA BADAN KEUANGAN">
                            <div class="form-text small">Bisa diawali Plt. / a.n. bila diperlukan.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan Baris 2</label>
                            <input type="text" name="ttd_jabatan_2" id="inpTtdJab2" class="form-control" value="<?= e($ttd['jabatan_2'] ?? '') ?>" placeholder="Contoh: DAN ASET DAERAH KABUPATEN TAPIN">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="ttd_nama" id="inpTtdNama" class="form-control fw-semibold" value="<?= e($ttd['nama'] ?? '') ?>" required placeholder="Contoh: HARVEY, S.E., M.M.">
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pangkat / Golongan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="ttd_pangkat" id="inpTtdPangkat" class="form-control" value="<?= e($ttd['pangkat'] ?? '') ?>" placeholder="Contoh: Pembina Utama Muda (IV/c)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIP</label>
                            <input type="text" name="ttd_nip" id="inpTtdNip" class="form-control font-monospace" value="<?= e($ttd['nip'] ?? '') ?>" placeholder="Contoh: 19740512 199803 1 005">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Pengaturan Penandatangan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Live Preview Blok Tanda Tangan -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-eye-fill text-info me-1"></i> Pratinjau Blok Tanda Tangan Cetak</h6>
            </div>
            <div class="card-body d-flex flex-column justify-content-center align-items-center bg-light">
                <div class="bg-white border rounded p-4 text-center shadow-sm w-100" style="font-family: 'Times New Roman', Times, serif; font-size: 10.5pt; color: #000;">
                    <p class="mb-1"><span id="prevKota"><?= e($ttd['kota'] ?? 'Rantau') ?></span>, <?= tanggal_id(date('Y-m-d')) ?></p>
                    <p class="mb-0 fw-bold" id="prevJab1"><?= e($ttd['jabatan_1'] ?? '') ?></p>
                    <p class="mb-4 fw-bold" id="prevJab2"><?= e($ttd['jabatan_2'] ?? '') ?></p>
                    <div style="height: 55px;" class="d-flex align-items-center justify-content-center text-muted small fst-italic">
                        (Ruang Tanda Tangan &amp; Stempel)
                    </div>
                    <p class="mb-0 text-decoration-underline fw-bold" id="prevNama"><?= e($ttd['nama'] ?? '') ?></p>
                    <p class="mb-0 <?= empty($ttd['pangkat']) ? 'd-none' : '' ?>" id="prevPangkat"><?= e($ttd['pangkat'] ?? '') ?></p>
                    <p class="mb-0 <?= empty($ttd['nip']) ? 'd-none' : '' ?>" id="prevNipWrap">NIP. <span id="prevNip"><?= e($ttd['nip'] ?? '') ?></span></p>
                </div>
                <small class="text-muted mt-3 text-center">
                    Perubahan pada formulir otomatis memperbarui pratinjau di atas sebelum disimpan.
                </small>
            </div>
        </div>
    </div>
</div>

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
    bindPreview('inpTtdKota', 'prevKota');
    bindPreview('inpTtdJab1', 'prevJab1');
    bindPreview('inpTtdJab2', 'prevJab2');
    bindPreview('inpTtdNama', 'prevNama');
    bindPreview('inpTtdPangkat', 'prevPangkat');
    bindPreview('inpTtdNip', 'prevNip', 'prevNipWrap');
});
</script>
