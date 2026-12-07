<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Pembaruan Sistem & Rollback (GitHub via Git CLI untuk VPS)
 * Khusus dapat diakses oleh Administrator Sistem (Role: admin)
 */
class Updater extends Admin_Controller
{
    private $repoPath;
    private $historyFile;
    private $lockFile;

    public function __construct()
    {
        parent::__construct();
        $this->repoPath    = rtrim(FCPATH, DIRECTORY_SEPARATOR);
        $this->historyFile = APPPATH . 'logs/updater_history.json';
        $this->lockFile    = APPPATH . 'logs/.updater.lock';
    }

    /**
     * Halaman Utama Pembaruan Sistem & Rollback
     */
    public function index()
    {
        $gitStatus = $this->_collectGitStatus(FALSE);
        $commits   = $gitStatus['ready'] ? $this->_getRecentCommits(20) : [];
        $history   = $this->_readHistory();

        // Cari commit terakhir sebelum pull (untuk shortcut rollback cepat)
        $lastBeforePull = NULL;
        foreach ($history as $h) {
            if (($h['action'] ?? '') === 'pull' && !empty($h['success']) && !empty($h['from_hash'])) {
                $lastBeforePull = $h;
                break;
            }
        }

        $data = [
            'title'          => 'Pembaruan Sistem & Rollback (GitHub)',
            'appVersion'     => $this->config->item('app_version') ?: '2.9.0',
            'gitStatus'      => $gitStatus,
            'commits'        => $commits,
            'history'        => $history,
            'lastBeforePull' => $lastBeforePull,
            'user'           => $this->currentUser ?? $this->auth->user()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('updater/index', $data);
        $this->load->view('templates/footer');
    }

    /**
     * AJAX POST: Cek pembaruan dari remote GitHub (git fetch)
     */
    public function check()
    {
        $this->_requirePost();

        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return $this->_jsonResponse(FALSE, $env['error']);
        }

        $branch = $this->_getCurrentBranch();
        if ($branch === '' || $branch === 'HEAD') {
            $branch = $this->_detectDefaultBranch();
        }

        $fetch = $this->_runGit(['fetch', 'origin', $branch]);
        if (!$fetch['ok']) {
            return $this->_jsonResponse(FALSE, 'Gagal mengambil informasi terbaru dari GitHub.', [
                'log' => $fetch['output']
            ]);
        }

        $status = $this->_collectGitStatus(TRUE);
        $incoming = [];
        $sqlChanged = [];

        if ($status['behind'] > 0) {
            $incoming = $this->_getCommitRange('HEAD..origin/' . $status['branch'], 25);
            $diffFiles = $this->_runGit(['diff', '--name-only', 'HEAD..origin/' . $status['branch']]);
            if ($diffFiles['ok'] && $diffFiles['output'] !== '') {
                foreach (explode("\n", $diffFiles['output']) as $file) {
                    $file = trim($file);
                    if ($file !== '' && preg_match('/\.sql$/i', $file)) {
                        $sqlChanged[] = $file;
                    }
                }
            }
        }

        $msg = $status['behind'] > 0
            ? "Ditemukan {$status['behind']} pembaruan baru di GitHub (branch {$status['branch']})."
            : "Aplikasi sudah menggunakan versi terbaru pada branch {$status['branch']}.";

        return $this->_jsonResponse(TRUE, $msg, [
            'status'      => $status,
            'incoming'    => $incoming,
            'sql_changed' => $sqlChanged,
            'log'         => $fetch['output'] ?: 'git fetch selesai tanpa pesan tambahan.'
        ]);
    }

    /**
     * AJAX POST: Tarik pembaruan dari GitHub (git pull --ff-only)
     */
    public function pull()
    {
        $this->_requirePost();

        $password = (string) $this->input->post('password', FALSE);
        $autoStash = $this->input->post('auto_stash') === '1';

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

        $logs = [];
        $fromHash = $this->_getHeadHash();
        $branch   = $this->_getCurrentBranch();
        if ($branch === '' || $branch === 'HEAD') {
            $branch = $this->_detectDefaultBranch();
        }

        try {
            // 1. Cek perubahan lokal
            $dirty = $this->_getDirtyFiles();
            if (!empty($dirty)) {
                if (!$autoStash) {
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'Terdapat perubahan file lokal di server yang belum di-commit. Centang opsi "Simpan perubahan lokal (git stash)" atau rapikan terlebih dahulu.', [
                        'dirty_files' => $dirty
                    ]);
                }

                $stashLabel = 'sipa-auto-stash-' . date('Ymd-His');
                $stash = $this->_runGit(['stash', 'push', '-u', '-m', $stashLabel]);
                $logs[] = '$ git stash push -u -m "' . $stashLabel . '"' . "\n" . $stash['output'];
                if (!$stash['ok']) {
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'Gagal menyimpan perubahan lokal dengan git stash.', [
                        'log' => implode("\n\n", $logs)
                    ]);
                }
            }

            // 2. Fetch terbaru
            $fetch = $this->_runGit(['fetch', 'origin', $branch]);
            $logs[] = '$ git fetch origin ' . $branch . "\n" . ($fetch['output'] ?: '(ok)');
            if (!$fetch['ok']) {
                $this->_appendHistory('pull', $fromHash, $fromHash, $branch, FALSE, implode("\n\n", $logs));
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal menjalankan git fetch dari GitHub.', [
                    'log' => implode("\n\n", $logs)
                ]);
            }

            // 3. Jika sedang di posisi detached HEAD, kembali ke branch target
            if ($this->_getCurrentBranch() === 'HEAD') {
                $co = $this->_runGit(['checkout', $branch]);
                $logs[] = '$ git checkout ' . $branch . "\n" . $co['output'];
                if (!$co['ok']) {
                    $this->_appendHistory('pull', $fromHash, $fromHash, $branch, FALSE, implode("\n\n", $logs));
                    $this->_releaseLock();
                    return $this->_jsonResponse(FALSE, 'Gagal berpindah ke branch ' . $branch . '.', [
                        'log' => implode("\n\n", $logs)
                    ]);
                }
            }

            // 4. Deteksi file SQL baru sebelum pull
            $sqlChanged = [];
            $diffFiles = $this->_runGit(['diff', '--name-only', 'HEAD..origin/' . $branch]);
            if ($diffFiles['ok'] && $diffFiles['output'] !== '') {
                foreach (explode("\n", $diffFiles['output']) as $file) {
                    $file = trim($file);
                    if ($file !== '' && preg_match('/\.sql$/i', $file)) {
                        $sqlChanged[] = $file;
                    }
                }
            }

            // 5. Pull fast-forward only (aman dari merge conflict acak)
            $pull = $this->_runGit(['pull', '--ff-only', 'origin', $branch]);
            $logs[] = '$ git pull --ff-only origin ' . $branch . "\n" . $pull['output'];

            $toHash = $this->_getHeadHash();
            $fullLog = implode("\n\n", $logs);

            if (!$pull['ok']) {
                $this->_appendHistory('pull', $fromHash, $toHash, $branch, FALSE, $fullLog);
                $this->_logActivity('updater_pull_failed', "Gagal pull branch {$branch} dari {$fromHash}");
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal menarik update (git pull --ff-only). Cek log output untuk detail.', [
                    'log' => $fullLog
                ]);
            }

            $this->_appendHistory('pull', $fromHash, $toHash, $branch, TRUE, $fullLog);
            $this->_logActivity('updater_pull', "Berhasil pull update branch {$branch}: " . substr($fromHash, 0, 7) . ' -> ' . substr($toHash, 0, 7));

            // Clear opcode cache bila aktif agar file PHP baru langsung terbaca
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            $this->_releaseLock();
            return $this->_jsonResponse(TRUE, 'Pembaruan berhasil ditarik dari GitHub!', [
                'from_hash'   => $fromHash,
                'to_hash'     => $toHash,
                'sql_changed' => $sqlChanged,
                'log'         => $fullLog
            ]);
        } catch (\Throwable $e) {
            $this->_releaseLock();
            return $this->_jsonResponse(FALSE, 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }

    /**
     * AJAX POST: Rollback aplikasi ke commit hash sebelumnya (atau ke origin/branch terbaru)
     */
    public function rollback()
    {
        $this->_requirePost();

        $password   = (string) $this->input->post('password', FALSE);
        $targetHash = trim((string) $this->input->post('target_hash', TRUE));

        if (!$this->_verifyAdminPassword($password)) {
            return $this->_jsonResponse(FALSE, 'Password administrator tidak valid. Rollback dibatalkan.');
        }

        if (!preg_match('/^[0-9a-f]{7,40}$/i', $targetHash)) {
            return $this->_jsonResponse(FALSE, 'Format commit hash tujuan tidak valid.');
        }

        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return $this->_jsonResponse(FALSE, $env['error']);
        }

        // Pastikan commit hash benar-benar ada di repositori lokal
        $verify = $this->_runGit(['cat-file', '-t', $targetHash]);
        if (!$verify['ok'] || trim($verify['output']) !== 'commit') {
            return $this->_jsonResponse(FALSE, 'Commit tujuan tidak ditemukan di repositori lokal.');
        }

        if (!$this->_acquireLock()) {
            return $this->_jsonResponse(FALSE, 'Proses pembaruan/rollback lain sedang berjalan. Mohon tunggu beberapa saat.');
        }

        $logs     = [];
        $fromHash = $this->_getHeadHash();
        $branch   = $this->_getCurrentBranch();
        if ($branch === '' || $branch === 'HEAD') {
            $branch = $this->_detectDefaultBranch();
        }

        try {
            // Cek file SQL yang berbeda antara commit sekarang dan tujuan
            $sqlChanged = [];
            $diffFiles = $this->_runGit(['diff', '--name-only', $fromHash . '..' . $targetHash]);
            if ($diffFiles['ok'] && $diffFiles['output'] !== '') {
                foreach (explode("\n", $diffFiles['output']) as $file) {
                    $file = trim($file);
                    if ($file !== '' && preg_match('/\.sql$/i', $file)) {
                        $sqlChanged[] = $file;
                    }
                }
            }

            // Reset hard ke commit tujuan (hanya file tracked Git; file .gitignore seperti uploads/ & database.local.php aman)
            $reset = $this->_runGit(['reset', '--hard', $targetHash]);
            $logs[] = '$ git reset --hard ' . $targetHash . "\n" . $reset['output'];

            $toHash  = $this->_getHeadHash();
            $fullLog = implode("\n\n", $logs);

            if (!$reset['ok']) {
                $this->_appendHistory('rollback', $fromHash, $toHash, $branch, FALSE, $fullLog);
                $this->_releaseLock();
                return $this->_jsonResponse(FALSE, 'Gagal melakukan rollback ke commit ' . substr($targetHash, 0, 7) . '.', [
                    'log' => $fullLog
                ]);
            }

            $this->_appendHistory('rollback', $fromHash, $toHash, $branch, TRUE, $fullLog);
            $this->_logActivity('updater_rollback', "Rollback kode: " . substr($fromHash, 0, 7) . ' -> ' . substr($toHash, 0, 7));

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            $this->_releaseLock();
            return $this->_jsonResponse(TRUE, 'Rollback berhasil! Aplikasi dikembalikan ke commit ' . substr($toHash, 0, 7) . '.', [
                'from_hash'   => $fromHash,
                'to_hash'     => $toHash,
                'sql_changed' => $sqlChanged,
                'log'         => $fullLog
            ]);
        } catch (\Throwable $e) {
            $this->_releaseLock();
            return $this->_jsonResponse(FALSE, 'Terjadi kesalahan saat rollback: ' . $e->getMessage());
        }
    }

    // =========================================================================
    // HELPER INTERNAL GIT & KEAMANAN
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

    private function _checkEnvironment()
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (!function_exists('proc_open') || in_array('proc_open', $disabled, TRUE)) {
            return [
                'ready' => FALSE,
                'error' => 'Fungsi PHP proc_open() dinonaktifkan pada konfigurasi server (php.ini). Aktifkan proc_open di VPS untuk menggunakan fitur Git Updater.'
            ];
        }

        if (!is_dir($this->repoPath . DIRECTORY_SEPARATOR . '.git')) {
            return [
                'ready' => FALSE,
                'error' => 'Direktori aplikasi tidak terhubung dengan repositori Git (folder .git tidak ditemukan di ' . $this->repoPath . ').'
            ];
        }

        $ver = $this->_runGit(['--version']);
        if (!$ver['ok']) {
            return [
                'ready' => FALSE,
                'error' => 'Perintah Git CLI tidak ditemukan atau tidak dapat dijalankan oleh user web server.'
            ];
        }

        return [
            'ready'       => TRUE,
            'git_version' => trim($ver['output']),
            'error'       => NULL
        ];
    }

    private function _collectGitStatus($afterFetch = FALSE)
    {
        $env = $this->_checkEnvironment();
        if (!$env['ready']) {
            return [
                'ready'       => FALSE,
                'error'       => $env['error'],
                'git_version' => NULL
            ];
        }

        $branch     = $this->_getCurrentBranch();
        $isDetached = ($branch === 'HEAD' || $branch === '');
        if ($isDetached) {
            $branch = $this->_detectDefaultBranch();
        }

        $headHash   = $this->_getHeadHash();
        $headShort  = substr($headHash, 0, 7);
        $headInfo   = $this->_runGit(['log', '-1', '--format=%s|%an|%ci']);
        $parts      = explode('|', trim($headInfo['output']), 3);

        $remoteRaw  = $this->_runGit(['remote', 'get-url', 'origin']);
        $remoteUrl  = $this->_sanitizeRemoteUrl(trim($remoteRaw['output']));

        $dirtyFiles = $this->_getDirtyFiles();

        $behind = 0;
        $ahead  = 0;
        $remoteHash = '';

        $revRemote = $this->_runGit(['rev-parse', '--verify', 'origin/' . $branch]);
        if ($revRemote['ok']) {
            $remoteHash = trim($revRemote['output']);
            $counts = $this->_runGit(['rev-list', '--left-right', '--count', 'HEAD...origin/' . $branch]);
            if ($counts['ok']) {
                $cParts = preg_split('/\s+/', trim($counts['output']));
                $ahead  = isset($cParts[0]) ? (int) $cParts[0] : 0;
                $behind = isset($cParts[1]) ? (int) $cParts[1] : 0;
            }
        }

        return [
            'ready'          => TRUE,
            'error'          => NULL,
            'git_version'    => $env['git_version'],
            'branch'         => $branch,
            'is_detached'    => $isDetached,
            'remote_url'     => $remoteUrl,
            'head_hash'      => $headHash,
            'head_short'     => $headShort,
            'head_message'   => $parts[0] ?? '-',
            'head_author'    => $parts[1] ?? '-',
            'head_date'      => $parts[2] ?? '-',
            'remote_hash'    => $remoteHash,
            'remote_short'   => $remoteHash ? substr($remoteHash, 0, 7) : '-',
            'behind'         => $behind,
            'ahead'          => $ahead,
            'dirty_files'    => $dirtyFiles,
            'is_clean'       => empty($dirtyFiles),
            'after_fetch'    => $afterFetch
        ];
    }

    private function _getCurrentBranch()
    {
        $res = $this->_runGit(['rev-parse', '--abbrev-ref', 'HEAD']);
        return $res['ok'] ? trim($res['output']) : '';
    }

    private function _detectDefaultBranch()
    {
        $res = $this->_runGit(['symbolic-ref', '--short', 'refs/remotes/origin/HEAD']);
        if ($res['ok'] && trim($res['output']) !== '') {
            return preg_replace('#^origin/#', '', trim($res['output']));
        }
        return 'main';
    }

    private function _getHeadHash()
    {
        $res = $this->_runGit(['rev-parse', 'HEAD']);
        return $res['ok'] ? trim($res['output']) : '';
    }

    private function _getDirtyFiles()
    {
        $res = $this->_runGit(['status', '--porcelain']);
        if (!$res['ok'] || trim($res['output']) === '') {
            return [];
        }
        $lines = array_filter(array_map('trim', explode("\n", $res['output'])));
        return array_values($lines);
    }

    private function _getRecentCommits($limit = 20)
    {
        $limit = max(1, min(50, (int) $limit));
        // Sertakan commit dari HEAD dan origin/branch agar setelah rollback tetap bisa kembali ke commit terbaru
        $branch = $this->_getCurrentBranch();
        if ($branch === '' || $branch === 'HEAD') {
            $branch = $this->_detectDefaultBranch();
        }
        $ref = 'HEAD';
        $hasOrigin = $this->_runGit(['rev-parse', '--verify', 'origin/' . $branch]);
        if ($hasOrigin['ok']) {
            $ref = 'origin/' . $branch;
        }

        $res = $this->_runGit(['log', $ref, '-n', (string) $limit, '--format=%H|%h|%s|%an|%ci|%D']);
        if (!$res['ok'] || trim($res['output']) === '') {
            $res = $this->_runGit(['log', 'HEAD', '-n', (string) $limit, '--format=%H|%h|%s|%an|%ci|%D']);
        }
        if (!$res['ok'] || trim($res['output']) === '') {
            return [];
        }

        $headHash = $this->_getHeadHash();
        $list = [];
        foreach (explode("\n", trim($res['output'])) as $line) {
            if (trim($line) === '') continue;
            $p = explode('|', $line, 6);
            $hash = $p[0] ?? '';
            $list[] = [
                'hash'       => $hash,
                'short_hash' => $p[1] ?? substr($hash, 0, 7),
                'message'    => $p[2] ?? '',
                'author'     => $p[3] ?? '',
                'date'       => $p[4] ?? '',
                'refs'       => $p[5] ?? '',
                'is_current' => ($hash !== '' && $hash === $headHash)
            ];
        }
        return $list;
    }

    private function _getCommitRange($range, $limit = 25)
    {
        $res = $this->_runGit(['log', $range, '-n', (string) $limit, '--format=%H|%h|%s|%an|%ci']);
        if (!$res['ok'] || trim($res['output']) === '') {
            return [];
        }
        $list = [];
        foreach (explode("\n", trim($res['output'])) as $line) {
            if (trim($line) === '') continue;
            $p = explode('|', $line, 5);
            $list[] = [
                'hash'       => $p[0] ?? '',
                'short_hash' => $p[1] ?? '',
                'message'    => $p[2] ?? '',
                'author'     => $p[3] ?? '',
                'date'       => $p[4] ?? ''
            ];
        }
        return $list;
    }

    /**
     * Eksekusi perintah Git secara aman menggunakan proc_open tanpa shell interpolation
     */
    private function _runGit(array $args)
    {
        $cmdParts = array_merge(
            ['git', '-c', 'safe.directory=' . $this->repoPath],
            $args
        );

        $escaped = array_map('escapeshellarg', $cmdParts);
        $cmdLine = implode(' ', $escaped);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ];

        $env = $_ENV;
        $env['GIT_TERMINAL_PROMPT'] = '0';
        $env['LC_ALL'] = 'C';
        if (empty($env['PATH'])) {
            $env['PATH'] = '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin';
        }
        if (empty($env['HOME'])) {
            $env['HOME'] = sys_get_temp_dir();
        }

        $process = @proc_open($cmdLine, $descriptors, $pipes, $this->repoPath, $env);
        if (!is_resource($process)) {
            return ['ok' => FALSE, 'code' => -1, 'output' => 'Tidak dapat menjalankan proses Git.'];
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $combined = trim($stdout . ($stderr !== '' ? "\n" . $stderr : ''));

        // Sanitasi kemungkinan token di output git
        $combined = preg_replace('#https://[^/@:\s]+:[^/@\s]+@#i', 'https://***:***@', $combined);
        $combined = preg_replace('#https://[a-zA-Z0-9_\-]+@github\.com#i', 'https://***@github.com', $combined);

        return [
            'ok'     => ($exitCode === 0),
            'code'   => $exitCode,
            'output' => $combined
        ];
    }

    private function _sanitizeRemoteUrl($url)
    {
        if ($url === '') return '-';
        $url = preg_replace('#https://[^/@:\s]+:[^/@\s]+@#i', 'https://', $url);
        $url = preg_replace('#https://[a-zA-Z0-9_\-]+@github\.com#i', 'https://github.com', $url);
        return $url;
    }

    private function _acquireLock()
    {
        if (file_exists($this->lockFile)) {
            // Hapus lock stale jika lebih dari 5 menit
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
        $raw = @file_get_contents($this->historyFile);
        $decoded = json_decode((string) $raw, TRUE);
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
