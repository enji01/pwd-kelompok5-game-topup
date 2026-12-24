<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$trx_id = (int) ($_GET["id"] ?? 0);

$sql_hdr = "SELECT t.*, g.nama_game, u.nama AS nama_member, v.kode AS kode_voucher
            FROM transaksi t
            JOIN games g ON t.game_id = g.id
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN vouchers v ON t.voucher_id = v.id
            WHERE t.id = ? LIMIT 1";
$stmt_hdr = mysqli_prepare($koneksi, $sql_hdr);
mysqli_stmt_bind_param($stmt_hdr, "i", $trx_id);
mysqli_stmt_execute($stmt_hdr);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_hdr));
mysqli_stmt_close($stmt_hdr);

if (!$trx) {
    header("Location: transaksi.php");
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

$judul_halaman = "Kelola Detail Transaksi - Admin";
require_once "header_admin.php";
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Detail Transaksi: <span class="teks-aksen"><?php echo htmlspecialchars($trx["kode_invoice"]); ?></span></h3>
    <a href="transaksi.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3">Rincian Item (JOIN Multi-Tabel)</h5>
            <div class="table-responsive mb-3">
                <table class="table table-dark-kustom table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Game &amp; Akun Tujuan</th>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Qty</th>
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
            <div class="text-end small">
                <div>Subtotal: Rp<?php echo number_format($trx["subtotal"], 0, ",", "."); ?></div>
                <div>Potongan: -Rp<?php echo number_format($trx["potongan_harga"], 0, ",", "."); ?></div>
                <div class="fs-5 fw-bold teks-aksen">Total: Rp<?php echo number_format($trx["total"], 0, ",", "."); ?></div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3">Informasi Pesanan</h5>
            <p class="small mb-1">Pembeli: <strong><?php echo $trx["nama_member"] ? htmlspecialchars($trx["nama_member"]) : "Guest"; ?></strong></p>
            <p class="small mb-1">Email: <?php echo htmlspecialchars($trx["email_pembeli"]); ?></p>
            <p class="small mb-1">Status Bayar: <span class="badge bg-secondary"><?php echo htmlspecialchars($trx["status_pembayaran"]); ?></span></p>
            <p class="small mb-0">Status Pesanan: <span class="badge bg-aksen text-dark"><?php echo htmlspecialchars($trx["status_pesanan"]); ?></span></p>
        </div>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>