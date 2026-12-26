<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: login.php?pesan=wajib_login");
    exit;
}

require_once "config/koneksi.php";
$uid = (int) $_SESSION["user_id"];

$stmt_u = mysqli_prepare($koneksi, "SELECT nama, email, poin, created_at FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $uid);
mysqli_stmt_execute($stmt_u);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
mysqli_stmt_close($stmt_u);

$stmt_p = mysqli_prepare($koneksi, "SELECT perubahan_poin, keterangan, created_at FROM point_histories WHERE user_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($stmt_p, "i", $uid);
mysqli_stmt_execute($stmt_p);
$mutasi = mysqli_stmt_get_result($stmt_p);

$vouchers = mysqli_query($koneksi, "SELECT kode, tipe_diskon, nilai_diskon, kuota, berlaku_sampai FROM vouchers WHERE status_aktif = 1 AND kuota > 0 AND berlaku_sampai >= CURDATE() ORDER BY berlaku_sampai ASC");

$judul_halaman = "Akun & Poin Member - AFE Store";
require_once "includes/header.php";
?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="kartu-gelap p-4">
            <h4>Profil Member</h4>
            <p class="mb-1"><strong><?php echo htmlspecialchars($user["nama"]); ?></strong></p>
            <p class="text-secondary small mb-3"><?php echo htmlspecialchars($user["email"]); ?></p>
            <div class="p-3 bg-dark rounded text-center">
                <div class="small text-secondary">Saldo Poin Aktif</div>
                <div class="fs-2 fw-bold teks-aksen"><?php echo number_format((int) $user["poin"], 0, ",", "."); ?> Poin</div>
                <div class="small text-secondary">Senilai Rp<?php echo number_format((int) $user["poin"], 0, ",", "."); ?></div>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="kartu-gelap p-4 mb-4">
            <h5 class="mb-3">Kode Voucher Tersedia</h5>
            <?php if (mysqli_num_rows($vouchers) === 0) { ?>
                <p class="text-secondary small mb-0">Belum ada voucher aktif saat ini.</p>
            <?php } else { ?>
                <div class="row g-2">
                    <?php while ($v = mysqli_fetch_assoc($vouchers)) { ?>
                        <div class="col-sm-6">
                            <div class="p-3 bg-dark rounded border border-secondary">
                                <span class="badge bg-aksen text-dark mb-1"><?php echo htmlspecialchars($v["kode"]); ?></span>
                                <div class="small">
                                    Diskon <?php echo ($v["tipe_diskon"] === "persen") ? ((int) $v["nilai_diskon"] . "%") : ("Rp" . number_format($v["nilai_diskon"], 0, ",", ".")); ?>
                                    &bull; Sisa <?php echo (int) $v["kuota"]; ?>
                                </div>
                                <div class="text-secondary" style="font-size: 12px;">Berlaku s.d. <?php echo htmlspecialchars($v["berlaku_sampai"]); ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>

        <div class="kartu-gelap p-4">
            <h5 class="mb-3">Riwayat Mutasi Poin</h5>
            <?php if (mysqli_num_rows($mutasi) === 0) { ?>
                <p class="text-secondary small mb-0">Belum ada aktivitas poin.</p>
            <?php } else { ?>
                <div class="table-responsive">
                    <table class="table table-dark-kustom table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Perubahan</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_assoc($mutasi)) { ?>
                                <tr>
                                    <td class="small text-secondary"><?php echo htmlspecialchars($m["created_at"]); ?></td>
                                    <td class="<?php echo ((int) $m["perubahan_poin"] >= 0) ? "text-success" : "text-danger"; ?> fw-bold">
                                        <?php echo ((int) $m["perubahan_poin"] >= 0 ? "+" : "") . (int) $m["perubahan_poin"]; ?>
                                    </td>
                                    <td class="small"><?php echo htmlspecialchars($m["keterangan"]); ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>