<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$keyword = trim($_GET["cari"] ?? "");
$tgl_awal = trim($_GET["tgl_awal"] ?? "");
$tgl_akhir = trim($_GET["tgl_akhir"] ?? "");

$sql = "SELECT t.id, t.kode_invoice, t.email_pembeli, t.total, t.status_pembayaran,
               t.status_pesanan, t.tanggal, g.nama_game, u.nama AS nama_member
        FROM transaksi t
        JOIN games g ON t.game_id = g.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE 1=1";

$types = "";
$params = array();

if ($keyword !== "") {
    $sql .= " AND (t.kode_invoice LIKE ? OR t.email_pembeli LIKE ?)";
    $like = "%" . $keyword . "%";
    $types .= "ss";
    $params[] = $like;
    $params[] = $like;
}
if ($tgl_awal !== "" && $tgl_akhir !== "") {
    $sql .= " AND DATE(t.tanggal) BETWEEN ? AND ?";
    $types .= "ss";
    $params[] = $tgl_awal;
    $params[] = $tgl_akhir;
}
$sql .= " ORDER BY t.tanggal DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$daftar = mysqli_stmt_get_result($stmt);

$judul_halaman = "Daftar Transaksi - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">Daftar Transaksi &amp; Filter</h3>

<form method="GET" action="transaksi.php" class="kartu-gelap p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small">Cari Invoice / Email</label>
            <input type="text" name="cari" class="form-control form-control-sm"
                   value="<?php echo htmlspecialchars($keyword); ?>" placeholder="INV-... atau email">
        </div>
        <div class="col-md-3">
            <label class="form-label small">Dari Tanggal</label>
            <input type="date" name="tgl_awal" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tgl_awal); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small">Sampai Tanggal</label>
            <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tgl_akhir); ?>">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-aksen btn-sm flex-grow-1">Filter</button>
            <a href="transaksi.php" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </div>
</form>

<div class="kartu-gelap p-3">
    <div class="table-responsive">
        <table class="table table-dark-kustom table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Pembeli</th>
                    <th>Game</th>
                    <th>Total</th>
                    <th>Bayar</th>
                    <th>Status Pesanan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($daftar) === 0) { ?>
                    <tr><td colspan="7" class="text-center text-secondary py-3">Data transaksi tidak ditemukan.</td></tr>
                <?php } else { ?>
                    <?php while ($t = mysqli_fetch_assoc($daftar)) { ?>
                        <tr>
                            <td class="fw-semibold teks-aksen"><?php echo htmlspecialchars($t["kode_invoice"]); ?></td>
                            <td>
                                <div><?php echo $t["nama_member"] ? htmlspecialchars($t["nama_member"]) : '<span class="badge bg-secondary">Guest</span>'; ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($t["email_pembeli"]); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($t["nama_game"]); ?></td>
                            <td>Rp<?php echo number_format($t["total"], 0, ",", "."); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($t["status_pembayaran"]); ?></span></td>
                            <td><span class="badge bg-aksen text-dark"><?php echo htmlspecialchars($t["status_pesanan"]); ?></span></td>
                            <td>
                                <a href="detail_transaksi.php?id=<?php echo (int) $t["id"]; ?>" class="btn btn-outline-aksen btn-sm">
                                    Kelola / Detail
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>