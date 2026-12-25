<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$daftar_member = mysqli_query($koneksi, "SELECT id, nama, email, poin, created_at FROM users WHERE role = 'member' ORDER BY created_at DESC");

$mutasi_member = null;
$member_terpilih = null;
if (isset($_GET["mutasi"])) {
    $mid = (int) $_GET["mutasi"];
    $stmt_m = mysqli_prepare($koneksi, "SELECT nama, poin FROM users WHERE id = ? AND role = 'member' LIMIT 1");
    mysqli_stmt_bind_param($stmt_m, "i", $mid);
    mysqli_stmt_execute($stmt_m);
    $member_terpilih = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_m));
    mysqli_stmt_close($stmt_m);

    if ($member_terpilih) {
        $stmt_h = mysqli_prepare($koneksi, "SELECT perubahan_poin, keterangan, created_at FROM point_histories WHERE user_id = ? ORDER BY created_at DESC");
        mysqli_stmt_bind_param($stmt_h, "i", $mid);
        mysqli_stmt_execute($stmt_h);
        $mutasi_member = mysqli_stmt_get_result($stmt_h);
    }
}

$judul_halaman = "Data Member & Poin - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">Data Member &amp; Saldo Poin</h3>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="kartu-gelap p-3">
            <div class="table-responsive">
                <table class="table table-dark-kustom table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Saldo Poin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($m = mysqli_fetch_assoc($daftar_member)) { ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($m["nama"]); ?></td>
                                <td class="small text-secondary"><?php echo htmlspecialchars($m["email"]); ?></td>
                                <td class="fw-bold teks-aksen"><?php echo (int) $m["poin"]; ?> Poin</td>
                                <td>
                                    <a href="member.php?mutasi=<?php echo (int) $m["id"]; ?>" class="btn btn-outline-aksen btn-sm">
                                        Lihat Mutasi
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3">Riwayat Mutasi Poin</h5>
            <?php if (!$member_terpilih) { ?>
                <p class="text-secondary small mb-0">Klik tombol "Lihat Mutasi" di sebelah kiri untuk melihat riwayat poin seorang Member.</p>
            <?php } else { ?>
                <p class="small mb-2">
                    Member: <strong><?php echo htmlspecialchars($member_terpilih["nama"]); ?></strong>
                    (Saldo: <strong class="teks-aksen"><?php echo (int) $member_terpilih["poin"]; ?></strong>)
                </p>
                <?php if (mysqli_num_rows($mutasi_member) === 0) { ?>
                    <p class="text-secondary small mb-0">Belum ada mutasi poin.</p>
                <?php } else { ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($h = mysqli_fetch_assoc($mutasi_member)) { ?>
                            <li class="list-group-item bg-transparent text-light border-secondary px-0 small">
                                <span class="<?php echo ((int) $h["perubahan_poin"] >= 0) ? "text-success" : "text-danger"; ?> fw-bold">
                                    <?php echo ((int) $h["perubahan_poin"] >= 0 ? "+" : "") . (int) $h["perubahan_poin"]; ?>
                                </span>
                                &mdash; <?php echo htmlspecialchars($h["keterangan"]); ?>
                                <div class="text-secondary" style="font-size: 11px;"><?php echo htmlspecialchars($h["created_at"]); ?></div>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>