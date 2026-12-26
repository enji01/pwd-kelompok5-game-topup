<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: login.php?pesan=wajib_login");
    exit;
}

require_once "config/koneksi.php";

$trx_id = (int) ($_GET["id"] ?? 0);
$uid = (int) $_SESSION["user_id"];

$sql_hdr = "SELECT t.*, g.nama_game, v.kode AS kode_voucher
            FROM transaksi t
            JOIN games g ON t.game_id = g.id
            LEFT JOIN vouchers v ON t.voucher_id = v.id
            WHERE t.id = ? AND t.user_id = ? LIMIT 1";
$stmt_hdr = mysqli_prepare($koneksi, $sql_hdr);
mysqli_stmt_bind_param($stmt_hdr, "ii", $trx_id, $uid);
mysqli_stmt_execute($stmt_hdr);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_hdr));
mysqli_stmt_close($stmt_hdr);

if (!$trx) {
    header("Location: riwayat_transaksi.php");
    exit;
}

$sql_item = "SELECT dt.akun_tujuan, dt.jumlah, dt.harga_satuan, dt.subtotal, p.nama_produk, g.nama_game
             FROM detail_transaksi dt
             JOIN products p ON dt.product_id = p.id
             JOIN games g ON p.game_id = g.id
             WHERE dt.transaksi_id = ?";
$stmt_item = mysqli_prepare($koneksi, $sql_item);
mysqli_stmt_bind_param($stmt_item, "i", $trx_id);
mysqli_stmt_execute($stmt_item);
$items = mysqli_stmt_get_result($stmt_item);

$judul_halaman = "Detail Transaksi - AFE Store";
require_once "includes/header.php";
?>

<div class="kartu-gelap p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Detail: <span class="teks-aksen"><?php echo htmlspecialchars($trx["kode_invoice"]); ?></span></h3>
        <a href="riwayat_transaksi.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>

    <div class="row g-3 mb-4 small">
        <div class="col-md-4">Tanggal: <strong><?php echo htmlspecialchars($trx["tanggal"]); ?></strong></div>
        <div class="col-md-4">Status Bayar: <span class="badge bg-secondary"><?php echo htmlspecialchars($trx["status_pembayaran"]); ?></span></div>
        <div class="col-md-4">Status Pesanan: <span class="badge bg-aksen text-dark"><?php echo htmlspecialchars($trx["status_pesanan"]); ?></span></div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table table-dark-kustom align-middle">
            <thead>
                <tr>
                    <th>Game &amp; Akun Tujuan</th>
                    <th>Nama Produk</th>
                    <th>Harga Satuan</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($it = mysqli_fetch_assoc($items)) { ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?php echo htmlspecialchars($it["nama_game"]); ?></div>
                            <div class="small text-secondary"><?php echo htmlspecialchars($it["akun_tujuan"]); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($it["nama_produk"]); ?></td>
                        <td>Rp<?php echo number_format($it["harga_satuan"], 0, ",", "."); ?></td>
                        <td><?php echo (int) $it["jumlah"]; ?></td>
                        <td class="teks-aksen">Rp<?php echo number_format($it["subtotal"], 0, ",", "."); ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <?php
    $label_potongan = array();
    if (!empty($trx["kode_voucher"])) {
        $label_potongan[] = "Voucher " . htmlspecialchars($trx["kode_voucher"]);
    }
    if ((int) $trx["poin_digunakan"] > 0) {
        $label_potongan[] = number_format((int) $trx["poin_digunakan"], 0, ",", ".") . " Poin";
    }
    $teks_potongan = !empty($label_potongan) ? implode(" + ", $label_potongan) : "Tidak ada";
    ?>
    <div class="text-end">
        <div>Subtotal: Rp<?php echo number_format($trx["subtotal"], 0, ",", "."); ?></div>
        <div>Potongan (<?php echo $teks_potongan; ?>): -Rp<?php echo number_format($trx["potongan_harga"], 0, ",", "."); ?></div>
        <div class="fs-4 fw-bold teks-aksen">Total: Rp<?php echo number_format($trx["total"], 0, ",", "."); ?></div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>