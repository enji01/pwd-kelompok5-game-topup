# AFE Store — Website Simulasi Game Top-Up (Kelompok 5)

## Deskripsi Aplikasi
**AFE Store** adalah aplikasi web simulasi layanan top-up item dan mata uang dalam game (*Mobile Legends*, *Free Fire*, dan *Genshin Impact*) yang dibangun untuk memenuhi Project Kelompok mata kuliah **Pemrograman Web Dasar**.

Aplikasi ini menggunakan **PHP Native** (`mysqli` prosedural dengan `mysqli_prepare`), **HTML**, **CSS** (Bootstrap 5 + CSS kustom `assets/css/style.css`), **JavaScript**, dan database **MySQL/MariaDB**. Seluruh data game, nominal produk, validasi akun pemain (*dummy*), maupun simulasi QR pembayaran dijalankan secara lokal tanpa integrasi API eksternal.

---

## Anggota Kelompok & Pembagian Tugas
1. **Enzi Naufal Faiz (`250302104`)** — *Job 1 (Ketua, Fondasi, Autentikasi & Etalase Game)*
   * Inisialisasi repository GitHub, `README.md`, struktur folder, `config/koneksi.php`, layout bersama (`includes/header.php`, `includes/footer.php`), styling kustom (`assets/css/style.css`), dan validasi form JS (`assets/js/validasi.js`).
   * Sistem autentikasi `$_SESSION` (`register.php`, `login.php`, `logout.php`).
   * Halaman katalog utama (`index.php` + pencarian game real-time) dan halaman detail game (`game.php` dengan form akun berbeda per game dan validasi akun pemain ke database dummy lokal).
2. **Aditya Tri Prasetyo (`250102096`)** — *Job 2 (Keranjang, Checkout, Poin/Voucher, Pembayaran & Riwayat Member)*
   * Keranjang belanja multi-item khusus Member (`keranjang.php`) berbasis `$_SESSION['keranjang']` beserta perhitungan subtotal dan total otomatis menggunakan JavaScript.
   * Halaman checkout (`checkout.php`) untuk jalur *Guest* (1 item + email manual) dan jalur *Member* (multi-item + validasi kode voucher + *toggle switch* poin saldo yang dapat digabung).
   * Simulasi pembayaran QR (`pembayaran.php` dengan *guard* anti-*double-submit* status `Pending`, pencairan bonus poin 1% / 1 poin per Rp100, pengurangan kuota voucher) dan ringkasan sukses (`pembayaran_sukses.php`).
   * Riwayat transaksi (`riwayat_transaksi.php`), detail transaksi berbasis `JOIN` multi-tabel (`detail_transaksi.php`), serta halaman profil, saldo, mutasi poin, dan daftar voucher (`akun_member.php`).
3. **Fawwaz Fadhlur Rahman Ayyasi (`250202108`)** — *Job 3 (Panel Admin, CRUD Master Data & Kelola Pesanan)*
   * Proteksi sesi khusus Admin (`admin/cek_admin.php`), layout panel Admin buatan sendiri (`admin/header_admin.php`, `admin/footer_admin.php`), dan dashboard statistik (`admin/index.php`).
   * CRUD Data Master lengkap dengan validasi dan konfirmasi penghapusan JavaScript: Data Game (`admin/game.php`), Data Produk & Harga (`admin/produk.php`), Data Pemain Dummy (`admin/pemain_dummy.php`), dan Kode Voucher (`admin/voucher.php`).
   * Pemantauan daftar Member beserta riwayat mutasi poin (`admin/member.php`).
   * Daftar seluruh transaksi dengan pencarian invoice/email dan filter rentang tanggal (`admin/transaksi.php`), serta halaman detail transaksi (`JOIN`) dan pengelolaan status pesanan (`admin/detail_transaksi.php`) termasuk pengembalian/penarikan poin saat pesanan dibatalkan.

---

## Daftar Fitur

### A. Fitur Umum & Pelanggan (*Guest* dan *Member*)
* **Autentikasi Session:** Registrasi akun Member baru (`password_hash`), login satu pintu untuk Member dan Admin (`password_verify`), serta logout yang menghapus sesi.
* **Katalog & Pencarian Game:** Menampilkan daftar game aktif dilengkapi filter pencarian cepat secara *real-time* di beranda.
* **Form Akun Berbeda & Validasi Lokal:** Format input akun menyesuaikan tiap game (*User ID + Server ID* untuk MLBB, *Player ID* untuk Free Fire, *UID + Server Region* untuk Genshin Impact) dan dicocokkan ke tabel `dummy_players`.
* **Pembelian *Guest* (1 Item):** Pengunjung tanpa login dapat membeli 1 item dengan mengisi email manual saat checkout.
* **Keranjang Multi-Item (*Member*):** Member dapat membeli lebih dari 1 item dalam satu transaksi dengan subtotal dan total yang terhitung otomatis.
* **Sistem Poin & Voucher (*Member*):** Member dapat memvalidasi kode voucher dengan tombol **Gunakan** sekaligus mengaktifkan *switch* poin saldo (`1 poin = Rp1`), serta memperoleh bonus 1 poin tiap kelipatan Rp100 setelah pembayaran berhasil.
* **Simulasi Pembayaran QR:** Menampilkan gambar QR simulasi (`assets/img/bing_generated_qrcode.png`) dan memperbarui status transaksi menjadi `Success` serta status pesanan menjadi `Menunggu Diproses`.
* **Riwayat & Detail Transaksi (`JOIN`):** Member dapat melihat riwayat pesanan serta rincian item tiap transaksi melalui query `JOIN` multi-tabel, serta memantau mutasi saldo poin di halaman Akun & Poin.

### B. Fitur Panel Admin
* **Proteksi Hak Akses:** Seluruh halaman di folder `admin/` hanya dapat diakses oleh pengguna dengan `$_SESSION['role'] === 'admin'`.
* **Dashboard Ringkasan:** Menampilkan total game, produk, member, dan pesanan yang berstatus `Menunggu Diproses`.
* **CRUD Data Master:** Tambah, tampil, ubah, dan hapus data Game, Produk/Harga, Pemain Dummy, dan Voucher dilengkapi konfirmasi JavaScript sebelum penghapusan serta penanganan error *Foreign Key*.
* **Pencarian & Filter Tanggal Transaksi:** Mencari transaksi berdasarkan kode invoice/email dan menyaring berdasarkan rentang tanggal.
* **Kelola Status Pesanan:** Memperbarui status pesanan (`Menunggu Diproses` &rarr; `Diproses` &rarr; `Selesai` / `Dibatalkan`) beserta pengembalian poin terpakai dan penarikan poin bonus otomatis jika pesanan dibatalkan.

---

## Teknologi & Struktur Database
* **Teknologi:** HTML5, CSS3, Bootstrap 5, JavaScript, PHP Native (`mysqli` prosedural), MySQL/MariaDB (Laragon).
* **Database (`db_topup_game`):** Terdiri atas 8 tabel berelasi `FOREIGN KEY` (`InnoDB`), yaitu `users`, `games`, `products`, `dummy_players`, `vouchers`, `transaksi`, `detail_transaksi`, dan `point_histories`.

---

## Cara Instalasi & Menjalankan di Laragon
1. *Clone* repository ini ke dalam folder `www` milik Laragon (contoh: `C:\laragon\www\pwd-kelompok5-game-topup`):
   ```bash
   git clone https://github.com/enji01/pwd-kelompok5-game-topup.git
   ```
2. Jalankan aplikasi **Laragon**, lalu klik **Start All** untuk menyalakan Apache dan MySQL.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database baru bernama `db_topup_game`, lalu *import* berkas `database/db_topup_game.sql`.
4. Buka browser dan akses:
   ```text
   http://localhost/pwd-kelompok5-game-topup/
   ```
5. **Menyiapkan Akun Uji:**
   * Daftarkan akun melalui halaman `register.php`.
   * Untuk akun **Admin**, ubah nilai kolom `role` pada baris akun terkait di tabel `users` (via phpMyAdmin) dari `member` menjadi `admin`.
   * Untuk menguji validasi akun game awal, gunakan data uji pada tabel `dummy_players` (misalnya Mobile Legends: User ID `12345678`, Server ID `1234`; Free Fire: Player ID `987654321`; Genshin Impact: UID `800123456`, Region `Asia`).
