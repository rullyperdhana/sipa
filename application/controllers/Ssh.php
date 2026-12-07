<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/Standar_harga_controller.php';

/**
 * Controller Ssh
 * Modul Standar Satuan Harga (SSH) untuk standarisasi harga satuan barang & material fisik.
 */
class Ssh extends Standar_harga_controller
{
    protected $tipe = 'SSH';
    protected $prefixUrl = 'ssh';
    protected $moduleTitle = 'Standar Satuan Harga (SSH)';
}
