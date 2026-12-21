<?php require_once "cek_admin.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul_halaman ?? "Admin Panel - AFE Store"); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark nav-kustom sticky-top">
    <div class="container">
        <a class="navbar-brand brand-toko" href="index.php">Admin <span class="teks-aksen">AFE Store</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuAdmin">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuAdmin">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="game.php">Game</a></li>
                <li class="nav-item"><a class="nav-link" href="produk.php">Produk &amp; Harga</a></li>
                <li class="nav-item"><a class="nav-link" href="pemain_dummy.php">Pemain Dummy</a></li>
                <li class="nav-item"><a class="nav-link" href="voucher.php">Voucher</a></li>
                <li class="nav-item"><a class="nav-link" href="member.php">Member</a></li>
                <li class="nav-item"><a class="nav-link" href="transaksi.php">Transaksi</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="../index.php" class="btn btn-outline-aksen btn-sm">Lihat Web</a>
                <a href="../logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">