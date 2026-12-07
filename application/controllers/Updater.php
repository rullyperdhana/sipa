<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Pembaruan Sistem & Rollback (Mode GitHub API + ZIP + Backup Snapshot)
 * Aman untuk VPS/Shared Hosting tanpa mengaktifkan proc_open(), exec(), atau shell_exec().
 * Khusus dapat diakses oleh Administrator Sistem (Role: admin)
 */
class Updater extends Admin_Controller
{
    private $repoPath;
    private $backupRoot;
    private $releasesDir;
    private $tempDir;
    private $configFile;
    private $stateFile;
    private $historyFile;
    private $lockFile;

    /**
     * Daftar path/prefix sensitif yang TIDAK PERNAH ditimpa saat update/rollback
     * maupun dimasukkan ke dalam snapshot ZIP.
     */
    private $protectedPaths = [
        'application/config/database.php',
        'application/config/database.local.php',
        '.env',
        '.htaccess',
        '.git',
        'uploads',
        'application/logs',
        'application/cache',
        'application/backups'
    ];

    public function __construct()
    {
        parent::__construct();
        $this->repoPath    = rtrim(FCPATH, DIRECTORY_SEPARATOR);
        $this->backupRoot  = APPPATH . 'backups';
        $this->releasesDir = $this->backupRoot . DIRECTORY_SEPARATOR . 'releases';
        $this->tempDir     = $this->backupRoot . DIRECTORY_SEPARATOR . 'tmp';
        $this->configFile  = $this->backupRoot . DIRECTORY_SEPARATOR . 'updater_config.json';
        $this->stateFile   = $this->backupRoot . DIRECTORY_SEPARATOR . 'updater_state.json';
        $this->historyFile = APPPATH . 'logs' . DIRECTORY_SEPARATOR . 'updater_history.json';
        $this->lockFile    = $this->backupRoot . DIRECTORY_SEPARATOR . '.updater.lock';

        $this->_ensureBackupDirs();
    }

    /**
     * Halaman Utama Pembaruan Sistem & Rollback
     */
    public function index()
    {
        $env       = $this->_checkEnvironment();
        $cfg       = $this->_getConfig();
        $state     = $this->_getLocalState();
        $snapshots = $this->_listSnapshots();
        $history   = $this->_readHistory();

        $data = [
            'title'          => 'Pembaruan Sistem & Rollback (GitHub)',
            'appVersion'     => $this->config->item('app_version') ?: '2.11.1',
            'env'            => $env,
            'cfg'            => [
                'repo'      => $cfg['repo'],
                'branch'    => $cfg['branch'],
                'has_token' => !empty($cfg['token'])
            ],
            'localState'     => $state,
            'snapshots'      => $snapshots,
            'history'        => $history,
            'protectedPaths' => $this->protectedPaths,
            'user'           => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('updater/index', $data);
        $this->load->view('templates/footer');
    }

    /**
     * AJAX POST: Simpan konfigurasi repositori GitHub (repo, branch, opsional token)
     */
    public function save_settings()
    {
        $this->_requirePost();

        $repo        = trim((string) $this->input->post('repo', TRUE));
        $branch      = trim((string) $this->input->post('branch', TRUE));
        $token       = trim((string) $this->input->post('token', FALSE));
        $clearToken  = $this->input->post('clear_token') === '1';

        if (!preg_match('/^[a-zA-Z0-9_.-]+\/[a-zA-Z0-9_.-]+$/', $repo)) {
            return $this->_jsonResponse(FALSE, 'Format repositori tidak valid. Gunakan format owner/repo (contoh: rullyperdhana/sipa).');
        }
        if (!preg_match('/^[a-zA-Z0-9._\/-]{1,80}$/', $branch)) {
            return $this->_jsonResponse(FALSE, 'Nama branch tidak valid.');
        }

        $current = $this->_getConfig();
        $newToken = $current['token'];
        if ($clearToken) {
            $newToken = '';
        } elseif ($token !== '') {
            $newToken = $token;
        }

        $saved = [
            'repo'       => $repo,
            'branch'     => $branch,
            'token'      => $newToken,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if (@file_put_contents($this->configFile, json_encode($saved, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === FALSE) {
            return $this->_jsonResponse(FALSE, 'Gagal menyimpan konfigurasi. Pastikan direktori application/backups/ dapat ditulisi.');
        }
        @chmod($this->configFile, 0600);

        $this->_logActivity('updater_config', "Memperbarui konfigurasi GitHub Updater ({$repo}@{$branch})");

        return $this->_jsonResponse(TRUE, 'Konfigurasi repositori GitHub berhasil disimpan.', [
            'has_token' => !empty($newToken)
        ]);
    }

    /**
     * AJAX POST: Cek pembaruan & daftar commit terbaru dari GitHub REST API
     */
    public function check()
    {
        $this->_requirePost();

        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return $this->_jsonResponse(FALSE, $env['error']);
        }

        $cfg   = $this->_getConfig();
        $state = $this->_getLocalState();

        // 1. Ambil 15 commit terakhir dari branch target
        $apiUrl = "https://api.github.com/repos/{$cfg['repo']}/commits?sha=" . rawurlencode($cfg['branch']) . "&per_page=15";
        $res = $this->_githubApiGet($apiUrl, $cfg['token']);
        if (!$res['ok']) {
            return $this->_jsonResponse(FALSE, $res['error'], [
                'log' => $res['log']
            ]);
        }

        $commitsRaw = $res['data'];
        if (!is_array($commitsRaw) || empty($commitsRaw)) {
            return $this->_jsonResponse(FALSE, 'Tidak ditemukan commit pada branch ' . $cfg['branch'] . '.');
        }

        $installedSha = $state['commit_hash'] ?? '';
        $latestSha    = $commitsRaw[0]['sha'] ?? '';
        $commits      = [];
        foreach ($commitsRaw as $c) {
            $sha = $c['sha'] ?? '';
            $msgFull = (string) ($c['commit']['message'] ?? '');
            $msgLine = strtok($msgFull, "\r\n");
            $commits[] = [
                'hash'       => $sha,
                'short_hash' => substr($sha, 0, 7),
                'message'    => $msgLine ?: '-',
                'author'     => $c['commit']['author']['name'] ?? ($c['author']['login'] ?? '-'),
                'date'       => isset($c['commit']['author']['date']) ? date('Y-m-d H:i:s', strtotime($c['commit']['author']['date'])) : '-',
                'is_current' => ($installedSha !== '' && stripos($sha, $installedSha) === 0)
            ];
        }

        // 2. Bandingkan commit terpasang vs terbaru (untuk mengetahui jumlah update & perubahan .sql)
        $behind     = 0;
        $incoming   = [];
        $sqlChanged = [];
        $compareLog = "GET {$apiUrl} -> HTTP {$res['http_code']} (" . count($commits) . " commit)";

        if ($installedSha !== '' && $latestSha !== '' && stripos($latestSha, $installedSha) !== 0) {
            $cmpUrl = "https://api.github.com/repos/{$cfg['repo']}/compare/" . rawurlencode($installedSha) . "..." . rawurlencode($latestSha);
            $cmp = $this->_githubApiGet($cmpUrl, $cfg['token']);
            if ($cmp['ok'] && is_array($cmp['data'])) {
                $behind = (int) ($cmp['data']['ahead_by'] ?? 0);
                if (!empty($cmp['data']['commits']) && is_array($cmp['data']['commits'])) {
                    foreach (array_reverse($cmp['data']['commits']) as $ic) {
                        $m = strtok((string) ($ic['commit']['message'] ?? ''), "\r\n");
                        $incoming[] = [
                            'hash'       => $ic['sha'] ?? '',
                            'short_hash' => substr($ic['sha'] ?? '', 0, 7),
                            'message'    => $m ?: '-',
                            'author'     => $ic['commit']['author']['name'] ?? '-'
                        ];
                    }
                }
                if (!empty($cmp['data']['files']) && is_array($cmp['data']['files'])) {
                    foreach ($cmp['data']['files'] as $f) {
                        $fname = (string) ($f['filename'] ?? '');
                        if ($fname !== '' && preg_match('/\.sql$/i', $fname)) {
                            $sqlChanged[] = $fname;
                        }
                    }
                }
                $compareLog .= "\nGET {$cmpUrl} -> HTTP {$cmp['http_code']} (behind: {$behind}, sql_changed: " . count($sqlChanged) . ")";
            } else {
                // Jika commit lokal tidak dikenal di remote, tetap tampilkan commit terbaru sebagai kandidat update
                $behind = 1;
                $incoming[] = $commits[0];
            }
        } elseif ($installedSha === '' && $latestSha !== '') {
            // Belum pernah tercatat SHA lokal -> anggap tersedia untuk sinkronisasi
            $behind = 1;
            $incoming[] = $commits[0];
        }

        $isUpToDate = ($installedSha !== '' && $latestSha !== '' && stripos($latestSha, $installedSha) === 0);

        $message = $isUpToDate
            ? "Aplikasi sudah menggunakan versi terbaru dari GitHub ({$commits[0]['short_hash']})."
            : ($behind > 0
                ? "Tersedia {$behind} pembaruan baru di GitHub (latest: {$commits[0]['short_hash']})."
                : "Berhasil mengambil daftar commit terbaru dari GitHub.");

        return $this->_jsonResponse(TRUE, $message, [
            'is_up_to_date' => $isUpToDate,
            'behind'        => $behind,
            'latest'        => $commits[0],
            'installed_sha' => $installedSha,
            'commits'       => $commits,
            'incoming'      => $incoming,
            'sql_changed'   => $sqlChanged,
            'log'           => $compareLog
        ]);
    }

    /**
     * AJAX POST: Tarik & terapkan pembaruan terbaru dari GitHub (ZIP + Auto Backup Snapshot)
     */
    public function pull()
    {
        $this->_requirePost();

        $password = (string) $this->input->post('password', FALSE);
        if (!$this->_verifyAdminPassword($password)) {
            return $this->_jsonResponse(FALSE, 'Password administrator tidak valid. Proses pembaruan dibatalkan.');
        }

        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return $this->_jsonResponse(FALSE, $env['error']);
        }

        if (!$this->_acquireLock()) {
            return $this->_jsonResponse(FALSE, 'Proses pembaruan/rollback lain sedang berjalan. Mohon tunggu beberapa saat.');
        }

        @set_time_limit(180);
        $cfg      = $this->_getConfig();
        $state    = $this->_getLocalState();
        $fromHash = $state['commit_hash'] ?? '';
        $fromVer  = $this->config->item('app_version') ?: 'unknown';
        $logs     = [];

        try {
            // 1. Ambil info commit terbaru dari branch target
            $apiUrl = "https://api.github.com/repos/{$cfg['repo']}/commits/" . rawurlencode($cfg['branch']);
            $meta = $this->_githubApiGet($apiUrl, $cfg['token']);
            if (!$meta['ok'] || empty($meta['data']['sha'])) {
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal membaca metadata branch terbaru dari GitHub: ' . ($meta['error'] ?? ''), [
                    'log' => $meta['log'] ?? ''
                ]);
            }

            $targetSha = $meta['data']['sha'];
            $targetMsg = strtok((string) ($meta['data']['commit']['message'] ?? ''), "\r\n");
            $logs[] = "[1/4] Target GitHub: {$cfg['repo']}@{$cfg['branch']} (" . substr($targetSha, 0, 7) . ") - {$targetMsg}";

            // 2. Buat Backup Snapshot ZIP lokal sebelum menimpa file
            $snapRes = $this->_createSnapshot($fromVer, $fromHash);
            if (!$snapRes['ok']) {
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal membuat backup snapshot sebelum update: ' . $snapRes['error'], [
                    'log' => implode("\n", $logs) . "\nERROR: " . $snapRes['error']
                ]);
            }
            $logs[] = "[2/4] Backup snapshot dibuat: {$snapRes['filename']} ({$snapRes['files_count']} file, {$snapRes['size_human']})";

            // 3. Unduh & terapkan ZIP dari GitHub
            $applyRes = $this->_downloadAndApplyZip($cfg['repo'], $targetSha, $cfg['token']);
            if (!$applyRes['ok']) {
                $fullLog = implode("\n", $logs) . "\nERROR: " . $applyRes['error'];
                $this->_appendHistory('pull', $fromHash, $fromHash, $cfg['branch'], FALSE, $fullLog);
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal mengunduh/menerapkan paket update: ' . $applyRes['error'], [
                    'log' => $fullLog
                ]);
            }
            $logs[] = "[3/4] Paket ZIP diunduh & diekstrak ({$applyRes['copied']} file diperbarui, {$applyRes['skipped']} path dilindungi)";

            // 4. Simpan state lokal, bersihkan opcache, catat riwayat
            $this->_saveLocalState([
                'commit_hash'    => $targetSha,
                'commit_short'   => substr($targetSha, 0, 7),
                'commit_message' => $targetMsg,
                'branch'         => $cfg['branch'],
                'updated_at'     => date('Y-m-d H:i:s'),
                'updated_by'     => $this->currentUser->nama_lengkap ?? 'Admin',
                'last_snapshot'  => $snapRes['filename']
            ]);

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $logs[] = "[4/4] State versi diperbarui & OPcache dibersihkan. Pembaruan selesai!";

            $fullLog = implode("\n", $logs);
            $this->_appendHistory('pull', $fromHash, $targetSha, $cfg['branch'], TRUE, $fullLog);
            $this->_logActivity('updater_pull', "Berhasil tarik update GitHub ZIP ({$cfg['branch']}): " . (substr($fromHash, 0, 7) ?: 'init') . ' -> ' . substr($targetSha, 0, 7));

            $this->_releaseLock();
            return $this->_jsonResponse(TRUE, 'Pembaruan berhasil diterapkan! Commit aktif sekarang: ' . substr($targetSha, 0, 7), [
                'to_hash'     => $targetSha,
                'snapshot'    => $snapRes['filename'],
                'sql_changed' => $applyRes['sql_files'],
                'log'         => $fullLog
            ]);
        } catch (\Throwable $e) {
            $this->_releaseLock();
            return $this->_jsonResponse(FALSE, 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    /**
     * AJAX POST: Rollback aplikasi (Mode 1: dari Backup Snapshot ZIP lokal, Mode 2: dari Commit GitHub)
     */
    public function rollback()
    {
        $this->_requirePost();

        $password     = (string) $this->input->post('password', FALSE);
        $mode         = trim((string) $this->input->post('mode', TRUE)) ?: 'snapshot';
        $snapshotFile = trim((string) $this->input->post('snapshot_file', TRUE));
        $targetHash   = trim((string) $this->input->post('target_hash', TRUE));

        if (!$this->_verifyAdminPassword($password)) {
            return $this->_jsonResponse(FALSE, 'Password administrator tidak valid. Rollback dibatalkan.');
        }

        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return $this->_jsonResponse(FALSE, $env['error']);
        }

        if (!$this->_acquireLock()) {
            return $this->_jsonResponse(FALSE, 'Proses pembaruan/rollback lain sedang berjalan. Mohon tunggu beberapa saat.');
        }

        @set_time_limit(180);
        $cfg      = $this->_getConfig();
        $state    = $this->_getLocalState();
        $fromHash = $state['commit_hash'] ?? '';
        $fromVer  = $this->config->item('app_version') ?: 'unknown';
        $logs     = [];

        try {
            if ($mode === 'snapshot') {
                // Validasi nama file snapshot ketat (anti path traversal)
                if (!preg_match('/^backup_[a-zA-Z0-9._-]+\.zip$/', $snapshotFile)) {
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'Nama file backup snapshot tidak valid.');
                }
                $zipFullPath = $this->releasesDir . DIRECTORY_SEPARATOR . $snapshotFile;
                if (!is_file($zipFullPath)) {
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'File backup snapshot tidak ditemukan di server.');
                }

                $logs[] = "[1/3] Memulihkan dari backup snapshot lokal: {$snapshotFile}";
                $restore = $this->_extractZipToApp($zipFullPath, FALSE);
                if (!$restore['ok']) {
                    $fullLog = implode("\n", $logs) . "\nERROR: " . $restore['error'];
                    $this->_appendHistory('rollback', $fromHash, $fromHash, $cfg['branch'], FALSE, $fullLog);
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'Gagal mengekstrak backup snapshot: ' . $restore['error'], [
                        'log' => $fullLog
                    ]);
                }

                // Ambil hash commit dari nama snapshot bila ada
                $restoredHash = '';
                if (preg_match('/_([0-9a-f]{7,40})\.zip$/i', $snapshotFile, $m)) {
                    $restoredHash = $m[1];
                }

                $logs[] = "[2/3] Snapshot dipulihkan ({$restore['copied']} file dikembalikan, {$restore['skipped']} path dilindungi)";

                $this->_saveLocalState([
                    'commit_hash'    => $restoredHash,
                    'commit_short'   => $restoredHash ? substr($restoredHash, 0, 7) : 'snapshot',
                    'commit_message' => 'Dipulihkan dari backup snapshot ' . $snapshotFile,
                    'branch'         => $cfg['branch'],
                    'updated_at'     => date('Y-m-d H:i:s'),
                    'updated_by'     => $this->currentUser->nama_lengkap ?? 'Admin',
                    'last_snapshot'  => $snapshotFile
                ]);

                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
                $logs[] = "[3/3] OPcache dibersihkan. Rollback selesai!";

                $fullLog = implode("\n", $logs);
                $this->_appendHistory('rollback', $fromHash, $restoredHash ?: $snapshotFile, $cfg['branch'], TRUE, $fullLog);
                $this->_logActivity('updater_rollback', "Rollback dari snapshot lokal: {$snapshotFile}");

                $this->_releaseLock();
                return $this->_jsonResponse(TRUE, "Rollback berhasil! Aplikasi dipulihkan dari snapshot {$snapshotFile}.", [
                    'log' => $fullLog
                ]);
            }

            // Mode 2: Rollback ke commit hash tertentu dari GitHub
            if (!preg_match('/^[0-9a-f]{7,40}$/i', $targetHash)) {
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Format commit hash tujuan tidak valid.');
            }

            $logs[] = "[1/4] Membuat backup snapshot pengaman sebelum rollback ke " . substr($targetHash, 0, 7);
            $snapRes = $this->_createSnapshot($fromVer, $fromHash);
            if ($snapRes['ok']) {
                $logs[] = "[2/4] Backup pengaman dibuat: {$snapRes['filename']} ({$snapRes['size_human']})";
            }

            $applyRes = $this->_downloadAndApplyZip($cfg['repo'], $targetHash, $cfg['token']);
            if (!$applyRes['ok']) {
                $fullLog = implode("\n", $logs) . "\nERROR: " . $applyRes['error'];
                $this->_appendHistory('rollback', $fromHash, $fromHash, $cfg['branch'], FALSE, $fullLog);
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal mengunduh/menerapkan commit tujuan dari GitHub: ' . $applyRes['error'], [
                    'log' => $fullLog
                ]);
            }
            $logs[] = "[3/4] Commit " . substr($targetHash, 0, 7) . " diterapkan ({$applyRes['copied']} file, {$applyRes['skipped']} path dilindungi)";

            $this->_saveLocalState([
                'commit_hash'    => $targetHash,
                'commit_short'   => substr($targetHash, 0, 7),
                'commit_message' => 'Rollback ke commit GitHub ' . substr($targetHash, 0, 7),
                'branch'         => $cfg['branch'],
                'updated_at'     => date('Y-m-d H:i:s'),
                'updated_by'     => $this->currentUser->nama_lengkap ?? 'Admin',
                'last_snapshot'  => $snapRes['filename'] ?? ''
            ]);

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $logs[] = "[4/4] OPcache dibersihkan. Rollback selesai!";

            $fullLog = implode("\n", $logs);
            $this->_appendHistory('rollback', $fromHash, $targetHash, $cfg['branch'], TRUE, $fullLog);
            $this->_logActivity('updater_rollback', "Rollback ke commit GitHub: " . substr($targetHash, 0, 7));

            $this->_releaseLock();
            return $this->_jsonResponse(TRUE, 'Rollback berhasil! Aplikasi dikembalikan ke commit ' . substr($targetHash, 0, 7) . '.', [
                'sql_changed' => $applyRes['sql_files'],
                'log'         => $fullLog
            ]);
        } catch (\Throwable $e) {
            $this->_releaseLock();
            return $this->_jsonResponse(FALSE, 'Terjadi kesalahan saat rollback: ' . $e->getMessage());
        }
    }

    /**
     * AJAX POST: Hapus file backup snapshot lama secara manual
     */
    public function delete_snapshot()
    {
        $this->_requirePost();

        $snapshotFile = trim((string) $this->input->post('snapshot_file', TRUE));
        if (!preg_match('/^backup_[a-zA-Z0-9._-]+\.zip$/', $snapshotFile)) {
            return $this->_jsonResponse(FALSE, 'Nama file snapshot tidak valid.');
        }

        $fullPath = $this->releasesDir . DIRECTORY_SEPARATOR . $snapshotFile;
        if (!is_file($fullPath)) {
            return $this->_jsonResponse(FALSE, 'File snapshot tidak ditemukan.');
        }

        if (!@unlink($fullPath)) {
            return $this->_jsonResponse(FALSE, 'Gagal menghapus file snapshot.');
        }

        return $this->_jsonResponse(TRUE, "Snapshot {$snapshotFile} berhasil dihapus.");
    }

    // =========================================================================
    // HELPER INTERNAL: GITHUB API, ZIP, BACKUP SNAPSHOT & KEAMANAN
    // =========================================================================

    private function _requirePost()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
        }
    }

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

    private function _ensureBackupDirs()
    {
        foreach ([$this->backupRoot, $this->releasesDir, $this->tempDir] as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0750, TRUE);
            }
        }
        $htaccess = $this->backupRoot . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_dir($this->backupRoot) && !file_exists($htaccess)) {
            @file_put_contents($htaccess, "Order deny,allow\nDeny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
        }
        $indexHtml = $this->backupRoot . DIRECTORY_SEPARATOR . 'index.html';
        if (is_dir($this->backupRoot) && !file_exists($indexHtml)) {
            @file_put_contents($indexHtml, "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Directory access is forbidden.</h1></body></html>");
        }
    }

    private function _checkEnvironment()
    {
        $hasCurl   = extension_loaded('curl') && function_exists('curl_init');
        $hasZip    = class_exists('ZipArchive');
        $appWrite  = is_writable($this->repoPath) && is_writable(APPPATH);
        $bkpWrite  = is_dir($this->releasesDir) && is_writable($this->releasesDir);

        $errors = [];
        if (!$hasCurl)  $errors[] = 'Ekstensi PHP cURL belum aktif.';
        if (!$hasZip)   $errors[] = 'Ekstensi PHP ZipArchive (php-zip) belum aktif.';
        if (!$appWrite) $errors[] = 'Direktori aplikasi (' . $this->repoPath . ') tidak dapat ditulisi oleh user web server.';
        if (!$bkpWrite) $errors[] = 'Direktori backup (' . $this->releasesDir . ') tidak dapat ditulisi oleh user web server.';

        return [
            'ready'        => empty($errors),
            'has_curl'     => $hasCurl,
            'has_zip'      => $hasZip,
            'app_writable' => $appWrite,
            'bkp_writable' => $bkpWrite,
            'error'        => empty($errors) ? NULL : implode(' ', $errors)
        ];
    }

    private function _getConfig()
    {
        $defaults = [
            'repo'   => 'rullyperdhana/sipa',
            'branch' => 'main',
            'token'  => ''
        ];
        if (!is_file($this->configFile)) {
            return $defaults;
        }
        $decoded = json_decode((string) @file_get_contents($this->configFile), TRUE);
        if (!is_array($decoded)) {
            return $defaults;
        }
        return array_merge($defaults, $decoded);
    }

    /**
     * Membaca state commit lokal (dari updater_state.json, atau pasif dari .git/HEAD tanpa shell)
     */
    private function _getLocalState()
    {
        $state = [
            'commit_hash'    => '',
            'commit_short'   => '-',
            'commit_message' => 'Belum ada catatan pull via web updater',
            'branch'         => $this->_getConfig()['branch'],
            'updated_at'     => '-',
            'updated_by'     => '-',
            'last_snapshot'  => ''
        ];

        if (is_file($this->stateFile)) {
            $decoded = json_decode((string) @file_get_contents($this->stateFile), TRUE);
            if (is_array($decoded)) {
                $state = array_merge($state, $decoded);
            }
        }

        // Fallback pasif: baca commit hash dari .git/HEAD jika belum pernah pull via web updater
        if (empty($state['commit_hash'])) {
            $passiveSha = $this->_readPassiveGitHead();
            if ($passiveSha !== '') {
                $state['commit_hash']  = $passiveSha;
                $state['commit_short'] = substr($passiveSha, 0, 7);
            }
        }

        return $state;
    }

    private function _saveLocalState(array $state)
    {
        @file_put_contents($this->stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Membaca file .git/HEAD secara pasif (pure PHP file_get_contents, tanpa exec/proc_open)
     */
    private function _readPassiveGitHead()
    {
        $headFile = $this->repoPath . DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR . 'HEAD';
        if (!is_file($headFile)) {
            return '';
        }
        $head = trim((string) @file_get_contents($headFile));
        if (strpos($head, 'ref:') === 0) {
            $ref = trim(substr($head, 4));
            $refFile = $this->repoPath . DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ref);
            if (is_file($refFile)) {
                $sha = trim((string) @file_get_contents($refFile));
                if (preg_match('/^[0-9a-f]{40}$/i', $sha)) {
                    return $sha;
                }
            }
            // Cek packed-refs bila ref sudah ter-pack
            $packedFile = $this->repoPath . DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR . 'packed-refs';
            if (is_file($packedFile)) {
                $lines = @file($packedFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($lines)) {
                    foreach ($lines as $line) {
                        if ($line[0] === '#' || $line[0] === '^') continue;
                        $parts = preg_split('/\s+/', trim($line));
                        if (count($parts) >= 2 && $parts[1] === $ref && preg_match('/^[0-9a-f]{40}$/i', $parts[0])) {
                            return $parts[0];
                        }
                    }
                }
            }
            return '';
        }
        return preg_match('/^[0-9a-f]{40}$/i', $head) ? $head : '';
    }

    private function _githubApiGet($url, $token = '')
    {
        $ch = curl_init($url);
        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: SIPA-Updater/2.11',
            'X-GitHub-Api-Version: 2022-11-28'
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_FOLLOWLOCATION => TRUE,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => TRUE
        ]);

        $body     = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === FALSE || $curlErr !== '') {
            return [
                'ok'        => FALSE,
                'http_code' => $httpCode,
                'error'     => 'Gagal terhubung ke GitHub API: ' . $curlErr,
                'log'       => "cURL Error: {$curlErr}"
            ];
        }

        $decoded = json_decode($body, TRUE);
        if ($httpCode >= 400) {
            $ghMsg = is_array($decoded) && !empty($decoded['message']) ? $decoded['message'] : "HTTP {$httpCode}";
            if ($httpCode === 404) {
                $ghMsg .= ' (Pastikan nama repositori/branch benar, atau isi GitHub Token jika repositori bersifat private).';
            } elseif ($httpCode === 403 && stripos($ghMsg, 'rate limit') !== FALSE) {
                $ghMsg .= ' (Isi GitHub Token di Pengaturan Repositori untuk menaikkan batas API).';
            }
            return [
                'ok'        => FALSE,
                'http_code' => $httpCode,
                'error'     => 'GitHub API menolak permintaan: ' . $ghMsg,
                'log'       => "GET {$url}\nHTTP {$httpCode}: {$ghMsg}"
            ];
        }

        return [
            'ok'        => TRUE,
            'http_code' => $httpCode,
            'data'      => $decoded,
            'error'     => NULL,
            'log'       => "GET {$url} -> HTTP {$httpCode}"
        ];
    }

    /**
     * Unduh zipball dari GitHub untuk ref/sha tertentu lalu ekstrak ke direktori aplikasi
     */
    private function _downloadAndApplyZip($repo, $ref, $token = '')
    {
        $zipUrl  = "https://api.github.com/repos/{$repo}/zipball/" . rawurlencode($ref);
        $zipPath = $this->tempDir . DIRECTORY_SEPARATOR . 'gh_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.zip';

        $fp = @fopen($zipPath, 'wb');
        if (!$fp) {
            return ['ok' => FALSE, 'error' => 'Tidak dapat membuat file sementara di ' . $this->tempDir];
        }

        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: SIPA-Updater/2.11'
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($zipUrl);
        curl_setopt_array($ch, [
            CURLOPT_FILE           => $fp,
            CURLOPT_FOLLOWLOCATION => TRUE,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => TRUE
        ]);

        $execOk   = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (!$execOk || $curlErr !== '' || $httpCode >= 400 || !is_file($zipPath) || filesize($zipPath) < 100) {
            @unlink($zipPath);
            return ['ok' => FALSE, 'error' => "Gagal mengunduh archive ZIP dari GitHub (HTTP {$httpCode}" . ($curlErr ? ": {$curlErr}" : '') . ').'];
        }

        $extractRes = $this->_extractZipToApp($zipPath, TRUE);
        @unlink($zipPath);

        return $extractRes;
    }

    /**
     * Ekstrak file ZIP ke root aplikasi sambil melindungi path sensitif.
     * $stripTopDir = TRUE untuk zipball GitHub (yang punya 1 folder root "owner-repo-sha/").
     */
    private function _extractZipToApp($zipPath, $stripTopDir = TRUE)
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== TRUE) {
            return ['ok' => FALSE, 'error' => 'Arsip ZIP rusak atau tidak dapat dibuka.'];
        }

        $copied   = 0;
        $skipped  = 0;
        $sqlFiles = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName === FALSE) continue;

            // Normalisasi pemisah direktori
            $norm = str_replace('\\', '/', $entryName);

            if ($stripTopDir) {
                $slashPos = strpos($norm, '/');
                if ($slashPos === FALSE) continue;
                $relPath = substr($norm, $slashPos + 1);
            } else {
                $relPath = ltrim($norm, '/');
            }

            if ($relPath === '' || substr($relPath, -1) === '/') {
                continue;
            }

            // Proteksi Zip Slip (anti path traversal)
            if (strpos($relPath, '..') !== FALSE || strpos($relPath, "\0") !== FALSE) {
                $skipped++;
                continue;
            }

            // Lewati file/folder yang dilindungi
            if ($this->_isProtectedPath($relPath)) {
                $skipped++;
                continue;
            }

            $destPath = $this->repoPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            $destDir  = dirname($destPath);
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, TRUE);
            }

            $stream = $zip->getStream($entryName);
            if (!$stream) {
                continue;
            }
            $out = @fopen($destPath, 'wb');
            if ($out) {
                stream_copy_to_stream($stream, $out);
                fclose($out);
                $copied++;
                if (preg_match('/\.sql$/i', $relPath)) {
                    $sqlFiles[] = $relPath;
                }
            }
            fclose($stream);
        }

        $zip->close();

        if ($copied === 0) {
            return ['ok' => FALSE, 'error' => 'Tidak ada file yang berhasil diekstrak dari arsip ZIP.'];
        }

        return [
            'ok'        => TRUE,
            'copied'    => $copied,
            'skipped'   => $skipped,
            'sql_files' => $sqlFiles
        ];
    }

    /**
     * Membuat backup snapshot ZIP dari kode aplikasi saat ini (menyimpan maksimal 5 snapshot terakhir)
     */
    private function _createSnapshot($version, $commitHash = '')
    {
        $safeVer  = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $version) ?: '0.0.0';
        $shortSha = $commitHash ? substr(preg_replace('/[^0-9a-f]/i', '', $commitHash), 0, 7) : 'local';
        $filename = 'backup_v' . $safeVer . '_' . date('Ymd_His') . '_' . $shortSha . '.zip';
        $fullPath = $this->releasesDir . DIRECTORY_SEPARATOR . $filename;

        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            return ['ok' => FALSE, 'error' => 'Gagal membuat file backup ZIP di ' . $this->releasesDir];
        }

        $filesCount = 0;
        $baseLen = strlen($this->repoPath) + 1;

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->repoPath, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $fileInfo) {
            $absPath = $fileInfo->getPathname();
            $relPath = str_replace('\\', '/', substr($absPath, $baseLen));

            if ($this->_isProtectedPath($relPath)) {
                continue;
            }
            // Jangan masukkan file dump besar (*.sql di root, *.zip, *.tar.gz) ke snapshot kode
            if ($fileInfo->isFile()) {
                if (preg_match('/\.(zip|tar\.gz|gz)$/i', $relPath)) continue;
                if (strpos($relPath, '/') === FALSE && preg_match('/\.sql$/i', $relPath)) continue;
                if ($zip->addFile($absPath, $relPath)) {
                    $filesCount++;
                }
            }
        }

        $zip->close();

        if (!is_file($fullPath) || $filesCount === 0) {
            @unlink($fullPath);
            return ['ok' => FALSE, 'error' => 'Snapshot backup kosong atau gagal dibuat.'];
        }

        // Rotasi otomatis: simpan maksimal 5 backup snapshot terakhir
        $this->_pruneOldSnapshots(5);

        return [
            'ok'          => TRUE,
            'filename'    => $filename,
            'files_count' => $filesCount,
            'size_human'  => $this->_formatBytes((int) filesize($fullPath))
        ];
    }

    private function _listSnapshots()
    {
        if (!is_dir($this->releasesDir)) {
            return [];
        }
        $files = glob($this->releasesDir . DIRECTORY_SEPARATOR . 'backup_*.zip');
        if (!is_array($files)) {
            return [];
        }

        $list = [];
        foreach ($files as $f) {
            $name = basename($f);
            $version = '-';
            $shortSha = '-';
            if (preg_match('/^backup_v([0-9.]+)_(\d{8}_\d{6})_([a-zA-Z0-9]+)\.zip$/', $name, $m)) {
                $version  = 'v' . $m[1];
                $shortSha = $m[3];
            }
            $list[] = [
                'filename'   => $name,
                'version'    => $version,
                'short_hash' => $shortSha,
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

    private function _pruneOldSnapshots($keep = 5)
    {
        $list = $this->_listSnapshots();
        if (count($list) <= $keep) {
            return;
        }
        foreach (array_slice($list, $keep) as $old) {
            @unlink($this->releasesDir . DIRECTORY_SEPARATOR . $old['filename']);
        }
    }

    private function _isProtectedPath($relPath)
    {
        $relPath = ltrim(str_replace('\\', '/', $relPath), '/');
        foreach ($this->protectedPaths as $p) {
            $p = trim($p, '/');
            if ($relPath === $p || strpos($relPath, $p . '/') === 0) {
                return TRUE;
            }
        }
        return FALSE;
    }

    private function _formatBytes($bytes)
    {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }

    private function _acquireLock()
    {
        if (file_exists($this->lockFile)) {
            if ((time() - @filemtime($this->lockFile)) > 300) {
                @unlink($this->lockFile);
            } else {
                return FALSE;
            }
        }
        return @file_put_contents($this->lockFile, (string) time()) !== FALSE;
    }

    private function _releaseLock()
    {
        if (file_exists($this->lockFile)) {
            @unlink($this->lockFile);
        }
    }

    private function _readHistory()
    {
        if (!file_exists($this->historyFile)) {
            return [];
        }
        $decoded = json_decode((string) @file_get_contents($this->historyFile), TRUE);
        return is_array($decoded) ? $decoded : [];
    }

    private function _appendHistory($action, $fromHash, $toHash, $branch, $success, $logOutput)
    {
        $history = $this->_readHistory();
        $entry = [
            'timestamp'  => date('Y-m-d H:i:s'),
            'action'     => $action,
            'branch'     => $branch,
            'from_hash'  => $fromHash,
            'to_hash'    => $toHash,
            'success'    => (bool) $success,
            'user_id'    => $this->currentUser->id ?? NULL,
            'user_name'  => $this->currentUser->nama_lengkap ?? ($this->currentUser->username ?? 'Admin'),
            'ip_address' => $this->input->ip_address(),
            'log'        => mb_substr((string) $logOutput, 0, 8000)
        ];

        array_unshift($history, $entry);
        $history = array_slice($history, 0, 30);

        @file_put_contents($this->historyFile, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function _logActivity($aksi, $keterangan)
    {
        try {
            if (!empty($this->db) && $this->db->table_exists('log_aktivitas')) {
                $this->db->insert('log_aktivitas', [
                    'user_id'    => $this->currentUser->id ?? NULL,
                    'aksi'       => $aksi,
                    'keterangan' => $keterangan,
                    'ip_address' => $this->input->ip_address(),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $e) {}
    }

    private function _jsonResponse($success, $message, array $extra = [])
    {
        $payload = array_merge([
            'success'  => (bool) $success,
            'message'  => $message,
            'csrfName' => $this->security->get_csrf_token_name(),
            'csrfHash' => $this->security->get_csrf_hash()
        ], $extra);

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }
}
