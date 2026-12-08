<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
<meta name="csrf-token" content="<?= e($this->security->get_csrf_hash()) ?>">
<meta name="csrf-name" content="<?= e($this->security->get_csrf_token_name()) ?>">
<title><?= e($title ?? 'SIPA') ?></title>

<!-- Bootstrap 5.3 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<!-- Select2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<!-- Custom CSS -->
<link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . (file_exists(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '2.9.2')) ?>">
</head>
<body>
<script>
(function() {
    try {
        if (localStorage.getItem('sipa_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
            document.body.classList.add('sidebar-collapsed');
        }
    } catch (e) {}
})();
</script>

<?php 
$user = $user ?? $this->currentUser ?? $this->auth->user(); 
$userRole = !empty($user->role) ? $user->role : '';
?>

<!-- ========== SIDEBAR ========== -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-building-fill-check"></i>
        </div>
        <div class="brand-text flex-grow-1">
            <span class="brand-name">SIPA</span>
            <small>Kabupaten Tapin</small>
        </div>
        <button type="button" class="btn btn-link d-lg-none ms-auto p-0" id="sidebarClose" aria-label="Tutup Menu" title="Tutup Menu">
            <i class="bi bi-x-lg fs-5"></i>
        </button>
    </div>

    <?php
    $seg1 = (string) $this->uri->segment(1);
    $seg2 = (string) $this->uri->segment(2);

    $hasRkbmd = can_access('rkbmd_pengadaan') || can_access('rkbmd_pemeliharaan') || can_access('rkbmd_pemanfaatan') || can_access('rkbmd_pemindahtanganan') || can_access('rkbmd_penghapusan');
    $canRkbmdInput = $hasRkbmd && in_array($userRole, ['admin', 'skpd', 'operator_skpd', 'pimpinan', 'penetap']);
    $canVerifRkbmd = can_access('verifikasi_rkbmd') && in_array($userRole, ['admin', 'verifikator']);

    $isRkbmdActive   = in_array($seg1, ['rkbmd', 'verifikasi']);
    $isSshActive     = ($seg1 === 'ssh');
    $isSbuActive     = ($seg1 === 'sbu');
    $isMasterActive  = ($seg1 === 'master' && in_array($seg2, ['skpd', 'barang', 'kode_barang_sipd', 'barang_sipd', 'akun_belanja', 'akun', 'satuan', 'periode']));
    $isSettingActive = (($seg1 === 'master' && $seg2 === 'user') || in_array($seg1, ['wa', 'telegram']) || ($seg1 === 'sistem' && strpos($seg2, 'penandatangan') === 0));
    $isSystemActive  = (in_array($seg1, ['dokumentasi', 'updater']) || ($seg1 === 'sistem' && strpos($seg2, 'penandatangan') !== 0) || ($seg1 === 'master' && $seg2 === 'pembersihan'));
    ?>

    <nav class="sidebar-nav">
        <div class="nav-section">Utama</div>
        <a href="<?= site_url('dashboard') ?>" class="nav-link <?= $seg1 === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>

        <?php if ($canRkbmdInput || $canVerifRkbmd || can_access('ssh') || can_access('sbu') || can_access('laporan')): ?>
        <div class="nav-section">Modul &amp; Pelaporan</div>
        <?php endif; ?>

        <!-- ========== MODUL RKBMD ========== -->
        <?php if ($canRkbmdInput): ?>
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isRkbmdActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupRkbmd"
                    aria-expanded="<?= $isRkbmdActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupRkbmd">
                <i class="bi bi-clipboard2-data-fill"></i>
                <span>RKBMD</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isRkbmdActive ? 'show' : '' ?>" id="navGroupRkbmd">
                <ul class="nav-submenu">
                    <?php if (can_access('rkbmd_pengadaan')): ?>
                    <li>
                        <a href="<?= site_url('rkbmd/pengadaan') ?>" class="nav-link <?= ($seg1 === 'rkbmd' && $seg2 === 'pengadaan') ? 'active' : '' ?>">
                            <i class="bi bi-cart-plus-fill"></i> <span>Pengadaan</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('rkbmd_pemeliharaan')): ?>
                    <li>
                        <a href="<?= site_url('rkbmd/pemeliharaan') ?>" class="nav-link <?= ($seg1 === 'rkbmd' && $seg2 === 'pemeliharaan') ? 'active' : '' ?>">
                            <i class="bi bi-tools"></i> <span>Pemeliharaan</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('rkbmd_pemanfaatan')): ?>
                    <li>
                        <a href="<?= site_url('rkbmd/pemanfaatan') ?>" class="nav-link <?= ($seg1 === 'rkbmd' && $seg2 === 'pemanfaatan') ? 'active' : '' ?>">
                            <i class="bi bi-share-fill"></i> <span>Pemanfaatan</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('rkbmd_pemindahtanganan')): ?>
                    <li>
                        <a href="<?= site_url('rkbmd/pemindahtanganan') ?>" class="nav-link <?= ($seg1 === 'rkbmd' && $seg2 === 'pemindahtanganan') ? 'active' : '' ?>">
                            <i class="bi bi-arrow-left-right"></i> <span>Pemindahtanganan</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('rkbmd_penghapusan')): ?>
                    <li>
                        <a href="<?= site_url('rkbmd/penghapusan') ?>" class="nav-link <?= ($seg1 === 'rkbmd' && $seg2 === 'penghapusan') ? 'active' : '' ?>">
                            <i class="bi bi-trash3-fill"></i> <span>Penghapusan</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if ($canVerifRkbmd): ?>
                    <li>
                        <a href="<?= site_url('verifikasi') ?>" class="nav-link <?= $seg1 === 'verifikasi' ? 'active' : '' ?>">
                            <i class="bi bi-check2-square"></i> <span>Verifikasi Usulan</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php elseif ($canVerifRkbmd): ?>
        <a href="<?= site_url('verifikasi') ?>" class="nav-link <?= $seg1 === 'verifikasi' ? 'active' : '' ?>">
            <i class="bi bi-check2-square"></i> <span>Verifikasi RKBMD</span>
        </a>
        <?php endif; ?>

        <!-- ========== MODUL STANDAR SATUAN HARGA (SSH) ========== -->
        <?php if (can_access('ssh')): ?>
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isSshActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupSsh"
                    aria-expanded="<?= $isSshActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupSsh">
                <i class="bi bi-box-seam-fill"></i>
                <span>Standar Harga (SSH)</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isSshActive ? 'show' : '' ?>" id="navGroupSsh">
                <ul class="nav-submenu">
                    <?php if (in_array($userRole, ['operator_skpd', 'skpd', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('ssh/usulan') ?>" class="nav-link <?= ($seg1 === 'ssh' && in_array($seg2, ['usulan', 'tambah', 'edit'])) ? 'active' : '' ?>">
                            <i class="bi bi-file-earmark-plus"></i> <span>Usulan SSH</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('verifikasi_standar') && in_array($userRole, ['verifikator', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('ssh/verifikasi') ?>" class="nav-link <?= ($seg1 === 'ssh' && $seg2 === 'verifikasi') ? 'active' : '' ?>">
                            <i class="bi bi-patch-check-fill"></i> <span>Verifikasi SSH</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('penetapan_standar') && in_array($userRole, ['penetap', 'pimpinan', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('ssh/penetapan') ?>" class="nav-link <?= ($seg1 === 'ssh' && $seg2 === 'penetapan') ? 'active' : '' ?>">
                            <i class="bi bi-award-fill"></i> <span>Penetapan SSH</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <li>
                        <a href="<?= site_url('ssh/master_data') ?>" class="nav-link <?= ($seg1 === 'ssh' && $seg2 === 'master_data') ? 'active' : '' ?>">
                            <i class="bi bi-journal-check"></i> <span>Master Data SSH</span>
                        </a>
                    </li>

                    <?php if (can_access('jadwal_standar') && in_array($userRole, ['admin', 'verifikator'])): ?>
                    <li>
                        <a href="<?= site_url('ssh/jadwal') ?>" class="nav-link <?= ($seg1 === 'ssh' && $seg2 === 'jadwal') ? 'active' : '' ?>">
                            <i class="bi bi-calendar-check-fill"></i> <span>Jadwal Pengusulan</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========== MODUL STANDAR BIAYA UMUM (SBU) ========== -->
        <?php if (can_access('sbu')): ?>
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isSbuActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupSbu"
                    aria-expanded="<?= $isSbuActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupSbu">
                <i class="bi bi-receipt-cutoff"></i>
                <span>Standar Biaya (SBU)</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isSbuActive ? 'show' : '' ?>" id="navGroupSbu">
                <ul class="nav-submenu">
                    <?php if (in_array($userRole, ['operator_skpd', 'skpd', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('sbu/usulan') ?>" class="nav-link <?= ($seg1 === 'sbu' && in_array($seg2, ['usulan', 'tambah', 'edit'])) ? 'active' : '' ?>">
                            <i class="bi bi-file-earmark-plus"></i> <span>Usulan SBU</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('verifikasi_standar') && in_array($userRole, ['verifikator', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('sbu/verifikasi') ?>" class="nav-link <?= ($seg1 === 'sbu' && $seg2 === 'verifikasi') ? 'active' : '' ?>">
                            <i class="bi bi-check2-circle"></i> <span>Verifikasi SBU</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (can_access('penetapan_standar') && in_array($userRole, ['penetap', 'pimpinan', 'admin'])): ?>
                    <li>
                        <a href="<?= site_url('sbu/penetapan') ?>" class="nav-link <?= ($seg1 === 'sbu' && $seg2 === 'penetapan') ? 'active' : '' ?>">
                            <i class="bi bi-shield-check"></i> <span>Penetapan SBU</span>
                        </a>
                    </li>
                    <?php endif; ?>

                    <li>
                        <a href="<?= site_url('sbu/master_data') ?>" class="nav-link <?= ($seg1 === 'sbu' && $seg2 === 'master_data') ? 'active' : '' ?>">
                            <i class="bi bi-journal-bookmark-fill"></i> <span>Master Data SBU</span>
                        </a>
                    </li>

                    <?php if (can_access('jadwal_standar') && in_array($userRole, ['admin', 'verifikator'])): ?>
                    <li>
                        <a href="<?= site_url('sbu/jadwal') ?>" class="nav-link <?= ($seg1 === 'sbu' && $seg2 === 'jadwal') ? 'active' : '' ?>">
                            <i class="bi bi-calendar-check-fill"></i> <span>Jadwal Pengusulan</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========== LAPORAN ========== -->
        <?php if (can_access('laporan')): ?>
        <a href="<?= site_url('laporan') ?>" class="nav-link <?= $seg1 === 'laporan' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i> <span>Laporan &amp; Rekap</span>
        </a>
        <?php endif; ?>

        <!-- ========== ADMINISTRASI (KHUSUS ADMIN) ========== -->
        <?php if ($userRole === 'admin'): ?>
        <div class="nav-section">Administrasi</div>

        <!-- Master Data Referensi -->
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isMasterActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupMaster"
                    aria-expanded="<?= $isMasterActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupMaster">
                <i class="bi bi-database-fill"></i>
                <span>Master Data</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isMasterActive ? 'show' : '' ?>" id="navGroupMaster">
                <ul class="nav-submenu">
                    <li>
                        <a href="<?= site_url('master/skpd') ?>" class="nav-link <?= ($seg1 === 'master' && $seg2 === 'skpd') ? 'active' : '' ?>">
                            <i class="bi bi-bank"></i> <span>SKPD</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/barang') ?>" class="nav-link <?= ($seg1 === 'master' && $seg2 === 'barang') ? 'active' : '' ?>">
                            <i class="bi bi-box-seam"></i> <span>Barang BMD</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/kode_barang_sipd') ?>" class="nav-link <?= ($seg1 === 'master' && in_array($seg2, ['kode_barang_sipd', 'barang_sipd'])) ? 'active' : '' ?>">
                            <i class="bi bi-tags"></i> <span>Kode Barang SIPD</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/akun_belanja') ?>" class="nav-link <?= ($seg1 === 'master' && in_array($seg2, ['akun_belanja', 'akun'])) ? 'active' : '' ?>">
                            <i class="bi bi-journal-text"></i> <span>Akun Belanja SIPD</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/satuan') ?>" class="nav-link <?= ($seg1 === 'master' && $seg2 === 'satuan') ? 'active' : '' ?>">
                            <i class="bi bi-rulers"></i> <span>Satuan Standar</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/periode') ?>" class="nav-link <?= ($seg1 === 'master' && $seg2 === 'periode') ? 'active' : '' ?>">
                            <i class="bi bi-calendar3"></i> <span>Periode Anggaran</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Pengaturan & Integrasi -->
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isSettingActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupSetting"
                    aria-expanded="<?= $isSettingActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupSetting">
                <i class="bi bi-sliders2"></i>
                <span>Pengaturan &amp; Integrasi</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isSettingActive ? 'show' : '' ?>" id="navGroupSetting">
                <ul class="nav-submenu">
                    <li>
                        <a href="<?= site_url('master/user') ?>" class="nav-link <?= ($seg1 === 'master' && $seg2 === 'user') ? 'active' : '' ?>">
                            <i class="bi bi-people-fill"></i> <span>Manajemen Pengguna</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('wa/settings') ?>" class="nav-link <?= $seg1 === 'wa' ? 'active' : '' ?>">
                            <i class="bi bi-whatsapp text-success"></i> <span>Integrasi WhatsApp</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('telegram/settings') ?>" class="nav-link <?= $seg1 === 'telegram' ? 'active' : '' ?>">
                            <i class="bi bi-telegram text-info"></i> <span>Notifikasi Telegram</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('sistem/penandatangan') ?>" class="nav-link <?= ($seg1 === 'sistem' && strpos($seg2, 'penandatangan') === 0) ? 'active' : '' ?>">
                            <i class="bi bi-pen-fill text-warning"></i> <span>Kop &amp; Penandatangan</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Sistem & Pemeliharaan -->
        <div class="nav-group">
            <button type="button"
                    class="nav-link nav-group-toggle <?= $isSystemActive ? 'has-active' : '' ?>"
                    data-bs-toggle="collapse"
                    data-bs-target="#navGroupSystem"
                    aria-expanded="<?= $isSystemActive ? 'true' : 'false' ?>"
                    aria-controls="navGroupSystem">
                <i class="bi bi-gear-wide-connected"></i>
                <span>Sistem &amp; Pemeliharaan</span>
                <i class="bi bi-chevron-down nav-chevron"></i>
            </button>
            <div class="collapse <?= $isSystemActive ? 'show' : '' ?>" id="navGroupSystem">
                <ul class="nav-submenu">
                    <li>
                        <a href="<?= site_url('updater') ?>" class="nav-link <?= $seg1 === 'updater' ? 'active' : '' ?>">
                            <i class="bi bi-cloud-arrow-down-fill text-info"></i> <span>Pembaruan Sistem</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('sistem/backup_db') ?>" class="nav-link <?= ($seg1 === 'sistem' && strpos($seg2, 'backup_db') === 0) ? 'active' : '' ?>">
                            <i class="bi bi-database-fill-down text-success"></i> <span>Backup &amp; Restore DB</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('sistem/audit_log') ?>" class="nav-link <?= ($seg1 === 'sistem' && strpos($seg2, 'audit_log') === 0) ? 'active' : '' ?>">
                            <i class="bi bi-activity text-warning"></i> <span>Log Aktivitas</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('sistem/maintenance') ?>" class="nav-link <?= ($seg1 === 'sistem' && $seg2 === 'maintenance') ? 'active' : '' ?>">
                            <i class="bi bi-tools"></i> <span>Mode Pemeliharaan</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('dokumentasi') ?>" class="nav-link <?= $seg1 === 'dokumentasi' ? 'active' : '' ?>">
                            <i class="bi bi-journal-code"></i> <span>Dokumentasi &amp; Changelog</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= site_url('master/pembersihan') ?>" class="nav-link nav-link-danger <?= ($seg1 === 'master' && $seg2 === 'pembersihan') ? 'active' : '' ?>">
                            <i class="bi bi-trash3-fill text-danger"></i> <span>Pembersihan Data</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <?php if ($userRole === 'admin'): ?>
        <a href="<?= site_url('dokumentasi') ?>" class="text-decoration-none text-muted" title="Buka Catatan Rilis & Dokumentasi Sistem">
            <small class="d-inline-flex align-items-center gap-1">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-0.5">v<?= $this->config->item('app_version') ?: '2.9.0' ?></span>
                <span>&copy; BKAD <?= date('Y') ?></span>
                <i class="bi bi-info-circle ms-0.5"></i>
            </small>
        </a>
        <?php else: ?>
        <small>v<?= $this->config->item('app_version') ?: '2.9.0' ?> &copy; BKAD <?= date('Y') ?></small>
        <?php endif; ?>
    </div>
</aside>

<!-- ========== MAIN ========== -->
<main class="main-wrapper">
    <header class="topbar">
        <button class="btn btn-link sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar" title="Toggle Sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="topbar-title d-none d-md-block">
            <?= e($title ?? '') ?>
        </div>

        <div class="topbar-actions">
            <!-- Jam Server Real-time (WITA) -->
            <div class="d-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill bg-light border text-muted small font-monospace me-1" 
                 id="serverClockWidget" 
                 data-bs-toggle="tooltip" 
                 data-bs-placement="bottom" 
                 title="Waktu Server (WITA): <?= date('d M Y') ?>">
                <i class="bi bi-clock-history text-primary"></i>
                <span id="serverClockText" class="fw-bold text-dark"><?= date('H:i:s') ?></span>
                <span class="badge bg-secondary-subtle text-secondary border px-1 d-none d-md-inline" style="font-size: 10px;">WITA</span>
            </div>

            <!-- Pemilih Tahun Periode Anggaran Global -->
            <?php 
            $currYear = function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2027;
            $allYears = function_exists('get_daftar_tahun_anggaran') ? get_daftar_tahun_anggaran() : [2028, 2027, 2026, 2025];
            ?>
            <div class="dropdown me-1">
                <button class="btn btn-sm btn-outline-primary dropdown-toggle d-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill fw-bold" 
                        type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Tahun Anggaran Aktif: Klik untuk beralih tahun">
                    <i class="bi bi-calendar2-check-fill text-primary"></i>
                    <span>TA <?= (int) $currYear ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" style="min-width: 220px;">
                    <li class="dropdown-header text-uppercase small fw-bold text-muted px-3 d-flex align-items-center justify-content-between">
                        <span>Pilih Tahun Anggaran</span>
                        <span class="badge bg-primary text-white font-monospace" style="font-size:10px;">TA <?= (int)$currYear ?></span>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <?php foreach ($allYears as $y): ?>
                    <li>
                        <a class="dropdown-item d-flex align-items-center justify-content-between py-2 <?= ($y === $currYear) ? 'active fw-bold' : '' ?>" 
                           href="<?= site_url('switch-year/' . $y) ?>">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-<?= ($y === $currYear) ? 'check-circle-fill' : 'circle' ?>"></i>
                                <span>Tahun <?= $y ?></span>
                            </div>
                            <?php if ($y == 2027): ?>
                                <span class="badge bg-warning text-dark font-monospace" style="font-size:10px;">Perencanaan</span>
                            <?php elseif ($y == (int)date('Y')): ?>
                                <span class="badge bg-info-subtle text-info border font-monospace" style="font-size:10px;">Berjalan</span>
                            <?php elseif ($y < (int)date('Y')): ?>
                                <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size:10px;">Arsip</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Notifikasi -->
            <div class="dropdown">
                <button class="btn btn-link position-relative p-2 text-secondary" data-bs-toggle="dropdown" aria-label="Notifikasi" id="dropdownNotifBtn">
                    <i class="bi bi-bell-fill fs-5"></i>
                    <span id="notif-badge" class="position-absolute top-1 start-100 translate-middle badge rounded-pill bg-danger border border-white" style="display:none; font-size: 10px; padding: 3px 6px;">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-dropdown shadow border-0" style="width: 360px; max-height: 480px; padding: 0;">
                    <div class="dropdown-header d-flex justify-content-between align-items-center py-2.5 px-3 border-bottom bg-light">
                        <div class="d-flex align-items-center gap-1.5">
                            <i class="bi bi-bell-fill text-primary"></i>
                            <strong class="text-dark">Notifikasi</strong>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary-subtle text-secondary" id="notif-count">0 belum dibaca</span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-primary text-decoration-none fw-semibold" id="btn-read-all-notif" style="font-size: 11px; display: none;">Tandai semua dibaca</button>
                        </div>
                    </div>
                    <div id="notif-list" class="notif-list" style="max-height: 360px; overflow-y: auto;">
                        <div class="text-center text-muted py-4 small">
                            <div class="spinner-border spinner-border-sm text-primary mb-1" role="status"></div>
                            <div>Memuat notifikasi...</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User menu -->
            <div class="dropdown">
                <button class="btn btn-link user-menu" data-bs-toggle="dropdown">
                    <div class="user-avatar"><?= !empty($user->nama_lengkap) ? strtoupper(substr($user->nama_lengkap, 0, 1)) : 'U' ?></div>
                    <div class="user-info d-none d-md-block">
                        <strong><?= e(!empty($user->nama_lengkap) ? $user->nama_lengkap : 'Pengguna') ?></strong>
                        <small class="text-muted"><?= e(ucfirst($userRole ?: 'User')) ?></small>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </header>

    <div class="content-wrapper">
        <?php if ($userRole === 'admin' && function_exists('get_setting') && get_setting('maintenance_mode', '0') === '1'): ?>
        <div class="alert alert-warning border-warning d-flex justify-content-between align-items-center py-2 px-3 mb-3 small shadow-sm">
            <div>
                <i class="bi bi-cone-striped me-1"></i>
                <strong>Mode Pemeliharaan Sedang Aktif!</strong> Pengguna non-admin tidak dapat mengakses aplikasi saat ini.
            </div>
            <a href="<?= site_url('sistem/maintenance') ?>" class="btn btn-warning btn-sm py-0.5 px-2 fw-semibold">Kelola</a>
        </div>
        <?php endif; ?>
        <?= flash_alert() ?>
