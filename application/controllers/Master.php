<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Master extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(['master_model', 'user_model', 'akun_model', 'kode_barang_sipd_model', 'satuan_model', 'ssh_model']);
    }

    // ==================== SKPD ====================
    public function skpd()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleSkpd($action);
            redirect('master/skpd');
        }

        $data = [
            'title' => 'Master Data SKPD',
            'list'  => $this->master_model->getAllSkpd(FALSE)
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/skpd', $data);
        $this->load->view('templates/footer');
    }

    private function _handleSkpd($action)
    {
        if ($action === 'save') {
            $this->form_validation->set_rules('kode_skpd', 'Kode SKPD', 'required|max_length[20]');
            $this->form_validation->set_rules('nama_skpd', 'Nama SKPD', 'required|max_length[200]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('id');
            $data = [
                'kode_skpd'      => $this->input->post('kode_skpd', TRUE),
                'nama_skpd'      => $this->input->post('nama_skpd', TRUE),
                'kepala_skpd'    => $this->input->post('kepala_skpd', TRUE),
                'nip_kepala'     => $this->input->post('nip_kepala', TRUE),
                'jabatan_kepala' => $this->input->post('jabatan_kepala', TRUE),
                'nama_pengurus'  => $this->input->post('nama_pengurus', TRUE),
                'nip_pengurus'  => $this->input->post('nip_pengurus', TRUE),
                'alamat'         => $this->input->post('alamat', TRUE),
                'telepon'        => $this->input->post('telepon', TRUE),
                'is_active'      => (int) $this->input->post('is_active')
            ];
            $this->master_model->saveSkpd($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'skpd', 'SKPD: ' . $data['nama_skpd']);
            $this->session->set_flashdata('success', 'Data SKPD berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            $this->master_model->deleteSkpd($id);
            $this->logger->record('delete', 'skpd', "Hapus SKPD ID #{$id}");
            $this->session->set_flashdata('success', 'SKPD berhasil dihapus.');
        } elseif ($action === 'save_nomenklatur') {
            $this->form_validation->set_rules('skpd_id', 'ID SKPD', 'required|integer');
            $this->form_validation->set_rules('tahun_anggaran', 'Tahun Anggaran', 'required|integer');
            $this->form_validation->set_rules('nama_skpd', 'Nama SKPD Nomenklatur', 'required|max_length[255]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('nomenklatur_id');
            $data = [
                'skpd_id'        => (int) $this->input->post('skpd_id'),
                'tahun_anggaran' => (int) $this->input->post('tahun_anggaran'),
                'nama_skpd'      => $this->input->post('nama_skpd', TRUE),
                'kode_skpd'      => $this->input->post('kode_skpd', TRUE),
                'kepala_skpd'    => $this->input->post('kepala_skpd', TRUE),
                'nip_kepala'     => $this->input->post('nip_kepala', TRUE),
                'jabatan_kepala' => $this->input->post('jabatan_kepala', TRUE),
                'nama_pengurus'  => $this->input->post('nama_pengurus', TRUE),
                'nip_pengurus'   => $this->input->post('nip_pengurus', TRUE),
                'keterangan'     => $this->input->post('keterangan', TRUE)
            ];
            $this->master_model->saveNomenklatur($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'skpd_nomenklatur', "Nomenklatur TA {$data['tahun_anggaran']} SKPD #{$data['skpd_id']}: {$data['nama_skpd']}");
            $this->session->set_flashdata('success', "Nomenklatur TA {$data['tahun_anggaran']} berhasil disimpan.");
        } elseif ($action === 'delete_nomenklatur') {
            $id = (int) $this->input->post('nomenklatur_id');
            $this->master_model->deleteNomenklatur($id);
            $this->logger->record('delete', 'skpd_nomenklatur', "Hapus Nomenklatur ID #{$id}");
            $this->session->set_flashdata('success', 'Nomenklatur tahun anggaran berhasil dihapus.');
        }
    }

    public function ajax_nomenklatur($skpdId)
    {
        $skpdId = (int) $skpdId;
        $skpd = $this->master_model->findSkpd($skpdId);
        if (!$skpd) {
            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['status' => false, 'message' => 'SKPD tidak ditemukan']));
        }

        $list = $this->master_model->getNomenklaturListBySkpd($skpdId);
        return $this->output->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => true,
                'skpd'   => $skpd,
                'list'   => $list
            ]));
    }

    // ==================== BARANG ====================
    public function barang()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleBarang($action);
            redirect('master/barang');
        }

        $filter = [];
        if ($q = trim($this->input->get('q', TRUE) ?? '')) $filter['q'] = $q;
        if ($k = trim($this->input->get('kategori', TRUE) ?? '')) $filter['kategori'] = $k;
        if (($active = $this->input->get('is_active', TRUE)) !== null && $active !== '') $filter['is_active'] = (int) $active;
        if (($hasHarga = $this->input->get('has_harga', TRUE)) !== null && $hasHarga !== '') $filter['has_harga'] = $hasHarga;

        $page = max(1, (int) $this->input->get('page'));
        $perPage = (int) ($this->input->get('per_page') ?: 25);
        if (!in_array($perPage, [25, 50, 100])) $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $totalRows  = $this->master_model->countBarang($filter);
        $list       = $this->master_model->getAllBarang($filter, $perPage, $offset);
        $stats      = $this->master_model->getStatistikBarang();
        $totalPages = ceil($totalRows / $perPage);

        $data = [
            'title'      => 'Master Data Barang BMD',
            'list'       => $list,
            'filter'     => $filter,
            'stats'      => $stats,
            'page'       => $page,
            'perPage'    => $perPage,
            'offset'     => $offset,
            'totalRows'  => $totalRows,
            'totalPages' => $totalPages,
            'satuanList' => $this->satuan_model->getAllActiveNames()
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/barang', $data);
        $this->load->view('templates/footer');
    }

    private function _handleBarang($action)
    {
        if ($action === 'save') {
            $this->form_validation->set_rules('kode_barang', 'Kode Barang', 'required|max_length[50]');
            $this->form_validation->set_rules('nama_barang', 'Nama Barang', 'required|max_length[200]');
            $this->form_validation->set_rules('satuan', 'Satuan', 'required|max_length[30]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('id');
            $kode = trim($this->input->post('kode_barang', TRUE));

            // Validasi apakah kode_barang sudah digunakan oleh data lain
            $check = $this->db->where('kode_barang', $kode);
            if ($id) {
                $check->where('id !=', $id);
            }
            $existing = $check->get('barang')->row();
            if ($existing) {
                $this->session->set_flashdata('danger', "Kode barang '<strong>" . htmlspecialchars($kode) . "</strong>' sudah digunakan oleh: \"<strong>" . htmlspecialchars($existing->nama_barang) . "</strong>\" (ID #{$existing->id}). Silakan gunakan kode barang yang berbeda.");
                return;
            }

            $data = [
                'kode_barang'   => $kode,
                'nama_barang'   => trim($this->input->post('nama_barang', TRUE)),
                'satuan'        => trim($this->input->post('satuan', TRUE)) ?: 'Unit',
                'kategori'      => $this->input->post('kategori', TRUE),
                'harga_standar' => (float) str_replace(['.', ','], ['', '.'], $this->input->post('harga_standar')),
                'keterangan'    => trim($this->input->post('keterangan', TRUE)),
                'is_active'     => (int) $this->input->post('is_active')
            ];
            $this->master_model->saveBarang($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'barang', $data['nama_barang']);
            $this->session->set_flashdata('success', 'Data barang berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            $this->master_model->deleteBarang($id);
            $this->logger->record('delete', 'barang', "Hapus barang ID #{$id}");
            $this->session->set_flashdata('success', 'Barang berhasil dihapus.');
        } elseif ($action === 'import') {
            $this->_importBarang();
        }
    }

    /**
     * Menangani proses import data barang dari file Excel.
     */
    private function _importBarang()
    {
        // Konfigurasi Upload
        $config['upload_path']      = './uploads/temp/';
        $config['allowed_types']    = 'xlsx|xls';
        $config['max_size']         = 5120; // 5MB
        $config['encrypt_name']     = TRUE;

        // Pastikan folder temporary tersedia
        if (!is_dir($config['upload_path'])) {
            mkdir($config['upload_path'], 0777, TRUE);
        }

        $this->load->library('upload', $config);

        if (!$this->upload->do_upload('file_excel')) {
            $this->session->set_flashdata('danger', 'Gagal Upload: ' . $this->upload->display_errors('', ''));
            return;
        }

        $fileData = $this->upload->data();
        $filePath = $fileData['full_path'];

        try {
            // Membaca file menggunakan PhpSpreadsheet
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(TRUE);
            $spreadsheet = $reader->load($filePath);
            $sheetData   = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

            $inserted = 0;
            $skipped  = 0;
            $skipDuplicate = (bool) $this->input->post('skip_duplicate');

            foreach ($sheetData as $i => $row) {
                if ($i === 1) continue; // Lewati baris pertama (Header)

                $kode = trim($row['A'] ?? '');
                $nama = trim($row['B'] ?? '');

                if (empty($kode) || empty($nama)) continue;

                // Cek duplikasi jika opsi diaktifkan
                if ($skipDuplicate) {
                    $exists = $this->db->get_where('barang', ['kode_barang' => $kode])->num_rows();
                    if ($exists > 0) {
                        $skipped++;
                        continue;
                    }
                }

                $data = [
                    'kode_barang'   => $kode,
                    'nama_barang'   => $nama,
                    'satuan'        => $row['C'] ?: 'Unit',
                    'kategori'      => $row['D'] ?: 'Peralatan dan Mesin',
                    'harga_standar' => (float) str_replace(['.', ','], ['', '.'], $row['E'] ?? 0),
                    'keterangan'    => $row['F'] ?? NULL,
                    'is_active'     => 1
                ];

                $this->master_model->saveBarang($data);
                $inserted++;
            }

            $this->logger->record('import', 'barang', "Import Barang: Berhasil {$inserted}, Terlewati {$skipped}");
            $this->session->set_flashdata('success', "Proses import selesai. Berhasil: {$inserted} data. Terlewati (duplikat): {$skipped} data.");

        } catch (Exception $e) {
            $this->session->set_flashdata('danger', 'Kesalahan memproses Excel: ' . $e->getMessage());
        } finally {
            // Hapus file temporary setelah selesai
            if (file_exists($filePath)) unlink($filePath);
        }
    }

    // ==================== PERIODE ====================
    public function periode()
    {
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('tahun', 'Tahun', 'required|integer');
            $this->form_validation->set_rules('nama_periode', 'Nama Periode', 'required|max_length[100]');
            $this->form_validation->set_rules('tanggal_mulai', 'Tanggal Mulai', 'required');
            $this->form_validation->set_rules('tanggal_selesai', 'Tanggal Selesai', 'required');
            if ($this->form_validation->run() === TRUE) {
                $id = (int) $this->input->post('id');
                $data = [
                    'tahun'           => (int) $this->input->post('tahun'),
                    'nama_periode'    => $this->input->post('nama_periode', TRUE),
                    'tanggal_mulai'   => $this->input->post('tanggal_mulai', TRUE),
                    'tanggal_selesai' => $this->input->post('tanggal_selesai', TRUE),
                    'status'          => $this->input->post('status', TRUE) ?: 'open',
                    'keterangan'      => $this->input->post('keterangan', TRUE)
                ];
                $this->master_model->savePeriode($data, $id ?: NULL);
                $this->session->set_flashdata('success', 'Periode berhasil disimpan.');
            } else {
                $this->session->set_flashdata('danger', validation_errors());
            }
            redirect('master/periode');
        }

        $data = [
            'title' => 'Master Periode RKBMD',
            'list'  => $this->master_model->getAllPeriode()
        ];
        $this->load->view('templates/header', $data);
        $this->load->view('master/periode', $data);
        $this->load->view('templates/footer');
    }

    // ==================== USERS ====================
    public function user()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleUser($action);
            redirect('master/user');
        }

        $data = [
            'title'                => 'Master Data User',
            'list'                 => $this->user_model->getAll(),
            'skpd'                 => $this->master_model->getAllSkpd(),
            'availablePermissions' => User_model::getAvailablePermissions(),
            'rolePermissionMap'    => User_model::getRolePermissionMap(),
            'reg_settings'         => [
                'registration_enabled'          => function_exists('get_setting') ? get_setting('registration_enabled', '1') : '1',
                'registration_require_approval' => function_exists('get_setting') ? get_setting('registration_require_approval', '1') : '1',
                'registration_default_role'     => function_exists('get_setting') ? get_setting('registration_default_role', 'operator_skpd') : 'operator_skpd',
                'idle_timeout_enabled'          => function_exists('get_setting') ? get_setting('idle_timeout_enabled', '1') : '1',
                'idle_timeout_minutes'          => function_exists('get_setting') ? (int) get_setting('idle_timeout_minutes', '15') : 15,
                'idle_warning_seconds'          => function_exists('get_setting') ? (int) get_setting('idle_warning_seconds', '60') : 60,
                'turnstile_enabled'             => function_exists('get_setting') ? get_setting('turnstile_enabled', '0') : '0',
                'turnstile_site_key'            => function_exists('get_setting') ? (string) get_setting('turnstile_site_key', '') : '',
                'turnstile_has_secret'          => function_exists('get_setting') && trim((string) get_setting('turnstile_secret_key', '')) !== '',
                'turnstile_theme'               => function_exists('get_setting') ? (string) get_setting('turnstile_theme', 'light') : 'light',
            ]
        ];
        $this->load->view('templates/header', $data);
        $this->load->view('master/user', $data);
        $this->load->view('templates/footer');
    }

    private function _handleUser($action)
    {
        if ($action === 'save') {
            $id = (int) $this->input->post('id');

            $this->form_validation->set_rules('username', 'Username', 'required|min_length[4]|max_length[50]');
            $this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'required|max_length[150]');
            $this->form_validation->set_rules('role', 'Role', 'required|in_list[admin,skpd,operator_skpd,verifikator,penetap,pimpinan]');
            if (!$id) {
                $this->form_validation->set_rules('password', 'Password', 'required|min_length[8]|max_length[200]');
            }

            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $role = $this->input->post('role', TRUE);
            $permissions = $this->input->post('permissions');
            $normalizedPerms = User_model::normalizePermissionsForRole($role, $permissions);
            $menuPermissionsJson = ($normalizedPerms !== NULL) ? json_encode($normalizedPerms) : NULL;

            $data = [
                'username'         => $this->input->post('username', TRUE),
                'nama_lengkap'     => $this->input->post('nama_lengkap', TRUE),
                'nip'              => $this->input->post('nip', TRUE),
                'email'            => $this->input->post('email', TRUE),
                'no_wa'            => $this->input->post('no_wa', TRUE),
                'jabatan'          => $this->input->post('jabatan', TRUE),
                'role'             => $role,
                'skpd_id'          => (int) $this->input->post('skpd_id') ?: NULL,
                'is_active'        => (int) $this->input->post('is_active'),
                'menu_permissions' => $menuPermissionsJson
            ];

            $password = $this->input->post('password');
            if ($password) $data['password'] = $password;

            if ($id) {
                $this->user_model->update($id, $data);
            } else {
                $this->user_model->create($data);
            }

            // Jika user yang diedit adalah akun yang sedang login, update sesi langsung
            if ($id === (int) $this->currentUser->id) {
                $this->session->set_userdata('role', $role);
                $this->session->set_userdata('menu_permissions', $normalizedPerms);
            }

            $this->logger->record($id ? 'update' : 'create', 'user', $data['username']);
            $this->session->set_flashdata('success', 'Data user beserta hak akses menu berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            // Cegah hapus diri sendiri
            if ($id === (int) $this->session->userdata('user_id')) {
                $this->session->set_flashdata('danger', 'Tidak dapat menghapus akun sendiri.');
                return;
            }
            $this->user_model->delete($id);
            $this->logger->record('delete', 'user', "Hapus user ID #{$id}");
            $this->session->set_flashdata('success', 'User berhasil dihapus.');
        } elseif ($action === 'reset_password') {
            $id = (int) $this->input->post('id');
            $newPassword = $this->input->post('new_password');
            if (strlen($newPassword) < 8) {
                $this->session->set_flashdata('danger', 'Password minimal 8 karakter.');
                return;
            }
            $this->user_model->changePassword($id, $newPassword);
            $this->logger->record('reset_password', 'user', "Reset password user ID #{$id}");
            $this->session->set_flashdata('success', 'Password berhasil direset.');
        } elseif ($action === 'save_reg_settings') {
            $regEnabled = $this->input->post('registration_enabled') ? '1' : '0';
            $requireApproval = $this->input->post('registration_require_approval') ? '1' : '0';
            $defaultRole = $this->input->post('registration_default_role', TRUE) ?: 'operator_skpd';

            $idleEnabled = $this->input->post('idle_timeout_enabled') ? '1' : '0';
            $idleMinutes = (int) $this->input->post('idle_timeout_minutes');
            if ($idleMinutes < 1) $idleMinutes = 15;
            $idleWarningSec = (int) $this->input->post('idle_warning_seconds');
            if ($idleWarningSec < 0) $idleWarningSec = 60;

            set_setting('registration_enabled', $regEnabled);
            set_setting('registration_require_approval', $requireApproval);
            set_setting('registration_default_role', $defaultRole);

            set_setting('idle_timeout_enabled', $idleEnabled);
            set_setting('idle_timeout_minutes', (string)$idleMinutes);
            set_setting('idle_warning_seconds', (string)$idleWarningSec);

            // Pengaturan Cloudflare Turnstile (Login Anti-Bot)
            $tsEnabled = $this->input->post('turnstile_enabled') ? '1' : '0';
            $tsSiteKey = trim((string) $this->input->post('turnstile_site_key', TRUE));
            $tsSecret  = trim((string) $this->input->post('turnstile_secret_key', FALSE));
            $tsClear   = $this->input->post('clear_turnstile_secret') === '1';
            $tsTheme   = trim((string) $this->input->post('turnstile_theme', TRUE));
            if (!in_array($tsTheme, ['light', 'dark', 'auto'], TRUE)) {
                $tsTheme = 'light';
            }

            set_setting('turnstile_enabled', $tsEnabled);
            set_setting('turnstile_site_key', $tsSiteKey);
            set_setting('turnstile_theme', $tsTheme);
            if ($tsClear) {
                set_setting('turnstile_secret_key', '');
            } elseif ($tsSecret !== '') {
                set_setting('turnstile_secret_key', $tsSecret);
            }

            $finalSecret = trim((string) get_setting('turnstile_secret_key', '', TRUE));
            $this->logger->record('update', 'setting', "Update Pengaturan Sesi & Keamanan: Reg={$regEnabled}, Idle={$idleEnabled} ({$idleMinutes}m), Turnstile={$tsEnabled}");

            if ($tsEnabled === '1' && ($tsSiteKey === '' || $finalSecret === '')) {
                $this->session->set_flashdata('warning', 'Pengaturan disimpan, namun Cloudflare Turnstile belum aktif di halaman login karena Site Key atau Secret Key masih kosong.');
            } else {
                $this->session->set_flashdata('success', 'Pengaturan sesi pengguna, pendaftaran mandiri, & keamanan Cloudflare Turnstile berhasil diperbarui.');
            }
        } elseif ($action === 'approve') {
            $id = (int) $this->input->post('id');
            $this->user_model->update($id, ['is_active' => 1]);
            $this->logger->record('approve', 'user', "Persetujuan & aktivasi user ID #{$id}");

            // Notifikasi selamat datang ke pengguna yang disetujui
            try {
                $this->load->model('notifikasi_model');
                $this->notifikasi_model->create(
                    $id,
                    'Akun Anda Telah Diaktifkan',
                    'Selamat datang di SIPA! Pendaftaran akun Anda telah disetujui dan diaktifkan oleh Administrator BKAD.',
                    site_url('dashboard'),
                    'success'
                );
            } catch (\Throwable $e) {}

            $this->session->set_flashdata('success', 'Akun pengguna berhasil disetujui dan diaktifkan.');
        } elseif ($action === 'toggle_status') {
            $id = (int) $this->input->post('id');
            $u = $this->user_model->find($id);
            if ($u) {
                $newStatus = $u->is_active ? 0 : 1;
                $this->user_model->update($id, ['is_active' => $newStatus]);
                $this->logger->record('update', 'user', "Ubah status aktif user ID #{$id} menjadi {$newStatus}");
                $this->session->set_flashdata('success', 'Status aktif user berhasil diubah.');
            }
        }
    }

    // ==================== AKUN BELANJA (SIPD RI) ====================
    public function akun_belanja()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleAkunBelanja($action);
            redirect('master/akun_belanja');
        }

        $filter = [];
        if ($q = trim($this->input->get('q', TRUE) ?? '')) $filter['q'] = $q;
        if ($kel = trim($this->input->get('kelompok', TRUE) ?? '')) $filter['kelompok'] = $kel;
        if (($leaf = $this->input->get('is_leaf', TRUE)) !== null && $leaf !== '') $filter['is_leaf'] = (int) $leaf;
        if (($lev = $this->input->get('level', TRUE)) !== null && $lev !== '') $filter['level'] = (int) $lev;

        $page = max(1, (int) $this->input->get('page'));
        $perPage = (int) ($this->input->get('per_page') ?: 25);
        if (!in_array($perPage, [25, 50, 100])) $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $totalRows = $this->akun_model->countAkunBelanja($filter);
        $list = $this->akun_model->getAkunBelanja($filter, $perPage, $offset);
        $stats = $this->akun_model->getStatistikBelanja();
        $totalPages = ceil($totalRows / $perPage);

        $data = [
            'title'                 => 'Master Data Akun Belanja SIPD RI',
            'list'                  => $list,
            'filter'                => $filter,
            'stats'                 => $stats,
            'page'                  => $page,
            'perPage'               => $perPage,
            'offset'                => $offset,
            'totalRows'             => $totalRows,
            'totalPages'            => $totalPages,
            'allow_manual_rekening' => function_exists('get_setting') ? get_setting('allow_manual_rekening_sipd', '1') : '1'
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/akun_belanja', $data);
        $this->load->view('templates/footer');
    }

    public function ajax_akun_belanja()
    {
        $q = $this->input->get('q', TRUE);
        $leafOnly = $this->input->get('all') ? false : true;
        $results = $this->akun_model->searchSelect2($q, $leafOnly, 30);
        $this->output->set_content_type('application/json')
            ->set_output(json_encode(['results' => $results]));
    }

    private function _handleAkunBelanja($action)
    {
        if ($action === 'save') {
            $this->form_validation->set_rules('kode_akun', 'Kode Akun', 'required|max_length[50]');
            $this->form_validation->set_rules('nama_akun', 'Nama Akun', 'required|max_length[500]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('id');
            $kode = trim($this->input->post('kode_akun', TRUE));

            // Validasi apakah kode_akun sudah digunakan oleh akun lain
            $check = $this->db->where('kode_akun', $kode);
            if ($id) {
                $check->where('id !=', $id);
            }
            $existing = $check->get('ref_akun_belanja')->row();
            if ($existing) {
                $this->session->set_flashdata('danger', "Kode rekening '<strong>" . htmlspecialchars($kode) . "</strong>' sudah digunakan oleh: \"<strong>" . htmlspecialchars($existing->nama_akun) . "</strong>\" (ID #{$existing->id}). Silakan gunakan kode rekening yang berbeda.");
                return;
            }

            $dots = substr_count($kode, '.');
            $level = $dots + 1;

            $data = [
                'kode_akun' => $kode,
                'nama_akun' => trim($this->input->post('nama_akun', TRUE)),
                'kelompok'  => $this->input->post('kelompok', TRUE) ?: 'Belanja Operasi',
                'level'     => $level,
                'is_leaf'   => (int) $this->input->post('is_leaf'),
                'is_active' => (int) $this->input->post('is_active')
            ];

            $this->akun_model->saveAkunBelanja($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'akun_belanja', "Akun: {$data['kode_akun']} - {$data['nama_akun']}");
            $this->session->set_flashdata('success', 'Data Akun Belanja berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            $item = $this->akun_model->findAkunBelanja($id);
            if ($item) {
                $this->akun_model->deleteAkunBelanja($id);
                $this->logger->record('delete', 'akun_belanja', "Hapus Akun Belanja: {$item->kode_akun}");
                $this->session->set_flashdata('success', 'Akun Belanja berhasil dihapus.');
            }
        } elseif ($action === 'save_setting_manual') {
            $val = $this->input->post('allow_manual_rekening_sipd') ? '1' : '0';
            set_setting('allow_manual_rekening_sipd', $val);
            $statusText = ($val === '1') ? 'Diaktifkan (Operator dapat input kode manual)' : 'Dinonaktifkan (Wajib pilih katalog resmi SIPD)';
            $this->logger->record('update', 'setting', "Pengaturan Input Manual Rekening Belanja SIPD diubah menjadi: {$statusText}");
            $this->session->set_flashdata('success', "Pengaturan berhasil disimpan. Fitur input manual kode rekening belanja SIPD saat ini: <strong>{$statusText}</strong>.");
        }
    }

    // ==================== KODE BARANG SIPD ====================
    public function kode_barang_sipd()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleKodeBarangSipd($action);
            redirect('master/kode_barang_sipd');
        }

        $filter = [];
        if ($q = trim($this->input->get('q', TRUE) ?? '')) $filter['q'] = $q;
        if ($kel = trim($this->input->get('kelompok', TRUE) ?? '')) $filter['kelompok'] = $kel;

        $page = max(1, (int) $this->input->get('page'));
        $perPage = (int) ($this->input->get('per_page') ?: 25);
        if (!in_array($perPage, [25, 50, 100])) $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $totalRows = $this->kode_barang_sipd_model->countKodeBarang($filter);
        $list = $this->kode_barang_sipd_model->getKodeBarang($filter, $perPage, $offset);
        $stats = $this->kode_barang_sipd_model->getStatistik();
        $totalPages = ceil($totalRows / $perPage);

        $data = [
            'title'      => 'Master Data Kode Barang SIPD',
            'list'       => $list,
            'filter'     => $filter,
            'stats'      => $stats,
            'page'       => $page,
            'perPage'    => $perPage,
            'offset'     => $offset,
            'totalRows'  => $totalRows,
            'totalPages' => $totalPages
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/kode_barang_sipd', $data);
        $this->load->view('templates/footer');
    }

    private function _handleKodeBarangSipd($action)
    {
        if ($action === 'save') {
            $this->form_validation->set_rules('kode_barang', 'Kode Barang', 'required|max_length[50]');
            $this->form_validation->set_rules('uraian', 'Uraian', 'required|max_length[255]');
            $this->form_validation->set_rules('kelompok', 'Kelompok', 'required|in_list[SSH,SBU]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('id');
            $kode = trim($this->input->post('kode_barang', TRUE));

            // Cek duplikasi kode_barang
            $check = $this->db->where('kode_barang', $kode);
            if ($id) {
                $check->where('id !=', $id);
            }
            $existing = $check->get('ref_kode_barang_sipd')->row();
            if ($existing) {
                $this->session->set_flashdata('danger', "Kode barang '<strong>" . htmlspecialchars($kode) . "</strong>' sudah digunakan oleh: \"<strong>" . htmlspecialchars($existing->uraian) . "</strong>\" (ID #{$existing->id}).");
                return;
            }

            $data = [
                'kode_barang' => $kode,
                'uraian'      => trim($this->input->post('uraian', TRUE)),
                'kelompok'    => strtoupper($this->input->post('kelompok', TRUE)),
                'is_active'   => (int) $this->input->post('is_active')
            ];

            $this->kode_barang_sipd_model->save($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'kode_barang_sipd', "Kode Barang SIPD: {$data['kode_barang']} - {$data['uraian']} ({$data['kelompok']})");
            $this->session->set_flashdata('success', 'Data Kode Barang SIPD berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            $item = $this->kode_barang_sipd_model->findById($id);
            if ($item) {
                $this->kode_barang_sipd_model->delete($id);
                $this->logger->record('delete', 'kode_barang_sipd', "Hapus Kode Barang SIPD: {$item->kode_barang} - {$item->uraian}");
                $this->session->set_flashdata('success', 'Kode Barang SIPD berhasil dihapus.');
            }
        }
    }

    // ==================== SATUAN STANDAR ====================
    public function satuan()
    {
        $action = $this->input->post('action', TRUE);
        if ($this->input->method() === 'post' && $action) {
            $this->_handleSatuan($action);
            redirect('master/satuan');
        }

        $filter = [];
        if ($q = trim($this->input->get('q', TRUE) ?? '')) $filter['q'] = $q;
        if (($act = $this->input->get('is_active', TRUE)) !== null && $act !== '') $filter['is_active'] = (int) $act;

        $page = max(1, (int) $this->input->get('page'));
        $perPage = (int) ($this->input->get('per_page') ?: 25);
        if (!in_array($perPage, [25, 50, 100])) $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $totalRows = $this->satuan_model->countSatuan($filter);
        $list = $this->satuan_model->getSatuan($filter, $perPage, $offset);
        $stats = $this->satuan_model->getStatistik();
        $totalPages = ceil($totalRows / $perPage);

        $data = [
            'title'      => 'Master Data Referensi Satuan',
            'list'       => $list,
            'filter'     => $filter,
            'stats'      => $stats,
            'page'       => $page,
            'perPage'    => $perPage,
            'offset'     => $offset,
            'totalRows'  => $totalRows,
            'totalPages' => $totalPages
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/satuan', $data);
        $this->load->view('templates/footer');
    }

    private function _handleSatuan($action)
    {
        if ($action === 'save') {
            $this->form_validation->set_rules('nama_satuan', 'Nama Satuan', 'required|max_length[100]');
            if ($this->form_validation->run() === FALSE) {
                $this->session->set_flashdata('danger', validation_errors());
                return;
            }

            $id = (int) $this->input->post('id');
            $nama = trim($this->input->post('nama_satuan', TRUE));

            // Cek duplikasi nama_satuan
            $check = $this->db->where('nama_satuan', $nama);
            if ($id) {
                $check->where('id !=', $id);
            }
            $existing = $check->get('ref_satuan')->row();
            if ($existing) {
                $this->session->set_flashdata('danger', "Satuan '<strong>" . htmlspecialchars($nama) . "</strong>' sudah terdaftar (ID #{$existing->id}).");
                return;
            }

            $data = [
                'nama_satuan' => $nama,
                'keterangan'  => trim($this->input->post('keterangan', TRUE) ?? ''),
                'is_active'   => (int) $this->input->post('is_active')
            ];

            $this->satuan_model->save($data, $id ?: NULL);
            $this->logger->record($id ? 'update' : 'create', 'satuan', "Satuan: {$data['nama_satuan']}");
            $this->session->set_flashdata('success', 'Data Satuan berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) $this->input->post('id');
            $item = $this->satuan_model->findById($id);
            if ($item) {
                $this->satuan_model->delete($id);
                $this->logger->record('delete', 'satuan', "Hapus Satuan: {$item->nama_satuan}");
                $this->session->set_flashdata('success', 'Data Satuan berhasil dihapus.');
            }
        }
    }

    // ==================== PEMBERSIHAN DATA & RESET UJI COBA ====================

    /**
     * Halaman dan proses pembersihan data usulan & ketetapan (massal per tahun atau per kategori)
     * Dilindungi otentikasi role Admin dan password dinamis waktu server [Jam][Bulan][Tanggal].
     */
    public function pembersihan()
    {
        $currGlobalYear = function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2028;
        $tahun = (int) ($this->input->get_post('tahun') ?: $currGlobalYear);
        $tipe  = strtoupper($this->input->get_post('tipe') ?: 'ALL');
        if (!in_array($tipe, ['ALL', 'SSH', 'SBU'], TRUE)) {
            $tipe = 'ALL';
        }

        if ($this->input->method() === 'post') {
            $tahunPost     = (int) $this->input->post('tahun');
            $tipePost      = strtoupper($this->input->post('tipe') ?: 'ALL');
            if (!in_array($tipePost, ['ALL', 'SSH', 'SBU'], TRUE)) {
                $tipePost = 'ALL';
            }
            $hapusMaster   = (bool) $this->input->post('hapus_master');
            $passwordInput = trim($this->input->post('security_password', TRUE) ?? '');
            $konfirmasi    = trim($this->input->post('konfirmasi_teks', TRUE) ?? '');

            // 1. Validasi Password Dinamis [Jam][Bulan][Tanggal]
            if (!$this->ssh_model->verifyDynamicSecurityPassword($passwordInput)) {
                $this->session->set_flashdata('danger', 'Password keamanan salah! Akses pembersihan data ditolak.');
                redirect("master/pembersihan?tahun={$tahunPost}&tipe={$tipePost}");
                return;
            }

            // 2. Validasi Teks Konfirmasi
            $expectedKonfirmasi = "HAPUS-{$tahunPost}";
            if (strtoupper($konfirmasi) !== $expectedKonfirmasi) {
                $this->session->set_flashdata('danger', "Teks konfirmasi salah! Anda harus mengetik persis '{$expectedKonfirmasi}' untuk mencegah ketidaksengajaan.");
                redirect("master/pembersihan?tahun={$tahunPost}&tipe={$tipePost}");
                return;
            }

            // 3. Eksekusi Pembersihan Bersih (Cascade Unlink & DB Purge)
            $res = $this->ssh_model->executePembersihan($tahunPost, $tipePost, $hapusMaster, $this->currentUser);

            if ($res['success']) {
                $labelTipe = ($tipePost === 'ALL') ? 'Semua Kategori (SSH & SBU)' : "Kategori {$tipePost}";
                $msg = "Pembersihan Data Berhasil! Data Tahun Anggaran {$tahunPost} untuk {$labelTipe} telah dihapus permanen. "
                     . "Rincian terhapus: {$res['deleted_usulan']} rincian usulan, {$res['deleted_surat']} berkas surat pengantar, "
                     . "{$res['deleted_files']} berkas lampiran fisik (surat & bukti survey), {$res['deleted_logs']} riwayat log"
                     . ($hapusMaster ? ", dan {$res['deleted_master']} item katalog master." : ".");
                
                $this->logger->record('delete', 'pembersihan_data', "Pembersihan Data TA {$tahunPost} ({$tipePost}) oleh {$this->currentUser->username}");
                $this->session->set_flashdata('success', $msg);
            } else {
                $this->session->set_flashdata('danger', 'Gagal melakukan pembersihan data: ' . ($res['message'] ?? 'Terjadi kesalahan sistem.'));
            }

            redirect("master/pembersihan?tahun={$tahunPost}&tipe={$tipePost}");
            return;
        }

        // Statistik awal
        $stats = $this->ssh_model->getPembersihanStats($tahun, $tipe);
        $allYears = function_exists('get_daftar_tahun_anggaran') ? get_daftar_tahun_anggaran() : [2028, 2027, 2026, 2025];
        if (!in_array(2028, $allYears)) {
            array_unshift($allYears, 2028);
        }

        $data = [
            'title'      => 'Pembersihan & Reset Data Uji Coba',
            'tahun'      => $tahun,
            'tipe'       => $tipe,
            'stats'      => $stats,
            'allYears'   => $allYears
        ];

        $this->load->view('templates/header', $data);
        $this->load->view('master/pembersihan', $data);
        $this->load->view('templates/footer');
    }

    /**
     * Endpoint AJAX untuk menghitung ulang jumlah data terdampak saat dropdown Tahun/Tipe berubah
     */
    public function ajax_pembersihan_stats()
    {
        $tahun = (int) ($this->input->get('tahun') ?: 2028);
        $tipe  = strtoupper($this->input->get('tipe') ?: 'ALL');
        if (!in_array($tipe, ['ALL', 'SSH', 'SBU'], TRUE)) {
            $tipe = 'ALL';
        }

        $stats = $this->ssh_model->getPembersihanStats($tahun, $tipe);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'stats'   => $stats
            ]));
    }
}


