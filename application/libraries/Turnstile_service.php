<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Library Turnstile_service
 * Verifikasi anti-bot Cloudflare Turnstile pada halaman Login SIPA.
 * Menggunakan pengaturan dinamis dari tabel ex_settings (tanpa edit kode).
 */
class Turnstile_service
{
    protected $CI;
    private $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    /**
     * Cek apakah Cloudflare Turnstile aktif dan sudah memiliki Site Key & Secret Key.
     * Mencegah admin terkunci apabila switch diaktifkan sebelum kunci diisi.
     */
    public function isEnabled()
    {
        if (!function_exists('get_setting')) {
            return FALSE;
        }
        $enabled   = get_setting('turnstile_enabled', '0') === '1';
        $siteKey   = trim((string) get_setting('turnstile_site_key', ''));
        $secretKey = trim((string) get_setting('turnstile_secret_key', ''));

        return ($enabled && $siteKey !== '' && $secretKey !== '');
    }

    public function getSiteKey()
    {
        return function_exists('get_setting') ? trim((string) get_setting('turnstile_site_key', '')) : '';
    }

    public function getSecretKey()
    {
        return function_exists('get_setting') ? trim((string) get_setting('turnstile_secret_key', '')) : '';
    }

    public function getTheme()
    {
        $theme = function_exists('get_setting') ? trim((string) get_setting('turnstile_theme', 'light')) : 'light';
        return in_array($theme, ['light', 'dark', 'auto'], TRUE) ? $theme : 'light';
    }

    /**
     * Ambil IP klien yang akurat (mendukung Cloudflare proxy header CF-Connecting-IP)
     */
    public function getClientIp()
    {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        return $this->CI->input->ip_address();
    }

    /**
     * Verifikasi token cf-turnstile-response ke Cloudflare API siteverify
     *
     * @param string      $token
     * @param string|null $remoteIp
     * @return array ['success' => bool, 'message' => string, 'error_codes' => array]
     */
    public function verify($token, $remoteIp = NULL)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return [
                'success'     => FALSE,
                'message'     => 'Verifikasi keamanan Cloudflare Turnstile belum selesai. Silakan centang verifikasi terlebih dahulu.',
                'error_codes' => ['missing-input-response']
            ];
        }

        $secretKey = $this->getSecretKey();
        if ($secretKey === '') {
            return [
                'success'     => FALSE,
                'message'     => 'Konfigurasi Secret Key Cloudflare Turnstile belum lengkap. Hubungi Administrator.',
                'error_codes' => ['missing-input-secret']
            ];
        }

        if (!extension_loaded('curl') || !function_exists('curl_init')) {
            log_message('error', 'Turnstile_service: PHP cURL extension is not available.');
            return [
                'success'     => FALSE,
                'message'     => 'Layanan verifikasi keamanan server (cURL) tidak tersedia.',
                'error_codes' => ['curl-unavailable']
            ];
        }

        $postFields = [
            'secret'   => $secretKey,
            'response' => $token,
            'remoteip' => $remoteIp ?: $this->getClientIp()
        ];

        $ch = curl_init($this->verifyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => TRUE,
            CURLOPT_POSTFIELDS     => http_build_query($postFields),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => TRUE,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded']
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === FALSE || $curlErr !== '' || $httpCode >= 500) {
            log_message('error', 'Turnstile_service network error: HTTP ' . $httpCode . ' ' . $curlErr);
            return [
                'success'     => FALSE,
                'message'     => 'Tidak dapat menghubungi server verifikasi Cloudflare. Silakan coba beberapa saat lagi.',
                'error_codes' => ['network-error']
            ];
        }

        $decoded = json_decode($response, TRUE);
        if (!is_array($decoded)) {
            return [
                'success'     => FALSE,
                'message'     => 'Respon verifikasi Cloudflare tidak valid. Silakan muat ulang halaman.',
                'error_codes' => ['invalid-json']
            ];
        }

        if (!empty($decoded['success'])) {
            return [
                'success'     => TRUE,
                'message'     => 'Verifikasi Cloudflare Turnstile berhasil.',
                'error_codes' => []
            ];
        }

        $codes = isset($decoded['error-codes']) && is_array($decoded['error-codes']) ? $decoded['error-codes'] : [];
        log_message('warning', 'Turnstile_service failed: ' . implode(', ', $codes));

        return [
            'success'     => FALSE,
            'message'     => $this->_mapErrorMessage($codes),
            'error_codes' => $codes
        ];
    }

    private function _mapErrorMessage(array $codes)
    {
        if (in_array('timeout-or-duplicate', $codes, TRUE)) {
            return 'Token verifikasi Cloudflare Turnstile sudah kedaluwarsa. Silakan ulangi verifikasi dan klik Masuk kembali.';
        }
        if (in_array('invalid-input-secret', $codes, TRUE)) {
            return 'Konfigurasi Secret Key Cloudflare Turnstile tidak valid. Hubungi Administrator.';
        }
        if (in_array('invalid-input-response', $codes, TRUE) || in_array('missing-input-response', $codes, TRUE)) {
            return 'Verifikasi keamanan Cloudflare Turnstile tidak valid atau belum diselesaikan. Silakan coba lagi.';
        }
        return 'Verifikasi keamanan Cloudflare Turnstile gagal. Silakan muat ulang halaman dan coba lagi.';
    }
}
