<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$trx_id = (int) ($_GET["id"] ?? 0);
$errors = array();
$status_msg = $_GET["status"] ?? "";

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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $status_baru = $_POST["status_pesanan"] ?? "";
    $status_lama = $trx["status_pesanan"];
    $daftar_status = array("Menunggu Diproses", "Diproses", "Selesai", "Dibatalkan");

    if (!in_array($status_baru, $daftar_status, true)) {
        $errors[] = "Status pesanan tidak valid.";
    } elseif ($status_lama === "Selesai" || $status_lama === "Dibatalkan") {
        $errors[] = "Pesanan yang sudah Selesai atau Dibatalkan tidak dapat diubah lagi.";
    } else {
        $stmt_up = mysqli_prepare($koneksi, "UPDATE transaksi SET status_pesanan = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_up, "si", $status_baru, $trx_id);
        mysqli_stmt_execute($stmt_up);
        mysqli_stmt_close($stmt_up);

        if ($status_baru === "Dibatalkan" && $trx["user_id"] !== null) {
            $uid = (int) $trx["user_id"];

            if ((int) $trx["poin_digunakan"] > 0) {
                $p_kembali = (int) $trx["poin_digunakan"];
                $stmt_rk = mysqli_prepare($koneksi, "UPDATE users SET poin = poin + ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_rk, "ii", $p_kembali, $uid);
                mysqli_stmt_execute($stmt_rk);
                mysqli_stmt_close($stmt_rk);

                $ket_rk = "Pengembalian poin pembatalan " . $trx["kode_invoice"];
                $stmt_hk = mysqli_prepare($koneksi, "INSERT INTO point_histories (user_id, transaksi_id, perubahan_poin, keterangan) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_hk, "iiis", $uid, $trx_id, $p_kembali, $ket_rk);
                mysqli_stmt_execute($stmt_hk);
                mysqli_stmt_close($stmt_hk);
            }

            if ($trx["status_pembayaran"] === "Success" && (int) $trx["poin_didapat"] > 0) {
                $p_tarik = (int) $trx["poin_didapat"];
                $stmt_tr = mysqli_prepare($koneksi, "UPDATE users SET poin = GREATEST(0, poin - ?) WHERE id = ?");
                mysqli_stmt_bind_param($stmt_tr, "ii", $p_tarik, $uid);
                mysqli_stmt_execute($stmt_tr);
                mysqli_stmt_close($stmt_tr);

                $minus_tarik = -$p_tarik;
                $ket_tr = "Penarikan poin bonus pembatalan " . $trx["kode_invoice"];
                $stmt_ht = mysqli_prepare($koneksi, "INSERT INTO point_histories (user_id, transaksi_id, perubahan_poin, keterangan) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt_ht, "iiis", $uid, $trx_id, $minus_tarik, $ket_tr);
                mysqli_stmt_execute($stmt_ht);
                mysqli_stmt_close($stmt_ht);
            }
        }

        header("Location: detail_transaksi.php?id=" . $trx_id . "&status=diperbarui");
        exit;
    }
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

<?php if ($status_msg === "diperbarui") { ?>
    <div class="alert alert-success">Status pesanan berhasil diperbarui.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $p) echo "<li>" . htmlspecialchars($p) . "</li>"; ?></ul></div>
<?php } ?>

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
            <h5 class="mb-3">Kelola Status Pesanan</h5>
            <p class="small mb-1">Pembeli: <strong><?php echo $trx["nama_member"] ? htmlspecialchars($trx["nama_member"]) : "Guest"; ?></strong></p>
            <p class="small mb-1">Email: <?php echo htmlspecialchars($trx["email_pembeli"]); ?></p>
            <p class="small mb-3">Status Bayar: <span class="badge bg-secondary"><?php echo htmlspecialchars($trx["status_pembayaran"]); ?></span></p>

            <form method="POST" action="detail_transaksi.php?id=<?php echo $trx_id; ?>">
                <div class="mb-3">
                    <label class="form-label small">Ubah Status Pesanan</label>
                    <select name="status_pesanan" class="form-select form-select-sm"
                            <?php echo ($trx["status_pesanan"] === "Selesai" || $trx["status_pesanan"] === "Dibatalkan") ? "disabled" : ""; ?>>
                        <?php foreach (array("Menunggu Diproses", "Diproses", "Selesai", "Dibatalkan") as $st) { ?>
                            <option value="<?php echo $st; ?>" <?php echo ($trx["status_pesanan"] === $st) ? "selected" : ""; ?>>
                                <?php echo $st; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <?php if ($trx["status_pesanan"] !== "Selesai" && $trx["status_pesanan"] !== "Dibatalkan") { ?>
                    <button type="submit" class="btn btn-aksen btn-sm w-100"
                            onclick="return confirm('Simpan perubahan status pesanan?');">
                        Perbarui Status
                    </button>
                <?php } else { ?>
                    <div class="alert alert-secondary small mb-0">Pesanan sudah final (<?php echo htmlspecialchars($trx["status_pesanan"]); ?>).</div>
                <?php } ?>
            </form>
        </div>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>