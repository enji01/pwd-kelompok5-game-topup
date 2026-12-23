<?php
session_start();
require_once "config/koneksi.php";

$invoice = trim($_GET["invoice"] ?? "");
$sql_trx = "SELECT t.*, g.nama_game FROM transaksi t JOIN games g ON t.game_id = g.id WHERE t.kode_invoice = ? LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql_trx);
mysqli_stmt_bind_param($stmt, "s", $invoice);
mysqli_stmt_execute($stmt);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$trx) {
    header("Location: index.php");
    exit;
}

if ($trx["status_pembayaran"] === "Success") {
    header("Location: pembayaran_sukses.php?invoice=" . urlencode($trx["kode_invoice"]));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $trx_id = (int) $trx["id"];

    // Guard anti-double-submit: hanya perbarui jika status_pembayaran masih Pending
    $sql_upd = "UPDATE transaksi
                SET status_pembayaran = 'Success', status_pesanan = 'Menunggu Diproses'
                WHERE id = ? AND status_pembayaran = 'Pending'";
    $stmt_upd = mysqli_prepare($koneksi, $sql_upd);
    mysqli_stmt_bind_param($stmt_upd, "i", $trx_id);
    mysqli_stmt_execute($stmt_upd);
    mysqli_stmt_close($stmt_upd);

    header("Location: pembayaran_sukses.php?invoice=" . urlencode($trx["kode_invoice"]));
    exit;
}

// Ganti URL di bawah dengan link gambar statis QR simulasi di Google Drive kelompokmu
$url_qr_simulasi = "https://drive.google.com/uc?export=view&id=GANTI_DENGAN_ID_GAMBAR_QR_GOOGLE_DRIVE";

$judul_halaman = "Simulasi Pembayaran - AFE Store";
require_once "includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="kartu-gelap p-4 text-center">
            <span class="badge bg-warning text-dark mb-2">SIMULASI PEMBAYARAN VISUAL (BUKAN QRIS ASLI)</span>
            <h3 class="mb-1">Kode Invoice: <span class="teks-aksen"><?php echo htmlspecialchars($trx["kode_invoice"]); ?></span></h3>
            <p class="text-secondary small mb-3">
                <?php echo htmlspecialchars($trx["nama_game"]); ?> &bull; <?php echo htmlspecialchars($trx["email_pembeli"]); ?>
            </p>

            <div class="bg-white rounded p-3 d-inline-block mb-3">
                <img src="<?php echo htmlspecialchars($url_qr_simulasi); ?>"
                     alt="QR Code Simulasi Pembayaran"
                     style="width: 210px; height: 210px; object-fit: contain;"
                     onerror="this.style.display='none'; document.getElementById('qrFallback').style.display='flex';">
                <div id="qrFallback" style="display: none; width: 210px; height: 210px;"
                     class="align-items-center justify-content-center text-dark fw-bold border border-dark rounded p-2">
                    QR SIMULASI<br>(Ganti Link GDrive)
                </div>
            </div>

            <div class="mb-3">
                <div class="text-secondary small">Total Tagihan</div>
                <div class="fs-2 fw-bold teks-aksen">Rp<?php echo number_format($trx["total"], 0, ",", "."); ?></div>
            </div>

            <p class="small text-secondary mb-4">
                Kamu tidak perlu memindai kode QR. Langsung tekan tombol di bawah untuk menyelesaikan simulasi pembayaran.
            </p>

            <form method="POST" action="pembayaran.php?invoice=<?php echo urlencode($trx["kode_invoice"]); ?>">
                <button type="submit" class="btn btn-success btn-lg w-100 fw-semibold">
                    Selesaikan Pembayaran
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>