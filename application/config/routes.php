<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// ===== Default & Error Routes =====
$route['default_controller'] = 'login';
$route['404_override']       = 'errors/page_not_found';
$route['translate_uri_dashes'] = FALSE;

// ===== Authentication =====
$route['login']              = 'login/index';
$route['logout']             = 'login/logout';
$route['switch-year/(:num)'] = 'login/switch_year/$1';

// ===== Dashboard =====
$route['dashboard'] = 'dashboard/index';

// ===== Modul RKBMD (5 jenis) =====
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)']               = 'rkbmd/index/$1';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/create']        = 'rkbmd/create/$1';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/edit/(:num)']   = 'rkbmd/edit/$1/$2';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/detail/(:num)'] = 'rkbmd/detail/$1/$2';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/cetak/(:num)']  = 'rkbmd/cetak/$1/$2';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/excel/(:num)']  = 'rkbmd/excel/$1/$2';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/delete/(:num)'] = 'rkbmd/delete/$1/$2';
$route['rkbmd/(pengadaan|pemeliharaan|pemanfaatan|pemindahtanganan|penghapusan)/upload/(:num)'] = 'rkbmd/upload/$1/$2';

// ===== Verifikasi BKAD =====
$route['verifikasi']                       = 'verifikasi/index';
$route['verifikasi/detail/(:num)']         = 'verifikasi/detail/$1';
$route['verifikasi/proses/(:num)']         = 'verifikasi/proses/$1';

// ===== Modul Standar Satuan Harga (SSH) =====
$route['ssh']                               = 'ssh/index';
$route['ssh/usulan']                        = 'ssh/usulan';
$route['ssh/surat/tambah']                  = 'ssh/surat_tambah';
$route['ssh/surat/edit/(:num)']             = 'ssh/surat_edit/$1';
$route['ssh/surat/detail/(:num)']           = 'ssh/surat_detail/$1';
$route['ssh/surat/kirim/(:num)']            = 'ssh/surat_kirim/$1';
$route['ssh/surat/hapus/(:num)']            = 'ssh/surat_hapus/$1';
$route['ssh/surat/preview/(:num)']          = 'ssh/surat_preview/$1';
$route['ssh/surat/download/(:num)']         = 'ssh/surat_download/$1';
$route['ssh/tambah']                        = 'ssh/tambah';
$route['ssh/tambah/(:num)']                 = 'ssh/tambah/$1';
$route['ssh/edit/(:num)']                   = 'ssh/edit/$1';
$route['ssh/kirim/(:num)']                  = 'ssh/kirim/$1';
$route['ssh/hapus/(:num)']                  = 'ssh/hapus/$1';
$route['ssh/verifikasi']                    = 'ssh/verifikasi';
$route['ssh/verifikasi/surat/(:num)']       = 'ssh/verifikasi_surat/$1';
$route['ssh/proses-verifikasi/(:num)']      = 'ssh/proses_verifikasi/$1';
$route['ssh/penetapan']                     = 'ssh/penetapan';
$route['ssh/proses-penetapan/(:num)']       = 'ssh/proses_penetapan/$1';
$route['ssh/master_data']                   = 'ssh/master_data';
$route['ssh/master_data/cetak']             = 'ssh/cetak_master';
$route['ssh/cetak_master']                  = 'ssh/cetak_master';
$route['ssh/export_sipd']                   = 'ssh/export_sipd';
$route['ssh/jadwal']                        = 'ssh/jadwal';
$route['ssh/jadwal/simpan']                 = 'ssh/simpan_jadwal';
$route['ssh/jadwal/toggle/(:num)']          = 'ssh/toggle_jadwal/$1';
$route['ssh/jadwal/hapus/(:num)']           = 'ssh/hapus_jadwal/$1';
$route['ssh/detail/(:num)']                 = 'ssh/detail/$1';
$route['ssh/download/(:num)']               = 'ssh/download_lampiran/$1';
$route['ssh/download/(:num)/(:num)']        = 'ssh/download_lampiran/$1/$2';
$route['ssh/preview/(:num)']                 = 'ssh/preview_lampiran/$1';
$route['ssh/preview/(:num)/(:num)']          = 'ssh/preview_lampiran/$1/$2';
$route['ssh/api/lampiran/(:num)']           = 'ssh/api_lampiran/$1';
$route['ssh/api/surat/(:num)']              = 'ssh/api_surat/$1';
$route['ssh/api/transisi']                  = 'ssh/api_transisi_status';

// ===== Modul Standar Biaya Umum (SBU) =====
$route['sbu']                               = 'sbu/index';
$route['sbu/usulan']                        = 'sbu/usulan';
$route['sbu/surat/tambah']                  = 'sbu/surat_tambah';
$route['sbu/surat/edit/(:num)']             = 'sbu/surat_edit/$1';
$route['sbu/surat/detail/(:num)']           = 'sbu/surat_detail/$1';
$route['sbu/surat/kirim/(:num)']            = 'sbu/surat_kirim/$1';
$route['sbu/surat/hapus/(:num)']            = 'sbu/surat_hapus/$1';
$route['sbu/surat/preview/(:num)']          = 'sbu/surat_preview/$1';
$route['sbu/surat/download/(:num)']         = 'sbu/surat_download/$1';
$route['sbu/tambah']                        = 'sbu/tambah';
$route['sbu/tambah/(:num)']                 = 'sbu/tambah/$1';
$route['sbu/edit/(:num)']                   = 'sbu/edit/$1';
$route['sbu/kirim/(:num)']                  = 'sbu/kirim/$1';
$route['sbu/hapus/(:num)']                  = 'sbu/hapus/$1';
$route['sbu/verifikasi']                    = 'sbu/verifikasi';
$route['sbu/verifikasi/surat/(:num)']       = 'sbu/verifikasi_surat/$1';
$route['sbu/proses-verifikasi/(:num)']      = 'sbu/proses_verifikasi/$1';
$route['sbu/penetapan']                     = 'sbu/penetapan';
$route['sbu/proses-penetapan/(:num)']       = 'sbu/proses_penetapan/$1';
$route['sbu/master_data']                   = 'sbu/master_data';
$route['sbu/master_data/cetak']             = 'sbu/cetak_master';
$route['sbu/cetak_master']                  = 'sbu/cetak_master';
$route['sbu/export_sipd']                   = 'sbu/export_sipd';
$route['sbu/jadwal']                        = 'sbu/jadwal';
$route['sbu/jadwal/simpan']                 = 'sbu/simpan_jadwal';
$route['sbu/jadwal/toggle/(:num)']          = 'sbu/toggle_jadwal/$1';
$route['sbu/jadwal/hapus/(:num)']           = 'sbu/hapus_jadwal/$1';
$route['sbu/detail/(:num)']                 = 'sbu/detail/$1';
$route['sbu/download/(:num)']               = 'sbu/download_lampiran/$1';
$route['sbu/download/(:num)/(:num)']        = 'sbu/download_lampiran/$1/$2';
$route['sbu/preview/(:num)']                 = 'sbu/preview_lampiran/$1';
$route['sbu/preview/(:num)/(:num)']          = 'sbu/preview_lampiran/$1/$2';
$route['sbu/api/lampiran/(:num)']           = 'sbu/api_lampiran/$1';
$route['sbu/api/surat/(:num)']              = 'sbu/api_surat/$1';
$route['sbu/api/transisi']                  = 'sbu/api_transisi_status';

// ===== Master Data =====
$route['master/skpd/nomenklatur/(:num)'] = 'master/ajax_nomenklatur/$1';
$route['master/skpd']                    = 'master/skpd';
$route['master/barang']                  = 'master/barang';
$route['master/kode_barang_sipd']        = 'master/kode_barang_sipd';
$route['master/barang_sipd']             = 'master/kode_barang_sipd';
$route['master/satuan']                  = 'master/satuan';
$route['master/periode']      = 'master/periode';
$route['master/user']         = 'master/user';
$route['master/akun_belanja'] = 'master/akun_belanja';
$route['master/akun']         = 'master/akun_belanja';

// ===== Laporan =====
$route['laporan']                     = 'laporan/index';
$route['laporan/cetak']               = 'laporan/cetak';
$route['laporan/rekap/(:any)']        = 'laporan/rekap/$1';
$route['laporan/export/(:any)']        = 'laporan/export/$1';
$route['laporan/export/(:any)/(:any)'] = 'laporan/export/$1/$2';

// ===== Profile & Settings =====
$route['profile']           = 'user/profile';
$route['profile/update']    = 'user/update_profile';
$route['profile/password']  = 'user/change_password';

// ===== Dokumentasi & Pembaruan Sistem (Admin Only) =====
$route['dokumentasi']         = 'dokumentasi/index';
$route['dokumentasi/(:any)']  = 'dokumentasi/$1';

// ===== Pembaruan Sistem & Rollback (GitHub - Admin Only) =====
$route['updater']                 = 'updater/index';
$route['updater/save_settings']   = 'updater/save_settings';
$route['updater/check']           = 'updater/check';
$route['updater/pull']            = 'updater/pull';
$route['updater/rollback']        = 'updater/rollback';
$route['updater/delete_snapshot'] = 'updater/delete_snapshot';

// ===== Utilitas Sistem: Audit Log, Backup DB, Maintenance & Pengingat (Admin Only) =====
$route['sistem/audit_log']                    = 'sistem/audit_log';
$route['sistem/audit_log_export']             = 'sistem/audit_log_export';
$route['sistem/backup_db']                    = 'sistem/backup_db';
$route['sistem/backup_db_create']             = 'sistem/backup_db_create';
$route['sistem/backup_db_restore']            = 'sistem/backup_db_restore';
$route['sistem/backup_db_download/(:any)']    = 'sistem/backup_db_download/$1';
$route['sistem/backup_db_delete']             = 'sistem/backup_db_delete';
$route['sistem/maintenance']                  = 'sistem/maintenance';
$route['sistem/maintenance_save']             = 'sistem/maintenance_save';
$route['sistem/send_reminder_jadwal']         = 'sistem/send_reminder_jadwal';
$route['sistem/penandatangan']                = 'sistem/penandatangan';
$route['sistem/penandatangan_save']           = 'sistem/penandatangan_save';

// ===== Verifikasi Publik QR Code Keaslian Dokumen =====
$route['verifikasi-dokumen']                  = 'verifikasi_dokumen/index';

// ===== AJAX Endpoints =====
$route['ajax/barang/search']              = 'ajax/search_barang';
$route['ajax/bmd/search']                 = 'ajax/search_bmd';
$route['ajax/akun_belanja/search']        = 'ajax/search_akun_belanja';
$route['ajax/kode_barang_sipd/search']    = 'ajax/search_kode_barang_sipd';
$route['ajax/satuan/search']              = 'ajax/search_satuan';
$route['ajax/standar_harga/search']       = 'ajax/search_standar_harga';
$route['ajax/standar_harga/detail/(:num)']= 'ajax/detail_standar_harga/$1';
$route['ajax/standar_harga/similarity']   = 'ajax/check_standar_similarity';
$route['ajax/notif/list']                 = 'ajax/notifikasi';
$route['ajax/notif/read_all']             = 'ajax/baca_semua_notif';
$route['ajax/notif/read/(:any)']          = 'ajax/baca_notif/$1';
$route['ajax/ping_session']               = 'ajax/ping_session';
