<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role_aktif = $_SESSION["role"] ?? "guest";
$nama_aktif = $_SESSION["nama"] ?? "Tamu";
$jumlah_keranjang = 0;

if (isset($_SESSION["keranjang"]) && is_array($_SESSION["keranjang"])) {
    foreach ($_SESSION["keranjang"] as $item_cart) {
        $jumlah_keranjang += (int) $item_cart["jumlah"];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul_halaman ?? "AFE Store - Simulasi Game Top-Up"); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark nav-kustom sticky-top">
    <div class="container">
        <a class="navbar-brand brand-toko" href="index.php">AFE<span class="teks-aksen">Store</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Semua Game</a>
                </li>
                <?php if ($role_aktif === "member") { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="keranjang.php">
                            Keranjang <span class="badge bg-aksen text-dark ms-1"><?php echo $jumlah_keranjang; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat_transaksi.php">Riwayat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="akun_member.php">Akun &amp; Poin</a>
                    </li>
                <?php } elseif ($role_aktif === "admin") { ?>
                    <li class="nav-item">
                        <a class="nav-link teks-aksen" href="admin/index.php">Dashboard Admin</a>
                    </li>
                <?php } ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($role_aktif === "guest") { ?>
                    <span class="badge badge-tamu">Guest (1 Item)</span>
                    <a href="login.php" class="btn btn-outline-aksen btn-sm">Masuk</a>
                    <a href="register.php" class="btn btn-aksen btn-sm">Daftar</a>
                <?php } else { ?>
                    <span class="text-secondary small">Halo, <strong class="text-white"><?php echo htmlspecialchars($nama_aktif); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm">Keluar</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
