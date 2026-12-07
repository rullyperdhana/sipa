<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mencetak string dengan pengamanan htmlspecialchars.
 */
if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Mencetak input hidden CSRF secara otomatis.
 */
if (!function_exists('csrf_input')) {
    function csrf_input() {
        $CI =& get_instance();
        return '<input type="hidden" name="' . $CI->security->get_csrf_token_name() . '" value="' . $CI->security->get_csrf_hash() . '">';
    }
}

/**
 * Menampilkan alert bootstrap berdasarkan session flashdata.
 * Dipanggil di header.php
 */
if (!function_exists('flash_alert')) {
    function flash_alert() {
        $CI =& get_instance();
        $types = ['success', 'danger', 'warning', 'info'];
        $output = '';

        foreach ($types as $type) {
            if ($msg = $CI->session->flashdata($type)) {
                $icon = [
                    'success' => 'check-circle-fill',
                    'danger'  => 'exclamation-triangle-fill',
                    'warning' => 'exclamation-circle-fill',
                    'info'    => 'info-circle-fill'
                ];
                
                $output .= '<div class="alert alert-' . $type . ' alert-dismissible fade show shadow-sm" role="alert">';
                $output .= '<i class="bi bi-' . ($icon[$type] ?? 'bell-fill') . ' me-2"></i>' . $msg;
                $output .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                $output .= '</div>';
            }
        }
        return $output;
    }
}

/**
 * Format label jenis usulan.
 */
if (!function_exists('label_jenis')) {
    function label_jenis($jenis) {
        $map = [
            'pengadaan'        => 'Pengadaan',
            'pemeliharaan'     => 'Pemeliharaan',
            'pemanfaatan'      => 'Pemanfaatan',
            'pemindahtanganan' => 'Pemindahtanganan',
            'penghapusan'      => 'Penghapusan'
        ];
        return $map[$jenis] ?? ucfirst($jenis);
    }
}

/**
 * Membersihkan nama file dari karakter aneh.
 */
if (!function_exists('clean_filename')) {
    function clean_filename($string) {
        $string = str_replace(' ', '_', $string);
        return preg_replace('/[^A-Za-z0-9\_]/', '', $string);
    }
}

/**
 * Format angka ke dalam format mata uang Rupiah.
 * Contoh: 1000000 -> Rp 1.000.000
 */
if (!function_exists('rupiah')) {
    function rupiah($angka) {
        return 'Rp ' . number_format($angka ?? 0, 0, ',', '.');
    }
}

/**
 * Format angka ke dalam format ribuan tanpa prefix Rp.
 * Digunakan untuk export Excel atau tampilan cetak tertentu.
 */
if (!function_exists('rupiah_excel')) {
    function rupiah_excel($angka) {
        return number_format($angka ?? 0, 0, ',', '.');
    }
}

/**
 * Generate nomor usulan RKBMD.
 * Format: RKBMD/JENIS/TAHUN/NO-URUT
 * Contoh: RKBMD/PENGADAAN/2026/0001
 */
if (!function_exists('generate_nomor_usulan')) {
    function generate_nomor_usulan($jenis, $kodeSkpd, $tahun) {
        $CI =& get_instance();
        
        // Mapping jenis ke kode
        $kodeJenis = [
            'pengadaan'        => 'PENGADAAN',
            'pemeliharaan'     => 'PEMELIHARAAN',
            'pemanfaatan'      => 'PEMANFAATAN',
            'pemindahtanganan' => 'PEMINDAHTANGANAN',
            'penghapusan'      => 'PENGHAPUSAN'
        ];
        
        $jenisKode = $kodeJenis[$jenis] ?? strtoupper($jenis);
        
        // Ambil nomor urut terakhir untuk jenis dan tahun ini
        $prefix = "RKBMD/{$jenisKode}/{$tahun}/";
        $CI->db->like('nomor_usulan', $prefix, 'after');
        $CI->db->order_by('nomor_usulan', 'DESC');
        $last = $CI->db->get('rkbmd_usulan', 1)->row();
        
        $nextNum = 1;
        if ($last) {
            $lastNum = (int) substr($last->nomor_usulan, -4);
            $nextNum = $lastNum + 1;
        }
        
        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
}

/**
 * Menampilkan badge status usulan dengan label warna Bootstrap 5.
 */
if (!function_exists('badge_status')) {
    function badge_status($status) {
        $status = strtolower($status ?? '');
        $class = 'secondary';
        $label = ucfirst($status);

        switch ($status) {
            case 'draft':
                $class = 'secondary';
                break;
            case 'diajukan':
                $class = 'info text-dark';
                break;
            case 'revisi':
            case 'direvisi':
                $class = 'warning text-dark';
                $label = 'Direvisi';
                break;
            case 'diverifikasi':
                $class = 'primary';
                $label = 'Diverifikasi';
                break;
            case 'disetujui':
                $class = 'success';
                break;
            case 'ditolak':
                $class = 'danger';
                break;
            case 'ditetapkan':
                $class = 'success';
                $label = 'Ditetapkan';
                break;
        }

        return '<span class="badge bg-' . $class . '">' . $label . '</span>';
    }
}

if (!function_exists('status_badge')) {
    function status_badge($status) {
        return badge_status($status);
    }
}

/**
 * Mengubah format tanggal Y-m-d menjadi format Indonesia.
 * Contoh: 2026-05-01 -> 01 Mei 2026
 */
if (!function_exists('tanggal_id')) {
    function tanggal_id($tanggal, $cetak_hari = FALSE) {
        if (empty($tanggal) || $tanggal === '0000-00-00' || $tanggal === '0000-00-00 00:00:00') return '-';

        $hari = [
            1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'
        ];

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        $time = strtotime($tanggal);
        $split = explode('-', date('Y-m-d', $time));
        $tgl_indo = $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];

        if ($cetak_hari) {
            $num = date('N', $time);
            return $hari[$num] . ', ' . $tgl_indo;
        }

        return $tgl_indo;
    }
}

/**
 * Pengecekan otorisasi hak akses menu / modul per user.
 */
if (!function_exists('can_access')) {
    function can_access($menuKey) {
        $CI =& get_instance();
        if (!isset($CI->auth)) {
            $CI->load->library('auth');
        }
        return $CI->auth->canAccess($menuKey);
    }
}

/**
 * Mengambil nilai konfigurasi dari tabel ex_settings dengan caching statis dalam 1 siklus request.
 */
if (!function_exists('get_setting')) {
    function get_setting($key, $default = null, $refresh = false) {
        static $cachedSettings = null;
        $CI =& get_instance();

        if ($cachedSettings === null || $refresh) {
            $cachedSettings = [];
            try {
                if ($CI->db->table_exists('ex_settings')) {
                    $rows = $CI->db->get('ex_settings')->result();
                    foreach ($rows as $r) {
                        $cachedSettings[$r->key] = $r->value;
                    }
                }
            } catch (\Throwable $e) {}
        }

        return array_key_exists($key, $cachedSettings) ? $cachedSettings[$key] : $default;
    }
}

/**
 * Menyimpan atau memperbarui nilai konfigurasi ke tabel ex_settings.
 */
if (!function_exists('set_setting')) {
    function set_setting($key, $val) {
        $CI =& get_instance();
        try {
            if ($CI->db->table_exists('ex_settings')) {
                $exists = $CI->db->where('key', $key)->count_all_results('ex_settings');
                if ($exists > 0) {
                    $CI->db->where('key', $key)->update('ex_settings', ['value' => (string)$val]);
                } else {
                    $CI->db->insert('ex_settings', ['key' => $key, 'value' => (string)$val]);
                }
                // Segarkan cache
                get_setting($key, null, true);
                return true;
            }
        } catch (\Throwable $e) {}
        return false;
    }
}

/**
 * Mengambil tahun anggaran aktif dari session atau menentukan default berdasarkan jadwal aktif / tahun perencanaan.
 */
if (!function_exists('get_tahun_anggaran')) {
    function get_tahun_anggaran() {
        $CI =& get_instance();
        $th = (int) $CI->session->userdata('tahun_anggaran');
        if ($th >= 2020 && $th <= 2099) {
            return $th;
        }

        // Cari jadwal SSH/SBU aktif saat ini
        $defaultTh = null;
        try {
            if ($CI->db->table_exists('standar_harga_jadwal')) {
                $now = date('Y-m-d');
                $jadwal = $CI->db->where('status', 'buka')
                    ->where('tanggal_mulai <=', $now)
                    ->where('tanggal_selesai >=', $now)
                    ->order_by('tahun_anggaran', 'DESC')
                    ->get('standar_harga_jadwal')->row();
                if ($jadwal && !empty($jadwal->tahun_anggaran)) {
                    $defaultTh = (int) $jadwal->tahun_anggaran;
                }
            }
        } catch (\Throwable $e) {}

        if (!$defaultTh) {
            // Default ke tahun perencanaan (misal 2027 atau date('Y') + 1)
            $defaultTh = (int) date('Y') >= 2026 ? 2027 : ((int) date('Y') + 1);
        }

        $CI->session->set_userdata('tahun_anggaran', $defaultTh);
        return $defaultTh;
    }
}

/**
 * Menyimpan / beralih tahun anggaran aktif pada session.
 */
if (!function_exists('set_tahun_anggaran')) {
    function set_tahun_anggaran($tahun) {
        $CI =& get_instance();
        $th = (int) $tahun;
        if ($th >= 2020 && $th <= 2099) {
            $CI->session->set_userdata('tahun_anggaran', $th);
            return $th;
        }
        return get_tahun_anggaran();
    }
}

/**
 * Mengambil daftar tahun anggaran yang tersedia di sistem untuk dropdown login & switcher.
 */
if (!function_exists('get_daftar_tahun_anggaran')) {
    function get_daftar_tahun_anggaran() {
        $CI =& get_instance();
        $curYear = (int) date('Y');
        $years = [$curYear + 2, $curYear + 1, $curYear, $curYear - 1]; // e.g. 2028, 2027, 2026, 2025

        try {
            if ($CI->db->table_exists('standar_harga_jadwal')) {
                $rows = $CI->db->distinct()->select('tahun_anggaran')->get('standar_harga_jadwal')->result();
                foreach ($rows as $r) {
                    if (!empty($r->tahun_anggaran)) $years[] = (int) $r->tahun_anggaran;
                }
            }
            if ($CI->db->table_exists('rkbmd_periode')) {
                $rows = $CI->db->distinct()->select('tahun')->get('rkbmd_periode')->result();
                foreach ($rows as $r) {
                    if (!empty($r->tahun)) $years[] = (int) $r->tahun;
                }
            }
            if ($CI->db->table_exists('ref_standar_harga')) {
                $rows = $CI->db->distinct()->select('tahun_anggaran')->get('ref_standar_harga')->result();
                foreach ($rows as $r) {
                    if (!empty($r->tahun_anggaran)) $years[] = (int) $r->tahun_anggaran;
                }
            }
        } catch (\Throwable $e) {}

        $years = array_unique(array_filter($years, function($y) { return $y >= 2020 && $y <= 2099; }));
        rsort($years, SORT_NUMERIC);
        return array_values($years);
    }
}

/**
 * Menghasilkan kunci HMAC internal untuk tanda tangan QR Verifikasi Keaslian Dokumen.
 */
if (!function_exists('get_doc_verify_secret')) {
    function get_doc_verify_secret() {
        $CI =& get_instance();
        $key = (string) $CI->config->item('encryption_key');
        if ($key === '') {
            $key = 'sipa-bkad-tapin-doc-verify-v1-' . (string) $CI->config->item('base_url');
        }
        return hash('sha256', 'doc_qr|' . $key);
    }
}

/**
 * Membuat tautan verifikasi dokumen bertanda tangan HMAC untuk QR Code cetakan resmi.
 */
if (!function_exists('generate_doc_verify_url')) {
    function generate_doc_verify_url($modul, $judul, $tahun = null, $skpd = '', $extra = '') {
        $payload = [
            'm' => (string) $modul,
            'j' => (string) $judul,
            't' => (int) ($tahun ?: (function_exists('get_tahun_anggaran') ? get_tahun_anggaran() : date('Y'))),
            's' => (string) $skpd,
            'x' => (string) $extra,
            'd' => date('Y-m-d H:i')
        ];
        $encoded = rtrim(strtr(base64_encode(json_encode($payload, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        $sig     = substr(hash_hmac('sha256', $encoded, get_doc_verify_secret()), 0, 20);
        return site_url('verifikasi-dokumen') . '?p=' . rawurlencode($encoded) . '&s=' . rawurlencode($sig);
    }
}

/**
 * Merender blok QR Code Verifikasi Keaslian Dokumen pada halaman cetak.
 */
if (!function_exists('render_doc_qr_block')) {
    function render_doc_qr_block($modul, $judul, $tahun = null, $skpd = '', $extra = '') {
        static $qrScriptLoaded = false;
        $verifyUrl = generate_doc_verify_url($modul, $judul, $tahun, $skpd, $extra);
        $domId = 'sipaQr_' . substr(md5($verifyUrl . microtime(true)), 0, 8);
        $codeShort = strtoupper(substr(hash('sha256', $verifyUrl), 0, 10));

        $html = '';
        if (!$qrScriptLoaded) {
            $html .= '<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>';
            $qrScriptLoaded = true;
        }
        $safeUrlJson = json_encode($verifyUrl, JSON_UNESCAPED_SLASHES);
        $html .= '<div class="d-inline-flex align-items-center gap-2 p-2 border rounded bg-white mt-2" style="max-width: 340px;">';
        $html .= '  <div id="' . $domId . '" style="width:74px;height:74px;flex-shrink:0;"></div>';
        $html .= '  <div style="font-size:10px;line-height:1.35;color:#374151;text-align:left;">';
        $html .= '    <div class="fw-bold text-dark">QR Verifikasi Keaslian Dokumen</div>';
        $html .= '    <div>Pindai QR untuk memeriksa keabsahan dokumen resmi SIPA BKAD Kab. Tapin.</div>';
        $html .= '    <div class="mt-0.5" style="font-family:monospace;color:#1e6091;">ID: ' . htmlspecialchars($codeShort, ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '  </div>';
        $html .= '</div>';
        $html .= '<script>(function(){var el=document.getElementById("' . $domId . '");if(el&&typeof QRCode!=="undefined"){new QRCode(el,{text:' . $safeUrlJson . ',width:74,height:74,correctLevel:QRCode.CorrectLevel.M});}})();</script>';
        return $html;
    }
}

/**
 * Mengambil konfigurasi penandatangan dokumen resmi SIPA dari ex_settings.
 */
if (!function_exists('get_penandatangan')) {
    function get_penandatangan() {
        $get = function ($key, $def) {
            return function_exists('get_setting') ? (string) get_setting($key, $def) : $def;
        };
        return [
            'kota'      => $get('ttd_kota', 'Rantau'),
            'jabatan_1' => $get('ttd_jabatan_1', 'KEPALA BADAN KEUANGAN'),
            'jabatan_2' => $get('ttd_jabatan_2', 'DAN ASET DAERAH KABUPATEN TAPIN'),
            'nama'      => $get('ttd_nama', 'HARVEY, S.E., M.M.'),
            'pangkat'   => $get('ttd_pangkat', ''),
            'nip'       => $get('ttd_nip', '19740512 199803 1 005')
        ];
    }
}

/**
 * Mengambil konfigurasi Kop Surat & Logo resmi SIPA dari ex_settings.
 */
if (!function_exists('get_kop_surat')) {
    function get_kop_surat() {
        $get = function ($key, $def) {
            return function_exists('get_setting') ? (string) get_setting($key, $def) : $def;
        };
        $customLogo = trim($get('kop_logo', ''));
        $logoRel    = 'assets/img/logo_tapin.png';
        $isCustom   = false;
        if ($customLogo !== '' && is_file(FCPATH . $customLogo)) {
            $logoRel  = $customLogo;
            $isCustom = true;
        }
        $logoVer = is_file(FCPATH . $logoRel) ? filemtime(FCPATH . $logoRel) : '1';
        return [
            'instansi_1' => $get('kop_instansi_1', 'PEMERINTAH KABUPATEN TAPIN'),
            'instansi_2' => $get('kop_instansi_2', 'BADAN KEUANGAN DAN ASET DAERAH'),
            'alamat'     => $get('kop_alamat', 'Kawasan Rantau Baru, Jl. Datu Nuraya, Rantau, Kabupaten Tapin, Kalimantan Selatan (71114)'),
            'kontak'     => $get('kop_kontak', 'Laman Resmi: https://sipa.bkadtapinkab.online  •  Pos-el: bkad@tapinkab.go.id'),
            'show_logo'  => $get('kop_show_logo', '1') === '1',
            'logo_rel'   => $logoRel,
            'logo_url'   => base_url($logoRel) . '?v=' . $logoVer,
            'is_custom'  => $isCustom
        ];
    }
}

/**
 * Merender Kop Surat resmi kedinasan lengkap dengan Logo Kabupaten Tapin / kustom di sebelah kiri.
 */
if (!function_exists('render_kop_surat')) {
    function render_kop_surat() {
        $kop = get_kop_surat();
        $e = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        $html  = '<div class="kop-header" style="margin-bottom:14px;">';
        $html .= '<table style="width:100%;border-collapse:collapse;border:none;"><tr>';
        if ($kop['show_logo']) {
            $html .= '<td style="width:88px;vertical-align:middle;text-align:left;border:none;padding:0 8px 0 0;">';
            $html .= '<img src="' . $e($kop['logo_url']) . '" alt="Logo Instansi" style="max-height:76px;max-width:80px;width:auto;height:auto;display:block;">';
            $html .= '</td>';
        }
        $html .= '<td style="vertical-align:middle;text-align:center;border:none;padding:0;">';
        if ($kop['instansi_1'] !== '') {
            $html .= '<div style="font-size:13.5pt;font-weight:bold;letter-spacing:0.5px;line-height:1.25;">' . $e($kop['instansi_1']) . '</div>';
        }
        if ($kop['instansi_2'] !== '') {
            $html .= '<div style="font-size:15.5pt;font-weight:bold;letter-spacing:0.5px;line-height:1.25;margin-top:2px;">' . $e($kop['instansi_2']) . '</div>';
        }
        if ($kop['alamat'] !== '') {
            $html .= '<div style="font-size:9pt;line-height:1.35;margin-top:3px;">' . $e($kop['alamat']) . '</div>';
        }
        if ($kop['kontak'] !== '') {
            $html .= '<div style="font-size:8.5pt;font-style:italic;line-height:1.35;">' . $e($kop['kontak']) . '</div>';
        }
        $html .= '</td>';
        if ($kop['show_logo']) {
            // Penyeimbang kanan agar teks kop tepat di tengah halaman
            $html .= '<td style="width:88px;border:none;padding:0;"></td>';
        }
        $html .= '</tr></table>';
        $html .= '<div style="border-bottom:3px double #000;margin-top:8px;"></div>';
        $html .= '</div>';
        return $html;
    }
}
