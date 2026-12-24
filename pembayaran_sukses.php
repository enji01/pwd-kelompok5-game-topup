<?php
session_start();
require_once "config/koneksi.php";

$invoice = trim($_GET["invoice"] ?? "");
$sql = "SELECT t.*, g.nama_game FROM transaksi t JOIN games g ON t.game_id = g.id WHERE t.kode_invoice = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "s", $invoice);
mysqli_stmt_execute($stmt);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$trx) {
    header("Location: index.php");
    exit;
}

$judul_halaman = "Pembayaran Berhasil - AFE Store";
require_once "includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="kartu-gelap p-4 text-center">
            <div class="badge bg-success fs-6 mb-3">Pembayaran Simulasi Berhasil</div>
            <h4 class="mb-3"><?php echo htmlspecialchars($trx["kode_invoice"]); ?></h4>

            <div class="text-start bg-dark rounded p-3 mb-4 small">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Game</span>
                    <span><?php echo htmlspecialchars($trx["nama_game"]); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Akun Tujuan</span>
                    <span><?php echo htmlspecialchars($trx["akun_tujuan"]); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Total Bayar</span>
                    <strong class="teks-aksen">Rp<?php echo number_format($trx["total"], 0, ",", "."); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Status Pesanan</span>
                    <span class="badge bg-aksen text-dark"><?php echo htmlspecialchars($trx["status_pesanan"]); ?></span>
                </div>
                <?php if ($trx["user_id"] !== null && (int) $trx["poin_didapat"] > 0) { ?>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Poin Didapat</span>
                        <strong class="text-success">+<?php echo (int) $trx["poin_didapat"]; ?> Poin</strong>
                    </div>
                <?php } ?>
            </div>

            <div class="d-flex gap-2 justify-content-center">
                <a href="index.php" class="btn btn-outline-aksen">Kembali ke Katalog</a>
                <?php if (($_SESSION["role"] ?? "") === "member") { ?>
                    <a href="riwayat_transaksi.php" class="btn btn-aksen">Lihat Riwayat Saya</a>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>