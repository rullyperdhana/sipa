<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Sistem - Utilitas Administrasi Tingkat Lanjut (Khusus Admin)
 * Mencakup:
 * 1. Monitoring Audit Log (log_aktivitas) & Export CSV
 * 2. Backup & Download Database MySQL (.sql.gz) murni PHP tanpa shell/mysqldump
 * 3. Mode Pemeliharaan (Maintenance Mode) & Pengingat Jadwal Akan Tutup (Telegram + In-App)
 */
class Sistem extends Admin_Controller
{
    private $dbBackupDir;

    public function __construct()
    {
        parent::__construct();
        $this->dbBackupDir = APPPATH . 'backups' . DIRECTORY_SEPARATOR . 'db';
        $this->_ensureDbBackupDir();
    }

    // =========================================================================
    // 1. MONITORING AUDIT LOG (log_aktivitas)
    // =========================================================================

    public function audit_log()
    {
        $filters = [
            'q'         => trim((string) $this->input->get('q', TRUE)),
            'aksi'      => trim((string) $this->input->get('aksi', TRUE)),
            'modul'     => trim((string) $this->input->get('modul', TRUE)),
            'date_from' => trim((string) $this->input->get('date_from', TRUE)),
            'date_to'   => trim((string) $this->input->get('date_to', TRUE)),
        ];

        $page    = max(1, (int) $this->input->get('page'));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;

        $hasTable = $this->db->table_exists('log_aktivitas');
        $rows = [];
        $total = 0;
        $aksiList = [];
        $modulList = [];
        $todayCount = 0;
        $failCount = 0;

        if ($hasTable) {
            $this->_applyAuditFilters($filters);
            $total = (int) $this->db->count_all_results('log_aktivitas');

            $this->_applyAuditFilters($filters);
            $rows = $this->db->select('l.*, u.nama_lengkap, u.role')
                ->from('log_aktivitas l')
                ->join('users u', 'u.id = l.user_id', 'left')
                ->order_by('l.id', 'DESC')
                ->limit($perPage, $offset)
                ->get()
                ->result();

            $aksiList = $this->db->select('DISTINCT(aksi) AS aksi', FALSE)
                ->from('log_aktivitas')
                ->where('aksi IS NOT NULL', NULL, FALSE)
                ->where('aksi !=', '')
                ->order_by('aksi', 'ASC')
                ->get()->result();

            $modulList = $this->db->select('DISTINCT(modul) AS modul', FALSE)
                ->from('log_aktivitas')
                ->where('modul IS NOT NULL', NULL, FALSE)
                ->where('modul !=', '')
                ->order_by('modul', 'ASC')
                ->get()->result();

            $todayCount = (int) $this->db->where('DATE(created_at)', date('Y-m-d'))->count_all_results('log_aktivitas');
            $failCount  = (int) $this->db->where('aksi', 'login_failed')->where('created_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))->count_all_results('log_aktivitas');
        }

        $totalPages = max(1, (int) ceil($total / $perPage));

        $data = [
            'title'      => 'Log Aktivitas & Audit Trail',
            'hasTable'   => $hasTable,
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
            'filters'    => $filters,
            'aksiList'   => $aksiList,
            'modulList'  => $modulList,
            'todayCount' => $todayCount,
            'failCount'  => $failCount,
            'user'       => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('sistem/audit_log', $data);
        $this->load->view('templates/footer');
    }

    public function audit_log_export()
    {
        if (!$this->db->table_exists('log_aktivitas')) {
            show_error('Tabel log_aktivitas tidak ditemukan.', 404);
        }

        $filters = [
            'q'         => trim((string) $this->input->get('q', TRUE)),
            'aksi'      => trim((string) $this->input->get('aksi', TRUE)),
            'modul'     => trim((string) $this->input->get('modul', TRUE)),
            'date_from' => trim((string) $this->input->get('date_from', TRUE)),
            'date_to'   => trim((string) $this->input->get('date_to', TRUE)),
        ];

        $this->_applyAuditFilters($filters);
        $rows = $this->db->select('l.id, l.created_at, l.username, u.nama_lengkap, u.role, l.aksi, l.modul, l.keterangan, l.ip_address')
            ->from('log_aktivitas l')
            ->join('users u', 'u.id = l.user_id', 'left')
            ->order_by('l.id', 'DESC')
            ->limit(5000)
            ->get()
            ->result();

        $filename = 'audit_log_sipa_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM agar Excel membaca karakter dengan benar
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Waktu', 'Username', 'Nama Lengkap', 'Role', 'Aksi', 'Modul', 'Keterangan', 'IP Address']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r->id,
                $r->created_at,
                $r->username ?: '-',
                $r->nama_lengkap ?: '-',
                $r->role ?: '-',
                $r->aksi,
                $r->modul ?: '-',
                $r->keterangan ?: '-',
                $r->ip_address ?: '-'
            ]);
        }
        fclose($out);
        exit;
    }

    private function _applyAuditFilters(array $filters)
    {
        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $this->db->group_start()
                ->like('l.username', $q)
                ->or_like('l.keterangan', $q)
                ->or_like('l.ip_address', $q)
                ->or_like('l.aksi', $q)
                ->group_end();
        }
        if ($filters['aksi'] !== '') {
            $this->db->where('l.aksi', $filters['aksi']);
        }
        if ($filters['modul'] !== '') {
            $this->db->where('l.modul', $filters['modul']);
        }
        if ($filters['date_from'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
            $this->db->where('l.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if ($filters['date_to'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
            $this->db->where('l.created_at <=', $filters['date_to'] . ' 23:59:59');
        }
    }

    // =========================================================================
    // 2. BACKUP & DOWNLOAD DATABASE MYSQL MURNI PHP (TANPA SHELL / MYSQLDUMP)
    // =========================================================================

    public function backup_db()
    {
        $backups = $this->_listDbBackups();
        $dbStats = $this->_getDbStats();

        $data = [
            'title'     => 'Backup Database MySQL',
            'backups'   => $backups,
            'dbStats'   => $dbStats,
            'hasGzip'   => function_exists('gzopen'),
            'writable'  => is_dir($this->dbBackupDir) && is_writable($this->dbBackupDir),
            'user'      => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('sistem/backup_db', $data);
        $this->load->view('templates/footer');
    }

    public function backup_db_create()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }

        if (!is_dir($this->dbBackupDir) || !is_writable($this->dbBackupDir)) {
            $this->session->set_flashdata('danger', 'Direktori backup database (' . $this->dbBackupDir . ') tidak dapat ditulisi oleh user web server.');
            redirect('sistem/backup_db');
            return;
        }

        @set_time_limit(240);
        $res = $this->_createDbBackupFile('db');
        if ($res['ok']) {
            $this->_pruneOldDbBackups(12);
            $this->logger->record('backup_db', 'sistem', "Backup database {$res['filename']} ({$res['tables']} tabel, {$res['size_human']})");
            $this->session->set_flashdata('success', "Backup database berhasil dibuat: <strong>{$res['filename']}</strong> ({$res['tables']} tabel, {$res['size_human']}).");
        } else {
            $this->session->set_flashdata('danger', 'Gagal mengekspor database: ' . $res['error']);
        }

        redirect('sistem/backup_db');
    }

    /**
     * POST: Restore database dari arsip backup di server ATAU dari file upload (.sql / .sql.gz)
     */
    public function backup_db_restore()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }

        $password = (string) $this->input->post('password', FALSE);
        $confirm  = strtoupper(trim((string) $this->input->post('confirm_text', TRUE)));
        $mode     = trim((string) $this->input->post('mode', TRUE)) ?: 'archive';

        if ($confirm !== 'RESTORE') {
            $this->session->set_flashdata('danger', 'Konfirmasi gagal. Anda wajib mengetik kata RESTORE dengan benar.');
            redirect('sistem/backup_db');
            return;
        }

        if (!$this->_verifyAdminPassword($password)) {
            $this->session->set_flashdata('danger', 'Password administrator tidak valid. Proses restore database dibatalkan.');
            redirect('sistem/backup_db');
            return;
        }

        $targetPath   = '';
        $sourceLabel  = '';
        $isTempUpload = FALSE;

        if ($mode === 'upload') {
            if (empty($_FILES['sql_file']['name']) || (int) ($_FILES['sql_file']['error'] ?? 1) !== UPLOAD_ERR_OK) {
                $this->session->set_flashdata('danger', 'File SQL (.sql / .sql.gz) wajib dipilih dan diunggah dengan benar.');
                redirect('sistem/backup_db');
                return;
            }
            $origName = (string) $_FILES['sql_file']['name'];
            if (!preg_match('/\.sql(\.gz)?$/i', $origName)) {
                $this->session->set_flashdata('danger', 'Format file tidak didukung. Gunakan file berformat .sql atau .sql.gz.');
                redirect('sistem/backup_db');
                return;
            }
            $targetPath   = $_FILES['sql_file']['tmp_name'];
            $sourceLabel  = $origName;
            $isTempUpload = TRUE;
        } else {
            $filename = trim((string) $this->input->post('filename', TRUE));
            if (!preg_match('/^db_[a-zA-Z0-9._-]+\.sql(\.gz)?$/', $filename)) {
                $this->session->set_flashdata('danger', 'Nama file arsip backup tidak valid.');
                redirect('sistem/backup_db');
                return;
            }
            $targetPath  = $this->dbBackupDir . DIRECTORY_SEPARATOR . $filename;
            $sourceLabel = $filename;
            if (!is_file($targetPath)) {
                $this->session->set_flashdata('danger', 'File arsip backup tidak ditemukan di server.');
                redirect('sistem/backup_db');
                return;
            }
        }

        @set_time_limit(300);

        // 1. Buat Safety Backup otomatis sebelum menimpa database
        $safetyInfo = '';
        if (is_dir($this->dbBackupDir) && is_writable($this->dbBackupDir)) {
            $safety = $this->_createDbBackupFile('db_pre_restore');
            if ($safety['ok']) {
                $safetyInfo = " Safety backup otomatis disimpan sebagai <strong>{$safety['filename']}</strong>.";
            }
        }

        // 2. Jalankan streaming restore SQL
        $isGzip = (bool) preg_match('/\.gz$/i', $sourceLabel);
        $restoreRes = $this->_executeSqlFileStreaming($targetPath, $isGzip);

        if ($isTempUpload && is_file($targetPath)) {
            @unlink($targetPath);
        }

        if ($restoreRes['ok']) {
            $this->logger->record('restore_db', 'sistem', "Restore database berhasil dari {$sourceLabel} ({$restoreRes['executed']} query dieksekusi)");
            $this->session->set_flashdata('success', "Restore database berhasil dari <strong>" . htmlspecialchars($sourceLabel, ENT_QUOTES, 'UTF-8') . "</strong> ({$restoreRes['executed']} pernyataan SQL dieksekusi).{$safetyInfo}");
        } else {
            $this->logger->record('restore_db_failed', 'sistem', "Restore database gagal dari {$sourceLabel}: {$restoreRes['error']}");
            $this->session->set_flashdata('danger', 'Restore database gagal: ' . htmlspecialchars($restoreRes['error'], ENT_QUOTES, 'UTF-8') . $safetyInfo);
        }

        redirect('sistem/backup_db');
    }

    public function backup_db_download($filename = '')
    {
        if (!preg_match('/^db_[a-zA-Z0-9._-]+\.sql(\.gz)?$/', $filename)) {
            show_error('Nama file backup tidak valid.', 400);
        }
        $fullPath = $this->dbBackupDir . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($fullPath)) {
            show_error('File backup tidak ditemukan.', 404);
        }

        $this->logger->record('download_backup_db', 'sistem', "Mengunduh backup database: {$filename}");

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Pragma: public');
        readfile($fullPath);
        exit;
    }

    public function backup_db_delete()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }
        $filename = trim((string) $this->input->post('filename', TRUE));
        if (!preg_match('/^db_[a-zA-Z0-9._-]+\.sql(\.gz)?$/', $filename)) {
            $this->session->set_flashdata('danger', 'Nama file backup tidak valid.');
            redirect('sistem/backup_db');
            return;
        }
        $fullPath = $this->dbBackupDir . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath) && @unlink($fullPath)) {
            $this->logger->record('delete_backup_db', 'sistem', "Menghapus backup database: {$filename}");
            $this->session->set_flashdata('success', "File backup <strong>{$filename}</strong> berhasil dihapus.");
        } else {
            $this->session->set_flashdata('danger', 'Gagal menghapus file backup.');
        }
        redirect('sistem/backup_db');
    }

    // =========================================================================
    // 3. MODE PEMELIHARAAN & PENGINGAT JADWAL AKAN TUTUP
    // =========================================================================

    public function maintenance()
    {
        $this->load->library('telegram_service');

        $activeSchedules = [];
        $pendingSkpds    = [];
        $thAktif         = function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : (int) date('Y');

        try {
            if ($this->db->table_exists('standar_harga_jadwal')) {
                $today = date('Y-m-d');
                $activeSchedules = $this->db->where('status', 'buka')
                    ->where('tanggal_selesai >=', $today)
                    ->order_by('tanggal_selesai', 'ASC')
                    ->get('standar_harga_jadwal')
                    ->result();
            }

            if ($this->db->table_exists('standar_harga_usulan') && $this->db->table_exists('skpd')) {
                $pendingSkpds = $this->db->select('s.id AS skpd_id, s.nama_skpd, u.tipe, SUM(CASE WHEN u.status = "Draft" THEN 1 ELSE 0 END) AS jml_draft, SUM(CASE WHEN u.status = "Direvisi" THEN 1 ELSE 0 END) AS jml_revisi, COUNT(u.id) AS total_pending')
                    ->from('standar_harga_usulan u')
                    ->join('skpd s', 's.id = u.skpd_id', 'inner')
                    ->where('u.tahun_anggaran', $thAktif)
                    ->where_in('u.status', ['Draft', 'Direvisi'])
                    ->group_by(['s.id', 's.nama_skpd', 'u.tipe'])
                    ->order_by('total_pending', 'DESC')
                    ->get()
                    ->result();
            }
        } catch (\Throwable $e) {}

        $data = [
            'title'            => 'Pemeliharaan & Pengingat Jadwal',
            'maint_mode'       => get_setting('maintenance_mode', '0'),
            'maint_message'    => get_setting('maintenance_message', 'Sistem SIPA sedang dalam pemeliharaan terjadwal oleh Administrator BKAD Kabupaten Tapin. Mohon coba kembali beberapa saat lagi.'),
            'maint_until'      => get_setting('maintenance_until', ''),
            'activeSchedules'  => $activeSchedules,
            'pendingSkpds'     => $pendingSkpds,
            'thAktif'          => $thAktif,
            'telegramEnabled'  => $this->telegram_service->isEnabled(),
            'user'             => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('sistem/maintenance', $data);
        $this->load->view('templates/footer');
    }

    public function maintenance_save()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }

        $mode  = $this->input->post('maintenance_mode') ? '1' : '0';
        $msg   = trim((string) $this->input->post('maintenance_message', TRUE));
        $until = trim((string) $this->input->post('maintenance_until', TRUE));

        if ($msg === '') {
            $msg = 'Sistem SIPA sedang dalam pemeliharaan terjadwal oleh Administrator BKAD Kabupaten Tapin. Mohon coba kembali beberapa saat lagi.';
        }

        set_setting('maintenance_mode', $mode);
        set_setting('maintenance_message', $msg);
        set_setting('maintenance_until', $until);

        $statusLbl = $mode === '1' ? 'AKTIF' : 'NONAKTIF';
        $this->logger->record('maintenance_mode', 'sistem', "Mode Pemeliharaan diubah menjadi {$statusLbl}");
        $this->session->set_flashdata($mode === '1' ? 'warning' : 'success', "Mode Pemeliharaan berhasil disetel: <strong>{$statusLbl}</strong>.");
        redirect('sistem/maintenance');
    }

    public function send_reminder_jadwal()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }

        $this->load->library('telegram_service');
        $this->load->model('notifikasi_model');

        $thAktif   = function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : (int) date('Y');
        $sendTg    = $this->input->post('send_telegram') === '1';
        $sendInApp = $this->input->post('send_inapp') === '1';

        $today = date('Y-m-d');
        $schedules = $this->db->table_exists('standar_harga_jadwal')
            ? $this->db->where('status', 'buka')->where('tanggal_selesai >=', $today)->order_by('tanggal_selesai', 'ASC')->get('standar_harga_jadwal')->result()
            : [];

        $pendingSkpds = $this->db->select('s.id AS skpd_id, s.nama_skpd, u.tipe, SUM(CASE WHEN u.status = "Draft" THEN 1 ELSE 0 END) AS jml_draft, SUM(CASE WHEN u.status = "Direvisi" THEN 1 ELSE 0 END) AS jml_revisi')
            ->from('standar_harga_usulan u')
            ->join('skpd s', 's.id = u.skpd_id', 'inner')
            ->where('u.tahun_anggaran', $thAktif)
            ->where_in('u.status', ['Draft', 'Direvisi'])
            ->group_by(['s.id', 's.nama_skpd', 'u.tipe'])
            ->get()
            ->result();

        $results = [];

        // 1. Kirim In-App Notification ke seluruh operator SKPD yang masih punya Draft/Direvisi
        if ($sendInApp && !empty($pendingSkpds)) {
            $notifiedSkpd = 0;
            foreach ($pendingSkpds as $p) {
                $tipeLower = strtolower($p->tipe);
                $judul = "Pengingat Jadwal {$p->tipe} TA {$thAktif}";
                $pesan = "SKPD Anda masih memiliki {$p->jml_draft} usulan Draft dan {$p->jml_revisi} usulan Direvisi pada modul {$p->tipe} TA {$thAktif}. Segera lengkapi dan kirim sebelum jadwal ditutup.";
                $this->notifikasi_model->sendToSkpd((int) $p->skpd_id, $judul, $pesan, site_url($tipeLower . '/usulan'), 'warning');
                $notifiedSkpd++;
            }
            $results[] = "Notifikasi in-app terkirim ke {$notifiedSkpd} grup SKPD.";
        }

        // 2. Kirim Ringkasan ke Telegram BKAD
        if ($sendTg && $this->telegram_service->isEnabled()) {
            $lines = [];
            $lines[] = "⏰ <b>PENGINGAT JADWAL PENGUSULAN SIPA TA {$thAktif}</b>";
            $lines[] = "Tanggal: " . date('d M Y H:i') . " WITA\n";

            if (!empty($schedules)) {
                $lines[] = "<b>📅 Jadwal Aktif Saat Ini:</b>";
                foreach ($schedules as $sc) {
                    $sisaHari = max(0, (int) ceil((strtotime($sc->tanggal_selesai . ' 23:59:59') - time()) / 86400));
                    $lines[] = "• <b>" . htmlspecialchars($sc->nama_jadwal ?? ($sc->tipe . ' TA ' . $sc->tahun_anggaran)) . "</b> — Tutup: <code>{$sc->tanggal_selesai}</code> (Sisa {$sisaHari} hari)";
                }
                $lines[] = "";
            }

            if (!empty($pendingSkpds)) {
                $lines[] = "<b>⚠️ SKPD dengan Usulan Belum Dikirim (Draft/Revisi):</b>";
                foreach (array_slice($pendingSkpds, 0, 20) as $idx => $p) {
                    $lines[] = ($idx + 1) . ". " . htmlspecialchars($p->nama_skpd) . " ({$p->tipe}: {$p->jml_draft} Draft, {$p->jml_revisi} Revisi)";
                }
                if (count($pendingSkpds) > 20) {
                    $lines[] = "... dan " . (count($pendingSkpds) - 20) . " entri lainnya.";
                }
            } else {
                $lines[] = "✅ Tidak ada usulan Draft/Direvisi yang tertunda pada TA {$thAktif}.";
            }

            $tgRes = $this->telegram_service->sendMessage(implode("\n", $lines));
            $results[] = $tgRes['success'] ? 'Ringkasan Telegram berhasil dikirim.' : ('Telegram gagal: ' . $tgRes['message']);
        }

        if (empty($results)) {
            $this->session->set_flashdata('info', 'Tidak ada pengingat yang dikirim (pastikan kanal dipilih dan ada data tertunda/Telegram aktif).');
        } else {
            $this->logger->record('reminder_jadwal', 'sistem', implode(' | ', $results));
            $this->session->set_flashdata('success', implode(' ', $results));
        }

        redirect('sistem/maintenance');
    }

    // =========================================================================
    // 4. PENGATURAN KOP SURAT, LOGO & PENANDATANGAN DOKUMEN RESMI
    // =========================================================================

    public function penandatangan()
    {
        $ttd = function_exists('get_penandatangan') ? get_penandatangan() : [
            'kota' => 'Rantau', 'jabatan_1' => 'KEPALA BADAN KEUANGAN',
            'jabatan_2' => 'DAN ASET DAERAH KABUPATEN TAPIN',
            'nama' => 'HARVEY, S.E., M.M.', 'pangkat' => '', 'nip' => '19740512 199803 1 005'
        ];
        $kop = function_exists('get_kop_surat') ? get_kop_surat() : [
            'instansi_1' => 'PEMERINTAH KABUPATEN TAPIN',
            'instansi_2' => 'BADAN KEUANGAN DAN ASET DAERAH',
            'alamat'     => 'Kawasan Rantau Baru, Jl. Datu Nuraya, Rantau, Kabupaten Tapin, Kalimantan Selatan (71114)',
            'kontak'     => 'Laman Resmi: https://sipa.bkadtapinkab.online  •  Pos-el: bkad@tapinkab.go.id',
            'show_logo'  => TRUE,
            'logo_rel'   => 'assets/img/logo_tapin.png',
            'logo_url'   => base_url('assets/img/logo_tapin.png'),
            'is_custom'  => FALSE
        ];

        $data = [
            'title' => 'Pengaturan Kop Surat, Logo & Penandatangan',
            'ttd'   => $ttd,
            'kop'   => $kop,
            'user'  => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('sistem/penandatangan', $data);
        $this->load->view('templates/footer');
    }

    public function penandatangan_save()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode tidak diizinkan.', 405);
        }

        // 1. Data Kop Surat
        $kop1       = trim((string) $this->input->post('kop_instansi_1', TRUE));
        $kop2       = trim((string) $this->input->post('kop_instansi_2', TRUE));
        $kopAlamat  = trim((string) $this->input->post('kop_alamat', TRUE));
        $kopKontak  = trim((string) $this->input->post('kop_kontak', TRUE));
        $kopShow    = $this->input->post('kop_show_logo') ? '1' : '0';
        $resetLogo  = $this->input->post('reset_kop_logo') === '1';

        // 2. Data Penandatangan
        $kota     = trim((string) $this->input->post('ttd_kota', TRUE)) ?: 'Rantau';
        $jabatan1 = trim((string) $this->input->post('ttd_jabatan_1', TRUE));
        $jabatan2 = trim((string) $this->input->post('ttd_jabatan_2', TRUE));
        $nama     = trim((string) $this->input->post('ttd_nama', TRUE));
        $pangkat  = trim((string) $this->input->post('ttd_pangkat', TRUE));
        $nip      = trim((string) $this->input->post('ttd_nip', TRUE));

        if ($nama === '') {
            $this->session->set_flashdata('danger', 'Nama pejabat penandatangan wajib diisi.');
            redirect('sistem/penandatangan');
            return;
        }

        // 3. Proses Upload / Reset Logo Kop Surat
        $oldCustomLogo = trim((string) get_setting('kop_logo', ''));
        if ($resetLogo) {
            if ($oldCustomLogo !== '' && strpos($oldCustomLogo, 'uploads/kop/') === 0 && is_file(FCPATH . $oldCustomLogo)) {
                @unlink(FCPATH . $oldCustomLogo);
            }
            set_setting('kop_logo', '');
        } elseif (!empty($_FILES['kop_logo_file']['name'])) {
            $kopDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'kop';
            if (!is_dir($kopDir)) {
                @mkdir($kopDir, 0755, TRUE);
            }
            $ext = strtolower(pathinfo($_FILES['kop_logo_file']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['png', 'jpg', 'jpeg', 'webp'];
            $maxSize = 2 * 1024 * 1024; // 2 MB

            if (!in_array($ext, $allowedExt, TRUE)) {
                $this->session->set_flashdata('danger', 'Format logo tidak didukung. Gunakan file PNG, JPG, atau WEBP.');
                redirect('sistem/penandatangan');
                return;
            }
            if ((int) ($_FILES['kop_logo_file']['size'] ?? 0) > $maxSize) {
                $this->session->set_flashdata('danger', 'Ukuran file logo maksimal 2 MB.');
                redirect('sistem/penandatangan');
                return;
            }
            $imgInfo = @getimagesize($_FILES['kop_logo_file']['tmp_name']);
            if ($imgInfo === FALSE) {
                $this->session->set_flashdata('danger', 'File yang diunggah bukan gambar yang valid.');
                redirect('sistem/penandatangan');
                return;
            }

            $newFileName = 'logo_kop_' . date('Ymd_His') . '.' . $ext;
            $destAbs = $kopDir . DIRECTORY_SEPARATOR . $newFileName;
            if (!@move_uploaded_file($_FILES['kop_logo_file']['tmp_name'], $destAbs)) {
                $this->session->set_flashdata('danger', 'Gagal menyimpan file logo ke uploads/kop/. Pastikan izin tulis folder uploads/ aktif.');
                redirect('sistem/penandatangan');
                return;
            }

            // Hapus logo kustom lama bila ada
            if ($oldCustomLogo !== '' && strpos($oldCustomLogo, 'uploads/kop/') === 0 && is_file(FCPATH . $oldCustomLogo)) {
                @unlink(FCPATH . $oldCustomLogo);
            }
            set_setting('kop_logo', 'uploads/kop/' . $newFileName);
        }

        set_setting('kop_instansi_1', $kop1 ?: 'PEMERINTAH KABUPATEN TAPIN');
        set_setting('kop_instansi_2', $kop2 ?: 'BADAN KEUANGAN DAN ASET DAERAH');
        set_setting('kop_alamat', $kopAlamat);
        set_setting('kop_kontak', $kopKontak);
        set_setting('kop_show_logo', $kopShow);

        set_setting('ttd_kota', $kota);
        set_setting('ttd_jabatan_1', $jabatan1);
        set_setting('ttd_jabatan_2', $jabatan2);
        set_setting('ttd_nama', $nama);
        set_setting('ttd_pangkat', $pangkat);
        set_setting('ttd_nip', $nip);

        $this->logger->record('update_penandatangan', 'sistem', "Memperbarui Kop Surat & Penandatangan dokumen: {$nama} (NIP. {$nip})");
        $this->session->set_flashdata('success', 'Pengaturan Kop Surat, Logo, dan Penandatangan berhasil disimpan dan langsung berlaku pada cetakan Master SSH, SBU, dan Laporan.');
        redirect('sistem/penandatangan');
    }

    // =========================================================================
    // HELPER INTERNAL
    // =========================================================================

    private function _verifyAdminPassword($password)
    {
        if ($password === '' || empty($this->currentUser->id)) {
            return FALSE;
        }
        $row = $this->db->select('password')
            ->get_where('users', ['id' => (int) $this->currentUser->id])
            ->row();
        if (!$row || empty($row->password)) {
            return FALSE;
        }
        return password_verify($password, $row->password);
    }

    /**
     * Membuat arsip backup database (.sql.gz / .sql) murni PHP MySQLi
     */
    private function _createDbBackupFile($prefix = 'db')
    {
        $useGzip  = function_exists('gzopen');
        $dbName   = $this->db->database ?: 'sipa_db';
        $safeDb   = preg_replace('/[^a-zA-Z0-9_-]/', '_', $dbName);
        $filename = $prefix . '_' . $safeDb . '_' . date('Ymd_His') . ($useGzip ? '.sql.gz' : '.sql');
        $fullPath = $this->dbBackupDir . DIRECTORY_SEPARATOR . $filename;

        $handle = $useGzip ? @gzopen($fullPath, 'wb9') : @fopen($fullPath, 'wb');
        if (!$handle) {
            return ['ok' => FALSE, 'error' => 'Tidak dapat membuat file backup di ' . $this->dbBackupDir];
        }

        $write = function ($str) use ($handle, $useGzip) {
            if ($useGzip) {
                gzwrite($handle, $str);
            } else {
                fwrite($handle, $str);
            }
        };

        try {
            $write("-- ============================================================\n");
            $write("-- SIPA Database Backup (Pure PHP MySQLi Export)\n");
            $write("-- Database : {$dbName}\n");
            $write("-- Tanggal  : " . date('Y-m-d H:i:s') . " WITA\n");
            $write("-- Versi    : v" . ($this->config->item('app_version') ?: '2.13.6') . "\n");
            $write("-- ============================================================\n\n");
            $write("SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
            $write("SET FOREIGN_KEY_CHECKS = 0;\n");
            $write("SET NAMES utf8mb4;\n\n");

            $tablesRes = $this->db->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->result_array();
            $tableCount = 0;

            foreach ($tablesRes as $tRow) {
                $table = reset($tRow);
                if (!$table) continue;
                $tableCount++;

                $createRow = $this->db->query("SHOW CREATE TABLE `{$table}`")->row_array();
                $createSql = $createRow['Create Table'] ?? '';

                $write("-- ------------------------------------------------------------\n");
                $write("-- Struktur tabel `{$table}`\n");
                $write("-- ------------------------------------------------------------\n");
                $write("DROP TABLE IF EXISTS `{$table}`;\n");
                $write($createSql . ";\n\n");

                $totalRows = (int) $this->db->count_all($table);
                if ($totalRows > 0) {
                    $batchSize = 500;
                    for ($offset = 0; $offset < $totalRows; $offset += $batchSize) {
                        $rows = $this->db->limit($batchSize, $offset)->get($table)->result_array();
                        if (empty($rows)) break;

                        $cols = array_map(function ($c) {
                            return '`' . $c . '`';
                        }, array_keys($rows[0]));
                        $colHeader = implode(', ', $cols);

                        $valueLines = [];
                        foreach ($rows as $row) {
                            $vals = [];
                            foreach ($row as $v) {
                                $vals[] = ($v === NULL) ? 'NULL' : $this->db->escape($v);
                            }
                            $valueLines[] = '(' . implode(', ', $vals) . ')';
                        }

                        $write("INSERT INTO `{$table}` ({$colHeader}) VALUES\n" . implode(",\n", $valueLines) . ";\n");
                    }
                    $write("\n");
                }
            }

            $write("SET FOREIGN_KEY_CHECKS = 1;\n");

            if ($useGzip) {
                gzclose($handle);
            } else {
                fclose($handle);
            }

            return [
                'ok'         => TRUE,
                'filename'   => $filename,
                'tables'     => $tableCount,
                'size_human' => $this->_formatBytes((int) @filesize($fullPath))
            ];
        } catch (\Throwable $e) {
            if ($useGzip) {
                @gzclose($handle);
            } else {
                @fclose($handle);
            }
            @unlink($fullPath);
            return ['ok' => FALSE, 'error' => $e->getMessage()];
        }
    }

    /**
     * Mengeksekusi file .sql atau .sql.gz secara streaming per pernyataan SQL (aman untuk quote & file besar)
     */
    private function _executeSqlFileStreaming($filePath, $isGzip = FALSE)
    {
        if ($isGzip && !function_exists('gzopen')) {
            return ['ok' => FALSE, 'error' => 'Ekstensi PHP zlib tidak tersedia untuk membaca file .sql.gz.'];
        }

        $handle = $isGzip ? @gzopen($filePath, 'rb') : @fopen($filePath, 'rb');
        if (!$handle) {
            return ['ok' => FALSE, 'error' => 'Tidak dapat membuka file backup SQL.'];
        }

        $conn = $this->db->conn_id;
        if (!$conn || !($conn instanceof mysqli)) {
            if ($isGzip) gzclose($handle); else fclose($handle);
            return ['ok' => FALSE, 'error' => 'Koneksi MySQLi tidak aktif.'];
        }

        $executed = 0;
        $buffer   = '';
        $inString = FALSE;
        $quoteChr = '';

        try {
            @$conn->query('SET FOREIGN_KEY_CHECKS = 0');
            @$conn->query('SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"');

            while (!($isGzip ? gzeof($handle) : feof($handle))) {
                $line = $isGzip ? gzgets($handle, 65536) : fgets($handle, 65536);
                if ($line === FALSE) break;

                $trimmed = ltrim($line);
                // Lewati komentar baris di luar string
                if (!$inString && ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0)) {
                    continue;
                }

                $len = strlen($line);
                for ($i = 0; $i < $len; $i++) {
                    $ch = $line[$i];
                    $buffer .= $ch;

                    if ($inString) {
                        if ($ch === '\\' && ($i + 1) < $len) {
                            $buffer .= $line[++$i];
                            continue;
                        }
                        if ($ch === $quoteChr) {
                            // Tangani escaped double quote '' di SQL
                            if (($i + 1) < $len && $line[$i + 1] === $quoteChr) {
                                $buffer .= $line[++$i];
                            } else {
                                $inString = FALSE;
                                $quoteChr = '';
                            }
                        }
                    } else {
                        if ($ch === '\'' || $ch === '"') {
                            $inString = TRUE;
                            $quoteChr = $ch;
                        } elseif ($ch === ';') {
                            $stmt = trim($buffer);
                            $buffer = '';
                            if ($stmt !== '' && $stmt !== ';') {
                                if (!$conn->query($stmt)) {
                                    $err = $conn->error ?: 'Kesalahan eksekusi SQL.';
                                    throw new \RuntimeException("Query ke-" . ($executed + 1) . " gagal: {$err}");
                                }
                                // Bersihkan kemungkinan multi result
                                while ($conn->more_results() && $conn->next_result()) {
                                    if ($res = $conn->store_result()) {
                                        $res->free();
                                    }
                                }
                                $executed++;
                            }
                        }
                    }
                }
            }

            // Eksekusi sisa statement jika tidak diakhiri titik koma
            $rem = trim($buffer);
            if ($rem !== '' && $rem !== ';') {
                if (!$conn->query($rem)) {
                    throw new \RuntimeException('Query terakhir gagal: ' . ($conn->error ?: 'SQL Error'));
                }
                $executed++;
            }

            @$conn->query('SET FOREIGN_KEY_CHECKS = 1');
            if ($isGzip) gzclose($handle); else fclose($handle);

            if ($executed === 0) {
                return ['ok' => FALSE, 'error' => 'File SQL tidak berisi pernyataan query yang valid.'];
            }

            return ['ok' => TRUE, 'executed' => $executed];
        } catch (\Throwable $e) {
            @$conn->query('SET FOREIGN_KEY_CHECKS = 1');
            if ($isGzip) @gzclose($handle); else @fclose($handle);
            return ['ok' => FALSE, 'error' => $e->getMessage()];
        }
    }

    private function _ensureDbBackupDir()
    {
        if (!is_dir($this->dbBackupDir)) {
            @mkdir($this->dbBackupDir, 0750, TRUE);
        }
        $root = APPPATH . 'backups';
        $htaccess = $root . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_dir($root) && !file_exists($htaccess)) {
            @file_put_contents($htaccess, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
        }
        $idx = $this->dbBackupDir . DIRECTORY_SEPARATOR . 'index.html';
        if (is_dir($this->dbBackupDir) && !file_exists($idx)) {
            @file_put_contents($idx, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Directory access is forbidden.</h1></body></html>");
        }
    }

    private function _listDbBackups()
    {
        if (!is_dir($this->dbBackupDir)) return [];
        $files = array_merge(
            glob($this->dbBackupDir . DIRECTORY_SEPARATOR . 'db_*.sql.gz') ?: [],
            glob($this->dbBackupDir . DIRECTORY_SEPARATOR . 'db_*.sql') ?: []
        );

        $list = [];
        foreach ($files as $f) {
            $list[] = [
                'filename'   => basename($f),
                'mtime'      => filemtime($f),
                'date'       => date('Y-m-d H:i:s', filemtime($f)),
                'size'       => filesize($f),
                'size_human' => $this->_formatBytes((int) filesize($f))
            ];
        }
        usort($list, function ($a, $b) {
            return $b['mtime'] <=> $a['mtime'];
        });
        return $list;
    }

    private function _pruneOldDbBackups($keep = 10)
    {
        $list = $this->_listDbBackups();
        if (count($list) <= $keep) return;
        foreach (array_slice($list, $keep) as $old) {
            @unlink($this->dbBackupDir . DIRECTORY_SEPARATOR . $old['filename']);
        }
    }

    private function _getDbStats()
    {
        $dbName = $this->db->database ?: '';
        $tables = 0;
        $sizeBytes = 0;
        try {
            $row = $this->db->query(
                "SELECT COUNT(*) AS cnt, COALESCE(SUM(data_length + index_length), 0) AS total_bytes FROM information_schema.TABLES WHERE table_schema = ?",
                [$dbName]
            )->row();
            if ($row) {
                $tables    = (int) $row->cnt;
                $sizeBytes = (int) $row->total_bytes;
            }
        } catch (\Throwable $e) {}

        return [
            'db_name'    => $dbName,
            'tables'     => $tables,
            'size_human' => $this->_formatBytes($sizeBytes)
        ];
    }

    private function _formatBytes($bytes)
    {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }
}
