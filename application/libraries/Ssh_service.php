<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Class Ssh_service
 * Lapisan Service / Bisnis Logika untuk Modul Standar Satuan Harga (SSH) & SBU.
 * Menangani validasi state machine, validasi input harga & file, serta RLS guard.
 */
class Ssh_service
{
    protected $CI;

    /**
     * Definisi matriks transisi state yang sah
     */
    protected $allowedTransitions = [
        'Draft'        => ['Diajukan'],
        'Diajukan'     => ['Diverifikasi', 'Direvisi', 'Ditolak'],
        'Direvisi'     => ['Diajukan'],
        'Ditolak'      => [], // Terminal state (Usulan ditolak)
        'Diverifikasi' => ['Ditetapkan'],
        'Ditetapkan'   => [] // Terminal state (Terkunci secara permanen)
    ];

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('ssh_model');
    }

    /**
     * Validasi transisi state
     */
    public function canTransition($fromStatus, $toStatus, $userRole)
    {
        // 1. Cek apakah transisi terdefinisi dalam matriks
        if (!isset($this->allowedTransitions[$fromStatus])) {
            return ['allowed' => FALSE, 'message' => "Status awal '{$fromStatus}' tidak valid."];
        }

        if (!in_array($toStatus, $this->allowedTransitions[$fromStatus], TRUE)) {
            return [
                'allowed' => FALSE, 
                'message' => "Transisi status dari '{$fromStatus}' ke '{$toStatus}' tidak diizinkan oleh sistem."
            ];
        }

        // 2. Cek kewenangan Role (RLS Policy)
        switch ($toStatus) {
            case 'Diajukan':
                if (!in_array($userRole, ['operator_skpd', 'skpd', 'admin'], TRUE)) {
                    return ['allowed' => FALSE, 'message' => 'Hanya operator SKPD yang berhak mengajukan usulan.'];
                }
                break;

            case 'Diverifikasi':
            case 'Direvisi':
            case 'Ditolak':
                if (!in_array($userRole, ['verifikator', 'admin'], TRUE)) {
                    return ['allowed' => FALSE, 'message' => 'Hanya verifikator yang berhak menyetujui, meminta revisi, atau menolak usulan.'];
                }
                break;

            case 'Ditetapkan':
                if (!in_array($userRole, ['penetap', 'pimpinan', 'admin'], TRUE)) {
                    return ['allowed' => FALSE, 'message' => 'Hanya pejabat penetap yang berhak menetapkan standar harga resmi.'];
                }
                break;
        }

        return ['allowed' => TRUE, 'message' => 'Transisi valid.'];
    }

    /**
     * Validasi data input form usulan
     */
    public function validateInput($postData)
    {
        $errors = [];

        // Validasi Uraian
        $uraian = trim($postData['uraian'] ?? '');
        if (empty($uraian)) {
            $errors[] = 'Uraian barang/jasa wajib diisi.';
        } elseif (mb_strlen($uraian) < 3) {
            $errors[] = 'Uraian barang/jasa minimal 3 karakter.';
        }

        // Validasi Kategori
        $kategori = trim($postData['kategori'] ?? '');
        if (empty($kategori)) {
            $errors[] = 'Kategori wajib dipilih.';
        }

        // Validasi Satuan (Wajib terdaftar dalam tabel referensi ref_satuan)
        $satuan = trim($postData['satuan'] ?? '');
        if (empty($satuan)) {
            $errors[] = 'Satuan barang/jasa standar wajib dipilih.';
        } elseif ($this->CI->db->table_exists('ref_satuan')) {
            $checkSatuan = $this->CI->db->where('nama_satuan', $satuan)
                ->where('is_active', 1)
                ->get('ref_satuan')
                ->row();
            if (!$checkSatuan) {
                // Cek apakah ada kecocokan case-insensitive
                $checkCase = $this->CI->db->where('LOWER(nama_satuan)', strtolower($satuan))
                    ->where('is_active', 1)
                    ->get('ref_satuan')
                    ->row();
                if ($checkCase) {
                    $satuan = $checkCase->nama_satuan; // Normalisasi ke ejaan resmi
                } else {
                    $errors[] = "Satuan '<strong>" . htmlspecialchars($satuan) . "</strong>' tidak valid atau tidak terdaftar dalam referensi satuan standar.";
                }
            }
        }

        // Validasi Harga Usulan (Tidak boleh kosong, tidak boleh minus/nol)
        $rawHarga = str_replace(['.', ',', 'Rp', ' '], ['', '.', '', ''], $postData['harga_usulan'] ?? '');
        if (!is_numeric($rawHarga)) {
            $errors[] = 'Harga usulan harus berupa angka yang valid.';
        } else {
            $harga = (float) $rawHarga;
            if ($harga <= 0) {
                $errors[] = 'Harga usulan tidak boleh kosong, nol, atau bernilai negatif (harus lebih besar dari Rp 0).';
            }
        }

        // Validasi Spesifikasi
        $spesifikasi = trim($postData['spesifikasi'] ?? '');
        if (empty($spesifikasi)) {
            $errors[] = 'Spesifikasi teknis wajib diisi.';
        }

        // Validasi Kode Kelompok / Kode Barang SIPD
        $kodeKelompok = trim($postData['kode_kelompok'] ?? '');
        if (empty($kodeKelompok)) {
            $errors[] = 'Kode Barang SIPD wajib dipilih.';
        } elseif ($this->CI->db->table_exists('ref_kode_barang_sipd')) {
            $checkKode = $this->CI->db->where('kode_barang', $kodeKelompok)
                ->where('is_active', 1)
                ->get('ref_kode_barang_sipd')
                ->row();
            if (!$checkKode && !preg_match('/^[0-9\.]+$/', $kodeKelompok)) {
                $errors[] = "Kode Barang SIPD '<strong>" . htmlspecialchars($kodeKelompok) . "</strong>' tidak valid.";
            }
        }

        // Validasi Nilai TKDN (0.00% - 100.00%)
        $rawTkdn = str_replace(['%', ' '], ['', ''], $postData['nilai_tkdn'] ?? '0');
        $nilaiTkdn = is_numeric($rawTkdn) ? (float)$rawTkdn : 0.00;
        if ($nilaiTkdn < 0 || $nilaiTkdn > 100) {
            $errors[] = 'Nilai TKDN harus berada dalam rentang 0% hingga 100%.';
        }

        // Validasi Harga Zona 2 & Zona 3 (Opsional, jika kosong default ke harga_usulan)
        $rawHarga2 = str_replace(['.', ',', 'Rp', ' '], ['', '.', '', ''], $postData['harga_2'] ?? '');
        $harga2 = (is_numeric($rawHarga2) && (float)$rawHarga2 > 0) ? (float)$rawHarga2 : (isset($harga) ? $harga : 0);

        $rawHarga3 = str_replace(['.', ',', 'Rp', ' '], ['', '.', '', ''], $postData['harga_3'] ?? '');
        $harga3 = (is_numeric($rawHarga3) && (float)$rawHarga3 > 0) ? (float)$rawHarga3 : (isset($harga) ? $harga : 0);

        $kodeRekening2 = trim($postData['kode_rekening_2'] ?? '');
        $namaRekening2 = trim($postData['nama_rekening_2'] ?? '');
        $kodeRekening3 = trim($postData['kode_rekening_3'] ?? '');
        $namaRekening3 = trim($postData['nama_rekening_3'] ?? '');
        $keteranganUsulan = trim($postData['keterangan_usulan'] ?? '');

        $rawAcuan = str_replace(['.', ',', 'Rp', ' '], ['', '.', '', ''], $postData['harga_acuan_master'] ?? '');
        $hargaAcuan = is_numeric($rawAcuan) && (float)$rawAcuan > 0 ? (float)$rawAcuan : NULL;

        return [
            'isValid'  => empty($errors),
            'errors'   => $errors,
            'cleanData'=> [
                'master_standar_id' => !empty($postData['master_standar_id']) ? (int)$postData['master_standar_id'] : NULL,
                'surat_id'          => !empty($postData['surat_id']) ? (int)$postData['surat_id'] : NULL,
                'tipe'              => in_array($postData['tipe'] ?? '', ['SSH', 'SBU']) ? $postData['tipe'] : 'SSH',
                'kategori'          => $kategori,
                'kode_kelompok'     => $kodeKelompok,
                'uraian'            => $uraian,
                'spesifikasi'       => $spesifikasi,
                'satuan'            => $satuan,
                'kode_rekening'     => trim($postData['kode_rekening'] ?? ''),
                'nama_rekening'     => trim($postData['nama_rekening'] ?? ''),
                'kode_rekening_2'   => $kodeRekening2 ?: NULL,
                'nama_rekening_2'   => $namaRekening2 ?: NULL,
                'kode_rekening_3'   => $kodeRekening3 ?: NULL,
                'nama_rekening_3'   => $namaRekening3 ?: NULL,
                'harga_usulan'      => isset($harga) ? $harga : 0,
                'harga_2'           => $harga2,
                'harga_3'           => $harga3,
                'nilai_tkdn'        => $nilaiTkdn,
                'keterangan_usulan' => $keteranganUsulan ?: NULL,
                'harga_acuan_master'=> $hargaAcuan,
                'tahun_anggaran'    => (int) ($postData['tahun_anggaran'] ?? date('Y'))
            ]
        ];
    }

    /**
     * Upload File Lampiran (Surat Usulan PDF atau Bukti Survey Harga)
     *
     * @param string $fieldName    Nama field input file
     * @param string $allowedTypes Ekstensi yang diizinkan (default bukti survei: pdf|jpg|jpeg|png|webp)
     */
    public function handleFileUpload($fieldName = 'file_lampiran', $allowedTypes = 'pdf|jpg|jpeg|png|webp')
    {
        if (empty($_FILES[$fieldName]['name'])) {
            return ['hasFile' => FALSE, 'fileName' => NULL, 'origName' => NULL];
        }

        $uploadPath = FCPATH . 'uploads/ssh_sbu/';
        if (!is_dir($uploadPath)) {
            @mkdir($uploadPath, 0755, TRUE);
        }

        $config = [
            'upload_path'   => $uploadPath,
            'allowed_types' => $allowedTypes,
            'max_size'      => 5120, // 5MB
            'encrypt_name'  => TRUE
        ];

        $this->CI->load->library('upload', $config);
        $this->CI->upload->initialize($config);

        if (!$this->CI->upload->do_upload($fieldName)) {
            return [
                'hasFile' => FALSE, 
                'error'   => $this->CI->upload->display_errors('', '')
            ];
        }

        $uploadData = $this->CI->upload->data();
        return [
            'hasFile'  => TRUE,
            'fileName' => $uploadData['file_name'],
            'origName' => $uploadData['client_name']
        ];
    }
}
