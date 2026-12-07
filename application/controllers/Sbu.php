<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Standar_harga_controller.php';

/**
 * Controller Sbu
 * Modul Standar Biaya Umum (SBU) untuk standarisasi honorarium, jasa, sewa, dan tarif belanja non-fisik.
 */
class Sbu extends Standar_harga_controller
{
    protected $tipe = 'SBU';
    protected $prefixUrl = 'sbu';
    protected $moduleTitle = 'Standar Biaya Umum (SBU)';
}
