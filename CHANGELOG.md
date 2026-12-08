# Changelog
Semua perubahan penting pada proyek **SIPA (Sistem Integrasi Perencanaan Aset) - Kabupaten Tapin** didokumentasikan dalam file ini.

Format changelog ini mengacu pada prinsip [Keep a Changelog](https://keepachangelog.com/id/1.0.0/) dan mematuhi [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.13.9] - 2026-12-09

### 🔒 Ditingkatkan Keamanannya (Security / Changed)
- **Menonaktifkan Tombol & Akses Kirim WhatsApp untuk User Level SKPD ([`application/views/ssh/detail.php`](application/views/ssh/detail.php), [`application/views/templates/footer.php`](application/views/templates/footer.php), [`application/controllers/Wa.php`](application/controllers/Wa.php)):**
  - Menyembunyikan tombol **Hubungi via WA** dan **Draf Notif WA** pada halaman detail usulan SSH/SBU serta tidak memuat modal global WhatsApp (`wa_modal.php`) bagi pengguna ber-role `skpd` dan `operator_skpd`.
  - Membatasi seluruh endpoint controller `Wa.php` (`ajax_prepare`, `ajax_send_gateway`, dll.) di sisi server khusus untuk role `admin`, `verifikator`, `penetap`, dan `pimpinan` (HTTP 403 bagi SKPD).

## [2.13.8] - 2026-12-09

### 🔧 Diperbaiki (Fixed)
- **Perbaikan Total Nilai Usulan `Rp 0` pada Notifikasi Bot Telegram ([`application/models/Ssh_model.php`](application/models/Ssh_model.php), [`application/libraries/Telegram_service.php`](application/libraries/Telegram_service.php)):**
  - Menghitung akumulasi `harga_usulan` seluruh rincian item di dalam surat (`$surat->total_nominal`) pada method `kirimSurat()` sebelum mengirim notifikasi ke Telegram.
  - Menambahkan *fallback* query otomatis `COALESCE(SUM(harga_usulan), 0)` langsung di `Telegram_service::sendSuratNotification()` bila properti `total_nominal` belum terisi, serta memperbaiki tautan detail item pada `sendItemNotification()`.

## [2.13.7] - 2026-12-08

### 🔧 Diperbaiki & Disinkronkan (Fixed)
- **Sinkronisasi Penuh Fungsi Edit Pengguna, Role & Hirarki Pengelompokan Hak Akses Menu ([`application/models/User_model.php`](application/models/User_model.php), [`application/controllers/Master.php`](application/controllers/Master.php), [`application/views/master/user.php`](application/views/master/user.php), [`application/views/templates/header.php`](application/views/templates/header.php)):**
  - **Perbaikan Preset Verifikator BKAD:** Menambahkan `ssh` & `sbu` pada preset *Verifikator* serta normalisasi otomatis di sisi klien & server (`normalizePermissionsForRole`) apabila `verifikasi_standar`, `penetapan_standar`, atau `jadwal_standar` dipilih agar submenu SSH/SBU tidak hilang atau terkena error 403.
  - **Sinkronisasi Role `penetap` di Sidebar RKBMD:** Menambahkan role `penetap` pada daftar akses modul RKBMD di `header.php` agar sesuai dengan default role di `Auth.php` dan preset *Penetap & Pimpinan*.
  - **Kompatibilitas Checklist Otomatis per Role:** Saat memilih/mengubah Role di modal Tambah/Edit Pengguna, checkbox modul yang tidak berlaku untuk role tersebut otomatis dinonaktifkan (*disabled*) dengan tooltip penjelasan, dan hanya modul yang valid yang disimpan ke database.
  - **Tampilan Default Role Saat Edit Pengguna (`menu_permissions = NULL`):** User yang belum memiliki custom permission kini otomatis menampilkan checklist hak akses bawaan role-nya (disertai banner info *Hak Akses Bawaan Role*), bukan lagi tampil kosong `0 / N`.

## [2.13.6] - 2026-12-08

### 🚀 Ditambahkan (Added)
- **Fitur Restore Database MySQL Murni PHP Tanpa Shell ([`application/controllers/Sistem.php`](application/controllers/Sistem.php), [`application/views/sistem/backup_db.php`](application/views/sistem/backup_db.php), [`application/config/routes.php`](application/config/routes.php)):**
  - **Restore 1-Klik dari Arsip Server:** Tombol **Restore** langsung pada setiap baris daftar arsip `.sql.gz` / `.sql` di halaman **Backup & Restore DB** (`/sistem/backup_db`).
  - **Upload & Restore File SQL:** Modal unggah berkas `.sql` atau `.sql.gz` langsung dari komputer lokal.
  - **Proteksi Berlapis Anti Kehilangan Data:** Wajib mengetik konfirmasi **`RESTORE`** dan memasukkan **Password Administrator**, otomatis membuat **Safety Backup** (`db_pre_restore_...sql.gz`) sebelum menimpa tabel, serta eksekusi *streaming* per pernyataan SQL yang aman terhadap karakter petik dan berkas besar.

## [2.13.5] - 2026-12-08

### ✨ Diubah & Diperketat (Changed / Security)
- **Penyesuaian Format Upload Berkas Pendukung Usulan SSH & SBU ([`application/libraries/Ssh_service.php`](application/libraries/Ssh_service.php), [`application/core/Standar_harga_controller.php`](application/core/Standar_harga_controller.php), [`application/views/ssh/usulan_form.php`](application/views/ssh/usulan_form.php), [`application/config/mimes.php`](application/config/mimes.php)):**
  - **Surat Usulan Resmi (`file_surat`):** Dikunci khusus format **`.pdf`** baik di frontend maupun di validasi backend (maks. 5 MB).
  - **Bukti Survei 1, 2, 3 (`file_lampiran`):** Menambahkan dukungan format gambar modern **`.webp`** (beserta pendaftaran MIME `image/webp` di `mimes.php`) dan menghapus format `.docx`, `.doc`, `.xlsx`, `.xls` sehingga seluruh bukti survei (**`PDF, JPG, JPEG, PNG, WEBP`**) 100% mendukung pratinjau langsung (*Inline Preview*) di browser.

## [2.13.4] - 2026-12-08

### ✨ Diubah (Changed)
- **Penyesuaian Nama Resmi Aplikasi Menjadi `SIPA — Sistem Integrasi Perencanaan Aset`:**
  - Memperbarui kepanjangan resmi aplikasi secara konsisten pada [`application/config/config.php`](application/config/config.php), halaman autentikasi (`login.php`, `register.php`, `reset_password.php`), cetakan katalog resmi (`cetak_master.php`), halaman verifikasi QR dokumen (`dokumen_publik.php`), template pesan notifikasi (`Whatsapp.php` & `Telegram_service.php`), serta dokumentasi (`README.md` & `CHANGELOG.md`).

## [2.13.3] - 2026-12-08

### ✨ Disempurnakan (Improved)
- **Tata Letak Cetak Buku Katalog SSH & SBU — Penandatanganan Cerdas, Kop Lanjutan & Penomoran Halaman Antar Jilid ([`application/views/ssh/cetak_master.php`](application/views/ssh/cetak_master.php)):**
  - **Blok Tanda Tangan Otomatis di Jilid Terakhir:** Pada cetak per jilid, blok tanda tangan & QR Verifikasi secara default hanya tampil pada jilid terakhir, sementara jilid sebelumnya menampilkan catatan *"Bersambung ke Jilid berikutnya..."*. Tersedia switch **Tampilkan Blok Tanda Tangan** di toolbar cetak bila ingin menampilkan tanda tangan di setiap jilid.
  - **Kop Surat Penuh (Jilid 1) & Header Ringkas Lanjutan (Jilid 2+):** Kop surat lengkap otomatis tampil di Jilid 1, sedangkan Jilid 2+ menampilkan header ringkas lanjutan (dapat diubah melalui switch **Tampilkan Kop Surat Penuh**).
  - **Penomoran Halaman Berkesinambungan (`@page`):** Menampilkan footer cetak resmi di setiap halaman A4 Landscape (*Katalog Resmi SSH/SBU* di kiri bawah & `Halaman X` di kanan bawah) lengkap dengan input **Mulai No. Halaman** di toolbar agar penomoran antar jilid menyambung rapi saat dijilid menjadi buku.

## [2.13.2] - 2026-12-08

### 🚀 Ditambahkan (Added)
- **Logo Kabupaten Tapin & Pengaturan Kop Surat Dinamis pada Cetakan Resmi ([`application/helpers/app_helper.php`](application/helpers/app_helper.php), [`application/controllers/Sistem.php`](application/controllers/Sistem.php), [`application/views/sistem/penandatangan.php`](application/views/sistem/penandatangan.php), [`application/views/ssh/cetak_master.php`](application/views/ssh/cetak_master.php), [`application/views/laporan/cetak_rekap.php`](application/views/laporan/cetak_rekap.php)):**
  - Menyematkan logo Kabupaten Tapin (`assets/img/logo_tapin.png`) secara otomatis di sisi kiri kop surat cetakan **Master Data SSH**, **Master Data SBU**, dan **Laporan Rekapitulasi** dengan tata letak proporsional.
  - Memperluas halaman **Administrasi → Pengaturan & Integrasi → Kop & Penandatangan** (`/sistem/penandatangan`) untuk mengunggah/mengganti logo kop surat kustom (PNG/JPG/WEBP maks. 2 MB), tombol reset ke logo default, toggle tampil/sembunyi logo, serta pengeditan teks kop surat (Instansi Baris 1 & 2, Alamat, Website/Email) lengkap dengan **live preview** dokumen cetak.

## [2.13.1] - 2026-12-08

### 🚀 Ditambahkan (Added)
- **Pengaturan Penandatangan Dokumen Resmi Dinamis ([`application/controllers/Sistem.php`](application/controllers/Sistem.php), [`application/views/sistem/penandatangan.php`](application/views/sistem/penandatangan.php), [`application/helpers/app_helper.php`](application/helpers/app_helper.php)):**
  - Menu baru **Administrasi → Pengaturan & Integrasi → Penandatangan Dokumen** (`/sistem/penandatangan`) untuk mengubah Kota/Tempat, Jabatan Baris 1 & 2, Nama Lengkap & Gelar, Pangkat/Golongan (opsional), dan NIP lengkap dengan **live preview** blok tanda tangan.
  - Otomatis diterapkan pada cetakan **Master Data SSH**, **Master Data SBU**, dan **Laporan Rekapitulasi** (`cetak_master.php` & `cetak_rekap.php`).
- **Cetak Katalog Master SSH & SBU Per Jilid / Rentang ([`application/core/Standar_harga_controller.php`](application/core/Standar_harga_controller.php), [`application/views/ssh/master_index.php`](application/views/ssh/master_index.php), [`application/views/ssh/cetak_master.php`](application/views/ssh/cetak_master.php)):**
  - Mendukung pencetakan data di atas 1.000 item secara bertahap **per Jilid** (mis. *Jilid 1: Item 1–1.000*, *Jilid 2: Item 1.001–2.000*, dst. hingga seluruh item selesai) dengan penomoran urut berkesinambungan, dropdown pindah jilid + tombol Sebelumnya/Berikutnya di toolbar cetak, dan informasi Jilid di kop metadata.
- **Popout Alert Proses & Notifikasi Hasil Global (SweetAlert2) ([`assets/js/app.js`](assets/js/app.js), [`application/views/updater/index.php`](application/views/updater/index.php)):**
  - Menampilkan dialog popout *loading* (`Sedang Memproses...`) secara otomatis pada setiap pengiriman form `POST`, proses *GitHub Updater*, serta toast popout saat mengunduh ekspor Excel/CSV/Backup DB.
  - Menampilkan seluruh pesan hasil proses (`flash_alert`) sebagai popout SweetAlert2 yang jelas terlihat.

## [2.13.0] - 2026-12-07

### 🚀 Ditambahkan (Added)
- **Perluasan Keamanan Cloudflare Turnstile ke Halaman Publik ([`application/controllers/Register.php`](application/controllers/Register.php), [`application/views/auth/register.php`](application/views/auth/register.php), [`application/controllers/Forgot_password.php`](application/controllers/Forgot_password.php), [`application/views/auth/forgot_password.php`](application/views/auth/forgot_password.php)):**
  - Menerapkan verifikasi anti-bot Cloudflare Turnstile pada halaman Pendaftaran Mandiri (`/register`) dan Lupa Password (`/forgot-password`) dengan fallback otomatis ke captcha matematika apabila Turnstile sedang dinonaktifkan.
- **Modul Utilitas Sistem & Tata Kelola Audit ([`application/controllers/Sistem.php`](application/controllers/Sistem.php), [`application/views/sistem/`](application/views/sistem/audit_log.php)):**
  - **Monitoring Audit Log (`/sistem/audit_log`):** Antarmuka pemantauan `log_aktivitas` lengkap dengan statistik KPI, filter pencarian/aksi/modul/rentang tanggal, pagination, serta **Export CSV** (UTF-8 BOM) untuk keperluan audit Inspektorat/BPK.
  - **Backup & Download Database MySQL Tanpa Shell (`/sistem/backup_db`):** Ekspor seluruh tabel database ke format terkompresi `.sql.gz` menggunakan PHP MySQLi murni (tanpa `exec`/`mysqldump`), rotasi otomatis 10 arsip terakhir di `application/backups/db/`, serta fitur unduh dan hapus arsip.
  - **Mode Pemeliharaan (`/sistem/maintenance` & [`MY_Controller.php`](application/core/MY_Controller.php)):** Toggle aktivasi *Maintenance Mode* (HTTP 503 dengan pesan & estimasi selesai khusus bagi pengguna non-admin, sementara Administrator tetap memiliki akses penuh disertai banner pengingat di top content).
  - **Pengingat Jadwal Akan Tutup:** Daftar SKPD yang masih memiliki usulan berstatus `Draft` atau `Direvisi` menjelang penutupan jadwal, lengkap dengan pengiriman pengingat 1-klik ke **Notifikasi In-App Operator SKPD** dan **Ringkasan Bot Telegram BKAD**.
- **QR Code Verifikasi Keaslian Dokumen Cetak ([`application/helpers/app_helper.php`](application/helpers/app_helper.php), [`application/controllers/Verifikasi_dokumen.php`](application/controllers/Verifikasi_dokumen.php), [`application/views/verifikasi/dokumen_publik.php`](application/views/verifikasi/dokumen_publik.php)):**
  - Menyematkan blok QR Code bertanda tangan HMAC-SHA256 pada cetakan resmi Katalog Master SSH/SBU (`cetak_master.php`) dan Laporan Rekapitulasi (`cetak_rekap.php`), terhubung ke halaman validasi publik `/verifikasi-dokumen`.
- **Timeline Pelacakan Progres Usulan (*Tracking Resi*) ([`application/views/templates/tracking_timeline.php`](application/views/templates/tracking_timeline.php), [`application/views/ssh/surat_detail.php`](application/views/ssh/surat_detail.php), [`application/views/rkbmd/detail.php`](application/views/rkbmd/detail.php)):**
  - Menampilkan stepper progres visual (`Draft → Diajukan → Diverifikasi → Ditetapkan` / `Direvisi` / `Ditolak`) beserta tanggal tiap tahapan pada halaman detail surat usulan SSH/SBU dan detail RKBMD.

### ✨ Diubah & Dibersihkan (Refactored / Cleaned)
- **Penyatuan Duplikasi Controller SSH & SBU ([`application/core/Standar_harga_controller.php`](application/core/Standar_harga_controller.php), [`application/controllers/Ssh.php`](application/controllers/Ssh.php), [`application/controllers/Sbu.php`](application/controllers/Sbu.php)):**
  - Memusatkan ~1.380 baris logika bersama ke base controller abstrak `Standar_harga_controller` agar pemeliharaan dan perbaikan bug SSH & SBU selalu sinkron.
- **Pembersihan Berkas Sisa:** Menghapus berkas kosong `application/controllers/Auth.php` (0 byte) dan duplikat `application/views/rkbmd/cetak_pengadaan(1).php`.

## [2.12.0] - 2026-12-07

### 🛡️ Ditambahkan (Security / Added)
- **Integrasi Keamanan Anti-Bot Cloudflare Turnstile pada Halaman Login ([`application/libraries/Turnstile_service.php`](application/libraries/Turnstile_service.php), [`application/controllers/Login.php`](application/controllers/Login.php), [`application/views/auth/login.php`](application/views/auth/login.php), [`application/controllers/Master.php`](application/controllers/Master.php), [`application/views/master/user.php`](application/views/master/user.php)):**
  - **Verifikasi Server-Side Resmi (`siteverify`):** Memvalidasi token `cf-turnstile-response` ke `https://challenges.cloudflare.com/turnstile/v0/siteverify` via PHP `cURL` dengan dukungan deteksi IP asli di balik proxy Cloudflare (`HTTP_CF_CONNECTING_IP`) dan pesan galat ramah bahasa Indonesia.
  - **Widget Adaptif di Halaman Login:** Merender widget Cloudflare Turnstile berbahasa Indonesia dengan validasi pra-submit di sisi klien. Bila Turnstile nonaktif, captcha matematika fallback (setelah 3 kali gagal) tetap berfungsi otomatis.
  - **Pengaturan Dinamis Tanpa Edit Kode (Anti Lockout):** Administrator dapat mengaktifkan/menonaktifkan Turnstile, mengisi **Site Key**, **Secret Key** (tersimpan tersembunyi di `ex_settings`), dan memilih tema widget (`Light`/`Auto`/`Dark`) melalui **Manajemen Pengguna → Pengaturan Sesi & Keamanan → Tab Cloudflare Turnstile**. Sistem otomatis menonaktifkan proteksi bila Site Key atau Secret Key belum lengkap agar admin tidak pernah terkunci.

## [2.11.1] - 2026-12-07

### 🛡️ Ditingkatkan Keamanannya (Security / Changed)
- **Migrasi Modul Pembaruan Sistem ke Mode Aman Tanpa Shell — GitHub REST API + ZIP + Auto Backup Snapshot ([`application/controllers/Updater.php`](application/controllers/Updater.php), [`application/views/updater/index.php`](application/views/updater/index.php), [`application/config/routes.php`](application/config/routes.php), [`.gitignore`](.gitignore)):**
  - **Tanpa `proc_open` / `exec` / `shell_exec`:** Seluruh proses pengecekan update, pengunduhan arsip ZIP, dan rollback kini berjalan menggunakan ekstensi PHP standar **`cURL`** dan **`ZipArchive`**, sehingga fungsi shell di `php.ini` VPS tetap dapat dinonaktifkan sepenuhnya.
  - **Auto Backup Snapshot Lokal:** Sebelum menerapkan update baru, sistem otomatis mengarsipkan kode aplikasi aktif ke `application/backups/releases/` (dilindungi `.htaccess` + `index.html`, rotasi otomatis maksimal 5 snapshot terakhir) untuk rollback instan 1-klik.
  - **Rollback Ganda:** Mendukung pemulihan dari **Backup Snapshot Lokal** maupun **Commit Spesifik GitHub** langsung melalui API zipball.
  - **Proteksi Path Sensitif & Anti Zip-Slip:** File/direktori `database.php`, `database.local.php`, `.env`, `.htaccess`, `.git/`, `uploads/`, `application/logs/`, `application/cache/`, dan `application/backups/` dikecualikan secara ketat agar tidak pernah tertimpa.
  - **Pengaturan Repositori Fleksibel:** Mendukung perubahan `owner/repo`, `branch`, serta input opsional *Fine-grained Personal Access Token* (read-only) untuk repositori GitHub *private*.

## [2.11.0] - 2026-12-07

### 🚀 Ditambahkan (Added)
- **Modul Pembaruan Sistem & Rollback GitHub untuk VPS ([`application/controllers/Updater.php`](application/controllers/Updater.php), [`application/views/updater/index.php`](application/views/updater/index.php), [`application/config/routes.php`](application/config/routes.php)):**
  - **Cek & Tarik Pembaruan Tanpa SSH (`/updater`):** Memungkinkan Administrator menarik update kode aplikasi langsung dari repositori GitHub (`git fetch` & `git pull --ff-only`) melalui antarmuka web tanpa perlu login ke server VPS.
  - **Fitur Rollback Multi-Versi & Rollback Cepat:** Menampilkan 20 riwayat commit terakhir lengkap dengan tombol **Rollback** ke versi sebelumnya apabila ditemukan bug, tombol **Rollback Cepat** ke commit sebelum update terakhir, serta tombol **Ke Terbaru** untuk kembali ke HEAD remote setelah perbaikan di-push.
  - **Proteksi Keamanan Berlapis:** Khusus `Admin_Controller`, wajib verifikasi ulang **password administrator** untuk aksi *Pull* dan *Rollback*, mekanisme *lock file* anti-eksekusi ganda, sanitasi token URL, opsi *auto-stash* jika terdapat perubahan lokal, deteksi otomatis file migrasi `.sql` yang berubah, pembersihan `opcache_reset()`, serta log audit riwayat eksekusi (`application/logs/updater_history.json` & `log_aktivitas`).
  - **Console Output Terminal Live:** Menampilkan output eksekusi Git secara transparan langsung di halaman admin.

### ✨ Diubah (Changed)
- **Penataan Ulang Side Menu Collapsible / Accordion ([`application/views/templates/header.php`](application/views/templates/header.php), [`assets/css/app.css`](assets/css/app.css), [`assets/js/app.js`](assets/js/app.js)):**
  - Mengelompokkan ulang menu navigasi sidebar menjadi grup collapsible yang rapi (*RKBMD*, *Standar Harga (SSH)*, *Standar Biaya (SBU)*, *Master Data*, *Pengaturan & Integrasi*, serta *Sistem & Pemeliharaan*).
  - Menggabungkan menu *Verifikasi Usulan RKBMD* ke dalam grup *RKBMD* agar konsisten dengan modul SSH & SBU, sekaligus mempertahankan akses 1-klik bagi role `verifikator`.
  - Grup menu yang sedang aktif terbuka otomatis dengan highlight indikator, garis hierarki submenu, serta penyesuaian mobile drawer agar klik tombol grup tidak menutup sidebar.

## [2.10.2] - 2026-10-13

### 🚀 Ditambahkan (Added)
- **Fitur Pembersihan Data & Reset Uji Coba Berbasis Password Dinamis ([`application/controllers/Master.php`](application/controllers/Master.php), [`application/models/Ssh_model.php`](application/models/Ssh_model.php), [`application/views/master/pembersihan.php`](application/views/master/pembersihan.php)):**
  - **Pembersihan Massal & Per Kategori:** Mendukung pembersihan massal seluruh modul per tahun anggaran (misal: Tahun Anggaran 2028 untuk data uji coba) maupun per kategori spesifik (*Standar Satuan Harga / SSH Saja* atau *Standar Biaya Umum / SBU Saja*).
  - **Penghapusan Berjenjang Bersih (Clean Cascade):** Menghapus seluruh berkas surat pengantar (`standar_harga_surat`), rincian item usulan (`standar_harga_usulan`), berkas lampiran fisik di server (`uploads/ssh_sbu/` meliputi berkas surat PDF dan bukti survei 1, 2, 3), log audit aktivitas (`standar_harga_log`), serta opsi checkbox untuk ikut membersihkan katalog master standar harga (`ref_standar_harga`).
  - **Proteksi Password Dinamis Waktu Server (Dynamic Sudo-Mode):** Mewajibkan verifikasi kode keamanan dinamis rahasia berbasis waktu server dengan toleransi transisi pergantian jam &plusmn;1 jam, memastikan hanya Administrator sah yang memegang akses yang dapat mengeksekusi.
  - **Guardrail Konfirmasi Teks & SweetAlert2:** Mewajibkan pengetikan teks konfirmasi eksplisit (`HAPUS-[TAHUN]`) dan peringatan modal sebelum eksekusi dimulai.
  - **Live Metric Counter Realtime:** Statistik dampak berkas yang akan dihapus dihitung seketika via AJAX (`/master/ajax_pembersihan_stats`) saat Admin mengubah pilihan Tahun atau Kategori.
  - **Akses Cepat di Toolbar:** Menyediakan tombol *"Bersihkan Data Uji Coba"* langsung di header halaman Penetapan SSH/SBU ([`penetapan_index.php`](application/views/ssh/penetapan_index.php)) dan Master Data ([`master_index.php`](application/views/ssh/master_index.php)) serta menu khusus di Sidebar Admin.
- **Widget Jam Server Real-Time pada Top Bar ([`application/views/templates/header.php`](application/views/templates/header.php), [`application/views/templates/footer.php`](application/views/templates/footer.php), [`assets/js/app.js`](assets/js/app.js)):**
  - Menampilkan jam server aktif dalam zona waktu **WITA** (GMT+8 / Asia/Makassar) di samping pemilih tahun anggaran pada top bar.
  - Sinkronisasi presisi setiap detik berbasis delta waktu klien tanpa membebani request jaringan server, memudahkan pengguna memantau waktu server yang akurat.

### 🔧 Diperbaiki (Fixed)
- **Sinkronisasi Filter Tahun Anggaran & Summary Counts Modul Penetapan SSH & SBU ([`application/controllers/Ssh.php`](application/controllers/Ssh.php), [`application/controllers/Sbu.php`](application/controllers/Sbu.php), [`application/models/Ssh_model.php`](application/models/Ssh_model.php), [`application/views/ssh/penetapan_index.php`](application/views/ssh/penetapan_index.php)):**
  - **Filter Tahun pada Kartu Statistik (`getSummaryCounts`):** Menambahkan filter `tahun_anggaran` aktif pada pemanggilan `getSummaryCounts()`, menyelesaikan masalah munculnya sisa 3 berkas SSH dan 2 berkas SBU dari data sampel bawaan TA 2026 saat membuka dashboard penetapan TA 2028.
  - **Default Filter Tahun Anggaran Controller Penetapan:** Mengikat parameter filter tahun anggaran secara konsisten ke tahun anggaran aktif (`get_tahun_anggaran()`) di method `penetapan()`, `usulan()`, dan `verifikasi()` pada controller `Ssh.php` dan `Sbu.php`.
  - **Penanganan Status Fleksibel pada `getUsulanPenetapan`:** Memperbaiki logika query builder agar parameter status kosong (`?status=`) atau `all` menampilkan seluruh usulan sesuai tahun anggaran berkenaan tanpa memaksakan status `Diverifikasi`.
  - **Preservasi Parameter Tahun pada View Penetapan:** Menyematkan parameter `&tahun=` pada link kartu ringkasan status serta elemen `<input type="hidden" name="tahun">` pada formulir pencarian di `penetapan_index.php`.

## [2.10.1] - 2026-10-12

### 🔧 Diperbaiki (Fixed)
- **Penanganan Variabel Tahun Anggaran pada Verifikasi SSH & SBU ([`application/controllers/Ssh.php`](application/controllers/Ssh.php), [`application/controllers/Sbu.php`](application/controllers/Sbu.php)):**
  - Mengatasi galat PHP `Severity: Warning --> Undefined variable $thAktif` pada pemanggilan `getSummaryCountsSurat()` di method `verifikasi()`.
  - Inisialisasi variabel `$thAktif` terintegrasi dengan fungsi global `get_tahun_anggaran()`, mendukung query string filter `?tahun=`, dan diteruskan secara presisi ke view template.
- **Navigasi Hash Tab & Deep Linking Halaman Dokumentasi ([`application/views/dokumentasi/index.php`](application/views/dokumentasi/index.php), [`application/controllers/Dokumentasi.php`](application/controllers/Dokumentasi.php)):**
  - Menyempurnakan pembukaan langsung tab dokumentasi via URL hash (`http://localhost:8000/dokumentasi#panduan`) dengan mekanisme tab switcher mandiri berbasis manipulasi class DOM langsung (`active`, `fw-bold`, `show active`), menghilangkan ketergantungan sepihak pada waktu pemuatan CDN Bootstrap JS.
  - Menambahkan multi-stage trigger: inisialisasi instan saat parse script, event `DOMContentLoaded`, `window.onload`, dan `window.onhashchange`.
  - Menyematkan elemen jangkar fisik `<span id="panduan">`, `<span id="changelog">`, `<span id="sistem">`, dan `<span id="readme">` di setiap tab pane.
  - Normalisasi query parameter server-side `?tab=panduan` dan `?tab=tab-panduan` pada controller `Dokumentasi.php`.
- **Penyelesaian Galat CSRF "The action you have requested is not allowed" ([`index.php`](index.php), [`application/config/config.php`](application/config/config.php), [`application/views/master/telegram_settings.php`](application/views/master/telegram_settings.php), [`assets/js/app.js`](assets/js/app.js)):**
  - **Deteksi HTTPS Reverse Proxy & Cloudflare:** Menginisialisasi `$_SERVER['HTTPS'] = 'on'` di `index.php` jika terdeteksi header proxy Cloudflare/Nginx (`HTTP_X_FORWARDED_PROTO`, `HTTP_CF_VISITOR`, `HTTP_X_FORWARDED_SSL`), memastikan cookie keamanan CSRF tidak tertolak di server VPS.
  - **Stabilisasi Token CSRF pada Aksi AJAX (`csrf_regenerate = FALSE`):** Menyetel konfigurasi regenerasi CSRF menjadi `FALSE` pada `config.php`, mencegah token pada formulir menjadi hangus/kedaluwarsa setelah pengguna mengklik tombol *Deteksi Chat ID Otomatis* atau *Kirim Pesan Uji Coba*.
  - **Sinkronisasi Input Tersembunyi Form Sebelum Submit:** Menambahkan listener submit dan helper sinkronisasi pada `telegram_settings.php` serta `app.js` untuk memastikan nilai token CSRF selalu diperbarui sebelum data form dikirim ke server.

## [2.10.0] - 2026-10-12

### 🚀 Ditambahkan (Added)
- **Modul & Layanan Notifikasi Otomatis Bot Telegram (`Telegram_service.php`):**
  - **Layanan Notifikasi Terintegrasi (`application/libraries/Telegram_service.php`):**
    - Mengirim notifikasi otomatis seketika (*real-time*) ke Admin BKAD atau Grup Tim Verifikator Telegram setiap kali operator SKPD mengirimkan berkas usulan SSH maupun SBU ke BKAD.
    - Format pesan ramah dan terstruktur (HTML) mencakup: Nama SKPD Pengusul, Nomor Surat Usulan, Tanggal, Operator, Jumlah Rincian Item, Total Nilai Usulan, Perihal, Catatan SKPD, serta *direct link* untuk verifikator langsung membuka dan menelaah berkas usulan di SIPA.
    - Mendukung pengiriman ke beberapa Chat ID sekaligus (pribadi maupun ID Grup seperti `-100...`) yang dipisahkan dengan koma.
    - Dilengkapi *fallback* koneksi cURL dengan timeout aman (5-8 detik) dan penanganan kesalahan *non-blocking*, memastikan proses pengiriman usulan oleh SKPD tidak akan pernah terhambat sekalipun terjadi gangguan jaringan ke server Telegram.
    - Penamaan class `Telegram_service` mencegah tabrakan nama (*class collision*) dengan Controller `Telegram`, mengatasi kendala `Unable to locate the specified class: Session.php`.
  - **Halaman Pengaturan Bot Telegram (`application/controllers/Telegram.php` & `application/views/master/telegram_settings.php`):**
    - Halaman konfigurasi khusus Administrator di menu **Integrasi & Sistem > Notifikasi Telegram** (`/telegram/settings`).
    - Pengaturan Switch Aktif/Nonaktif notifikasi, Token Bot API Telegram, dan Chat ID / ID Grup penerima.
    - Tombol *Toggle Visibility* untuk melihat atau menyembunyikan Bot Token.
    - Tombol interaktif **Kirim Pesan Uji Coba (Test Bot)** berbasis AJAX dan SweetAlert2 untuk memverifikasi sambungan token dan chat ID secara langsung tanpa harus menunggu kiriman usulan SKPD.
    - Fitur **Deteksi Chat ID Otomatis** (`ajax_detect_chat` via Telegram `getUpdates` API) untuk memindai pesan masuk dan memasang Chat ID pengguna/grup ke form secara otomatis dalam satu klik.
    - Penanganan cerdas error `Bad Request: chat not found` dengan penjelasan interaktif mengenai kewajiban mengklik tombol **START** di bot sebelum pesan dapat dikirim.
    - Dilengkapi panduan praktis 4 langkah pembuatan bot melalui `@BotFather` dan cara mendapatkan Chat ID pribadi (`@userinfobot`) maupun ID Grup Tim Verifikator (`@getidsbot`).
  - **Pemicu Otomatis pada Alur Usulan (`application/models/Ssh_model.php`):**
    - Notifikasi Telegram dipicu secara otomatis saat SKPD mengirimkan Surat Usulan SSH/SBU via `kirimSurat()`.
    - Pemicu cadangan pada pengiriman usulan individu via `kirimUsulan()`.
  - **Navigasi Sidebar (`application/views/templates/header.php`):**
    - Menambahkan menu **Notifikasi Telegram** di bawah menu *Integrasi WhatsApp* untuk kemudahan akses Admin BKAD.
- **Redesain Modern Tampilan Halaman Login SIPA ([`application/views/auth/login.php`](application/views/auth/login.php)):**
  - **Tipografi & Estetika Visual Modern:** Mengadopsi Google Font **Plus Jakarta Sans** dengan palet warna *Deep Oceanic Navy* dan *ambient glowing mesh gradient overlay* yang elegan dan berstandar portal pemerintahan modern.
  - **Banner Identitas Resmi Pemkab Tapin:** Panel kiri dengan lambang resmi **Kabupaten Tapin** (`assets/img/logo_tapin.png`), logo SIPA, subtitle resmi BKAD Kabupaten Tapin, dan kartu fitur mini transparan (*glassmorphism*) untuk modul SSH/SBU, RKBMD, dan Notifikasi Multi-Kanal. Lambang daerah juga disematkan responsif pada header jadwal dan modal bantuan.
  - **Optimalisasi Digital Countdown Jadwal Pengusulan:** Desain kartu waktu hitung mundur digital yang lebih bersih, proporsional, dan adaptif dengan animasi denyut otomatis pada batas waktu genting (*urgent state*).
  - **Peningkatan UX Form Autentikasi & Penyempurnaan Simetri Input:** Kolom Username, Password, dan Dropdown Tahun Anggaran distandardisasi dengan tinggi proporsional 58px dan *leading icons*. Memperbaiki kalkulasi padding vertikal (`padding-top: 1.625rem; padding-bottom: 0.625rem; padding-left: 44px`) dan transformasi floating label (`left: 44px; transform: scale(0.80) translateY(-0.6rem)`) sehingga label dan teks pilihan Tahun Anggaran tidak lagi bertabrakan (*overlap*), memiliki margin simetris atas-bawah, serta sejajar horizontal dengan rapi.
  - **Modal Layanan Bantuan Operator SKPD:** Menambahkan modal pop-up kontak bantuan cepat (*helpdesk WhatsApp BKAD, Telegram Bot, dan lokasi kantor pelayanan*) untuk mempermudah operator SKPD yang mengalami kendala akun.
- **Fitur Smart Similarity Check & Guardrail Pencegahan Duplikasi Usulan SSH/SBU ([`application/views/ssh/usulan_form.php`](application/views/ssh/usulan_form.php), [`application/controllers/Ajax.php`](application/controllers/Ajax.php), [`application/models/Ssh_model.php`](application/models/Ssh_model.php)):**
  - **Deteksi Real-Time Item Mirip di Master Data (`findSimilarMasterByUraian`):** Ketika operator SKPD memilih mode "Input Item Baru" dan mengetik Uraian Barang (minimal 3 karakter), sistem secara otomatis melakukan pencarian kemiripan (*fuzzy search*) ke database Katalog Master Standar Harga tahun sebelumnya (`ref_standar_harga`).
  - **Banner Peringatan Interaktif:** Menampilkan peringatan kontekstual lengkap dengan informasi nama item, spesifikasi, satuan standar, harga acuan lama, dan tahun anggaran jika terdeteksi item serupa.
  - **Tombol Alihkan ke Penyesuaian Harga (1-Click Switch):** Operator dapat langsung mengklik *"Alihkan ke Penyesuaian Harga"*. Sistem secara instan mengalihkan mode form ke acuan master, mengisi otomatis kode barang SIPD, uraian, spesifikasi, satuan, kategori, dan rekening belanja SIPD, lalu memfokuskan kursor ke kolom harga baru agar riwayat historis harga di BKAD tetap utuh dan terhindar dari pembuatan item ganda.
  - **Guardrail Submission (SweetAlert2 Konfirmasi Interaktif):** Jika peringatan saat mengetik diabaikan dan operator menekan tombol *Simpan Usulan*, sistem menampilkan dialog konfirmasi interaktif untuk memilih antara mengalihkan ke Penyesuaian Harga atau tetap menyimpan sebagai Item Baru (jika barang yang dimaksud benar-benar memiliki spesifikasi/merek baru).
- **Pengaturan Fleksibel Input Manual Kode Rekening Belanja SIPD RI ([`application/controllers/Master.php`](application/controllers/Master.php), [`application/views/master/akun_belanja.php`](application/views/master/akun_belanja.php), [`application/views/ssh/usulan_form.php`](application/views/ssh/usulan_form.php)):**
  - **Kontrol Sistem oleh Administrator BKAD:** Menambahkan pengaturan terpusat (`allow_manual_rekening_sipd`) di menu **Master Data > Akun Belanja SIPD RI** (`/master/akun_belanja`), dilengkapi badge status (*Aktif* / *Dinonaktifkan*) dan modal switch toggle interaktif.
  - **Mode Nonaktif (Standar Disiplin Data SIPD):** Tombol `[ Manual ]` dan kolom isian bebas di form usulan SSH/SBU disembunyikan. Operator SKPD diwajibkan memilih rekening belanja dari katalog referensi resmi SIPD RI, menjamin validitas dan kepatuhan kode saat diekspor ke template upload SIPD RI.
  - **Mode Aktif (Fleksibilitas Tambahan):** Mengaktifkan kembali tombol `[ 🖊 Manual ]` dan isian manual kode rekening belanja bagi operator SKPD jika terdapat kode rekening baru yang belum sempat diimpor ke master data atau memerlukan format multi-kode koma.
  - **Transisi Seamless pada Formulir:** Nilai `kode_rekening` dan `nama_rekening` tetap tersimpan dan terkirim dengan aman via input tersembunyi (*hidden inputs*) saat mode manual dinonaktifkan tanpa mengganggu kerja fungsi autocomplete Select2.
- **Penyempurnaan Halaman Dokumentasi Terpadu & Diagnostik Sistem v2.10.0 ([`application/controllers/Dokumentasi.php`](application/controllers/Dokumentasi.php), [`application/views/dokumentasi/index.php`](application/views/dokumentasi/index.php)):**
  - **16 Kartu Panduan Modul Kedinasan Lengkap:** Restrukturisasi total tab *"Panduan Fitur & Alur Modul"* menjadi 16 kartu interaktif ber-indikator warna yang komprehensif, mencakup: Modul SSH, SBU, RKBMD, Notifikasi Bot Telegram, Notifikasi WhatsApp, Surat Usulan Resmi SKPD (PDF Viewer), Smart Similarity Check & Guardrail Anti-Duplikasi, Pengaturan Input Manual Rekening SIPD RI, Ekspor Format Upload SIPD RI (`.xlsx`), Master Referensi Kode Barang SIPD (3.646 data), Master Satuan Standar (392 data), Jadwal & Live Countdown Timer, Sistem Notifikasi In-App, Master Data Acuan 2027, Keamanan Sesi Idle, dan Pusat Laporan & Dashboard Eksekutif (`/laporan`).
  - **Parser Markdown Handal:** Peningkatan parser Markdown bawaan `_renderMarkdown()` untuk merender tabel Markdown (`<table>`), gambar & badge Shields.io, daftar bersarang (*nested lists*), dan pemformatan teks (*bold, italic, code block*).
  - **Otomatisasi Tautan Repositori GitHub:** Seluruh referensi file repositori (`application/...`, `assets/...`, `CHANGELOG.md`, `README.md`, dll.) diubah secara dinamis menjadi tautan repositori GitHub resmi (`https://github.com/rullyperdhana/sipa/blob/main/...`) dengan atribut `target="_blank"`, mencegah terjadinya error 404/redirection internal saat diklik dari antarmuka web.
  - **Navigasi Hash URL Tab & Fitur Live Filter Pencarian:** Sinkronisasi perpindahan tab dengan hash URL peramban (`#panduan`, `#sistem`, `#readme`, `#changelog`) tanpa reload halaman serta fitur pencarian kata kunci instan pada kartu panduan modul dan log rilis.

## [2.9.9] - 2026-10-12

### 🚀 Ditambahkan & Disesuaikan (Added & Changed)
- **Penyelarasan Form Usulan SSH & SBU dengan Standar Upload SIPD RI (`form_upload_SIPD.xlsx`):**
  - **Pilihan Kode Barang SIPD Terintegrasi (Pengganti Master BMD):**
    - Mengintegrasikan elemen `<select id="kode_kelompok" name="kode_kelompok">` berbasis **Select2 Searchable Dropdown** di [`usulan_form.php`](application/views/ssh/usulan_form.php) yang terhubung langsung ke tabel referensi [`ref_kode_barang_sipd`](application/models/Kode_barang_sipd_model.php) via AJAX `/ajax/kode_barang_sipd/search`.
    - Menggantikan kode master barang BMD (`1.3.2...`) dengan kode klasifikasi barang/jasa resmi SIPD RI (`1.1.12...` dan `8.1.02...`) yang sesuai dengan kolom **Kode** pada template upload SIPD.
    - Sinkronisasi instan: Saat operator memilih item dari Katalog Master 2027, kode barang SIPD otomatis terisi. Saat memilih input item baru manual, operator dapat mencari dari **3.646 kode barang resmi SIPD**.
  - **Nilai TKDN (% Tingkat Komponen Dalam Negeri):**
    - Ditambahkan input persentase TKDN (0.00% s/d 100.00%) pada form usulan untuk memenuhi kewajiban regulasi P3DN di SIPD RI.
  - **Harga Zonasi Wilayah (Harga Zona 2 & Zona 3):**
    - Menambahkan sub-input zonasi wilayah pada form usulan (Harga 2 & Harga 3). Jika dikosongkan, sistem secara otomatis menyamakannya dengan Harga 1 (Harga Utama) saat diekspor.
  - **Multi-Rekening Belanja SIPD (Rekening 2 & Rekening 3):**
    - Mendukung penambahan kode rekening belanja tambahan (Rekening 2 dan Rekening 3) untuk item yang dialokasikan ke beberapa pos akun belanja di SIPD.
  - **Keterangan Tambahan Usulan untuk SIPD:**
    - Input catatan spesifik yang langsung mengisi kolom **Keterangan** pada berkas ekspor SIPD.
- **Fitur Ekspor Otomatis Berkas Upload SIPD (`form_upload_SIPD.xlsx`):**
  - Ditambahkan method `export_sipd()` pada [`Ssh.php`](application/controllers/Ssh.php) dan [`Sbu.php`](application/controllers/Sbu.php).
  - Menghasilkan berkas Excel `.xlsx` yang memetakan seluruh **14 Kolom Resmi SIPD**: `Kode`, `Uraian`, `Spek`, `Satuan`, `Harga 1`, `Harga 2`, `Harga 3`, `Rekening 1`, `Rekening 2`, `Rekening 3`, `Sumber`, `Keterangan`, `Kelompok`, `Nilai TKDN`.
  - Format kode barang dan kode rekening diformat secara eksplisit sebagai teks (String explicit) agar angka nol di awal tidak hilang dan tidak terkonversi menjadi format eksponensial.
  - Tombol aksi ekspor telah ditambahkan di:
    - **Menu Penetapan:** Tombol *"Ekspor Format Upload SIPD (.xlsx)"* untuk mengunduh usulan final berstatus 'Ditetapkan'.
    - **Menu Master Data:** Tombol *"Ekspor Format SIPD (.xlsx)"* untuk mengunduh seluruh katalog resmi aktif.
- **Skema Basis Data & Migrasi (`database/migrations/add_sipd_upload_fields_to_standar_harga.sql`):**
  - Menambahkan kolom `nilai_tkdn`, `harga_2`, `harga_3`, `kode_rekening_2`, `nama_rekening_2`, `kode_rekening_3`, `nama_rekening_3`, dan `keterangan_usulan` pada tabel `standar_harga_usulan`.
  - Menambahkan kolom `nilai_tkdn`, `harga_2`, `harga_3`, `kode_rekening_2`, `nama_rekening_2`, `kode_rekening_3`, `nama_rekening_3`, dan `keterangan` pada tabel `ref_standar_harga`.
  - Sinkronisasi otomatis saat penetapan usulan: menyalin seluruh parameter SIPD ke tabel `ref_standar_harga`.
- **Pembaruan Tampilan Halaman Rincian Usulan ([`detail.php`](application/views/ssh/detail.php)):**
  - Menampilkan badge Kode Barang SIPD, rincian multi-rekening belanja, persentase TKDN, harga zona, dan keterangan SIPD.

### 🐛 Perbaikan (Fixed)
- **Perbaikan Pemformatan Nilai Input Harga Usulan SSH & SBU ([`assets/js/ssh_module.js`](assets/js/ssh_module.js)):**
  - Memperbaiki helper `parseRupiah()` dan `formatRupiah()` yang sebelumnya salah mengevaluasi tanda titik pemisah ribuan pada angka (seperti `50.000` atau `10.000`) sebagai pecahan desimal (`50.000` dianggap bernilai float `50`), yang mengakibatkan nilai terpotong kembali menjadi 2 digit saat diketik.
  - Menyelaraskan event handler input `[data-format-rupiah]` secara global menggunakan konversi digit numerik murni dan pemformatan pemisah ribuan standar Indonesia (`id-ID`) sehingga pengguna dapat menginput nominal dengan jumlah digit bebas tanpa batas.
  - Menghilangkan listener duplikat inline pada `usulan_form.php` untuk mencegah konflik event listener ganda.
- **Perbaikan Mode Input Item Baru pada Form Usulan SSH & SBU ([`usulan_form.php`](application/views/ssh/usulan_form.php)):**
  - Memperbaiki tag div penutup pada kartu acuan master (`#cardAcuanMaster`) yang sebelumnya tidak tertutup sempurna sehingga meng-engulf seluruh input form di bawahnya dengan kelas `d-none` saat mode manual dipilih.
  - Menambahkan banner informatif *"Mode Input Item Baru (Non-Master)"* yang aktif ketika memilih opsi *"Input Item Baru (Item belum ada di Master)"*.
  - Mengoptimalkan peralihan mode radio button untuk menyembunyikan pencarian katalog master dan membuka penuh seluruh input Kode Barang SIPD, Kategori, Rekening Belanja, Uraian, Spesifikasi, Satuan, dan Harga Usulan.
- **Pemulihan Fitur Notifikasi WhatsApp ke Operator SKPD pada Modul SSH & SBU:**
  - Mengembalikan tombol kirim WhatsApp (`.btn-kirim-wa-ssh`) yang sebelumnya tidak tersemat saat refaktorisasi alur verifikasi berbasis Surat Usulan (v2.9.0):
    - **Halaman Verifikasi Surat ([`verifikasi_surat.php`](application/views/ssh/verifikasi_surat.php)):** Menambahkan tombol *"Hubungi SKPD via WA"* pada header halaman, tombol aksi WhatsApp pada setiap baris rincian item, dan tombol WhatsApp terintegrasi (`#btnWaFromModalTelaah`) pada footer Modal Keputusan Telaah Verifikator.
    - **Halaman Antrean Verifikasi ([`verifikasi_index.php`](application/views/ssh/verifikasi_index.php)):** Menambahkan tombol aksi WhatsApp pada setiap baris tabel serta menyelaraskan tombol draf WA pada modal revisi dan tolak.
    - **Halaman Penetapan Usulan ([`penetapan_index.php`](application/views/ssh/penetapan_index.php)):** Menambahkan tombol WhatsApp pada kolom aksi setiap item usulan yang siap/telah ditetapkan resmi.
    - **Halaman Detail Usulan Surat ([`surat_detail.php`](application/views/ssh/surat_detail.php) & [`detail.php`](application/views/ssh/detail.php)):** Menambahkan tombol hubungi SKPD via WA pada header dan baris item usulan bagi verifikator/admin.
- **Perbaikan Fatal Error 500 pada Ekspor Format SIPD (`export_sipd`):**
  - **Penyebab:** Pada server VPS tempat berkas template belum terunggah (karena rule `*.xlsx` pada `.gitignore`), sistem jatuh ke blok *fallback* yang memanggil method `setCellValueByColumnAndRow()`. Method ini telah dihapus pada library PhpSpreadsheet versi 2.x ke atas, sehingga memicu `Fatal error: Call to undefined method ...::setCellValueByColumnAndRow()` yang menghasilkan HTTP 500.
  - **Perbaikan Method Cell:** Mengganti seluruh sintaks lama dengan pemetaan koordinat sel standar (`A1:N1` via `$colLetters[$cIdx] . '1'`) yang 100% kompatibel di seluruh versi PhpSpreadsheet.
  - **Penelusuran Template Resmi:** Menambahkan pengecualian `!form_upload_SIPD.xlsx` pada `.gitignore` dan menyertakan berkas template `form_upload_SIPD.xlsx` ke dalam git repository agar otomatis tersedia di server VPS.
  - **Ketahanan Ekstensi & Error Handling:** Menambahkan pengecekan ketersediaan ekstensi PHP `ZipArchive`, pembungkusan *try-catch* pada pembuatan file Excel, serta pembersihan *output buffer* (`ob_end_clean()`) untuk mencegah rusaknya stream biner berkas Excel.
  - **Ketahanan Kueri Database:** Menambahkan proteksi `table_exists('ref_kode_barang_sipd')` pada `Ssh_model.php` agar proses ekspor tetap berjalan aman meskipun tabel referensi kode barang SIPD belum dimigrasikan pada basis data server.
  - **Penyelarasan Status Usulan & Fallback Penetapan:** Mengatasi masalah berkas Excel kosong akibat link ekspor sebelumnya memaksa kriteria `status=Ditetapkan` sementara data usulan di halaman penetapan masih berstatus `Diverifikasi` (menunggu pengesahan). Menambahkan dropdown filter ekspor di [`penetapan_index.php`](application/views/ssh/penetapan_index.php) (Tampilan Tabel, Semua Siap SIPD, Hanya Ditetapkan, dan Menunggu Penetapan) serta logika fallback otomatis di [`Ssh.php`](application/controllers/Ssh.php) dan [`Sbu.php`](application/controllers/Sbu.php) agar jika status `Ditetapkan` kosong, sistem otomatis menyertakan usulan `Diverifikasi` sehingga data selalu terisi.
  - **Fleksibilitas Filter Tahun Anggaran:** Menghapus paksaan filter tahun jika parameter tahun tidak diberikan pada URL ekspor, sehingga usulan dari berbagai periode anggaran tidak tereliminasi secara tidak sengaja.

---

## [2.9.8] - 2026-10-12

### 🚀 Ditambahkan (Added)
- **Tabel & Modul Referensi Master Satuan Standar (`ref_satuan`):**
  - **Dataset Resmi Terintegrasi (392 Satuan Standar Unik):** Diimpor langsung dari sumber berkas resmi `satuan.xlsx`, memuat seluruh klasifikasi satuan unit, wadah, ukuran berat/volume, waktu kerja (OB, OH, OJ, dsb.), dan paket kegiatan tanpa duplikasi (menggabungkan duplikasi case-insensitive secara bersih).
  - **Skema Basis Data Modular & Idempotent (`database/migrations/create_ref_satuan.sql`):** Tabel `ref_satuan` dilengkapi kunci unik (`nama_satuan`), indeks status aktif, dan Fulltext Index untuk pencarian kilat. Menggunakan batch insert dengan klausa `ON DUPLICATE KEY UPDATE` sehingga aman dieksekusi berkali-kali.
  - **Model CodeIgniter 3 Mandiri (`Satuan_model.php`):** Menyediakan fungsionalitas pengambilan data berpaginasi (`getSatuan`), penghitungan data (`countSatuan`), ringkasan statistik KPI (`getStatistik`), live search autocomplete (`searchSelect2`), pengambilan nama aktif untuk datalist (`getAllActiveNames`), dan operasi CRUD (`save`, `delete`).
  - **Endpoint AJAX Terproteksi (`/ajax/satuan/search`):** Endpoint JSON untuk integrasi autocomplete Select2 dengan dukungan kata kunci `q` dan parameter pembatas `limit`.
  - **Halaman Manajemen Master Data (`/master/satuan`):**
    - 3 Kartu KPI: Total Satuan Terdaftar, Satuan Aktif, dan Satuan Nonaktif.
    - Filter pencarian teks nama satuan, filter status aktif/nonaktif, dan selektor kuota per halaman (25, 50, 100 data).
    - Tabel responsif lengkap dengan badge nama satuan, keterangan, badge status, dan tombol aksi Edit & Hapus.
    - Paginasi pintar berbasis sliding window.
    - Modal interaktif Tambah dan Edit Satuan dengan validasi keunikan nama di sisi backend dan pencatatan audit log.
    - Modal konfirmasi hapus aman.
  - **Integrasi Penuh Form Usulan SKPD (Anti-Variasi Bebas Satuan):**
    - Mengganti model input teks bebas (`<input list="listSatuan">`) menjadi elemen `<select>` berbasis **Select2 Searchable Dropdown** di [`usulan_form.php`](application/views/ssh/usulan_form.php), sehingga operator SKPD **wajib memilih dari tabel referensi `ref_satuan`** dan tidak dapat lagi mengetik sembarang variasi ejaan satuan.
    - Dilengkapi pencarian cepat (searchable) dari 392 satuan standar dengan opsi yang paling sering digunakan diposisikan di urutan atas.
    - Sinkronisasi otomatis satuan saat operator memilih barang/jasa dari Katalog Master 2027.
    - Validasi sisi server pada [`Ssh_service.php`](application/libraries/Ssh_service.php) yang menolak satuan tidak terdaftar dan secara otomatis menormalisasi ejaan huruf kapital ke format resmi.
  - **Standardisasi Master Data Barang BMD (`master/barang.php`):** Modal tambah/edit barang kini juga menggunakan dropdown satuan terintegrasi `ref_satuan`.
  - **Integrasi Navigasi Sidebar (`templates/header.php`):** Menambahkan menu navigasi *"Satuan Standar"* pada kelompok menu **Master Data** untuk pengguna dengan hak akses Administrator.

---

## [2.9.7] - 2026-10-12

### 🚀 Ditambahkan (Added)
- **Tabel & Modul Referensi Master Kode Barang SIPD (`ref_kode_barang_sipd`):**
  - **Dataset Resmi Terintegrasi (3.646 Baris Data Bersih):** Diimpor langsung dari sumber berkas resmi `KODE BARANG SIPD.xlsx`, terdiri atas **613 item kelompok SSH** (Standar Satuan Harga) dan **3.033 item kelompok SBU** (Standar Biaya Umum) tanpa duplikasi kode.
  - **Skema Basis Data Modular & Idempotent (`database/migrations/create_ref_kode_barang_sipd.sql`):** Tabel `ref_kode_barang_sipd` dilengkapi indeks kunci unik (`kode_barang`), indeks kelompok & status aktif, serta Fulltext Index (`kode_barang`, `uraian`) untuk pencarian cepat. Batch insert 500 rows per blok menggunakan klausa `ON DUPLICATE KEY UPDATE` sehingga aman dieksekusi berulang kali baik di localhost maupun server produksi VPS.
  - **Model CodeIgniter 3 Mandiri (`Kode_barang_sipd_model.php`):** Menyediakan fungsionalitas query filter (`getKodeBarang`), hitung data (`countKodeBarang`), kartu statistik KPI makro (`getStatistik`), live search autocomplete (`searchSelect2`), pencarian berdasarkan ID/Kode, dan operasi penyimpanan/penghapusan (`save`, `delete`).
  - **Endpoint AJAX Terproteksi (`/ajax/kode_barang_sipd/search`):** Endpoint JSON berkecepatan tinggi untuk integrasi dropdown Select2 dengan dukungan filter kata kunci `q`, parameter kelompok `SSH|SBU`, dan pembatas `limit`.
  - **Halaman Manajemen Master Data (`/master/kode_barang_sipd`):**
    - 3 Kartu KPI: Total Kode Barang (3.646), Kelompok SSH (613), dan Kelompok SBU (3.033).
    - Bilah pencarian cepat teks, filter kelompok, dan selektor kuota data per halaman (25, 50, 100 data).
    - Tabel responsif lengkap dengan badge format kode, label warna kelompok (Hijau untuk SSH, Cyan untuk SBU), dan indikator status aktif.
    - Paginasi pintar berbasis sliding window.
    - Modal interaktif Tambah dan Edit data dengan validasi duplikasi kode di sisi server serta pencatatan audit log aktivitas.
    - Modal konfirmasi hapus aman.
  - **Integrasi Navigasi Sidebar (`templates/header.php`):** Menambahkan menu navigasi *"Kode Barang SIPD"* pada kelompok menu **Master Data** untuk pengguna dengan hak akses Administrator.

---

## [2.9.6] - 2026-10-12

### 🚀 Ditambahkan (Added)
- **Fitur Auto-Logout Otomatis Pengguna saat Idle (Inactivity Auto-Logout System):**
  - **Pelacak Aktivitas Pengguna Klien (`app.js`):** Mendeteksi pergerakan kursor mouse (`mousemove`), klik (`mousedown`), ketikan keyboard (`keydown`), scroll layar (`scroll`), sentuhan (`touchstart`), dan roda mouse (`wheel`) dengan *throttling* efisien agar tidak membebani performa peramban.
  - **Sinkronisasi Multi-Tab Peramban (`localStorage` & `storage event`):** Aktivitas di satu tab otomatis memperbarui status aktif di seluruh tab terbuka lainnya, mencegah logout mendadak saat pengguna sedang aktif mengetik di tab lain. Jika user logout di salah satu tab, seluruh tab terbuka lainnya otomatis tersinkronisasi untuk keluar.
  - **Dialog Peringatan Hitung Mundur Interaktif (SweetAlert2 Countdown Modal):** Muncul secara elegan (default 60 detik sebelum batas waktu berakhir) dengan detik hitung mundur berjalan:
    - *Tombol "Tetap Masuk":* Memperpanjang sesi secara mulus melalui endpoint detak (*heartbeat ping*) tanpa perlu memuat ulang halaman (*reload*).
    - *Tombol "Logout Sekarang":* Langsung mengakhiri sesi dan keluar ke halaman login.
    - *Auto-Dismiss:* Jika hitungan detik mencapai 0, peramban otomatis mengalihkan pengguna ke halaman login dengan pesan peringatan keamanan.
  - **Proteksi Ganda Sisi Server (*Server-Side Inactivity Enforcement*):** Pustaka `Auth.php` memeriksa timestamp aktivitas terakhir (`last_activity`) pada setiap request yang diautentikasi. Jika laptop/komputer dalam keadaan sleep atau peramban ditutup melebihi batas waktu idle, server langsung membatalkan sesi, menghapus cookie remember-me, mencatat log audit ke `log_aktivitas` (*"Logout otomatis karena tidak ada aktivitas (idle timeout)"*), dan mengarahkan ke halaman login.
  - **Penanganan Background Polling:** Request berkala notifikasi otomatis (`ajax/notif/list`) diberikan header `X-Background-Poll: 1` agar tidak memperbarui timestamp aktivitas user secara semu, serta polling otomatis dijeda jika pengguna sudah tidak bergerak lebih dari 2 menit.
  - **Penanganan Global AJAX Error 401:** Menambahkan handler `$(document).ajaxError` di `app.js` untuk mendeteksi sesi kedaluwarsa pada request AJAX latar belakang dan mengarahkan pengguna secara mulus ke `/login?reason=idle`.
  - **Konfigurasi Fleksibel oleh Administrator:** Pada menu **Master Data > Manajemen Pengguna**, modal **"Pengaturan Sesi & Keamanan"** kini menyediakan tab khusus untuk mengaktifkan/menonaktifkan auto-logout, mengatur batas durasi idle (5 s.d 120 menit, rekomendasi 15 menit), serta memilih durasi hitung mundur peringatan (30s, 60s, 120s, atau langsung logout).
  - **Endpoint Heartbeat Ping:** Mendaftarkan endpoint terproteksi `POST /ajax/ping_session` untuk memperbarui timestamp sesi aktif dan memperbarui CSRF token.
  - **Migrasi Database (`add_idle_timeout_settings.sql`):** Menyimpan pengaturan `idle_timeout_enabled`, `idle_timeout_minutes`, dan `idle_warning_seconds` pada tabel `ex_settings`.

---

## [2.9.5] - 2026-10-11

### 🚀 Ditambahkan & Diperbaiki (Added & Fixed)
- **Pembaruan Menyeluruh Fitur Cetak Katalog Master Data Standar Harga (SSH & SBU):**
  - **Lembar Cetak Dokumen Kedinasan Resmi (`cetak_master`):** Menyediakan template cetak mandiri berstandar resmi Pemerintah Kabupaten Tapin & BKAD lengkap dengan Kop Surat resmi berkepala ganda, judul katalog resmi, ringkasan metadata parameter/filter (Tahun Anggaran, Kategori, Kata Kunci Pencarian, Total Data, Waktu Cetak), tabel data rapi berulang (*repeating header*), dan blok tanda tangan Kepala BKAD Kabupaten Tapin.
  - **Menu Pilihan Cetak Fleksibel (*Print Dropdown Actions*):** Tombol *"Cetak Katalog"* pada halaman `ssh/master_data` dan `sbu/master_data` kini dilengkapi menu opsi cepat:
    - *Cetak Halaman Ini:* Mencetak baris katalog yang sedang aktif di halaman saat ini (25-100 item).
    - *Cetak Sesuai Filter (Maks. 250 Data):* Membuka dokumen cetak katalog hasil filter hingga 250 data.
    - *Cetak Sesuai Filter (Maks. 500 Data):* Membuka dokumen cetak katalog hasil filter hingga 500 data.
    - *Cetak Langsung Tampilan Web:* Pilihan cetak langsung dari peramban (*window.print()*).
  - **Toolbar Pratinjau Interaktif Layar (`.no-print-toolbar`):** Halaman cetak dilengkapi bilah alat atas elegan untuk berpindah batas kuota data (100, 250, 500, 1.000 item), memicu cetak ulang, atau menutup tab.
  - **Optimalisasi Media Cetak Global (`@media print`):** Menambahkan aturan CSS cetak terintegrasi yang secara otomatis menyembunyikan sidebar, bilah atas (*topbar*), filter form, badge interaktif, kartu usulan, tombol aksi per baris, dan kontrol paginasi saat pengguna menekan cetak langsung dari peramban atau pintasan keyboard (Ctrl+P).
  - **Penyesuaian Nomenklatur Resmi Instansi ke BKAD:** Menyeragamkan seluruh sebutan instansi di seluruh sistem (Kop Surat, footer, alert, pesan WhatsApp, label verifikator, dokumen cetak, dan dokumentasi aplikasi) menjadi **BKAD (Badan Keuangan dan Aset Daerah)** menggantikan sebutan lama BPKAD.
  - **Rute URL Cetak:** Mendaftarkan endpoint ramah cetak `/ssh/master_data/cetak`, `/ssh/cetak_master`, `/sbu/master_data/cetak`, dan `/sbu/cetak_master`.

---

## [2.9.4] - 2026-10-11

### 🚀 Ditambahkan & Diperbaiki (Added & Fixed)
- **Perbaikan Menyeluruh & Optimalisasi Fitur Notifikasi Aplikasi (In-App Notification System):**
  - **Autoload Model Notifikasi:** Mendaftarkan `notifikasi_model` ke dalam `$autoload['model']` sehingga fungsi notifikasi selalu siap sedia secara global di seluruh controller tanpa kendala *undefined property*.
  - **Helper Notifikasi Komprehensif:** Menyediakan fungsi `create()`, `sendToRoles()`, dan `sendToSkpd()` pada `Notifikasi_model` untuk mempermudah pengiriman notifikasi antar pengguna.
  - **Format Waktu Relatif Humanis (`waktu_lalu`):** Menampilkan estimasi waktu notifikasi yang informatif (*"Baru saja"*, *"5 mnt lalu"*, *"2 jam lalu"*, *"Kemarin"*, *"d M Y"*) langsung pada daftar lonceng notifikasi header.
  - **Normalisasi Tautan Notifikasi:** Memastikan seluruh URL tautan notifikasi selalu diarahkan ke alamat host aktif sistem dan secara otomatis memperbaiki tautan riwayat lampau yang memuat domain lama.
  - **Fitur 1-Klik "Tandai Semua Dibaca" (*Mark All as Read*):** Menambahkan tombol cepat pada header dropdown notifikasi untuk mengosongkan seluruh tanda belum dibaca seketika melalui endpoint AJAX terproteksi (`/ajax/notif/read/all` dan `/ajax/notif/read_all`).
  - **Sinkronisasi CSRF Token Dinamis:** Setiap interaksi notifikasi dan modal WhatsApp otomatis memperbarui token CSRF di peramban, mencegah kegagalan *403 Forbidden* pada request AJAX beruntun.
  - **Integrasi Otomatis Modul Standar Harga (SSH & SBU):** Notifikasi sistem otomatis terkirim ke Verifikator & Admin saat SKPD mengajukan Surat Usulan resmi atau usulan mandiri, serta mengirim notifikasi balik ke operator SKPD saat usulan disetujui, direvisi, ditolak, atau ditetapkan sebagai SK.
  - **Integrasi Pendaftaran Mandiri & Aktivasi Akun:** Mengirim notifikasi otomatis ke Admin saat operator baru mendaftar akun, serta notifikasi selamat datang ke pengguna saat akunnya disetujui dan diaktifkan.
  - **Respon AJAX Bersih untuk Sesi Kedaluwarsa:** Endpoint AJAX mengembalikan status 401/403 JSON terstruktur jika sesi pengguna telah berakhir, mencegah crash *parseerror* akibat redirect HTML login.

---

## [2.9.3] - 2026-10-11

### 🚀 Ditambahkan (Added)
- **Live Countdown Timer Interaktif pada Banner Jadwal Pengusulan yang Sedang Berjalan:**
  - **Tampilan Kartu Informasi Jadwal Terkemuka (`.sipa-schedule-card`):** Banner jadwal pengusulan yang sedang berjalan diubah menjadi kartu informasi modern dengan latar hijau emerald lembut, aksen border tegas, dan animasi denyut (*pulse indicator*) pada badge "JADWAL PENGUSULAN AKTIF".
  - **Penghitung Waktu Mundur Real-Time (Countdown):** Menampilkan sisa waktu pengusulan secara langsung per detik dalam 4 kotak digital presisi: **Hari, Jam, Menit, dan Detik** menuju batas akhir tanggal penutupan jadwal resmi (pukul 23:59 WITA).
  - **Pengumuman Jadwal & Countdown Terbuka di Halaman Login:** Memungkinkan seluruh operator SKPD dan publik melihat status jadwal resmi yang sedang dibuka beserta live countdown batas akhir langsung dari halaman depan (*login page*) tanpa harus masuk/login terlebih dahulu.
  - **Peringatan Batas Waktu Kritis (*Urgent Mode*):** Indikator countdown otomatis berubah menjadi aksen merah dengan penegasan visual ketika sisa waktu pengusulan kurang dari 24 jam.
  - **Integrasi Menyeluruh:** Fitur live countdown diterapkan pada halaman Pengusulan SSH, Pengusulan SBU, Penyusunan RKBMD, Halaman Login Publik, serta indikator badge sisa hari pada dashboard utama.

---

## [2.9.2] - 2026-10-11

### 🐛 Diperbaiki (Fixed)
- **Perbaikan Keterbacaan, Kontras, dan Kesimetrisan Tab Navigasi SSH & SBU:**
  - **Desain Segmented Control Simetris (`.sipa-segmented-tabs`):** Mengganti sistem tab menjadi kapsul navigasi terpadu dengan tinggi presisi (40px), padding seragam, dan alignment sempurna. Posisi tab aktif dan inaktif kini 100% simetris tanpa perbedaan ketinggian garis tepi.
  - **Solusi Keterbacaan & Kontras 100%:** Tab inaktif kini memiliki teks abu-abu gelap tegas (`#475569`) dengan badge netral pada kontainer kapsul slate lembut (`#f1f5f9`). Tab aktif tampil sebagai kapsul putih solid dengan teks biru resmi SIPA (`#1e6091`), bayangan halus (*soft elevation*), dan badge biru kontras. Teks tab dijamin tidak akan pernah hilang atau redup saat berpindah antar tab.
  - **Cache-Buster Otomatis pada Stylesheet (`header.php`):** Menambahkan parameter dinamis `?v=filemtime(app.css)` pada pemanggilan stylesheet, sehingga browser pengguna dan proxy/CDN langsung menyegarkan cache dan mengeksekusi CSS terbaru tanpa perlu pembersihan cache manual.
  - **Inline CSS Fallback:** Menyertakan deklarasi CSS prioritas tinggi langsung pada view usulan dan verifikasi sebagai perlindungan ganda dari agresivitas cache peramban klien.

---

## [2.9.1] - 2026-10-11

### 🐛 Diperbaiki (Fixed)
- **Perbaikan Tampilan Layar Usulan & Verifikasi SSH/SBU:**
  - Mengatasi fatal error `Call to undefined function status_badge()` yang menyebabkan output halaman terpotong dan kehilangan seluruh CSS, sidebar, dan tata letak (*layout broken / kacau*).
  - Menyediakan alias fungsi helper `status_badge()` dan mengganti semua pemanggilan menjadi fungsi standar `badge_status()`.
  - Merestrukturisasi navigasi tab menjadi *Modern Pill Navigation* yang lebih elegan, kontras tinggi, dan responsif.
  - Memperbaiki proporsi lebar kolom tabel (`table-responsive`) sehingga kolom total nominal dan aksi verifikator/kelola rincian tidak terpotong atau menimbulkan scrollbar horizontal berlebih pada resolusi desktop standar.
  - Menyelaraskan filter SKPD untuk akun administrator dan menyempurnakan sinkronisasi hitungan statistik (*KPI cards*) berdasarkan tahun anggaran aktif.

---

## [2.9.0] - 2026-10-11

### 🚀 Ditambahkan (Added)
- **Workflow Baru Pengusulan SSH & SBU Berbasis Surat Usulan Resmi SKPD:**
  - **Prasyarat Unggah Surat Usulan Resmi (Format PDF):** Sebelum SKPD dapat mengusulkan rincian barang/biaya (SSH/SBU), SKPD diwajibkan terlebih dahulu membuat berkas Surat Usulan resmi dengan mengunggah pindaian (scan) surat pengantar bertanda tangan Kepala SKPD dan berstempel dinas (format PDF).
  - **Struktur Induk-Rincian (Header-Detail):** Satu Surat Usulan resmi menampung banyak rincian item barang/biaya SSH/SBU. Seluruh item usulan terikat langsung pada entitas Surat Usulan (`standar_harga_surat`).
  - **Halaman Detail & Manajemen Surat Usulan (`/ssh/surat/detail/(:num)` & `/sbu/surat/detail/(:num)`):** Menampilkan kartu informasi surat dinas resmi, tombol pratinjau inline dokumen PDF tanpa unduh, statistik jumlah item dan akumulasi total nominal usulan, tabel rincian item di dalam surat, tombol tambah rincian item, serta tombol satu klik *"Kirim ke BKAD"*.
  - **Pratinjau Langsung Berkas Surat Usulan PDF di Browser:** Tersedia modal viewer interaktif dan endpoint inline preview (`/ssh/surat/preview/(:num)`) untuk membaca berkas surat usulan secara langsung di layar tanpa memaksa pengunduhan.
  - **Antarmuka Tab Ganda pada Dashboard Usulan SKPD (`/ssh/usulan` & `/sbu/usulan`):**
    - Tab 1: *Daftar Surat Usulan Resmi* (Tampilan utama berorientasi berkas surat dinas SKPD).
    - Tab 2: *Semua Rincian Item (Flat View)* (Tampilan komprehensif seluruh item usulan lintas surat).
  - **Ruang Kerja Verifikator BKAD Berbasis Surat Usulan (`/ssh/verifikasi/surat/(:num)` & `/sbu/verifikasi/surat/(:num)`):**
    - Verifikator BKAD menelaah surat usulan resmi SKPD terlebih dahulu (melalui penampil PDF), lalu memverifikasi (Setujui / Revisi / Tolak) setiap item usulan di dalam surat tersebut.
    - Dilengkapi bilah progres verifikasi real-time (*real-time progress bar*) dan ringkasan status putusan per surat.
    - Otomatis melakukan sinkronisasi status induk surat (`syncStatusSurat`) saat rincian item disetujui, direvisi, atau ditolak.
  - **Migrasi Basis Data:** Tabel baru `standar_harga_surat` dan penambahan kolom `surat_id` dengan indeks serta foreign key pada tabel `standar_harga_usulan` (`database/migrations/create_standar_harga_surat_and_link_usulan.sql`).

---

## [2.8.1] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Status "Ditolak" pada Modul Standar Satuan Harga (SSH) & Standar Biaya Umum (SBU):**
  - **State Machine & Alur Transisi:** Memperluas enum `status_proses` pada tabel `standar_harga_usulan` menjadi `('Draft','Diajukan','Direvisi','Diverifikasi','Ditolak','Ditetapkan')`. Menetapkan status `Ditolak` sebagai *terminal state* yang hanya dapat dilakukan oleh role verifikator dan admin dari usulan berstatus `Diajukan`.
  - **Tombol & Modal Aksi Penolakan (Verifikasi SSH/SBU):** Verifikator dapat menolak usulan langsung melalui tombol merah *"Tolak"* dengan modal dialog konfirmasi yang mewajibkan pengisian alasan/catatan penolakan secara spesifik (`#modalTolak`).
  - **Audit Trail & Jejak Aktivitas:** Setiap penolakan dicatat otomatis ke log aktivitas sistem (`standar_harga_log`) lengkap dengan username, timestamp, status sebelum/sesudah, dan alasan penolakan.
  - **Kartu Rekap Statistik & Filter:** Menambahkan kartu ringkasan antrean *"Ditolak"* berwarna merah pada header antrean verifikasi serta dashboard usulan SKPD, lengkap dengan opsi filter status *"Ditolak"*.
  - **Transparansi Alasan Penolakan untuk SKPD:** Tampilan baris usulan pada dashboard SKPD dan detail item otomatis memunculkan banner alert merah berisi alasan penolakan dari BKAD.
  - **Integrasi Notifikasi WhatsApp Kedinasan (`standar_tolak`):** Verifikator dapat mengirim draf notifikasi penolakan resmi secara instan ke nomor WhatsApp operator SKPD pengusul.
- **Modul Dokumentasi & Pembaruan Sistem di Dalam Aplikasi (`/dokumentasi`):**
  - **Akses Khusus Administrator (Role: admin):** Menyediakan halaman dokumentasi terpadu yang dapat diakses langsung oleh admin melalui menu sidebar *"Dokumentasi & Update"* atau mengklik badge versi pada sidebar footer.
  - **Riwayat Rilis & Changelog Interaktif:** Mem-parse file `CHANGELOG.md` secara otomatis ke dalam antarmuka timeline visual modern dengan filter pencarian instan berdasarkan keyword rilis.
  - **Panduan Fitur & Alur Modul Kedinasan:** Panduan interaktif alur 6 status usulan SSH/SBU, 5 instrumen perencanaan RKBMD, master katalog 2027, dan notifikasi WhatsApp.
  - **Panel Diagnostik & Status Server:** Menampilkan informasi runtime server lengkap meliputi versi PHP, versi MySQL, status environment (`production`/`development`), batas memori, izin direktori upload (`/uploads`), dan rekap total data sistem.
  - **Tampilan Manual Teknis (README):** Menampilkan dokumentasi manual teknis arsitektur sistem secara rapi di dalam dashboard dengan dukungan cetak halaman (*print-friendly*).

---

## [2.8.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Tahun Periode Anggaran Global (Login & Header Switcher):**
  - **Dropdown Pilihan Tahun Anggaran pada Halaman Login (`/login`):** Pengguna dapat langsung menentukan tahun periode kerja sebelum masuk (pilihan dinamis: TA 2028, TA 2027 Perencanaan [default], TA 2026 Berjalan, TA 2025 Arsip).
  - **Quick Year Switcher di Header / Topbar (`templates/header.php`):** Tombol badge dropdown di pojok kanan atas navbar (`[ 📅 TA 2027 ▼ ]`) yang memungkinkan pengguna beralih tahun anggaran aktif kapan saja dalam 1 kali klik tanpa perlu logout.
  - **Route Cepat `/switch-year/(:num)`:** Endpoint pengalihan konteks tahun aktif dengan validasi sesi dan pemuatan ulang halaman otomatis.
  - **Sinkronisasi Otomatis Seluruh Modul:** Dashboard, Pusat Laporan, Form Usulan SSH/SBU, Form Usulan RKBMD, dan filter antrean usulan otomatis mengikuti tahun aktif yang terpilih.
- **Manajemen Nomenklatur & Histori SKPD Per Tahun Anggaran (`skpd_nomenklatur`):**
  - **Dukungan Perubahan Perda / Regulasi Kelembagaan:** Mengatasi potensi perubahan nama dinas, kode sub-unit, atau pejabat Kepala SKPD di tahun mendatang tanpa merusak integritas cetak laporan dan usulan tahun lampau.
  - **Tabel Basis Data `skpd_nomenklatur`:** Mencatat riwayat nama SKPD, kode unit, pejabat kepala SKPD & NIP, pengurus barang, dan dasar regulasi/keterangan per tahun anggaran.
  - **Resolusi Otomatis Berbasis Tahun pada Master Model:** Method `findSkpd($id, $tahun)` dan `getAllSkpd($activeOnly, $tahun)` otomatis mengambil nomenklatur resmi pada tahun bersangkutan (fallback ke master pokok jika belum ada aturan khusus).
  - **Modal Interaktif di Master SKPD (`/master/skpd`):** Tombol aksi *"Riwayat & Nomenklatur Per Tahun"* dengan modal interaktif untuk menambah, melihat, mengedit, dan menghapus aturan nomenklatur per tahun anggaran.

### 🛡️ Keamanan & Pembersihan Repositori (Security & Repository Cleanup)
- **Penghapusan File Sensitif dari GitHub:** Menghapus 3 file spreadsheet mentah (`export_excel_sbu_Kab. Tapin.xlsx`, `export_excel_ssh_Kab. Tapin.xlsx`, `sipd_ri_r_akun.xlsx`) dari pelacakan git dan repositori GitHub.
- **Pengetatan Aturan `.gitignore`:** Menambahkan aturan pengabaian permanen untuk semua file `*.xlsx`, `*.xls`, dan `*.csv` (dikecualikan untuk `!vendor/**`) agar data mentah tidak dapat terunggah ke repositori publik.

---

## [2.7.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Pengaturan & Fitur Pendaftaran Mandiri Pengguna (Self-Registration) (`/register`):**
  - **Panel Pengaturan Pendaftaran di Admin (`/master/user`):** Admin BKAD dapat mengaktifkan atau menonaktifkan pendaftaran mandiri publik (Buka/Tutup) kapan saja.
  - **Kebijakan Verifikasi & Persetujuan Admin (Admin Approval Workflow):** Opsi agar akun yang baru mendaftar secara mandiri berstatus *Nonaktif / Menunggu Verifikasi* (`is_active = 0`) sebelum disetujui oleh BKAD demi keamanan instansi.
  - **Tombol Cepat Setujui Akun (1-Klik):** Admin dapat menyetujui dan mengaktifkan akun pendaftar langsung dari tabel daftar pengguna.
  - **Integrasi WhatsApp Notifikasi Akun Aktif:** Admin dapat langsung mengirimkan pesan WhatsApp pemberitahuan aktivasi akun ke nomor pemohon via tombol WA.
  - **Formulir Pendaftaran Lengkap:** Menyediakan input Nama Lengkap, NIP, Username, Email, Nomor WhatsApp, Pilihan SKPD, Password (minimal 8 karakter), serta verifikasi Anti-Bot Matematika.
  - **Penanganan Halaman Saat Pendaftaran Ditutup:** Halaman `/register` dan `/login` secara otomatis menyesuaikan tampilan informasi kedinasan jika pendaftaran sedang dinonaktifkan.

### 🛡️ Keamanan & Hardening (Security Hardening):
- **Deteksi Lingkungan Otomatis (`index.php`):** Otomatis mengatur `ENVIRONMENT = 'production'` pada domain online untuk menonaktifkan tampilan error trace PHP dan mencegah kebocoran informasi sistem (*Information Disclosure*).
- **Proteksi Brute-Force Berbasis IP & Akun (`Auth.php`):** Memblokir percobaan login berulang jika sebuah IP gagal 10 kali dalam 15 menit.
- **Mitigasi Timing Attack (`Auth.php`):** Menjalankan kalkulasi hash dummy saat username tidak ditemukan untuk menyamakan waktu respon server.
- **Tantangan Anti-Bot Captcha Dinamis pada Login (`Login.php`):** Menampilkan captcha matematika otomatis apabila terdeteksi 3 kali kegagalan login berturut-turut.
- **Header Keamanan HTTP Lengkap pada Login & Register (`MY_Controller`):** Memastikan halaman login dan register terlindungi oleh `X-Frame-Options: SAMEORIGIN` (anti-clickjacking), `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Strict-Transport-Security` (HSTS).
- **Hardening Direktori Uploads (`uploads/.htaccess`):** Melarang eksekusi file script apapun (`.php`, `.phtml`, `.cgi`, `.sh`, `.exe`, dll.) di dalam direktori penyimpanan berkas unggahan.
- **Hardening Root Web Server (`.htaccess`):** Mematikan *Directory Listing* (`Options -Indexes`) dan memblokir akses langsung ke file sensitif (`.env`, `.sql`, `.json`, `.lock`, `.log`, `database.local.php`).

---

## [2.6.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Fitur Notifikasi & Pemberitahuan WhatsApp ke Operator SKPD (`/wa`):**
  - **Integrasi Langsung pada Verifikasi RKBMD (`/verifikasi/detail`):** Tombol aksi *"Notifikasi WA"* untuk langsung menyiapkan dan mengirim pesan WhatsApp saat usulan memerlukan revisi/perbaikan, disetujui, maupun ditolak.
  - **Integrasi pada Verifikasi Standar Satuan Harga & Biaya (`/ssh/verifikasi` & `/sbu/verifikasi`):** Tombol icon WhatsApp pada baris tabel antrean serta tombol *"Draf Notif WA"* di modal pengembalian revisi usulan.
  - **Draf Pesan Resmi Otomatis (WhatsApp Markdown):** Menghasilkan teks resmi berformat indah dengan kop instansi SIPA Kab. Tapin, nama operator dan SKPD, nomor/kode usulan, status usulan, catatan verifikator BKAD, serta tautan login/detail untuk tindak lanjut cepat.
  - **Modal Interaktif Notifikasi WhatsApp Global (`templates/wa_modal`):**
    - Otomatis mendeteksi nomor kontak WhatsApp operator SKPD (fallback ke nomor dinas SKPD).
    - Menampilkan pratinjau teks pesan yang dapat diedit langsung.
    - Tombol *Buka WhatsApp Web / App* (`api.whatsapp.com/send`), *Salin Teks*, dan *Kirim via Gateway Otomatis*.
  - **Field Nomor WhatsApp (`no_wa`) pada Profil Pengguna:** Input nomor WhatsApp pada form Tambah/Edit Pengguna (`/master/user`) dan badge klik langsung chat WA pada tabel pengguna.
  - **Halaman Pengaturan Integrasi WhatsApp (`/wa/settings`):** Panel konfigurasi bagi Admin untuk memilih mode Direct Click-to-Chat (100% gratis & tanpa server tambahan) atau WhatsApp Gateway API (Fonnte / Generic Webhook), serta panel uji coba kirim pesan langsung.

---

## [2.5.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Pengaturan Hak Akses Menu & Modul Granular Per-User (Granular RBAC):**
  - **Menu Checklist di Admin Master Pengguna (`/master/user`):** Admin dapat menentukan dan mencentang secara spesifik modul apa saja yang dapat diakses oleh masing-masing akun pengguna (operator SKPD maupun peran lainnya).
  - **Dukungan Preset Cepat 1-Klik:**
    - *Preset User A:* Khusus modul Standar Satuan Harga (`ssh`), Standar Biaya Umum (`sbu`), dan Pusat Laporan (`laporan`).
    - *Preset User B:* Khusus modul Perencanaan RKBMD 5 instrumen (`rkbmd_pengadaan`, `rkbmd_pemeliharaan`, `rkbmd_pemanfaatan`, `rkbmd_pemindahtanganan`, `rkbmd_penghapusan`), dan Pusat Laporan (`laporan`).
    - *Pilih Semua Menu* dan *Bersihkan Semua Centang*.
  - **Visualisasi Status Izin pada Tabel Pengguna:** Kolom baru *"Hak Akses Menu"* yang menampilkan badge pill indikator modul aktif (`RKBMD (5)`, `SSH`, `SBU`, `Laporan`, `Verifikasi`, `Akses Penuh (Admin)`, atau `Default Role`).
  - **Proteksi Ketat Controller-Level (HTTP 403 Forbidden):**
    - `Rkbmd`: Validasi jenis instrumen RKBMD (`can_access('rkbmd_' . $jenis)`).
    - `Ssh`: Pemeriksaan hak akses modul Standar Satuan Harga (`can_access('ssh')`).
    - `Sbu`: Pemeriksaan hak akses modul Standar Biaya Umum (`can_access('sbu')`).
    - `Laporan`: Pemeriksaan hak akses modul Pusat Laporan & Rekap (`can_access('laporan')`).
  - **Navigasi Sidebar & Dashboard Adaptif:** Sidebar navigation drawer dan kartu aksi cepat di dashboard secara otomatis menyembunyikan modul yang tidak diizinkan untuk pengguna tersebut.
  - **Auto-Migration & Database Schema:** Penambahan kolom `menu_permissions TEXT NULL` pada tabel `users` serta mekanisme safe auto-migration pada `User_model`.

---

## [2.4.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Perombakan Total Dashboard Utama Terpadu SIPA (`/dashboard`):**
  - **Integrasi Penuh Modul Standar Harga (SSH & SBU):** Mengakhiri keterisolasian data Standar Harga, kini dipantau secara real-time bersama dengan modul RKBMD.
  - **Banner Live Jadwal Pengusulan:** Indikator dinamis status jadwal pengusulan SSH & SBU (apakah jadwal sedang DIBUKA beserta tanggal batas akhir, atau DITUTUP oleh BKAD).
  - **Quick Action Bar (Akses Cepat):** Tombol aksi cepat kontekstual berdasarkan peran pengguna (`+ Usul RKBMD`, `+ Usul SSH`, `+ Usul SBU`, `Verifikasi BKAD`, `Pusat Laporan & Rekap Eksekutif`).
  - **4 Kartu Metrik KPI Modern Bergradien:** Total Seluruh Usulan Terpadu, Total Pagu Usulan Terpadu, Antrean Menunggu Verifikasi BKAD, dan Kepatuhan Partisipasi SKPD (dengan bubble glassmorphism icons).
  - **Dua Visualisasi Grafik Interaktif (Chart.js):**
    - *Grafik Batang:* Distribusi Alokasi Anggaran Terpadu per Modul (Pengadaan, Pemeliharaan, Pemanfaatan, Pemindahtanganan, Penghapusan, SSH, dan SBU).
    - *Grafik Donat:* Proporsi Status Usulan (Draft, Diajukan/Verifikasi, Disetujui/Ditetapkan, Ditolak/Revisi).
  - **Ringkasan Modul Terpadu Simetris:**
    - *Modul Standar Harga (SSH & SBU):* 2 kartu performa dengan breakdown status (Draft, Diajukan, Diverifikasi, Ditetapkan) serta total nilai pagu.
    - *Modul RKBMD (5 Instrumen):* 5 kartu instrumen (Pengadaan, Pemeliharaan, Pemanfaatan, Pemindahtanganan, Penghapusan) ditambah 1 kartu rekap total membentuk grid 3x2 simetris yang rapi.
  - **Monitoring Progres SKPD & Aktivitas Usulan Terbaru:** Tabulasi usulan terbaru RKBMD vs Standar Harga dan monitoring per SKPD.

- **Peningkatan Sub-Dashboard Verifikasi & Penetapan SSH/SBU:**
  - Penambahan Kartu Indikator KPI Antrean Kerja pada `/ssh/verifikasi` dan `/sbu/verifikasi` (*Menunggu Verifikasi*, *Telah Diverifikasi*, *Perlu Revisi SKPD*, *Total Berkas*).
  - Penambahan Kartu Indikator KPI Antrean Kerja pada `/ssh/penetapan` dan `/sbu/penetapan` (*Menunggu Penetapan Resmi*, *Telah Ditetapkan (SK)*, *Total Berkas*).

---

## [2.3.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Pusat Laporan & Dashboard Eksekutif SIPA (`/laporan`):**
  - **4 Kartu KPI Eksekutif Utama:** Menampilkan Total Usulan Masuk (RKBMD + Standar Harga), Total Pagu Diusulkan (Rp), Realisasi Disetujui/Ditetapkan (Rp) dengan indikator persentase *Approval Rate*, serta Kepatuhan Partisipasi SKPD lengkap dengan progress bar.
  - **Visualisasi Grafik Interaktif Modern (Chart.js):**
    - *Bar Chart:* Alokasi dan distribusi pagu anggaran per 5 jenis usulan RKBMD (Pengadaan, Pemeliharaan, Pemanfaatan, Pemindahtanganan, Penghapusan).
    - *Donut Chart:* Komposisi persentase status seluruh usulan gabungan (Disetujui/Ditetapkan, Menunggu Verifikasi, Draft, Direvisi/Ditolak).
  - **Sistem Tabulasi Terpadu (Multi-Tab Interface):**
    - **Tab 1: Rekapitulasi RKBMD:** 5 kartu instrumen seimbang dan tabel usulan RKBMD interaktif.
    - **Tab 2: Rekapitulasi Standar Harga (SSH & SBU):** Kartu komparasi SSH vs SBU (status dan pagu) beserta tabel rincian usulan standar harga dan tautan bukti survey.
    - **Tab 3: Matriks Kepatuhan SKPD:** Monitoring komprehensif 66 SKPD se-Kabupaten Tapin dengan status kepatuhan (*Lengkap*, *Sebagian*, *Belum Ada Usulan*).
  - **Fitur Ekspor & Cetak Laporan Resmi:**
    - Ekspor Spreadsheet Excel/CSV per modul (`/laporan/export/rkbmd/excel`, `/laporan/export/ssh_sbu/excel`, `/laporan/export/kepatuhan/excel`).
    - Halaman cetak laporan resmi ber-kop Pemerintah Kabupaten Tapin & BKAD (`/laporan/cetak`) siap ditandatangani Kepala BKAD.
  - **Peningkatan Filter & UX:** Filter Tahun Anggaran, SKPD, Status Usulan, Kata Kunci, dan tombol *Reset Filter* satu klik.

---

## [2.2.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Mandatori 3 Berkas Bukti Survey Harga Pasar / Brosur Resmi:**
  - Peningkatan formulir pengusulan SSH & SBU (`/ssh/tambah`, `/ssh/edit`, `/sbu/tambah`, `/sbu/edit`): dari 1 upload berkas tunggal menjadi **3 berkas bukti survey pasar / brosur resmi toko/distributor** yang independen (`file_lampiran`, `file_lampiran_2`, `file_lampiran_3`).
  - **Validasi Ketat Wajib Terisi (Strict Mandatory):**
    - Client-side validation (SweetAlert2 & Bootstrap visual states): Mengharuskan ketiga slot survey diunggah dan membatasi ukuran maksimal 5MB per berkas.
    - Server-side validation pada controller `Ssh.php` dan `Sbu.php`: Menggagalkan pengajuan usulan jika salah satu atau lebih dari ketiga berkas survey belum diunggah.
    - Edit mode safeguard: Memastikan integritas data ketiga slot survey tetap lengkap (baik berkas yang sudah ada maupun berkas baru yang diganti).
  - Tampilan visual kartu modern 3 kolom dengan nomor berkas, label *"Wajib"*, petunjuk survey toko/vendor, dan tombol preview/download berkas saat mode edit.
  - Multi-file download routes: Dukungan pengunduhan berkas per nomor survey (`/ssh/download/{id}/{slot}` dan `/sbu/download/{id}/{slot}`) untuk slot 1, 2, dan 3.
  - Kolom bukti survey pada tabel daftar usulan (`/ssh/usulan`, `/sbu/usulan`) dan verifikasi (`/ssh/verifikasi`, `/sbu/verifikasi`) menampilkan 3 tombol pintasan unduh (`S1`, `S2`, `S3`) dengan tooltip.
  - Halaman detail usulan (`/ssh/detail/{id}`, `/sbu/detail/{id}`) menyajikan rincian lengkap ketiga dokumen survey pasar yang diunggah.
  - Script migrasi database: `database/migrations/add_bukti_survey_3_files.sql` untuk penambahan kolom `file_lampiran_2`, `file_nama_asli_2`, `file_lampiran_3`, `file_nama_asli_3` pada tabel `standar_harga_usulan`.

---

## [2.1.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Master Data Standar Harga SSH & SBU TA 2027 (Katalog Referensi Resmi):**
  - Integrasi 11.519 data resmi dari spreadsheet SIPD RI Kabupaten Tapin: **5.786 item SSH** (`export_excel_ssh_Kab. Tapin.xlsx`) dan **5.733 item SBU** (`export_excel_sbu_Kab. Tapin.xlsx`).
  - Pembuatan tabel katalog `ref_standar_harga` lengkap dengan kode kelompok, kode standar, nama barang/standar, spesifikasi teknis rinci, satuan, harga satuan 2027, kode rekening belanja SIPD RI, nama rekening belanja, dan tahun anggaran.
  - Halaman antarmuka katalog Master Data SSH (`/ssh/master_data`) dan SBU (`/sbu/master_data`) dengan Server-Side Pagination cepat (< 30ms), kartu KPI statistik, pencarian Fulltext, filter kategori, dan tombol cepat *"Usulkan"*.
- **Modul Penjadwalan Pengusulan Standar Harga (`standar_harga_jadwal`):**
  - Manajemen periode pengusulan oleh BKAD (Admin/Verifikator) untuk SSH dan SBU per tahun anggaran (`/ssh/jadwal` dan `/sbu/jadwal`).
  - Mekanisme penguncian pengusulan SKPD: tombol dan form tambah usulan otomatis terkunci (*disabled*) dengan status *"Menunggu Pembuatan Jadwal oleh BKAD"* jika tidak ada jadwal aktif yang dibuka.
  - Banner indikator jadwal dinamis pada daftar usulan SKPD yang menampilkan status (Buka/Tutup), periode tanggal mulai-selesai, dan catatan dari BKAD.
  - Kemudahan saklar toggle status jadwal (Buka/Tutup) dalam satu klik oleh tim BKAD.
- **Pencarian Cerdas Rekening Belanja SIPD RI Berdasarkan Nama:**
  - Antarmuka pencarian akun belanja pada formulir usulan SSH & SBU dengan dukungan pengetikan nama kebutuhan belanja (contoh: *"Alat Tulis"*, *"Kertas"*, *"Honorarium"*, *"Perjalanan Dinas"*, *"Pemeliharaan"*).
  - Sistem otomatis menampilkan sugesti hasil dari 9.617 referensi akun belanja SIPD RI (`ref_akun_belanja`) dan langsung memunculkan **Kode Rekening Belanja** resmi dalam bentuk kartu badge visual interaktif.
  - Peningkatan metode `searchSelect2` pada `Akun_model.php` dengan pencocokan multi-kata (*multi-word search*) fleksibel.
- **Penyelarasan Kategori Barang & Jasa dengan Master Data TA 2027:**
  - Penambahan klasifikasi aset BMD resmi (*Bahan & Persediaan Habis Pakai*, *Peralatan dan Mesin*, *Gedung dan Bangunan*, *Jalan, Irigasi dan Jaringan*, *Aset Tetap Lainnya*, *Tanah*, dll.) ke dalam daftar dropdown kategori SSH & SBU.
  - Dropdown kategori kini bersifat dinamis menggabungkan kategori master dari database `ref_standar_harga` dan kategori fungsional.
  - Pemilihan item master pada form usulan otomatis memilih (*auto-select*) kategori barang yang tepat tanpa perlu diubah manual oleh operator.
- **Interkoneksi Data Menyeluruh Antar Modul:**
  - Pilihan mode pengusulan pada formulir: **Pilih dari Master Data TA 2027** atau **Input Manual Standar Baru**.
  - Autocomplete AJAX Select2 terhubung ke master katalog (`/ajax/standar_harga/search` & `/ajax/standar_harga/detail/(:num)`).
  - Pengisian otomatis (*auto-populate*) nama standar, spesifikasi teknis, satuan, kelompok akun belanja SIPD RI, serta harga dasar TA 2027.
  - Komparasi harga usulan terhadap baseline 2027 dengan indikator visual selisih dan persentase perubahan harga.
  - Sinkronisasi otomatis ke katalog master (`ref_standar_harga`) saat usulan disetujui pada tahap penetapan akhir.
- **Endpoint API AJAX Baru:**
  - `GET /ajax/standar_harga/search?q={keyword}&tipe={ssh|sbu}&tahun={2027}`: Autocomplete Select2 katalog master standar harga.
  - `GET /ajax/standar_harga/detail/{id}`: Pengambilan data detail item master beserta rekening belanja SIPD terkait.

### ⚡ Diubah (Changed)
- **Versi Aplikasi:** Dinaikkan ke `2.1.0` pada `application/config/config.php` dan tampilan footer sistem.
- **Struktur Tabel Usulan:** Penambahan kolom relasi `master_standar_id`, `kode_kelompok`, `kode_rekening`, `nama_rekening`, dan `harga_acuan_master` pada tabel `standar_harga_usulan`.
- **Navigasi Sidebar:** Penambahan menu *Jadwal Pengusulan* pada modul SSH dan SBU untuk role Admin dan Verifikator.

---

## [2.0.0] - 2026-10-10

### 🚀 Ditambahkan (Added)
- **Modul Standar Satuan Harga (SSH):**
  - Pemisahan modul khusus barang fisik dan material baru dengan rute mandiri (`/ssh/usulan`, `/ssh/verifikasi`, `/ssh/penetapan`, `/ssh/master_data`).
  - Formulir input terstandarisasi untuk barang fisik, spesifikasi teknis, survei pasar, dan berkas bukti dukung.
  - Alur persetujuan 5 status: `Draft` &rarr; `Diajukan` &rarr; `Direvisi` &rarr; `Diverifikasi` &rarr; `Ditetapkan`.
  - Riwayat audit log aktivitas status pada tabel `standar_harga_log`.
- **Modul Standar Biaya Umum (SBU):**
  - Pemisahan modul khusus belanja non-fisik, honorarium tim/narasumber, konsultan perorangan, uang harian perjalanan dinas, sewa gedung, dan tarif jasa (`/sbu/usulan`, `/sbu/verifikasi`, `/sbu/penetapan`, `/sbu/master_data`).
  - Dukungan satuan berbasis orang/waktu/kegiatan seperti OB, OH, OJ, OK, Kegiatan, Paket.
- **Modul Master Referensi Akun Belanja (SIPD RI):**
  - Impor dan integrasi database referensi dari spreadsheet `sipd_ri_r_akun.xlsx`.
  - Tabel `ref_akun_belanja` memuat **9.617 akun belanja** (`5.x`) sesuai Permendagri No. 90 Tahun 2019 dan Kepmendagri No. 050-5888.
  - Tabel `ref_akun` memuat seluruh **30.669 akun SIPD RI** (Pendapatan `4.x`, Belanja `5.x`, Pembiayaan `6.x`).
  - View alias `akun_belanja` untuk fleksibilitas query database.
  - Halaman antarmuka manajemen referensi akun belanja pada `/master/akun_belanja` lengkap dengan 4 kartu KPI statistik dan pencarian berjenjang (*hierarchical indentation*).
- **Endpoint API AJAX:**
  - `GET /ajax/akun_belanja/search`: Autocomplete Select2 akun belanja dengan filter leaf/sub-rincian.
  - `GET /ajax/barang/search`: Autocomplete Select2 barang BMD.
- **Peningkatan UI/UX Responsif:**
  - Tombol tutup drawer (`#sidebarClose`) pada header mobile sidebar.
  - Skrip anti-FOUC (*Flash of Unstyled Content*) di `header.php` agar status sidebar collapsed pada desktop tersimpan mulus di `localStorage`.

### ⚡ Diubah (Changed)
- **Versi Aplikasi:** Dinaikkan dari `1.0.0` ke `2.0.0` pada `application/config/config.php` dan tampilan footer template.
- **Optimasi Master Data Barang BMD (`/master/barang`):**
  - Mengganti pemanggilan 13.367 barang sekaligus dengan **Server-Side Pagination** (`LIMIT` & `OFFSET`), menurunkan konsumsi memori HTML dari ~10 MB menjadi ~35 KB (hemat 99% RAM server).
  - Waktu muat halaman turun dari beberapa detik menjadi instan (**< 50ms**).
  - Tampilan visual baru dengan 4 kartu statistik KPI (Total Barang, Peralatan & Mesin, Gedung & Bangunan, Barang Aktif).
  - Filter pencarian teks/kode barang, kategori warna, ketersediaan harga standar, dan paging dinamis.
- **Fungsi Tombol Hamburger (`#sidebarToggle`):**
  - **Desktop ($\ge 992\text{px}$):** Melipat sidebar dan memperluas konten utama (*full-width canvas*).
  - **Mobile ($< 992\text{px}$):** Menampilkan drawer samping (*off-canvas*) dengan backdrop blur dan dukungan penutupan via backdrop, tombol `X`, tombol hamburger, atau tombol `Escape`.
  - Penyesuaian lebar kolom tabel otomatis (`columns.adjust()`) saat sidebar ditransisikan.

### 🛡️ Keamanan & Validasi (Fixed & Security)
- **Validasi Duplikasi Kode:** Penambahan validasi keunikan `kode_barang` dan `kode_akun` pada controller `Master.php` sebelum menjalankan perintah `INSERT` atau `UPDATE`, mencegah database error 1062 saat pengguna mengedit data.
- **Pembersihan Data Duplikat:** Skrip migrasi `fix_duplicate_barang.sql` untuk merapikan whitespace dan mengalihkan relasi ganda Pipet Tetes secara aman pada `rkbmd_penghapusan`.
- **Migrasi Idempotent:** Pembaruan skrip migrasi `optimize_barang_table.sql` menggunakan Stored Procedure dengan pemeriksaan `information_schema.statistics` agar tidak terjadi error `Duplicate key name 'idx_nama_barang'` saat dieksekusi di server VPS.
- **Isolasi Konfigurasi Lokal:** Penggunaan `database.local.php` yang terdaftar pada `.gitignore` untuk mencegah overwrite kredensial database VPS saat menjalankan `git pull`.
- **Kebijakan Row-Level Security (RLS):** Pengamanan data usulan SSH/SBU agar SKPD hanya dapat mengedit draf usulan miliknya sendiri.

---

## [1.0.0] - 2026-08-18

### 🚀 Ditambahkan (Added)
- Rilis perdana modul perencanaan RKBMD Kabupaten Tapin:
  - Usulan Pengadaan Barang BMD.
  - Usulan Pemeliharaan Barang BMD.
  - Usulan Pemanfaatan Barang BMD.
  - Usulan Pemindahtanganan Barang BMD.
  - Usulan Penghapusan Barang BMD.
- Modul Master Data SKPD, Master Data Barang, Master Periode RKBMD.
- Modul Verifikasi RKBMD oleh tim aset BKAD.
- Autentikasi pengguna berbasis peran (Admin, SKPD, Verifikator, Pimpinan).
- Modul Notifikasi internal dan log aktivitas audit.
- Fitur ekspor laporan RKBMD format Excel dan PDF.
