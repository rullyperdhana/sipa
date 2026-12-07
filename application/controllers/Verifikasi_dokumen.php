<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Publik Verifikasi Keaslian Dokumen Cetak SIPA (QR Code)
 * Dapat diakses tanpa login untuk memvalidasi keaslian dokumen resmi BKAD Kabupaten Tapin.
 */
class Verifikasi_dokumen extends MY_Controller
{
    public function index()
    {
        $encoded = trim((string) $this->input->get('p', FALSE));
        $sig     = trim((string) $this->input->get('s', TRUE));

        $valid   = FALSE;
        $payload = NULL;
        $codeId  = '';

        if ($encoded !== '' && $sig !== '' && preg_match('/^[a-f0-9]{16,64}$/i', $sig)) {
            $expected = substr(hash_hmac('sha256', $encoded, get_doc_verify_secret()), 0, 20);
            if (hash_equals($expected, strtolower($sig))) {
                $b64 = strtr($encoded, '-_', '+/');
                $pad = strlen($b64) % 4;
                if ($pad > 0) $b64 .= str_repeat('=', 4 - $pad);
                $decoded = json_decode((string) base64_decode($b64), TRUE);
                if (is_array($decoded) && !empty($decoded['m'])) {
                    $valid   = TRUE;
                    $payload = $decoded;
                    $fullUrl = site_url('verifikasi-dokumen') . '?p=' . rawurlencode($encoded) . '&s=' . rawurlencode($sig);
                    $codeId  = strtoupper(substr(hash('sha256', $fullUrl), 0, 10));
                }
            }
        }

        $data = [
            'title'   => 'Verifikasi Keaslian Dokumen - SIPA Kabupaten Tapin',
            'valid'   => $valid,
            'payload' => $payload,
            'codeId'  => $codeId
        ];

        $this->load->view('verifikasi/dokumen_publik', $data);
    }
}
