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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark nav-kustom sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold text-info" href="index.php">AFE Store</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Katalog Game</a>
                </li>
                <?php if ($role_aktif === "member") { ?>
                    <li class="nav-item">
                        <a class="nav-link" href="keranjang.php">
                            Keranjang <span class="badge bg-info text-dark"><?php echo $jumlah_keranjang; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat_transaksi.php">Riwayat Transaksi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="akun_member.php">Akun &amp; Poin</a>
                    </li>
                <?php } elseif ($role_aktif === "admin") { ?>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="admin/index.php">Dashboard Admin</a>
                    </li>
                <?php } ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($role_aktif === "guest") { ?>
                    <span class="badge bg-secondary">Mode Guest (1 Item)</span>
                    <a href="login.php" class="btn btn-outline-info btn-sm">Login</a>
                    <a href="register.php" class="btn btn-info btn-sm text-dark fw-semibold">Daftar</a>
                <?php } else { ?>
                    <span class="text-light small">Halo, <strong><?php echo htmlspecialchars($nama_aktif); ?></strong></span>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
