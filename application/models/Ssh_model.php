<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Model Ssh_model
 * Mengelola data Standar Satuan Harga (SSH) dan Standar Biaya Umum (SBU)
 * dengan penegakan ketat Row Level Security (RLS) pada lapisan aplikasi.
 */
class Ssh_model extends CI_Model
{
    protected $table = 'standar_harga_usulan';
    protected $table_surat = 'standar_harga_surat';
    protected $table_log = 'standar_harga_log';
    protected $table_master = 'ref_standar_harga';
    protected $table_jadwal = 'standar_harga_jadwal';

    public function __construct()
    {
        parent::__construct();
    }

    // =========================================================================
    // 0. PENGELOLAAN SURAT USULAN (standar_harga_surat)
    // =========================================================================

    /**
     * Mengambil daftar Surat Usulan SKPD dengan aggregasi jumlah rincian item
     */
    public function getSuratBySkpd($skpd_id, $filter = [])
    {
        $this->db->select("
            s.*,
            skpd.nama_skpd,
            skpd.kode_skpd,
            usr.nama_lengkap as nama_pengusul,
            v.nama_lengkap as nama_verifikator,
            COUNT(u.id) as total_item,
            COALESCE(SUM(u.harga_usulan), 0) as total_nominal,
            COUNT(CASE WHEN u.status_proses = 'Draft' THEN 1 END) as count_draft,
            COUNT(CASE WHEN u.status_proses = 'Diajukan' THEN 1 END) as count_diajukan,
            COUNT(CASE WHEN u.status_proses = 'Direvisi' THEN 1 END) as count_direvisi,
            COUNT(CASE WHEN u.status_proses = 'Ditolak' THEN 1 END) as count_ditolak,
            COUNT(CASE WHEN u.status_proses = 'Diverifikasi' THEN 1 END) as count_diverifikasi,
            COUNT(CASE WHEN u.status_proses = 'Ditetapkan' THEN 1 END) as count_ditetapkan
        ", FALSE);
        $this->db->from($this->table_surat . ' s');
        $this->db->join($this->table . ' u', 'u.surat_id = s.id', 'left');
        $this->db->join('skpd', 'skpd.id = s.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = s.user_id', 'left');
        $this->db->join('users v', 'v.id = s.verifikator_id', 'left');

        if (!empty($skpd_id)) {
            $this->db->where('s.id_skpd', (int)$skpd_id);
        }

        if (!empty($filter['tipe'])) {
            $this->db->where('s.tipe', $filter['tipe']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('s.tahun_anggaran', (int)$filter['tahun']);
        }
        if (!empty($filter['status_proses'])) {
            $this->db->where('s.status_proses', $filter['status_proses']);
        }
        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('s.nomor_surat', $q)
                ->or_like('s.perihal', $q)
                ->or_like('s.keterangan', $q)
                ->group_end();
        }

        $this->db->group_by('s.id');
        $this->db->order_by('s.id', 'DESC');
        return $this->db->get()->result();
    }

    /**
     * Ambil 1 Surat Usulan berdasarkan ID
     */
    public function getSuratById($id)
    {
        $this->db->select("
            s.*,
            skpd.nama_skpd,
            skpd.kode_skpd,
            usr.nama_lengkap as nama_pengusul,
            v.nama_lengkap as nama_verifikator,
            COUNT(u.id) as total_item,
            COALESCE(SUM(u.harga_usulan), 0) as total_nominal,
            COUNT(CASE WHEN u.status_proses = 'Draft' THEN 1 END) as count_draft,
            COUNT(CASE WHEN u.status_proses = 'Diajukan' THEN 1 END) as count_diajukan,
            COUNT(CASE WHEN u.status_proses = 'Direvisi' THEN 1 END) as count_direvisi,
            COUNT(CASE WHEN u.status_proses = 'Ditolak' THEN 1 END) as count_ditolak,
            COUNT(CASE WHEN u.status_proses = 'Diverifikasi' THEN 1 END) as count_diverifikasi,
            COUNT(CASE WHEN u.status_proses = 'Ditetapkan' THEN 1 END) as count_ditetapkan
        ", FALSE);
        $this->db->from($this->table_surat . ' s');
        $this->db->join($this->table . ' u', 'u.surat_id = s.id', 'left');
        $this->db->join('skpd', 'skpd.id = s.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = s.user_id', 'left');
        $this->db->join('users v', 'v.id = s.verifikator_id', 'left');
        $this->db->where('s.id', (int)$id);
        $this->db->group_by('s.id');
        return $this->db->get()->row();
    }

    /**
     * Mengambil daftar Surat Usulan untuk antrean Verifikator BKAD
     */
    public function getSuratVerifikasi($filter = [])
    {
        $this->db->select("
            s.*,
            skpd.nama_skpd,
            skpd.kode_skpd,
            usr.nama_lengkap as nama_pengusul,
            v.nama_lengkap as nama_verifikator,
            COUNT(u.id) as total_item,
            COALESCE(SUM(u.harga_usulan), 0) as total_nominal,
            COUNT(CASE WHEN u.status_proses = 'Draft' THEN 1 END) as count_draft,
            COUNT(CASE WHEN u.status_proses = 'Diajukan' THEN 1 END) as count_diajukan,
            COUNT(CASE WHEN u.status_proses = 'Direvisi' THEN 1 END) as count_direvisi,
            COUNT(CASE WHEN u.status_proses = 'Ditolak' THEN 1 END) as count_ditolak,
            COUNT(CASE WHEN u.status_proses = 'Diverifikasi' THEN 1 END) as count_diverifikasi,
            COUNT(CASE WHEN u.status_proses = 'Ditetapkan' THEN 1 END) as count_ditetapkan
        ", FALSE);
        $this->db->from($this->table_surat . ' s');
        $this->db->join($this->table . ' u', 'u.surat_id = s.id', 'left');
        $this->db->join('skpd', 'skpd.id = s.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = s.user_id', 'left');
        $this->db->join('users v', 'v.id = s.verifikator_id', 'left');

        if (isset($filter['status_proses'])) {
            if ($filter['status_proses'] !== '' && $filter['status_proses'] !== 'all') {
                $this->db->where('s.status_proses', $filter['status_proses']);
            }
        } else {
            $this->db->where('s.status_proses', 'Diajukan');
        }

        if (!empty($filter['tipe'])) {
            $this->db->where('s.tipe', $filter['tipe']);
        }
        if (!empty($filter['id_skpd'])) {
            $this->db->where('s.id_skpd', (int)$filter['id_skpd']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('s.tahun_anggaran', (int)$filter['tahun']);
        }
        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('s.nomor_surat', $q)
                ->or_like('s.perihal', $q)
                ->or_like('skpd.nama_skpd', $q)
                ->group_end();
        }

        $this->db->group_by('s.id');
        $this->db->order_by('s.id', 'DESC');
        return $this->db->get()->result();
    }

    /**
     * Buat Surat Usulan Baru
     */
    public function insertSurat($data, $user)
    {
        $tipe = in_array($data['tipe'] ?? '', ['SSH', 'SBU'], TRUE) ? $data['tipe'] : 'SSH';
        $tahun = !empty($data['tahun_anggaran']) ? (int)$data['tahun_anggaran'] : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2027);

        // Security / Schedule Guard: Operator SKPD dilarang membuat surat saat jadwal ditutup
        if (!in_array($user->role, ['admin', 'pimpinan'], TRUE)) {
            if (!$this->isJadwalBuka($tipe, $tahun)) {
                return [
                    'success' => FALSE,
                    'message' => "Akses Ditolak: Jadwal pengusulan {$tipe} TA {$tahun} saat ini DITUTUP oleh Administrator BKAD."
                ];
            }
        }

        $skpdId = (int)($user->role === 'admin' && !empty($data['id_skpd']) ? $data['id_skpd'] : $user->skpd_id);

        $insertData = [
            'nomor_surat'    => trim($data['nomor_surat']),
            'tanggal_surat'  => $data['tanggal_surat'],
            'perihal'        => trim($data['perihal']),
            'tipe'           => $tipe,
            'file_surat'     => $data['file_surat'],
            'file_nama_asli' => $data['file_nama_asli'] ?? $data['file_surat'],
            'id_skpd'        => $skpdId,
            'user_id'        => (int)$user->id,
            'tahun_anggaran' => $tahun,
            'keterangan'     => !empty($data['keterangan']) ? trim($data['keterangan']) : NULL,
            'status_proses'  => 'Draft',
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s')
        ];

        $this->db->insert($this->table_surat, $insertData);
        $insertId = (int)$this->db->insert_id();

        return ['success' => TRUE, 'id' => $insertId, 'nomor_surat' => $insertData['nomor_surat']];
    }

    /**
     * Update Surat Usulan
     */
    public function updateSurat($id, $data, $user)
    {
        $surat = $this->db->get_where($this->table_surat, ['id' => (int)$id])->row();
        if (!$surat) {
            return ['success' => FALSE, 'message' => 'Surat usulan tidak ditemukan.'];
        }

        if ($user->role !== 'admin' && (int)$surat->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Akses ditolak: Surat ini milik SKPD lain.'];
        }

        if (!in_array($surat->status_proses, ['Draft', 'Direvisi'], TRUE)) {
            return ['success' => FALSE, 'message' => "Surat berstatus '{$surat->status_proses}' tidak dapat diubah."];
        }

        $updateData = [
            'nomor_surat'   => trim($data['nomor_surat']),
            'tanggal_surat' => $data['tanggal_surat'],
            'perihal'       => trim($data['perihal']),
            'keterangan'    => !empty($data['keterangan']) ? trim($data['keterangan']) : NULL,
            'updated_at'    => date('Y-m-d H:i:s')
        ];

        if (!empty($data['file_surat'])) {
            $updateData['file_surat']     = $data['file_surat'];
            $updateData['file_nama_asli'] = $data['file_nama_asli'] ?? $data['file_surat'];
        }

        $this->db->where('id', (int)$id)->update($this->table_surat, $updateData);
        return ['success' => TRUE, 'message' => 'Data Surat Usulan berhasil diperbarui.'];
    }

    /**
     * Hapus Surat Usulan beserta rincian item di dalamnya
     */
    public function deleteSurat($id, $user)
    {
        $surat = $this->db->get_where($this->table_surat, ['id' => (int)$id])->row();
        if (!$surat) {
            return ['success' => FALSE, 'message' => 'Surat usulan tidak ditemukan.'];
        }

        if ($user->role !== 'admin' && (int)$surat->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Akses ditolak: Surat ini milik SKPD lain.'];
        }

        if (!in_array($surat->status_proses, ['Draft', 'Direvisi'], TRUE)) {
            return ['success' => FALSE, 'message' => "Surat berstatus '{$surat->status_proses}' tidak dapat dihapus."];
        }

        // Hapus file surat
        if (!empty($surat->file_surat)) {
            @unlink(FCPATH . 'uploads/ssh_sbu/' . $surat->file_surat);
        }

        // Ambil dan hapus file lampiran dari rincian item
        $items = $this->db->get_where($this->table, ['surat_id' => (int)$id])->result();
        foreach ($items as $it) {
            if (!empty($it->file_lampiran))   @unlink(FCPATH . 'uploads/ssh_sbu/' . $it->file_lampiran);
            if (!empty($it->file_lampiran_2)) @unlink(FCPATH . 'uploads/ssh_sbu/' . $it->file_lampiran_2);
            if (!empty($it->file_lampiran_3)) @unlink(FCPATH . 'uploads/ssh_sbu/' . $it->file_lampiran_3);
        }

        $this->db->where('id', (int)$id)->delete($this->table_surat);
        return ['success' => TRUE, 'message' => 'Surat usulan beserta seluruh rincian item di dalamnya berhasil dihapus.'];
    }

    /**
     * Kirim Surat Usulan ke BKAD (Draft / Direvisi -> Diajukan)
     */
    public function kirimSurat($id, $user)
    {
        $surat = $this->db->get_where($this->table_surat, ['id' => (int)$id])->row();
        if (!$surat) {
            return ['success' => FALSE, 'message' => 'Surat usulan tidak ditemukan.'];
        }

        if ($user->role !== 'admin' && (int)$surat->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Akses ditolak: Surat ini milik SKPD lain.'];
        }

        if (!in_array($surat->status_proses, ['Draft', 'Direvisi'], TRUE)) {
            return ['success' => FALSE, 'message' => "Surat berstatus '{$surat->status_proses}' tidak dapat dikirim."];
        }

        // Cek minimal ada 1 rincian item
        $itemCount = $this->db->where('surat_id', (int)$id)->count_all_results($this->table);
        if ($itemCount < 1) {
            return [
                'success' => FALSE,
                'message' => 'Surat Usulan belum memiliki rincian item. Silakan tambahkan minimal 1 rincian item usulan sebelum mengirim berkas ke BKAD.'
            ];
        }

        $now = date('Y-m-d H:i:s');
        $statusSebelum = $surat->status_proses;

        // Update surat
        $this->db->where('id', (int)$id)->update($this->table_surat, [
            'status_proses' => 'Diajukan',
            'updated_at'    => $now
        ]);

        // Update semua item di dalam surat yang berstatus Draft / Direvisi
        $this->db->where('surat_id', (int)$id)
            ->where_in('status_proses', ['Draft', 'Direvisi'])
            ->update($this->table, [
                'status_proses' => 'Diajukan',
                'updated_at'    => $now
            ]);

        // Catat log untuk tiap item sekaligus hitung total nilai usulan
        $items = $this->db->get_where($this->table, ['surat_id' => (int)$id])->result();
        $totalNominal = 0;
        foreach ($items as $it) {
            $totalNominal += (float) ($it->harga_usulan ?? 0);
            $this->logActivity($it->id, $user, $statusSebelum, 'Diajukan', "Usulan diajukan ke BKAD melalui Surat Usulan #{$surat->nomor_surat}.");
        }
        $surat->total_nominal = $totalNominal;

        // Notifikasi ke verifikator dan admin (In-App)
        try {
            $this->load->model('notifikasi_model');
            $skpd = $this->db->get_where('skpd', ['id' => (int)$surat->id_skpd])->row();
            $namaSkpd = $skpd ? $skpd->nama_skpd : 'SKPD';
            $modulUrl = strtolower($surat->tipe);
            $this->notifikasi_model->sendToRoles(
                ['verifikator', 'admin'],
                "Surat Usulan {$surat->tipe} Baru",
                "Surat #{$surat->nomor_surat} dari {$namaSkpd} ({$itemCount} rincian item) telah diajukan dan menunggu verifikasi.",
                site_url("{$modulUrl}/verifikasi/surat/{$id}"),
                'info',
                $user->id
            );
        } catch (\Throwable $e) {}

        // Notifikasi Otomatis ke Telegram Bot Admin BKAD
        try {
            $this->load->library('telegram_service');
            $this->telegram_service->sendSuratNotification($surat, $itemCount, $user, $surat->tipe);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi Telegram surat usulan: ' . $e->getMessage());
        }

        return [
            'success' => TRUE, 
            'message' => "Surat Usulan <strong>{$surat->nomor_surat}</strong> beserta {$itemCount} rincian item berhasil dikirim ke BKAD untuk diverifikasi."
        ];
    }

    /**
     * Ambil seluruh rincian item berdasarkan surat_id
     */
    public function getItemsBySuratId($surat_id)
    {
        $this->db->select('u.*, s.nama_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator, p.nama_lengkap as nama_penetap');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');
        $this->db->join('users p', 'p.id = u.penetap_id', 'left');
        $this->db->where('u.surat_id', (int)$surat_id);
        $this->db->order_by('u.id', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Sinkronisasi status Surat Usulan berdasarkan status rincian item di dalamnya
     */
    public function syncStatusSurat($surat_id)
    {
        $surat_id = (int)$surat_id;
        if (!$surat_id) return;

        $items = $this->db->get_where($this->table, ['surat_id' => $surat_id])->result();
        if (empty($items)) return;

        $statuses = array_column($items, 'status_proses');
        $total = count($statuses);

        $countDitolak      = count(array_keys($statuses, 'Ditolak'));
        $countDitetapkan   = count(array_keys($statuses, 'Ditetapkan'));
        $countDiverifikasi = count(array_keys($statuses, 'Diverifikasi'));
        $countDirevisi     = count(array_keys($statuses, 'Direvisi'));
        $countDiajukan     = count(array_keys($statuses, 'Diajukan'));
        $countDraft        = count(array_keys($statuses, 'Draft'));

        $newStatus = 'Diajukan';

        if ($countDirevisi > 0) {
            // Jika ada salah satu item yang minta direvisi, surat menjadi Direvisi
            $newStatus = 'Direvisi';
        } elseif ($countDraft === $total) {
            $newStatus = 'Draft';
        } elseif ($countDitolak === $total) {
            // Semua ditolak
            $newStatus = 'Ditolak';
        } elseif ($countDitetapkan === $total) {
            // Semua ditetapkan
            $newStatus = 'Ditetapkan';
        } elseif (($countDiverifikasi + $countDitetapkan + $countDitolak) === $total && ($countDiverifikasi + $countDitetapkan) > 0) {
            // Semua sudah diputus dan minimal ada yang diverifikasi
            $newStatus = ($countDitetapkan === ($total - $countDitolak)) ? 'Ditetapkan' : 'Diverifikasi';
        } elseif ($countDiajukan > 0) {
            $newStatus = 'Diajukan';
        }

        $this->db->where('id', $surat_id)->update($this->table_surat, [
            'status_proses' => $newStatus,
            'updated_at'    => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Ringkasan hitungan statistik Surat Usulan
     */
    public function getSummaryCountsSurat($user, $tipe = NULL, $tahun = NULL)
    {
        $role = $user->role;
        $skpdId = (int) $user->skpd_id;
        $thAktif = $tahun ? (int)$tahun : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2027);

        $this->db->select("
            COUNT(CASE WHEN status_proses = 'Draft' THEN 1 END) as draft,
            COUNT(CASE WHEN status_proses = 'Diajukan' THEN 1 END) as diajukan,
            COUNT(CASE WHEN status_proses = 'Direvisi' THEN 1 END) as direvisi,
            COUNT(CASE WHEN status_proses = 'Ditolak' THEN 1 END) as ditolak,
            COUNT(CASE WHEN status_proses = 'Diverifikasi' THEN 1 END) as diverifikasi,
            COUNT(CASE WHEN status_proses = 'Ditetapkan' THEN 1 END) as ditetapkan,
            COUNT(*) as total
        ");

        if (in_array($role, ['operator_skpd', 'skpd'], TRUE)) {
            $this->db->where('id_skpd', $skpdId);
        }

        if (!empty($tipe)) {
            $this->db->where('tipe', $tipe);
        }
        $this->db->where('tahun_anggaran', $thAktif);

        return $this->db->get($this->table_surat)->row();
    }

    // =========================================================================
    // 1. QUERY BUILDER DENGAN PENEGAKAN RLS (SELECT)
    // =========================================================================

    /**
     * RLS Policy untuk Operator SKPD:
     * Hanya dapat melihat data yang id_skpd-nya cocok dengan SKPD mereka sendiri,
     * ATAU data yang sudah berstatus 'Ditetapkan' (katalog umum).
     */
    public function getUsulanBySkpd($skpd_id, $filter = [])
    {
        $this->db->select('u.*, s.nama_skpd, s.kode_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator, p.nama_lengkap as nama_penetap');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');
        $this->db->join('users p', 'p.id = u.penetap_id', 'left');

        // PENEGAKAN RLS: Wajib filter id_skpd
        $this->db->where('u.id_skpd', (int) $skpd_id);

        if (!empty($filter['tipe'])) {
            $this->db->where('u.tipe', $filter['tipe']);
        }
        if (!empty($filter['status_proses'])) {
            $this->db->where('u.status_proses', $filter['status_proses']);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('u.kategori', $filter['kategori']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('u.tahun_anggaran', (int) $filter['tahun']);
        }
        if (!empty($filter['q'])) {
            $q = $filter['q'];
            $this->db->group_start()
                ->like('u.kode_usulan', $q)
                ->or_like('u.uraian', $q)
                ->or_like('u.spesifikasi', $q)
                ->or_like('u.kategori', $q)
                ->group_end();
        }

        return $this->db->order_by('u.id', 'DESC')->get()->result();
    }

    /**
     * RLS Policy untuk Verifikator:
     * Dapat melihat data dari semua SKPD yang berstatus 'Diajukan'
     * (atau filter status lainnya untuk melihat riwayat verifikasi).
     */
    public function getUsulanVerifikasi($filter = [])
    {
        $this->db->select('u.*, s.nama_skpd, s.kode_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');

        // Default hanya usulan yang 'Diajukan' untuk antrean kerja verifikator, kecuali 'all' / semua status
        if (isset($filter['status_proses'])) {
            if ($filter['status_proses'] !== '' && $filter['status_proses'] !== 'all') {
                $this->db->where('u.status_proses', $filter['status_proses']);
            }
        } else {
            $this->db->where('u.status_proses', 'Diajukan');
        }

        if (!empty($filter['tipe'])) {
            $this->db->where('u.tipe', $filter['tipe']);
        }
        if (!empty($filter['id_skpd'])) {
            $this->db->where('u.id_skpd', (int) $filter['id_skpd']);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('u.kategori', $filter['kategori']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('u.tahun_anggaran', (int) $filter['tahun']);
        }
        if (!empty($filter['q'])) {
            $q = $filter['q'];
            $this->db->group_start()
                ->like('u.kode_usulan', $q)
                ->or_like('u.uraian', $q)
                ->or_like('u.spesifikasi', $q)
                ->or_like('s.nama_skpd', $q)
                ->group_end();
        }

        return $this->db->order_by('u.updated_at', 'ASC')->get()->result();
    }

    /**
     * RLS Policy untuk Penetap Harga:
     * Menampilkan data dari semua SKPD dengan status 'Diverifikasi'
     * untuk disahkan menjadi 'Ditetapkan'.
     */
    public function getUsulanPenetapan($filter = [])
    {
        $this->db->select('u.*, s.nama_skpd, s.kode_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');

        // Filter status usulan (default ke 'Diverifikasi' jika tidak dispesifikasikan)
        if (isset($filter['status_proses'])) {
            if ($filter['status_proses'] !== '' && $filter['status_proses'] !== 'all') {
                $this->db->where('u.status_proses', $filter['status_proses']);
            }
        } else {
            $this->db->where('u.status_proses', 'Diverifikasi');
        }

        if (!empty($filter['tipe'])) {
            $this->db->where('u.tipe', $filter['tipe']);
        }
        if (!empty($filter['id_skpd'])) {
            $this->db->where('u.id_skpd', (int) $filter['id_skpd']);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('u.kategori', $filter['kategori']);
        }
        if (!empty($filter['tahun']) && $filter['tahun'] !== 'all') {
            $this->db->where('u.tahun_anggaran', (int) $filter['tahun']);
        }
        if (!empty($filter['q'])) {
            $q = $filter['q'];
            $this->db->group_start()
                ->like('u.kode_usulan', $q)
                ->or_like('u.uraian', $q)
                ->or_like('u.spesifikasi', $q)
                ->or_like('s.nama_skpd', $q)
                ->group_end();
        }

        return $this->db->order_by('u.tgl_verifikasi', 'ASC')->get()->result();
    }

    /**
     * Master Data Katalog Resmi Standar Satuan Harga (SSH) & SBU
     * Mengambil dari tabel ref_standar_harga (memuat 11.519 data resmi 2027 dan usulan yang telah ditetapkan).
     */
    public function countMasterData($filter = [])
    {
        $this->db->from($this->table_master);
        if (!empty($filter['tipe'])) {
            $this->db->where('tipe', $filter['tipe']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('tahun_anggaran', (int)$filter['tahun']);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('kategori', $filter['kategori']);
        }
        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('uraian', $q)
                ->or_like('spesifikasi', $q)
                ->or_like('kode_standar', $q)
                ->or_like('kode_kelompok', $q)
                ->or_like('kode_rekening', $q)
                ->or_like('nama_rekening', $q)
                ->group_end();
        }
        return (int) $this->db->count_all_results();
    }

    public function getMasterDataPaginated($filter = [], $limit = 25, $offset = 0)
    {
        $this->db->from($this->table_master);
        if (!empty($filter['tipe'])) {
            $this->db->where('tipe', $filter['tipe']);
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('tahun_anggaran', (int)$filter['tahun']);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('kategori', $filter['kategori']);
        }
        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('uraian', $q)
                ->or_like('spesifikasi', $q)
                ->or_like('kode_standar', $q)
                ->or_like('kode_kelompok', $q)
                ->or_like('kode_rekening', $q)
                ->or_like('nama_rekening', $q)
                ->group_end();
        }
        return $this->db->order_by('id', 'ASC')
            ->limit((int)$limit, (int)$offset)
            ->get()->result();
    }

    public function getMasterData($filter = [])
    {
        return $this->getMasterDataPaginated($filter, 100, 0);
    }

    public function getMasterById($id)
    {
        return $this->db->get_where($this->table_master, ['id' => (int)$id])->row();
    }

    public function searchMasterAjax($tipe, $q, $tahun = 2027, $limit = 30)
    {
        $this->db->from($this->table_master);
        if ($tipe) {
            $this->db->where('tipe', $tipe);
        }
        if ($tahun) {
            $this->db->where('tahun_anggaran', (int)$tahun);
        }
        if (!empty($q)) {
            $this->db->group_start()
                ->like('uraian', $q)
                ->or_like('spesifikasi', $q)
                ->or_like('kode_standar', $q)
                ->or_like('kode_kelompok', $q)
                ->or_like('kode_rekening', $q)
                ->group_end();
        }
        return $this->db->order_by('uraian', 'ASC')
            ->limit((int)$limit)
            ->get()->result();
    }

    /**
     * Cari kemiripan item pada Katalog Master Standar Harga (ref_standar_harga)
     * berdasarkan Uraian Barang untuk mendeteksi usulan duplikat non-master.
     */
    public function findSimilarMasterByUraian($tipe, $uraian, $limit = 3)
    {
        $uraian = trim($uraian);
        if (mb_strlen($uraian) < 3) {
            return [];
        }

        // Prioritas 1: Exact Match (Case-insensitive)
        $exact = $this->db->from($this->table_master)
            ->where('tipe', $tipe)
            ->where('is_active', 1)
            ->where('LOWER(TRIM(uraian))', strtolower($uraian))
            ->order_by('tahun_anggaran', 'DESC')
            ->limit((int)$limit)
            ->get()->result();

        if (!empty($exact)) {
            return $exact;
        }

        // Prioritas 2: LIKE Substring Match
        $like = $this->db->from($this->table_master)
            ->where('tipe', $tipe)
            ->where('is_active', 1)
            ->like('uraian', $uraian)
            ->order_by('CHAR_LENGTH(uraian)', 'ASC')
            ->order_by('tahun_anggaran', 'DESC')
            ->limit((int)$limit)
            ->get()->result();

        if (!empty($like)) {
            return $like;
        }

        // Prioritas 3: Multi-word Match jika uraian terdiri dari beberapa kata
        $words = preg_split('/\s+/', $uraian);
        $cleanWords = array_values(array_filter($words, function($w) {
            return mb_strlen($w) >= 3 && !in_array(strtolower($w), ['dan', 'atau', 'non', 'dll', 'untuk', 'pada', 'dari']);
        }));

        if (count($cleanWords) >= 2) {
            $this->db->from($this->table_master)
                ->where('tipe', $tipe)
                ->where('is_active', 1)
                ->group_start();
            foreach ($cleanWords as $w) {
                $this->db->like('uraian', $w);
            }
            $this->db->group_end();
            return $this->db->order_by('tahun_anggaran', 'DESC')
                ->limit((int)$limit)
                ->get()->result();
        }

        return [];
    }

    public function getDistinctKategoriMaster($tipe, $tahun = NULL)
    {
        $this->db->distinct()->select('kategori');
        $this->db->from($this->table_master);
        if ($tipe) $this->db->where('tipe', $tipe);
        if ($tahun) $this->db->where('tahun_anggaran', (int)$tahun);
        $this->db->where('kategori IS NOT NULL', NULL, FALSE);
        $res = $this->db->order_by('kategori', 'ASC')->get()->result();
        return array_column($res, 'kategori');
    }

    public function getDistinctTahunMaster($tipe = NULL)
    {
        $this->db->distinct()->select('tahun_anggaran');
        $this->db->from($this->table_master);
        if ($tipe) $this->db->where('tipe', $tipe);
        $res = $this->db->order_by('tahun_anggaran', 'DESC')->get()->result();
        return array_column($res, 'tahun_anggaran');
    }

    /**
     * Ambil data usulan berdasarkan ID lengkap dengan data SKPD dan pengusul.
     */
    public function getUsulanById($id)
    {
        $this->db->select('u.*, s.nama_skpd, s.kode_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator, p.nama_lengkap as nama_penetap');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');
        $this->db->join('users p', 'p.id = u.penetap_id', 'left');
        $this->db->where('u.id', (int) $id);
        return $this->db->get()->row();
    }

    /**
     * Ambil detail usulan dengan validasi RLS individual.
     */
    public function findWithRls($id, $user)
    {
        $this->db->select('u.*, s.nama_skpd, s.kode_skpd, usr.nama_lengkap as nama_pengusul, v.nama_lengkap as nama_verifikator, p.nama_lengkap as nama_penetap');
        $this->db->from($this->table . ' u');
        $this->db->join('skpd s', 's.id = u.id_skpd', 'left');
        $this->db->join('users usr', 'usr.id = u.user_id', 'left');
        $this->db->join('users v', 'v.id = u.verifikator_id', 'left');
        $this->db->join('users p', 'p.id = u.penetap_id', 'left');
        $this->db->where('u.id', (int) $id);

        $row = $this->db->get()->row();
        if (!$row) return NULL;

        // Pengecekan RLS untuk Operator SKPD:
        // Jika bukan admin/verifikator/penetap, operator HANYA boleh mengakses data miliknya sendiri
        // KECUALI jika data tersebut sudah Ditetapkan (masuk domain publik master data).
        $isOperator = in_array($user->role, ['operator_skpd', 'skpd'], TRUE);
        if ($isOperator && $row->status_proses !== 'Ditetapkan') {
            if ((int)$row->id_skpd !== (int)$user->skpd_id) {
                return FALSE; // Ditolak oleh RLS
            }
        }

        return $row;
    }

    // =========================================================================
    // 2. OPERASI MUTASI DATA DENGAN PENEGAKAN RLS (INSERT, UPDATE, DELETE)
    // =========================================================================

    /**
     * RLS Policy: Insert Usulan baru oleh operator_skpd
     * - id_skpd wajib diikat dengan SKPD milik user yang sedang login.
     * - Status awal selalu 'Draft'.
     */
    public function insertUsulan($data, $user)
    {
        $tahun = !empty($data['tahun_anggaran']) ? (int)$data['tahun_anggaran'] : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : (int)date('Y'));
        $tipe = in_array($data['tipe'], ['SSH', 'SBU'], TRUE) ? $data['tipe'] : 'SSH';

        // Security / Schedule Guard: Operator SKPD dilarang membuat usulan saat jadwal ditutup
        if (!in_array($user->role, ['admin', 'pimpinan'], TRUE)) {
            if (!$this->isJadwalBuka($tipe, $tahun)) {
                return [
                    'success' => FALSE,
                    'message' => "Akses Ditolak: Jadwal pengusulan {$tipe} TA {$tahun} saat ini DITUTUP oleh Administrator BKAD. Usulan tidak dapat dibuat."
                ];
            }
        }

        // Auto generate kode usulan: misal SSH-2026-0001
        $kodeUsulan = $this->generateKodeUsulan($tipe, $tahun);

        $suratId = !empty($data['surat_id']) ? (int)$data['surat_id'] : NULL;
        if ($suratId) {
            $surat = $this->db->get_where($this->table_surat, ['id' => $suratId])->row();
            if ($surat) {
                $tipe  = $surat->tipe;
                $tahun = (int)$surat->tahun_anggaran;
            }
        }

        $insertData = [
            'master_standar_id' => !empty($data['master_standar_id']) ? (int)$data['master_standar_id'] : NULL,
            'surat_id'          => $suratId,
            'kode_usulan'       => $kodeUsulan,
            'tipe'              => $tipe,
            'kategori'          => trim($data['kategori']),
            'kode_kelompok'     => trim($data['kode_kelompok'] ?? ''),
            'uraian'            => trim($data['uraian']),
            'spesifikasi'       => trim($data['spesifikasi']),
            'satuan'            => trim($data['satuan']),
            'kode_rekening'     => trim($data['kode_rekening'] ?? ''),
            'nama_rekening'     => trim($data['nama_rekening'] ?? ''),
            'kode_rekening_2'   => !empty($data['kode_rekening_2']) ? trim($data['kode_rekening_2']) : NULL,
            'nama_rekening_2'   => !empty($data['nama_rekening_2']) ? trim($data['nama_rekening_2']) : NULL,
            'kode_rekening_3'   => !empty($data['kode_rekening_3']) ? trim($data['kode_rekening_3']) : NULL,
            'nama_rekening_3'   => !empty($data['nama_rekening_3']) ? trim($data['nama_rekening_3']) : NULL,
            'harga_usulan'      => (float) $data['harga_usulan'],
            'harga_2'           => isset($data['harga_2']) ? (float)$data['harga_2'] : 0,
            'harga_3'           => isset($data['harga_3']) ? (float)$data['harga_3'] : 0,
            'nilai_tkdn'        => isset($data['nilai_tkdn']) ? (float)$data['nilai_tkdn'] : 0,
            'keterangan_usulan' => !empty($data['keterangan_usulan']) ? trim($data['keterangan_usulan']) : NULL,
            'harga_acuan_master'=> !empty($data['harga_acuan_master']) ? (float)$data['harga_acuan_master'] : NULL,
            'harga_ditetapkan'  => NULL,
            'file_lampiran'     => $data['file_lampiran'] ?? NULL,
            'file_nama_asli'    => $data['file_nama_asli'] ?? NULL,
            'file_lampiran_2'   => $data['file_lampiran_2'] ?? NULL,
            'file_nama_asli_2'  => $data['file_nama_asli_2'] ?? NULL,
            'file_lampiran_3'   => $data['file_lampiran_3'] ?? NULL,
            'file_nama_asli_3'  => $data['file_nama_asli_3'] ?? NULL,
            'id_skpd'           => (int) $user->skpd_id, // RLS Bound
            'user_id'           => (int) $user->id,
            'status_proses'     => 'Draft', // RLS Initial Status Rule
            'tahun_anggaran'    => $tahun,
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s')
        ];

        $this->db->insert($this->table, $insertData);
        $insertId = (int) $this->db->insert_id();

        // Sinkronkan status surat jika terikat
        if ($suratId) {
            $this->syncStatusSurat($suratId);
        }

        // Audit Trail
        $this->logActivity($insertId, $user, NULL, 'Draft', 'Membuat draft usulan baru: ' . $kodeUsulan);

        return ['success' => TRUE, 'id' => $insertId, 'kode_usulan' => $kodeUsulan];
    }

    /**
     * RLS Policy: Update Usulan oleh operator_skpd
     * Aturan:
     * 1. id_skpd HARUS cocok dengan session user.
     * 2. status_proses HANYA bernilai 'Draft' atau 'Direvisi'.
     * Jika melanggar, operasi ditolak dengan pesan kesalahan keamanan.
     */
    public function updateUsulan($id, $data, $user)
    {
        $existing = $this->db->get_where($this->table, ['id' => (int) $id])->row();
        if (!$existing) {
            return ['success' => FALSE, 'message' => 'Data usulan tidak ditemukan.'];
        }

        // PENEGAKAN RLS 1: Cek kepemilikan SKPD
        if ($user->role !== 'admin' && (int)$existing->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Pelanggaran RLS: Anda tidak berhak mengubah usulan dari SKPD lain!'];
        }

        // PENEGAKAN RLS 2: Cek status usulan (Hanya Draft atau Direvisi)
        if (!in_array($existing->status_proses, ['Draft', 'Direvisi'], TRUE)) {
            return [
                'success' => FALSE, 
                'message' => "Pelanggaran RLS: Data berstatus '{$existing->status_proses}' sudah terkunci dan tidak dapat diubah lagi."
            ];
        }

        // Security / Schedule Guard: Operator SKPD dilarang update usulan saat jadwal ditutup
        if (!in_array($user->role, ['admin', 'pimpinan'], TRUE)) {
            $thUsulan = !empty($existing->tahun_anggaran) ? (int)$existing->tahun_anggaran : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2027);
            if (!$this->isJadwalBuka($existing->tipe, $thUsulan)) {
                return [
                    'success' => FALSE, 
                    'message' => "Akses Ditolak: Jadwal pengusulan {$existing->tipe} TA {$thUsulan} saat ini DITUTUP oleh Administrator BKAD. Usulan tidak dapat diubah."
                ];
            }
        }

        $updateData = [
            'master_standar_id' => !empty($data['master_standar_id']) ? (int)$data['master_standar_id'] : $existing->master_standar_id,
            'tipe'              => in_array($data['tipe'], ['SSH', 'SBU'], TRUE) ? $data['tipe'] : $existing->tipe,
            'kategori'          => trim($data['kategori']),
            'kode_kelompok'     => trim($data['kode_kelompok'] ?? $existing->kode_kelompok),
            'uraian'            => trim($data['uraian']),
            'spesifikasi'       => trim($data['spesifikasi']),
            'satuan'            => trim($data['satuan']),
            'kode_rekening'     => trim($data['kode_rekening'] ?? $existing->kode_rekening),
            'nama_rekening'     => trim($data['nama_rekening'] ?? $existing->nama_rekening),
            'kode_rekening_2'   => array_key_exists('kode_rekening_2', $data) ? $data['kode_rekening_2'] : $existing->kode_rekening_2,
            'nama_rekening_2'   => array_key_exists('nama_rekening_2', $data) ? $data['nama_rekening_2'] : $existing->nama_rekening_2,
            'kode_rekening_3'   => array_key_exists('kode_rekening_3', $data) ? $data['kode_rekening_3'] : $existing->kode_rekening_3,
            'nama_rekening_3'   => array_key_exists('nama_rekening_3', $data) ? $data['nama_rekening_3'] : $existing->nama_rekening_3,
            'harga_usulan'      => (float) $data['harga_usulan'],
            'harga_2'           => isset($data['harga_2']) ? (float)$data['harga_2'] : $existing->harga_2,
            'harga_3'           => isset($data['harga_3']) ? (float)$data['harga_3'] : $existing->harga_3,
            'nilai_tkdn'        => isset($data['nilai_tkdn']) ? (float)$data['nilai_tkdn'] : $existing->nilai_tkdn,
            'keterangan_usulan' => array_key_exists('keterangan_usulan', $data) ? $data['keterangan_usulan'] : $existing->keterangan_usulan,
            'harga_acuan_master'=> !empty($data['harga_acuan_master']) ? (float)$data['harga_acuan_master'] : $existing->harga_acuan_master,
            'updated_at'        => date('Y-m-d H:i:s')
        ];

        if (!empty($data['file_lampiran'])) {
            $updateData['file_lampiran']  = $data['file_lampiran'];
            $updateData['file_nama_asli'] = $data['file_nama_asli'] ?? $data['file_lampiran'];
        }
        if (!empty($data['file_lampiran_2'])) {
            $updateData['file_lampiran_2']  = $data['file_lampiran_2'];
            $updateData['file_nama_asli_2'] = $data['file_nama_asli_2'] ?? $data['file_lampiran_2'];
        }
        if (!empty($data['file_lampiran_3'])) {
            $updateData['file_lampiran_3']  = $data['file_lampiran_3'];
            $updateData['file_nama_asli_3'] = $data['file_nama_asli_3'] ?? $data['file_lampiran_3'];
        }

        $this->db->where('id', (int) $id)->update($this->table, $updateData);

        // Audit Trail
        $this->logActivity($id, $user, $existing->status_proses, $existing->status_proses, 'Memperbarui data usulan.');

        return ['success' => TRUE, 'message' => 'Data usulan berhasil diperbarui.'];
    }

    /**
     * RLS Policy: Kirim Usulan oleh operator_skpd (Draft / Direvisi -> Diajukan)
     */
    public function kirimUsulan($id, $user)
    {
        $existing = $this->db->get_where($this->table, ['id' => (int) $id])->row();
        if (!$existing) {
            return ['success' => FALSE, 'message' => 'Data usulan tidak ditemukan.'];
        }

        // RLS Guard: Milik SKPD sendiri
        if ($user->role !== 'admin' && (int)$existing->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Pelanggaran RLS: Anda tidak dapat mengirim usulan SKPD lain.'];
        }

        // RLS Guard: Status harus Draft atau Direvisi
        if (!in_array($existing->status_proses, ['Draft', 'Direvisi'], TRUE)) {
            return [
                'success' => FALSE, 
                'message' => "Usulan tidak dapat dikirim karena berstatus '{$existing->status_proses}'."
            ];
        }

        // Security / Schedule Guard: Operator SKPD dilarang kirim usulan saat jadwal ditutup
        if (!in_array($user->role, ['admin', 'pimpinan'], TRUE)) {
            $thUsulan = !empty($existing->tahun_anggaran) ? (int)$existing->tahun_anggaran : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : 2027);
            if (!$this->isJadwalBuka($existing->tipe, $thUsulan)) {
                return [
                    'success' => FALSE, 
                    'message' => "Akses Ditolak: Jadwal pengusulan {$existing->tipe} TA {$thUsulan} saat ini DITUTUP oleh Administrator BKAD. Usulan tidak dapat diajukan."
                ];
            }
        }

        $statusSebelum = $existing->status_proses;
        $this->db->where('id', (int) $id)->update($this->table, [
            'status_proses' => 'Diajukan',
            'updated_at'    => date('Y-m-d H:i:s')
        ]);

        $this->logActivity($id, $user, $statusSebelum, 'Diajukan', 'Usulan diajukan ke BKAD untuk verifikasi.');

        // Notifikasi ke verifikator dan admin (In-App)
        try {
            $this->load->model('notifikasi_model');
            $modulUrl = strtolower($existing->tipe);
            $this->notifikasi_model->sendToRoles(
                ['verifikator', 'admin'],
                "Usulan {$existing->tipe} Baru",
                "Usulan '{$existing->uraian}' dari {$existing->nama_skpd} telah diajukan untuk verifikasi.",
                site_url("{$modulUrl}/verifikasi"),
                'info',
                $user->id
            );
        } catch (\Throwable $e) {}

        // Notifikasi Otomatis ke Telegram Bot Admin BKAD
        try {
            $this->load->library('telegram_service');
            $this->telegram_service->sendItemNotification($existing, $user, $existing->tipe);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim notifikasi Telegram usulan: ' . $e->getMessage());
        }

        return ['success' => TRUE, 'message' => 'Usulan berhasil dikirim ke BKAD untuk diverifikasi.'];
    }

    /**
     * RLS Policy untuk Verifikator:
     * Mengubah kolom status_proses, catatan_verifikator, serta harga_ditetapkan
     * HANYA ketika status data adalah 'Diajukan'.
     *
     * Aksi:
     * - 'setujui' => status_proses diubah menjadi 'Diverifikasi'
     * - 'revisi'  => status_proses diubah menjadi 'Direvisi' (wajib catatan)
     */
    public function verifikasiUsulan($id, $action, $catatan, $hargaDitetapkan, $user)
    {
        // RLS Guard: Role verifikator atau admin
        if (!in_array($user->role, ['verifikator', 'admin'], TRUE)) {
            return ['success' => FALSE, 'message' => 'Pelanggaran RLS: Hanya verifikator yang berhak melakukan verifikasi usulan.'];
        }

        $existing = $this->db->get_where($this->table, ['id' => (int) $id])->row();
        if (!$existing) {
            return ['success' => FALSE, 'message' => 'Data usulan tidak ditemukan.'];
        }

        // PENEGAKAN RLS KUNCI: Hanya boleh update jika status adalah 'Diajukan'
        if ($existing->status_proses !== 'Diajukan') {
            return [
                'success' => FALSE, 
                'message' => "Pelanggaran RLS: Data hanya dapat diverifikasi jika berstatus 'Diajukan'. Status saat ini: '{$existing->status_proses}'."
            ];
        }

        $statusSebelum = $existing->status_proses;
        $now = date('Y-m-d H:i:s');

        if ($action === 'setujui') {
            // Penetapan harga oleh verifikator (bisa disesuaikan atau sama dengan usulan jika tidak diisi)
            $hargaFinal = ($hargaDitetapkan !== NULL && $hargaDitetapkan > 0) ? (float)$hargaDitetapkan : (float)$existing->harga_usulan;

            $updateData = [
                'status_proses'       => 'Diverifikasi',
                'harga_ditetapkan'    => $hargaFinal,
                'catatan_verifikator' => !empty($catatan) ? trim($catatan) : 'Usulan diverifikasi dan disetujui untuk penetapan.',
                'verifikator_id'      => (int) $user->id,
                'tgl_verifikasi'      => $now,
                'updated_at'          => $now
            ];

            $this->db->where('id', (int) $id)->update($this->table, $updateData);
            $this->logActivity($id, $user, $statusSebelum, 'Diverifikasi', 'Disetujui oleh verifikator. Catatan: ' . $updateData['catatan_verifikator']);

            if (!empty($existing->surat_id)) {
                $this->syncStatusSurat($existing->surat_id);
            }

            // Notifikasi ke pembuat usulan
            try {
                $this->load->model('notifikasi_model');
                $modulUrl = strtolower($existing->tipe);
                $detailLink = !empty($existing->surat_id) 
                    ? site_url("{$modulUrl}/surat/detail/{$existing->surat_id}") 
                    : site_url("{$modulUrl}/usulan");
                $this->notifikasi_model->create(
                    $existing->user_id,
                    "Usulan {$existing->tipe} Disetujui",
                    "Item '{$existing->uraian}' telah diverifikasi dan disetujui BKAD.",
                    $detailLink,
                    'success'
                );
            } catch (\Throwable $e) {}

            return ['success' => TRUE, 'message' => 'Usulan berhasil disetujui dan berstatus Diverifikasi.'];

        } elseif ($action === 'revisi') {
            if (empty(trim($catatan))) {
                return ['success' => FALSE, 'message' => 'Catatan verifikator wajib diisi untuk usulan yang direvisi.'];
            }

            $updateData = [
                'status_proses'       => 'Direvisi',
                'catatan_verifikator' => trim($catatan),
                'verifikator_id'      => (int) $user->id,
                'tgl_verifikasi'      => $now,
                'updated_at'          => $now
            ];

            $this->db->where('id', (int) $id)->update($this->table, $updateData);
            $this->logActivity($id, $user, $statusSebelum, 'Direvisi', 'Dikembalikan ke SKPD untuk direvisi. Catatan: ' . $catatan);

            if (!empty($existing->surat_id)) {
                $this->syncStatusSurat($existing->surat_id);
            }

            // Notifikasi ke pembuat usulan
            try {
                $this->load->model('notifikasi_model');
                $modulUrl = strtolower($existing->tipe);
                $detailLink = !empty($existing->surat_id) 
                    ? site_url("{$modulUrl}/surat/detail/{$existing->surat_id}") 
                    : site_url("{$modulUrl}/usulan");
                $this->notifikasi_model->create(
                    $existing->user_id,
                    "Usulan {$existing->tipe} Perlu Revisi",
                    "Item '{$existing->uraian}' dikembalikan oleh BKAD untuk direvisi: {$catatan}",
                    $detailLink,
                    'warning'
                );
            } catch (\Throwable $e) {}

            return ['success' => TRUE, 'message' => 'Usulan dikembalikan ke SKPD untuk dilakukan perbaikan/revisi.'];

        } elseif ($action === 'tolak') {
            if (empty(trim($catatan))) {
                return ['success' => FALSE, 'message' => 'Alasan/catatan penolakan wajib diisi untuk usulan yang ditolak.'];
            }

            $updateData = [
                'status_proses'       => 'Ditolak',
                'catatan_verifikator' => trim($catatan),
                'verifikator_id'      => (int) $user->id,
                'tgl_verifikasi'      => $now,
                'updated_at'          => $now
            ];

            $this->db->where('id', (int) $id)->update($this->table, $updateData);
            $this->logActivity($id, $user, $statusSebelum, 'Ditolak', 'Ditolak oleh verifikator. Alasan penolakan: ' . $catatan);

            if (!empty($existing->surat_id)) {
                $this->syncStatusSurat($existing->surat_id);
            }

            // Notifikasi ke pembuat usulan
            try {
                $this->load->model('notifikasi_model');
                $modulUrl = strtolower($existing->tipe);
                $detailLink = !empty($existing->surat_id) 
                    ? site_url("{$modulUrl}/surat/detail/{$existing->surat_id}") 
                    : site_url("{$modulUrl}/usulan");
                $this->notifikasi_model->create(
                    $existing->user_id,
                    "Usulan {$existing->tipe} Ditolak",
                    "Item '{$existing->uraian}' ditolak oleh BKAD: {$catatan}",
                    $detailLink,
                    'danger'
                );
            } catch (\Throwable $e) {}

            return ['success' => TRUE, 'message' => 'Usulan berhasil ditolak.'];
        }

        return ['success' => FALSE, 'message' => 'Aksi verifikasi tidak valid.'];
    }

    /**
     * RLS Policy untuk Penetap:
     * Mengubah kolom status_proses menjadi 'Ditetapkan'
     * HANYA ketika status data adalah 'Diverifikasi'.
     * Setelah ditetapkan, data baris tersebut terkunci.
     */
    public function tetapkanUsulan($id, $user)
    {
        // RLS Guard: Role penetap, pimpinan, atau admin
        if (!in_array($user->role, ['penetap', 'pimpinan', 'admin'], TRUE)) {
            return ['success' => FALSE, 'message' => 'Pelanggaran RLS: Hanya pejabat penetap yang berhak menetapkan standar harga.'];
        }

        $existing = $this->db->get_where($this->table, ['id' => (int) $id])->row();
        if (!$existing) {
            return ['success' => FALSE, 'message' => 'Data usulan tidak ditemukan.'];
        }

        // PENEGAKAN RLS KUNCI: Hanya boleh update jika status adalah 'Diverifikasi'
        if ($existing->status_proses !== 'Diverifikasi') {
            return [
                'success' => FALSE, 
                'message' => "Pelanggaran RLS: Usulan hanya dapat ditetapkan jika sudah berstatus 'Diverifikasi'. Status saat ini: '{$existing->status_proses}'."
            ];
        }

        $statusSebelum = $existing->status_proses;
        $now = date('Y-m-d H:i:s');

        // Pastikan harga_ditetapkan memiliki nilai pasti
        $hargaFinal = ($existing->harga_ditetapkan && $existing->harga_ditetapkan > 0) 
            ? $existing->harga_ditetapkan 
            : $existing->harga_usulan;

        $updateData = [
            'status_proses'    => 'Ditetapkan',
            'harga_ditetapkan' => $hargaFinal,
            'penetap_id'       => (int) $user->id,
            'tgl_penetapan'    => $now,
            'updated_at'       => $now
        ];

        $this->db->where('id', (int) $id)->update($this->table, $updateData);

        // Sinkronkan ke master data resmi (ref_standar_harga)
        $this->syncToMasterData($existing, $hargaFinal);

        // Audit Trail
        $this->logActivity($id, $user, $statusSebelum, 'Ditetapkan', 'Standar harga resmi ditetapkan dan disinkronkan ke Master Data.');

        if (!empty($existing->surat_id)) {
            $this->syncStatusSurat($existing->surat_id);
        }

        // Notifikasi ke pembuat usulan
        try {
            $this->load->model('notifikasi_model');
            $modulUrl = strtolower($existing->tipe);
            $this->notifikasi_model->create(
                $existing->user_id,
                "Standar Harga {$existing->tipe} Ditetapkan",
                "Item '{$existing->uraian}' telah resmi ditetapkan sebagai Standar Harga TA {$existing->tahun_anggaran}.",
                site_url("{$modulUrl}/usulan"),
                'success'
            );
        } catch (\Throwable $e) {}

        return ['success' => TRUE, 'message' => "Item '{$existing->uraian}' berhasil ditetapkan dan dikunci sebagai Master Data resmi."];
    }

    /**
     * Hapus usulan (Hanya untuk Draft dan milik SKPD sendiri)
     */
    public function deleteUsulan($id, $user)
    {
        $existing = $this->db->get_where($this->table, ['id' => (int) $id])->row();
        if (!$existing) {
            return ['success' => FALSE, 'message' => 'Data tidak ditemukan.'];
        }

        if ($user->role !== 'admin' && (int)$existing->id_skpd !== (int)$user->skpd_id) {
            return ['success' => FALSE, 'message' => 'Pelanggaran RLS: Anda tidak dapat menghapus data SKPD lain.'];
        }

        if ($existing->status_proses !== 'Draft') {
            return ['success' => FALSE, 'message' => 'Hanya data dengan status Draft yang dapat dihapus.'];
        }

        // Hapus file fisik jika ada (Survey 1, 2, 3)
        foreach (['file_lampiran', 'file_lampiran_2', 'file_lampiran_3'] as $fCol) {
            if (!empty($existing->$fCol)) {
                $filePath = FCPATH . 'uploads/ssh_sbu/' . $existing->$fCol;
                if (file_exists($filePath)) @unlink($filePath);
            }
        }

        $suratId = !empty($existing->surat_id) ? (int)$existing->surat_id : NULL;

        $this->db->where('id', (int) $id)->delete($this->table);

        if ($suratId) {
            $this->syncStatusSurat($suratId);
        }

        return ['success' => TRUE, 'message' => 'Data usulan berhasil dihapus.'];
    }

    // =========================================================================
    // 3. LOG AKTIVITAS & AUDIT TRAIL
    // =========================================================================

    public function logActivity($usulanId, $user, $statusSebelum, $statusSesudah, $catatan = '')
    {
        $logData = [
            'usulan_id'      => (int) $usulanId,
            'user_id'        => (int) $user->id,
            'role'           => $user->role,
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => $statusSesudah,
            'catatan'        => $catatan,
            'created_at'     => date('Y-m-d H:i:s')
        ];
        return $this->db->insert($this->table_log, $logData);
    }

    public function getLogs($usulanId)
    {
        $this->db->select('l.*, u.nama_lengkap, u.username');
        $this->db->from($this->table_log . ' l');
        $this->db->join('users u', 'u.id = l.user_id', 'left');
        $this->db->where('l.usulan_id', (int) $usulanId);
        $this->db->order_by('l.id', 'ASC');
        return $this->db->get()->result();
    }

    // =========================================================================
    // 4. HELPER STATISTIK & KATEGORI
    // =========================================================================

    public function getKategoriList($tipe = NULL)
    {
        $tipe = strtoupper($tipe ?: 'SSH');
        $masterKat = $this->getDistinctKategoriMaster($tipe);
        $extraKat  = ($tipe === 'SSH') ? $this->getKategoriSsh() : $this->getKategoriSbu();
        $merged    = array_unique(array_merge($masterKat, $extraKat));

        if (($key = array_search('Lainnya', $merged)) !== false) {
            unset($merged[$key]);
            $merged[] = 'Lainnya';
        }

        return array_values($merged);
    }

    public function getKategoriSsh()
    {
        return [
            'Bahan & Persediaan Habis Pakai',
            'Peralatan dan Mesin',
            'Gedung dan Bangunan',
            'Jalan, Irigasi dan Jaringan',
            'Aset Tetap Lainnya',
            'Tanah',
            'Sewa, Jasa & Biaya Operasional',
            'Alat Tulis Kantor (ATK) & Kertas',
            'Peralatan Komputer & Elektronik',
            'Bahan Bangunan & Material Konstruksi',
            'Kendaraan & Alat Angkutan',
            'Alat Kedokteran & Kesehatan',
            'Obat-obatan & Perbekalan Medis',
            'Alat Laboratorium & Penelitian',
            'Buku & Bahan Pustaka',
            'Peralatan Listrik & Mekanikal',
            'Perlengkapan Rumah Tangga & Kantor',
            'Bibit, Pupuk & Perlengkapan Pertanian',
            'Lainnya'
        ];
    }

    public function getKategoriSbu()
    {
        return [
            'Honorarium & Jasa Tenaga Ahli',
            'Sewa, Jasa & Biaya Operasional',
            'Bahan & Persediaan Habis Pakai',
            'Peralatan dan Mesin',
            'Gedung dan Bangunan',
            'Honorarium Narasumber / Pakar / Praktisi',
            'Honorarium Panitia Pelaksana / Tim Kerja',
            'Honorarium Rohaniwan / Pembaca Doa',
            'Jasa Tenaga Ahli / Konsultansi',
            'Jasa Tenaga Non-ASN / Kebersihan / Keamanan',
            'Biaya Perjalanan Dinas (Uang Harian / Uang Saku)',
            'Biaya Transportasi & Akomodasi',
            'Sewa Gedung / Ruang Pertemuan',
            'Sewa Kendaraan Operasional',
            'Konsumsi Rapat & Jamuan Acara',
            'Publikasi, Dokumentasi & Sosialisasi',
            'Lainnya'
        ];
    }

    public function getSatuanList($tipe = NULL)
    {
        if ($tipe === 'SSH') return $this->getSatuanSsh();
        if ($tipe === 'SBU') return $this->getSatuanSbu();
        return array_merge($this->getSatuanSsh(), $this->getSatuanSbu());
    }

    public function getSatuanSsh()
    {
        $primary = [
            'Unit', 'Buah', 'Rim', 'Dus', 'Kotak', 'Paket', 'Set',
            'Lembar', 'Rol', 'Meter', 'M2', 'M3', 'Kg', 'Ton', 'Liter', 'Sak', 'Batang', 'Kaleng', 'Botol'
        ];

        if ($this->db->table_exists('ref_satuan')) {
            $fromDb = $this->db->select('nama_satuan')
                ->where('is_active', 1)
                ->order_by('nama_satuan', 'ASC')
                ->get('ref_satuan')
                ->result_array();
            if (!empty($fromDb)) {
                $dbSatuan = array_column($fromDb, 'nama_satuan');
                return array_values(array_unique(array_merge($primary, $dbSatuan)));
            }
        }

        return $primary;
    }

    public function getSatuanSbu()
    {
        $primary = [
            'Orang/Bulan (OB)', 'Orang/Hari (OH)', 'Orang/Jam (OJ)', 'Orang/Tahun (OT)',
            'Orang/Kegiatan (OK)', 'Orang/Paket (OP)', 'Jam', 'Hari', 'Bulan', 'Tahun', 'Kegiatan', 'Kali', 'Titik', 'Hari/Orang'
        ];

        if ($this->db->table_exists('ref_satuan')) {
            $fromDb = $this->db->select('nama_satuan')
                ->where('is_active', 1)
                ->order_by('nama_satuan', 'ASC')
                ->get('ref_satuan')
                ->result_array();
            if (!empty($fromDb)) {
                $dbSatuan = array_column($fromDb, 'nama_satuan');
                return array_values(array_unique(array_merge($primary, $dbSatuan)));
            }
        }

        return $primary;
    }

    public function generateKodeUsulan($tipe = 'SSH', $tahun = 2026)
    {
        $prefix = "{$tipe}-{$tahun}-";
        $this->db->like('kode_usulan', $prefix, 'after');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get($this->table)->row();

        $nextNum = 1;
        if ($last) {
            $parts = explode('-', $last->kode_usulan);
            $lastNum = (int) end($parts);
            $nextNum = $lastNum + 1;
        }

        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function getSummaryCounts($user, $tipe = NULL, $tahun = NULL)
    {
        $role = $user->role;
        $skpdId = (int) $user->skpd_id;
        $thAktif = ($tahun !== NULL && $tahun !== '') ? $tahun : (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : NULL);

        $this->db->select("
            COUNT(CASE WHEN status_proses = 'Draft' THEN 1 END) as draft,
            COUNT(CASE WHEN status_proses = 'Diajukan' THEN 1 END) as diajukan,
            COUNT(CASE WHEN status_proses = 'Direvisi' THEN 1 END) as direvisi,
            COUNT(CASE WHEN status_proses = 'Ditolak' THEN 1 END) as ditolak,
            COUNT(CASE WHEN status_proses = 'Diverifikasi' THEN 1 END) as diverifikasi,
            COUNT(CASE WHEN status_proses = 'Ditetapkan' THEN 1 END) as ditetapkan,
            COUNT(*) as total
        ");

        if (in_array($role, ['operator_skpd', 'skpd'], TRUE)) {
            $this->db->where('id_skpd', $skpdId);
        }

        if (!empty($tipe)) {
            $this->db->where('tipe', $tipe);
        }

        if (!empty($thAktif) && $thAktif !== 'all') {
            $this->db->where('tahun_anggaran', (int)$thAktif);
        }

        return $this->db->get($this->table)->row();
    }

    /**
     * Sinkronisasi data usulan yang telah DITETAPKAN ke tabel ref_standar_harga.
     */
    public function syncToMasterData($usulan, $hargaFinal)
    {
        $now = date('Y-m-d H:i:s');
        if (!empty($usulan->master_standar_id)) {
            // Update item yang ada di katalog master
            $updateMaster = [
                'harga_satuan' => (float)$hargaFinal,
                'updated_at'   => $now
            ];
            if (!empty($usulan->nilai_tkdn)) $updateMaster['nilai_tkdn'] = (float)$usulan->nilai_tkdn;
            if (!empty($usulan->harga_2)) $updateMaster['harga_2'] = (float)$usulan->harga_2;
            if (!empty($usulan->harga_3)) $updateMaster['harga_3'] = (float)$usulan->harga_3;
            if (!empty($usulan->kode_rekening_2)) $updateMaster['kode_rekening_2'] = $usulan->kode_rekening_2;
            if (!empty($usulan->nama_rekening_2)) $updateMaster['nama_rekening_2'] = $usulan->nama_rekening_2;
            if (!empty($usulan->kode_rekening_3)) $updateMaster['kode_rekening_3'] = $usulan->kode_rekening_3;
            if (!empty($usulan->nama_rekening_3)) $updateMaster['nama_rekening_3'] = $usulan->nama_rekening_3;
            if (!empty($usulan->keterangan_usulan)) $updateMaster['keterangan'] = $usulan->keterangan_usulan;

            $this->db->where('id', (int)$usulan->master_standar_id)->update($this->table_master, $updateMaster);
        } else {
            // Item baru ditambahkan ke katalog master untuk tahun anggaran berkenaan
            $kodeStandar = $this->generateKodeStandarMaster($usulan->tipe, $usulan->tahun_anggaran);
            $this->db->insert($this->table_master, [
                'tipe'           => in_array($usulan->tipe, ['SSH', 'SBU']) ? $usulan->tipe : 'SSH',
                'tahun_anggaran' => (int)$usulan->tahun_anggaran,
                'kode_kelompok'  => !empty($usulan->kode_kelompok) ? $usulan->kode_kelompok : ($usulan->tipe === 'SSH' ? '1.1.12.01.01.0001' : '8.1.02.01.01.0001'),
                'kode_standar'   => $kodeStandar,
                'uraian'         => $usulan->uraian,
                'spesifikasi'    => $usulan->spesifikasi,
                'satuan'         => $usulan->satuan,
                'harga_satuan'   => (float)$hargaFinal,
                'harga_2'        => (float)(!empty($usulan->harga_2) ? $usulan->harga_2 : $hargaFinal),
                'harga_3'        => (float)(!empty($usulan->harga_3) ? $usulan->harga_3 : $hargaFinal),
                'nilai_tkdn'     => (float)($usulan->nilai_tkdn ?? 0),
                'kode_rekening'  => !empty($usulan->kode_rekening) ? $usulan->kode_rekening : NULL,
                'nama_rekening'  => !empty($usulan->nama_rekening) ? $usulan->nama_rekening : NULL,
                'kode_rekening_2'=> !empty($usulan->kode_rekening_2) ? $usulan->kode_rekening_2 : NULL,
                'nama_rekening_2'=> !empty($usulan->nama_rekening_2) ? $usulan->nama_rekening_2 : NULL,
                'kode_rekening_3'=> !empty($usulan->kode_rekening_3) ? $usulan->kode_rekening_3 : NULL,
                'nama_rekening_3'=> !empty($usulan->nama_rekening_3) ? $usulan->nama_rekening_3 : NULL,
                'keterangan'     => !empty($usulan->keterangan_usulan) ? $usulan->keterangan_usulan : NULL,
                'kategori'       => !empty($usulan->kategori) ? $usulan->kategori : 'Umum',
                'is_active'      => 1,
                'created_at'     => $now,
                'updated_at'     => $now
            ]);
            $newMasterId = $this->db->insert_id();
            // Tautkan kembali ke usulan
            $this->db->where('id', (int)$usulan->id)->update($this->table, [
                'master_standar_id' => $newMasterId
            ]);
        }
    }

    public function generateKodeStandarMaster($tipe = 'SSH', $tahun = 2027)
    {
        $prefix = "{$tipe}-{$tahun}-";
        $this->db->like('kode_standar', $prefix, 'after');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get($this->table_master)->row();

        $nextNum = 1;
        if ($last) {
            $parts = explode('-', $last->kode_standar);
            $lastNum = (int) end($parts);
            $nextNum = $lastNum + 1;
        }

        return $prefix . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
    }

    // =========================================================================
    // JADWAL PENGUSULAN STANDAR HARGA (SSH & SBU)
    // =========================================================================

    public function getJadwalList($filter = [])
    {
        $this->db->from($this->table_jadwal);
        if (!empty($filter['tipe']) && $filter['tipe'] !== 'SEMUA') {
            $this->db->group_start()
                ->where('tipe', $filter['tipe'])
                ->or_where('tipe', 'SEMUA')
                ->group_end();
        }
        if (!empty($filter['tahun'])) {
            $this->db->where('tahun_anggaran', (int)$filter['tahun']);
        }
        if (!empty($filter['status'])) {
            $this->db->where('status', $filter['status']);
        }
        return $this->db->order_by('tahun_anggaran', 'DESC')
            ->order_by('tanggal_mulai', 'DESC')
            ->get()->result();
    }

    public function getJadwalById($id)
    {
        return $this->db->get_where($this->table_jadwal, ['id' => (int)$id])->row();
    }

    /**
     * Cek apakah ada jadwal pengusulan yang sedang dibuka/aktif.
     */
    public function getJadwalAktif($tipe = NULL, $tahun = NULL)
    {
        if ($tahun === NULL && function_exists('get_tahun_anggaran')) {
            $tahun = get_tahun_anggaran();
        }

        $today = date('Y-m-d');
        $this->db->from($this->table_jadwal);
        $this->db->where('status', 'buka');
        $this->db->where('tanggal_mulai <=', $today);
        $this->db->where('tanggal_selesai >=', $today);

        if ($tipe) {
            $this->db->group_start()
                ->where('tipe', $tipe)
                ->or_where('tipe', 'SEMUA')
                ->group_end();
        }
        if ($tahun) {
            $this->db->where('tahun_anggaran', (int)$tahun);
        }

        return $this->db->order_by('tahun_anggaran', 'DESC')->get()->row();
    }

    public function isJadwalBuka($tipe = 'SSH', $tahun = NULL)
    {
        if ($tahun === NULL && function_exists('get_tahun_anggaran')) {
            $tahun = get_tahun_anggaran();
        }
        $jadwal = $this->getJadwalAktif($tipe, $tahun);
        return !empty($jadwal);
    }

    public function saveJadwal($data, $id = NULL, $userId = NULL)
    {
        $payload = [
            'tipe'            => in_array($data['tipe'] ?? '', ['SSH', 'SBU', 'SEMUA']) ? $data['tipe'] : 'SEMUA',
            'tahun_anggaran'  => (int) ($data['tahun_anggaran'] ?? date('Y') + 1),
            'nama_jadwal'     => trim($data['nama_jadwal'] ?? ''),
            'tanggal_mulai'   => $data['tanggal_mulai'] ?? date('Y-m-d'),
            'tanggal_selesai' => $data['tanggal_selesai'] ?? date('Y-12-31'),
            'status'          => in_array($data['status'] ?? '', ['buka', 'tutup']) ? $data['status'] : 'buka',
            'keterangan'      => trim($data['keterangan'] ?? '')
        ];

        if ($id) {
            $this->db->where('id', (int)$id)->update($this->table_jadwal, $payload);
            return ['success' => TRUE, 'message' => 'Jadwal pengusulan berhasil diperbarui.'];
        } else {
            $payload['created_by'] = $userId ? (int)$userId : NULL;
            $this->db->insert($this->table_jadwal, $payload);
            return ['success' => TRUE, 'message' => 'Jadwal pengusulan baru berhasil dibuat.'];
        }
    }

    public function toggleJadwalStatus($id)
    {
        $row = $this->getJadwalById($id);
        if (!$row) return FALSE;
        $newStatus = ($row->status === 'buka') ? 'tutup' : 'buka';
        $this->db->where('id', (int)$id)->update($this->table_jadwal, ['status' => $newStatus]);
        return $newStatus;
    }

    public function deleteJadwal($id)
    {
        return $this->db->delete($this->table_jadwal, ['id' => (int)$id]);
    }

    /**
     * Mengambil daftar usulan final (Ditetapkan / Diverifikasi) untuk Ekspor Format Upload SIPD
     */
    public function getFinalUsulanForSipdExport($tipe = 'SSH', $tahun = NULL, $filter = [])
    {
        $this->db->select('u.*, skpd.nama_skpd, skpd.kode_skpd');
        if ($this->db->table_exists('ref_kode_barang_sipd')) {
            $this->db->select('kb.uraian as nama_kelompok_sipd');
            $this->db->join('ref_kode_barang_sipd kb', 'kb.kode_barang = u.kode_kelompok', 'left');
        }
        $this->db->from($this->table . ' u');
        $this->db->join('skpd', 'skpd.id = u.id_skpd', 'left');

        if (!empty($tipe)) {
            $this->db->where('u.tipe', $tipe);
        }
        if (!empty($tahun)) {
            $this->db->where('u.tahun_anggaran', (int)$tahun);
        }

        if (!empty($filter['status'])) {
            $st = $filter['status'];
            if (is_array($st)) {
                $this->db->where_in('u.status_proses', $st);
            } elseif (in_array(strtolower(trim($st)), ['all', 'semua', 'final'], TRUE)) {
                $this->db->where_in('u.status_proses', ['Ditetapkan', 'Diverifikasi']);
            } elseif (strpos($st, ',') !== false) {
                $this->db->where_in('u.status_proses', array_map('trim', explode(',', $st)));
            } else {
                $this->db->where('u.status_proses', trim($st));
            }
        } else {
            // Default di penetapan: ambil semua usulan yang sudah final (Ditetapkan maupun Diverifikasi)
            $this->db->where_in('u.status_proses', ['Ditetapkan', 'Diverifikasi']);
        }

        if (!empty($filter['id_skpd'])) {
            $this->db->where('u.id_skpd', (int)$filter['id_skpd']);
        }

        if (!empty($filter['kategori'])) {
            $this->db->where('u.kategori', $filter['kategori']);
        }

        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('u.kode_usulan', $q)
                ->or_like('u.uraian', $q)
                ->or_like('u.spesifikasi', $q)
                ->group_end();
        }

        $this->db->order_by('u.kode_kelompok', 'ASC');
        $this->db->order_by('u.uraian', 'ASC');
        return $this->db->get()->result();
    }

    /**
     * Mengambil Master Data resmi (ref_standar_harga) untuk Ekspor Format Upload SIPD
     */
    public function getMasterDataForSipdExport($tipe = 'SSH', $tahun = 2027, $filter = [])
    {
        $this->db->from($this->table_master);
        if (!empty($tipe)) {
            $this->db->where('tipe', $tipe);
        }
        if (!empty($tahun)) {
            $this->db->where('tahun_anggaran', (int)$tahun);
        }
        if (!empty($filter['kategori'])) {
            $this->db->where('kategori', $filter['kategori']);
        }
        $this->db->where('is_active', 1);
        $this->db->order_by('kode_kelompok', 'ASC');
        $this->db->order_by('uraian', 'ASC');
        return $this->db->get()->result();
    }

    // =========================================================================
    // 6. FITUR KEAMANAN & PEMBERSIHAN DATA (DATA PURGE & DYNAMIC PASSWORD)
    // =========================================================================

    /**
     * Memverifikasi Password Keamanan Dinamis Berbasis Waktu Server [Jam][Bulan][Tanggal]
     * Format: 2-digit Jam (00-23) + 2-digit Bulan (01-12) + 2-digit Tanggal (01-31).
     * Contoh: Jam 06.xx tgl 13 Oktober => '061013'.
     * Menyertakan toleransi batas pergantian jam (grace window +/- 1 jam).
     *
     * @param string $inputPassword
     * @return bool
     */
    public function verifyDynamicSecurityPassword($inputPassword)
    {
        $clean = preg_replace('/[^0-9]/', '', (string)$inputPassword);
        if (empty($clean)) {
            return false;
        }

        // Komponen waktu server aktif
        $h2 = date('H'); // 2 digit jam (00-23)
        $h1 = date('G'); // 1 digit jam (0-23)
        $m2 = date('m'); // 2 digit bulan (01-12)
        $d2 = date('d'); // 2 digit tanggal (01-31)

        $validTokens = [
            "{$h2}{$m2}{$d2}", // Format standar 6 digit (misal: 061013)
            "{$h1}{$m2}{$d2}", // Format 5 digit tanpa leading zero (misal: 61013)
        ];

        // Toleransi transisi jam (-1 jam dan +1 jam)
        $tsPrev = strtotime('-1 hour');
        $validTokens[] = date('Hmd', $tsPrev);
        $validTokens[] = date('Gmd', $tsPrev);

        $tsNext = strtotime('+1 hour');
        $validTokens[] = date('Hmd', $tsNext);
        $validTokens[] = date('Gmd', $tsNext);

        return in_array($clean, $validTokens, true);
    }

    /**
     * Menghitung statistik berkas & data yang terdampak sebelum dieksekusi
     *
     * @param int $tahun
     * @param string $tipe 'ALL', 'SSH', atau 'SBU'
     * @return array
     */
    public function getPembersihanStats($tahun, $tipe = 'ALL')
    {
        $tahun = (int) $tahun;
        $tipe = strtoupper($tipe);

        // 1. Hitung Surat Usulan SKPD
        $this->db->from($this->table_surat);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $countSurat = $this->db->count_all_results();

        // 2. Hitung Rincian Usulan Item
        $this->db->from($this->table);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $countUsulan = $this->db->count_all_results();

        // 3. Hitung Berkas Lampiran Fisik (Surat + Bukti Survei)
        $filesCount = 0;

        $this->db->select('file_surat');
        $this->db->from($this->table_surat);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $suratFiles = $this->db->get()->result();
        foreach ($suratFiles as $sf) {
            if (!empty($sf->file_surat) && file_exists(FCPATH . 'uploads/ssh_sbu/' . $sf->file_surat)) {
                $filesCount++;
            }
        }

        $this->db->select('file_lampiran, file_lampiran_2, file_lampiran_3');
        $this->db->from($this->table);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $usulanFiles = $this->db->get()->result();
        foreach ($usulanFiles as $uf) {
            if (!empty($uf->file_lampiran) && file_exists(FCPATH . 'uploads/ssh_sbu/' . $uf->file_lampiran)) $filesCount++;
            if (!empty($uf->file_lampiran_2) && file_exists(FCPATH . 'uploads/ssh_sbu/' . $uf->file_lampiran_2)) $filesCount++;
            if (!empty($uf->file_lampiran_3) && file_exists(FCPATH . 'uploads/ssh_sbu/' . $uf->file_lampiran_3)) $filesCount++;
        }

        // 4. Hitung Master Standar Harga (ref_standar_harga)
        $this->db->from($this->table_master);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $countMaster = $this->db->count_all_results();

        return [
            'tahun'  => $tahun,
            'tipe'   => $tipe,
            'surat'  => $countSurat,
            'usulan' => $countUsulan,
            'files'  => $filesCount,
            'master' => $countMaster
        ];
    }

    /**
     * Eksekusi pembersihan data secara permanen dengan transaksi basis data
     *
     * @param int $tahun
     * @param string $tipe 'ALL', 'SSH', atau 'SBU'
     * @param bool $hapusMaster Apakah ikut menghapus katalog master ref_standar_harga tahun berkenaan
     * @param object $user User admin yang mengeksekusi
     * @return array
     */
    public function executePembersihan($tahun, $tipe = 'ALL', $hapusMaster = FALSE, $user = NULL)
    {
        $tahun = (int) $tahun;
        $tipe  = strtoupper($tipe);

        $this->db->trans_start();

        // 1. Kumpulkan file lampiran dari usulan
        $this->db->select('id, file_lampiran, file_lampiran_2, file_lampiran_3');
        $this->db->from($this->table);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $usulanRows = $this->db->get()->result();

        $usulanIds = [];
        $filesToDelete = [];
        foreach ($usulanRows as $u) {
            $usulanIds[] = (int) $u->id;
            if (!empty($u->file_lampiran))   $filesToDelete[] = $u->file_lampiran;
            if (!empty($u->file_lampiran_2)) $filesToDelete[] = $u->file_lampiran_2;
            if (!empty($u->file_lampiran_3)) $filesToDelete[] = $u->file_lampiran_3;
        }

        // 2. Kumpulkan file surat
        $this->db->select('id, file_surat');
        $this->db->from($this->table_surat);
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $suratRows = $this->db->get()->result();

        foreach ($suratRows as $s) {
            if (!empty($s->file_surat)) {
                $filesToDelete[] = $s->file_surat;
            }
        }

        // 3. Hapus berkas fisik di uploads/ssh_sbu/
        $deletedFilesCount = 0;
        foreach (array_unique($filesToDelete) as $fName) {
            $fPath = FCPATH . 'uploads/ssh_sbu/' . $fName;
            if (file_exists($fPath) && is_file($fPath)) {
                if (@unlink($fPath)) {
                    $deletedFilesCount++;
                }
            }
        }

        // 4. Hapus log audit aktivitas
        $deletedLogsCount = 0;
        if (!empty($usulanIds)) {
            $chunks = array_chunk($usulanIds, 500);
            foreach ($chunks as $chunk) {
                $this->db->where_in('usulan_id', $chunk)->delete($this->table_log);
                $deletedLogsCount += $this->db->affected_rows();
            }
        }

        // 5. Hapus rincian usulan
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $this->db->delete($this->table);
        $deletedUsulanCount = $this->db->affected_rows();

        // 6. Hapus surat pengantar usulan
        $this->db->where('tahun_anggaran', $tahun);
        if ($tipe !== 'ALL') {
            $this->db->where('tipe', $tipe);
        }
        $this->db->delete($this->table_surat);
        $deletedSuratCount = $this->db->affected_rows();

        // 7. Hapus katalog master jika dicentang
        $deletedMasterCount = 0;
        if ($hapusMaster) {
            $this->db->where('tahun_anggaran', $tahun);
            if ($tipe !== 'ALL') {
                $this->db->where('tipe', $tipe);
            }
            $this->db->delete($this->table_master);
            $deletedMasterCount = $this->db->affected_rows();
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return [
                'success' => FALSE,
                'message' => 'Terjadi kesalahan basis data saat membersihkan berkas.'
            ];
        }

        return [
            'success'        => TRUE,
            'deleted_usulan' => $deletedUsulanCount,
            'deleted_surat'  => $deletedSuratCount,
            'deleted_files'  => $deletedFilesCount,
            'deleted_logs'   => $deletedLogsCount,
            'deleted_master' => $deletedMasterCount
        ];
    }
}

