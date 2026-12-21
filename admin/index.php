<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$total_game = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM games"))["total"];
$total_produk = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM products"))["total"];
$total_member = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'member'"))["total"];
$total_antrean = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi WHERE status_pesanan = 'Menunggu Diproses'"))["total"];

$judul_halaman = "Dashboard Admin - AFE Store";
require_once "header_admin.php";
?>

<h3 class="mb-4">Dashboard Admin</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="kartu-gelap p-3">
            <div class="text-secondary small">Total Game</div>
            <div class="fs-2 fw-bold teks-aksen"><?php echo (int) $total_game; ?></div>
            <a href="game.php" class="small teks-aksen text-decoration-none">Kelola Game &rarr;</a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="kartu-gelap p-3">
            <div class="text-secondary small">Total Produk</div>
            <div class="fs-2 fw-bold teks-aksen"><?php echo (int) $total_produk; ?></div>
            <a href="produk.php" class="small teks-aksen text-decoration-none">Kelola Produk &rarr;</a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="kartu-gelap p-3">
            <div class="text-secondary small">Total Member</div>
            <div class="fs-2 fw-bold teks-aksen"><?php echo (int) $total_member; ?></div>
            <a href="member.php" class="small teks-aksen text-decoration-none">Lihat Member &rarr;</a>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="kartu-gelap p-3 border-warning">
            <div class="text-secondary small">Menunggu Diproses</div>
            <div class="fs-2 fw-bold text-warning"><?php echo (int) $total_antrean; ?></div>
            <a href="transaksi.php" class="small text-warning text-decoration-none">Proses Pesanan &rarr;</a>
        </div>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>