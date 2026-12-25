<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: login.php?pesan=wajib_login");
    exit;
}

require_once "config/koneksi.php";

$uid = (int) $_SESSION["user_id"];
$sql = "SELECT t.id, t.kode_invoice, t.tanggal, t.total, t.status_pembayaran, t.status_pesanan, g.nama_game
        FROM transaksi t
        JOIN games g ON t.game_id = g.id
        WHERE t.user_id = ?
        ORDER BY t.tanggal DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $uid);
mysqli_stmt_execute($stmt);
$daftar = mysqli_stmt_get_result($stmt);

$judul_halaman = "Riwayat Transaksi - AFE Store";
require_once "includes/header.php";
?>

<div class="kartu-gelap p-4">
    <h3 class="mb-3">Riwayat Transaksi Saya</h3>

    <?php if (mysqli_num_rows($daftar) === 0) { ?>
        <div class="alert alert-secondary mb-0">Belum ada transaksi.</div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-dark-kustom align-middle">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Game</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Pesanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($daftar)) { ?>
                        <tr>
                            <td class="fw-semibold teks-aksen"><?php echo htmlspecialchars($row["kode_invoice"]); ?></td>
                            <td class="small"><?php echo htmlspecialchars($row["tanggal"]); ?></td>
                            <td><?php echo htmlspecialchars($row["nama_game"]); ?></td>
                            <td>Rp<?php echo number_format($row["total"], 0, ",", "."); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row["status_pembayaran"]); ?></span></td>
                            <td><span class="badge bg-aksen text-dark"><?php echo htmlspecialchars($row["status_pesanan"]); ?></span></td>
                            <td>
                                <a href="detail_transaksi.php?id=<?php echo (int) $row["id"]; ?>" class="btn btn-sm btn-outline-aksen">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php require_once "includes/footer.php"; ?>