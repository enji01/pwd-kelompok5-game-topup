<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: login.php?pesan=wajib_login");
    exit;
}

$keranjang = $_SESSION["keranjang"] ?? array();
$total_awal = 0;

$judul_halaman = "Keranjang Belanja - LimaTopUp";
require_once "includes/header.php";
?>

<div class="kartu-gelap p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Keranjang Belanja Member</h3>
        <a href="index.php" class="btn btn-outline-info btn-sm">+ Tambah Item Lain</a>
    </div>

    <?php if (($_GET["status"] ?? "") === "ditambah") { ?>
        <div class="alert alert-success">Item berhasil ditambahkan ke keranjang!</div>
    <?php } ?>

    <?php if (empty($keranjang)) { ?>
        <div class="alert alert-secondary mb-0">
            Keranjangmu masih kosong. Silakan pilih game di <a href="index.php" class="alert-link">Katalog Game</a>.
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-dark-kustom align-middle">
                <thead>
                    <tr>
                        <th>Game &amp; Akun Tujuan</th>
                        <th>Item</th>
                        <th>Harga Satuan</th>
                        <th style="width: 170px;">Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keranjang as $idx => $item) { ?>
                        <?php
                        $subtotal = (int) $item["harga"] * (int) $item["jumlah"];
                        $total_awal += $subtotal;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($item["nama_game"]); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($item["akun_tujuan"]); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($item["nama_produk"]); ?></td>
                            <td>Rp<?php echo number_format($item["harga"], 0, ",", "."); ?></td>
                            <td><?php echo (int) $item["jumlah"]; ?></td>
                            <td class="fw-semibold text-info">
                                Rp<?php echo number_format($subtotal, 0, ",", "."); ?>
                            </td>
                            <td>
                                <span class="text-secondary small">Menunggu Tahap 2</span>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
            <div>
                <span class="text-secondary">Total Sementara:</span>
                <span id="total-keranjang" class="fs-4 fw-bold text-info ms-2">
                    Rp<?php echo number_format($total_awal, 0, ",", "."); ?>
                </span>
            </div>
            <a href="checkout.php" class="btn btn-info text-dark fw-semibold px-4">
                Lanjut ke Checkout
            </a>
        </div>
    <?php } ?>
</div>

<?php require_once "includes/footer.php"; ?>