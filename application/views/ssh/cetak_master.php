<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Katalog Standar Harga') ?> - SIPA Kabupaten Tapin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            background: #fff;
            color: #000;
            margin: 0;
            padding: 15px;
        }

        /* Toolbar Layar (Tidak Dicetak) */
        .no-print-toolbar {
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 20px;
            margin: -15px -15px 25px -15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        /* Kop Surat Resmi Kedinasan */
        .kop-header {
            text-align: center;
            margin-bottom: 15px;
        }
        .kop-header h4 {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 2px;
            letter-spacing: 0.5px;
        }
        .kop-header h3 {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }
        .kop-header p {
            font-size: 9pt;
            margin-bottom: 1px;
            line-height: 1.35;
        }
        .kop-divider {
            border-bottom: 3px double #000;
            margin-top: 8px;
            margin-bottom: 15px;
        }

        /* Judul Dokumen */
        .doc-title {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-title h5 {
            font-size: 12pt;
            font-weight: bold;
            margin-bottom: 3px;
            text-transform: uppercase;
        }
        .doc-title .doc-subtitle {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* Informasi Metadata */
        .table-meta {
            width: 100%;
            margin-bottom: 15px;
            font-size: 9pt;
            border-collapse: collapse;
        }
        .table-meta td {
            padding: 2px 4px;
            vertical-align: top;
        }

        /* Tabel Data Katalog */
        .table-print {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 15px;
            font-size: 8.5pt;
        }
        .table-print th, .table-print td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
            color: #000;
        }
        .table-print th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
        }
        .font-mono {
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace;
        }

        /* Blok Tanda Tangan */
        .ttd-box {
            margin-top: 30px;
            page-break-inside: avoid;
            font-size: 9.5pt;
        }
        .ttd-space {
            height: 65px;
        }

        /* CSS Mode Cetak */
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                font-size: 9pt;
            }
            .table-print {
                font-size: 8pt;
            }
            .table-print th, .table-print td {
                padding: 4px 5px;
            }
            thead {
                display: table-header-group;
            }
            tr {
                page-break-inside: avoid;
            }
            .ttd-box {
                page-break-inside: avoid;
            }
            @page {
                size: A4 landscape;
                margin: 10mm 12mm 16mm 12mm;
                @bottom-left {
                    content: "Katalog Resmi <?= e($tipe) ?> TA <?= (int)$filter['tahun'] ?> • BKAD Kabupaten Tapin<?= (($totalJilid ?? 1) > 1 && $mode !== 'current_page') ? (' (Jilid ' . (int)$jilid . '/' . (int)$totalJilid . ')') : '' ?>";
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 8pt;
                    color: #444;
                }
                @bottom-right {
                    content: "Halaman " counter(page);
                    font-family: 'Times New Roman', Times, serif;
                    font-size: 8.5pt;
                    font-weight: bold;
                    color: #000;
                }
            }
        }
    </style>
    <style id="dynamicPageCounterStyle"></style>
</head>
<?php
$curJilid    = (int) ($jilid ?? 1);
$totJilid    = (int) ($totalJilid ?? 1);
$isFirstJld  = ($mode === 'current_page' || $curJilid <= 1);
$isLastJld   = ($mode === 'current_page' || $curJilid >= $totJilid);
$startPageNo = max(1, (int) ($this->input->get('start_page') ?: 1));
?>
<body onload="if(!window.location.search.includes('autoprint=0')) { window.print(); }">

<!-- Toolbar Pratinjau (Hanya terlihat di layar) -->
<div class="no-print no-print-toolbar">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary px-3 py-2 fs-6">
                <i class="bi bi-printer me-1"></i> Cetak Katalog <?= e($tipe) ?> TA <?= (int)$filter['tahun'] ?>
                <?php if (($totalJilid ?? 1) > 1 && $mode !== 'current_page'): ?>
                    &bull; Jilid <?= (int)$jilid ?>/<?= (int)$totalJilid ?>
                <?php endif; ?>
            </span>
            <span class="text-light small opacity-75">
                Menampilkan item <strong><?= number_format($startNumber, 0, ',', '.') ?>&ndash;<?= number_format($endNumber ?? ($startNumber + count($list) - 1), 0, ',', '.') ?></strong>
                dari total <strong><?= number_format($totalFiltered, 0, ',', '.') ?></strong> data
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Navigasi Per Jilid / Rentang -->
            <?php if (($totalJilid ?? 1) > 1 && $mode !== 'current_page'): ?>
            <div class="input-group input-group-sm" style="width: auto;">
                <?php if ($jilid > 1): ?>
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => $printLimit, 'jilid' => $jilid - 1]))) ?>"
                   class="btn btn-outline-warning" title="Jilid Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                <?php endif; ?>
                <select class="form-select form-select-sm bg-dark text-light border-warning fw-semibold"
                        onchange="if(this.value) window.location.href=this.value;"
                        aria-label="Pilih Jilid Cetak">
                    <?php for ($j = 1; $j <= $totalJilid; $j++):
                        $jStart = (($j - 1) * $printLimit) + 1;
                        $jEnd   = min($totalFiltered, $j * $printLimit);
                        $jUrl   = site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => $printLimit, 'jilid' => $j])));
                    ?>
                    <option value="<?= $jUrl ?>" <?= ($j === (int)$jilid) ? 'selected' : '' ?>>
                        Jilid <?= $j ?> (Item <?= number_format($jStart, 0, ',', '.') ?>&ndash;<?= number_format($jEnd, 0, ',', '.') ?>)
                    </option>
                    <?php endfor; ?>
                </select>
                <?php if ($jilid < $totalJilid): ?>
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => $printLimit, 'jilid' => $jilid + 1]))) ?>"
                   class="btn btn-outline-warning" title="Jilid Berikutnya"><i class="bi bi-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Pilihan Kapasitas per Jilid -->
            <div class="btn-group btn-group-sm" role="group" aria-label="Batas Data per Jilid">
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => 100, 'jilid' => 1]))) ?>" 
                   class="btn <?= ($printLimit == 100 && $mode !== 'current_page') ? 'btn-light fw-bold text-dark' : 'btn-outline-light' ?>" title="100 item per jilid">100</a>
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => 250, 'jilid' => 1]))) ?>" 
                   class="btn <?= ($printLimit == 250 && $mode !== 'current_page') ? 'btn-light fw-bold text-dark' : 'btn-outline-light' ?>" title="250 item per jilid">250</a>
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => 500, 'jilid' => 1]))) ?>" 
                   class="btn <?= ($printLimit == 500 && $mode !== 'current_page') ? 'btn-light fw-bold text-dark' : 'btn-outline-light' ?>" title="500 item per jilid">500</a>
                <a href="<?= site_url("{$prefixUrl}/cetak_master?" . http_build_query(array_merge($filter, ['autoprint' => 0, 'limit' => 1000, 'jilid' => 1]))) ?>" 
                   class="btn <?= ($printLimit == 1000 && $mode !== 'current_page') ? 'btn-light fw-bold text-dark' : 'btn-outline-light' ?>" title="1.000 item per jilid">1.000</a>
            </div>

            <?php if (!empty($isAdmin)): ?>
            <a href="<?= site_url('sistem/penandatangan') ?>" target="_blank" class="btn btn-outline-warning btn-sm" title="Ubah Nama, Jabatan & NIP Penandatangan">
                <i class="bi bi-pen-fill me-1"></i> Penandatangan
            </a>
            <?php endif; ?>

            <!-- Tombol Cetak & Tutup -->
            <button type="button" class="btn btn-success btn-sm px-3 fw-bold shadow-sm" onclick="window.print()">
                <i class="bi bi-printer-fill me-1"></i> Cetak Dokumen
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm text-light border-secondary" onclick="window.close()">
                <i class="bi bi-x-circle me-1"></i> Tutup Tab
            </button>
        </div>
    </div>

    <!-- Baris 2 Toolbar: Opsi Tata Letak Buku (Kop, Tanda Tangan & Lanjutan Nomor Halaman) -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-2 pt-2 border-top border-secondary border-opacity-50 small">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="chkShowKop" <?= $isFirstJld ? 'checked' : '' ?>>
                <label class="form-check-label text-light" for="chkShowKop">Tampilkan Kop Surat Penuh</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="chkShowTtd" <?= $isLastJld ? 'checked' : '' ?>>
                <label class="form-check-label text-light" for="chkShowTtd">
                    Tampilkan Blok Tanda Tangan
                    <?php if (!$isLastJld): ?>
                        <span class="badge bg-secondary ms-1" style="font-size:10px;">Otomatis di Jilid Terakhir</span>
                    <?php endif; ?>
                </label>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <label for="inpStartPage" class="text-light opacity-75 mb-0">Mulai No. Halaman:</label>
            <input type="number" id="inpStartPage" class="form-control form-control-sm bg-dark text-light border-secondary text-center font-monospace"
                   value="<?= $startPageNo ?>" min="1" max="99999" style="width: 82px;"
                   title="Isi nomor halaman lanjutan dari jilid sebelumnya (mis. 43 jika Jilid 1 berakhir di halaman 42)">
            <span class="text-warning opacity-75 d-none d-xl-inline" style="font-size: 11px;">
                <i class="bi bi-info-circle me-1"></i>Tips: Matikan "Headers &amp; footers" di dialog Print agar nomor halaman tampil rapi.
            </span>
        </div>
    </div>
</div>

<div class="container-fluid px-0">

    <!-- Kop Surat Resmi (Penuh - Default Jilid 1) -->
    <div id="printKopFull" class="<?= $isFirstJld ? '' : 'd-none' ?>">
        <?= function_exists('render_kop_surat') ? render_kop_surat() : '' ?>
    </div>

    <!-- Header Ringkas Lanjutan (Default Jilid 2+) -->
    <div id="printKopCompact" class="<?= $isFirstJld ? 'd-none' : '' ?> mb-2 pb-1 border-bottom border-dark d-flex justify-content-between align-items-end" style="font-size: 9.5pt;">
        <div class="fw-bold text-uppercase">
            LANJUTAN KATALOG RESMI <?= e($moduleTitle) ?> TA <?= (int)$filter['tahun'] ?>
        </div>
        <div class="fw-bold">
            Jilid <?= $curJilid ?> dari <?= $totJilid ?> (Item <?= number_format($startNumber, 0, ',', '.') ?>&ndash;<?= number_format($endNumber ?? ($startNumber + count($list) - 1), 0, ',', '.') ?>)
        </div>
    </div>

    <!-- Judul Dokumen -->
    <div class="doc-title">
        <h5>KATALOG RESMI <?= e($moduleTitle) ?></h5>
        <div class="doc-subtitle">PEMERINTAH KABUPATEN TAPIN &bull; TAHUN ANGGARAN <?= (int)$filter['tahun'] ?></div>
    </div>

    <!-- Parameter Ringkasan Metadata -->
    <table class="table-meta">
        <tr>
            <td width="15%" class="fw-bold">Tahun Anggaran</td>
            <td width="2%">:</td>
            <td width="33%">Tahun Anggaran <?= (int)$filter['tahun'] ?></td>
            <td width="18%" class="fw-bold">Tanggal Cetak</td>
            <td width="2%">:</td>
            <td width="30%"><?= tanggal_id(date('Y-m-d')) ?> &bull; <?= date('H:i') ?> WITA</td>
        </tr>
        <tr>
            <td class="fw-bold">Filter Kategori</td>
            <td>:</td>
            <td><?= !empty($filter['kategori']) ? e($filter['kategori']) : 'Semua Kategori' ?></td>
            <td class="fw-bold">Total Master Terdata</td>
            <td>:</td>
            <td><?= number_format($totalFiltered, 0, ',', '.') ?> Item Terdaftar</td>
        </tr>
        <tr>
            <td class="fw-bold">Kata Kunci Pencarian</td>
            <td>:</td>
            <td><?= !empty($filter['q']) ? ('"' . e($filter['q']) . '"') : 'Semua Data (Tanpa Kata Kunci)' ?></td>
            <td class="fw-bold">Rentang / Jilid Tercetak</td>
            <td>:</td>
            <td>
                <strong>Item <?= number_format($startNumber, 0, ',', '.') ?>&ndash;<?= number_format($endNumber ?? ($startNumber + count($list) - 1), 0, ',', '.') ?></strong>
                (<?= number_format(count($list), 0, ',', '.') ?> item)
                <?php if (($totalJilid ?? 1) > 1 && $mode !== 'current_page'): ?>
                    &mdash; <strong>Jilid <?= (int)$jilid ?> dari <?= (int)$totalJilid ?></strong>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- Tabel Data Katalog Resmi -->
    <table class="table-print">
        <thead>
            <tr>
                <th width="35" class="text-center">NO</th>
                <th width="130">KODE STANDAR / KELOMPOK</th>
                <th><?= ($tipe === 'SBU') ? 'URAIAN BIAYA / HONOR / JASA & SPESIFIKASI' : 'URAIAN BARANG FISIK & SPESIFIKASI TEKNIS' ?></th>
                <th width="120">KATEGORI</th>
                <th width="190">REKENING BELANJA SIPD RI</th>
                <th width="65" class="text-center">SATUAN</th>
                <th width="125" class="text-end">HARGA STANDAR (RP)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($list)): ?>
            <tr>
                <td colspan="7" class="text-center py-4 text-muted">
                    Tidak ada data katalog <?= e($tipe) ?> yang sesuai dengan kriteria pencarian / filter.
                </td>
            </tr>
            <?php else: foreach ($list as $idx => $row): ?>
            <tr>
                <td class="text-center"><?= $startNumber + $idx ?></td>
                <td>
                    <div class="fw-bold font-mono"><?= e($row->kode_standar) ?></div>
                    <div class="small text-muted font-mono"><?= e($row->kode_kelompok) ?></div>
                </td>
                <td>
                    <div class="fw-bold"><?= e($row->uraian) ?></div>
                    <?php if (!empty($row->spesifikasi)): ?>
                    <div class="small text-secondary mt-0.5"><?= nl2br(e($row->spesifikasi)) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= e($row->kategori) ?></td>
                <td>
                    <?php if (!empty($row->kode_rekening)): ?>
                        <div class="font-mono fw-bold"><?= e($row->kode_rekening) ?></div>
                        <div class="small text-muted"><?= e($row->nama_rekening) ?></div>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td class="text-center"><?= e($row->satuan) ?></td>
                <td class="text-end fw-bold font-mono">
                    <?= rupiah($row->harga_satuan) ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <!-- Catatan Bersambung (Default untuk Jilid selain Jilid Terakhir) -->
    <div id="printContinueNote" class="<?= $isLastJld ? 'd-none' : '' ?> text-end fst-italic mt-3 pt-2 border-top border-secondary" style="font-size: 9pt;">
        &mdash; Bersambung ke Jilid <?= $curJilid + 1 ?> dari <?= $totJilid ?> (Item <?= number_format(($endNumber ?? ($startNumber + count($list) - 1)) + 1, 0, ',', '.') ?> dst.) &mdash;
    </div>

    <!-- Blok Tanda Tangan Resmi Kepala BKAD (Default hanya di Jilid Terakhir / bisa di-toggle) -->
    <div id="printTtdBox" class="row ttd-box <?= $isLastJld ? '' : 'd-none' ?>">
        <div class="col-7">
            <div class="small text-muted fst-italic pt-4">
                <strong>Catatan Keabsahan Dokumen:</strong><br>
                1. Dokumen ini merupakan cetakan resmi katalog Standar Harga dari Sistem Informasi Pengelolaan Aset (SIPA) Pemerintah Kabupaten Tapin.<br>
                2. Menjadi pedoman resmi acuan belanja dan pengusulan RKBMD serta RKA SKPD Tahun Anggaran <?= (int)$filter['tahun'] ?>.<br>
                3. Terhubung secara terintegrasi dengan kodefikasi rekening belanja Sistem Informasi Pembangunan Daerah (SIPD RI).
            </div>
            <?= function_exists('render_doc_qr_block') ? render_doc_qr_block('Katalog Master ' . ($tipe ?? 'SSH'), 'Daftar Master Data ' . ($tipe ?? 'SSH') . ' TA ' . (int)($filter['tahun'] ?? date('Y')), (int)($filter['tahun'] ?? date('Y')), 'BKAD Kabupaten Tapin', count($list ?? []) . ' Item Tercetak') : '' ?>
        </div>
        <?php $ttdData = !empty($ttd) ? $ttd : (function_exists('get_penandatangan') ? get_penandatangan() : ['kota'=>'Rantau','jabatan_1'=>'KEPALA BADAN KEUANGAN','jabatan_2'=>'DAN ASET DAERAH KABUPATEN TAPIN','nama'=>'HARVEY, S.E., M.M.','pangkat'=>'','nip'=>'19740512 199803 1 005']); ?>
        <div class="col-5 text-center">
            <p class="mb-1"><?= e($ttdData['kota']) ?>, <?= tanggal_id(date('Y-m-d')) ?></p>
            <p class="mb-0"><strong><?= e($ttdData['jabatan_1']) ?></strong></p>
            <?php if (!empty($ttdData['jabatan_2'])): ?>
            <p class="mb-4"><strong><?= e($ttdData['jabatan_2']) ?></strong></p>
            <?php else: ?>
            <div class="mb-4"></div>
            <?php endif; ?>
            <div class="ttd-space"></div>
            <p class="mb-0 text-decoration-underline fw-bold"><?= e($ttdData['nama']) ?></p>
            <?php if (!empty($ttdData['pangkat'])): ?>
            <p class="mb-0"><?= e($ttdData['pangkat']) ?></p>
            <?php endif; ?>
            <?php if (!empty($ttdData['nip'])): ?>
            <p class="mb-0">NIP. <?= e($ttdData['nip']) ?></p>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
(function () {
    var chkKop   = document.getElementById('chkShowKop');
    var chkTtd   = document.getElementById('chkShowTtd');
    var kopFull  = document.getElementById('printKopFull');
    var kopComp  = document.getElementById('printKopCompact');
    var ttdBox   = document.getElementById('printTtdBox');
    var contNote = document.getElementById('printContinueNote');
    var inpStart = document.getElementById('inpStartPage');
    var dynStyle = document.getElementById('dynamicPageCounterStyle');

    if (chkKop && kopFull && kopComp) {
        chkKop.addEventListener('change', function () {
            kopFull.classList.toggle('d-none', !chkKop.checked);
            kopComp.classList.toggle('d-none', chkKop.checked);
        });
    }

    if (chkTtd && ttdBox && contNote) {
        chkTtd.addEventListener('change', function () {
            ttdBox.classList.toggle('d-none', !chkTtd.checked);
            contNote.classList.toggle('d-none', chkTtd.checked);
        });
    }

    function applyStartPage() {
        if (!inpStart || !dynStyle) return;
        var startNum = parseInt(inpStart.value, 10);
        if (isNaN(startNum) || startNum < 1) startNum = 1;
        // counter-reset pada body mengeset nilai sebelum halaman pertama dicetak
        var resetVal = startNum - 1;
        dynStyle.textContent = '@media print { body { counter-reset: page ' + resetVal + '; } }';
    }

    if (inpStart) {
        inpStart.addEventListener('input', applyStartPage);
        inpStart.addEventListener('change', applyStartPage);
        applyStartPage();
    }
})();
</script>

</body>
</html>
