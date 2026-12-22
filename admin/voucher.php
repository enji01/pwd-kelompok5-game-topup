<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$errors = array();
$status_msg = $_GET["status"] ?? "";

if (isset($_GET["hapus"])) {
    $id_hapus = (int) $_GET["hapus"];
    $stmt_del = mysqli_prepare($koneksi, "DELETE FROM vouchers WHERE id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
    try {
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);
        header("Location: voucher.php?status=hapus_sukses");
        exit;
    } catch (mysqli_sql_exception $e) {
        mysqli_stmt_close($stmt_del);
        $errors[] = ($e->getCode() === 1451)
            ? "Voucher tidak dapat dihapus karena sudah pernah dipakai pada transaksi. Ubah statusnya menjadi Nonaktif."
            : "Gagal menghapus voucher: " . $e->getMessage();
    }
}

$edit_data = null;
if (isset($_GET["edit"])) {
    $id_edit = (int) $_GET["edit"];
    $stmt_e = mysqli_prepare($koneksi, "SELECT * FROM vouchers WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_e, "i", $id_edit);
    mysqli_stmt_execute($stmt_e);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_post = (int) ($_POST["id"] ?? 0);
    $kode = strtoupper(trim($_POST["kode"] ?? ""));
    $tipe_diskon = $_POST["tipe_diskon"] ?? "";
    $nilai_str = trim($_POST["nilai_diskon"] ?? "");
    $kuota_str = trim($_POST["kuota"] ?? "");
    $berlaku_sampai = trim($_POST["berlaku_sampai"] ?? "");
    $status_aktif = (int) ($_POST["status_aktif"] ?? 1);

    if (empty($kode)) $errors[] = "Kode voucher wajib diisi.";
    if (!in_array($tipe_diskon, array("persen", "flat"), true)) $errors[] = "Tipe diskon tidak valid.";
    if (!ctype_digit($nilai_str) || (int) $nilai_str <= 0) {
        $errors[] = "Nilai diskon harus lebih dari 0.";
    } elseif ($tipe_diskon === "persen" && (int) $nilai_str > 100) {
        $errors[] = "Diskon persen maksimal 100%.";
    }
    if (!ctype_digit($kuota_str) || (int) $kuota_str < 0) $errors[] = "Kuota tidak boleh negatif.";
    if (empty($berlaku_sampai)) $errors[] = "Tanggal berlaku wajib diisi.";

    if (empty($errors)) {
        $nilai = (int) $nilai_str;
        $kuota = (int) $kuota_str;
        try {
            if ($id_post > 0) {
                $sql = "UPDATE vouchers SET kode = ?, tipe_diskon = ?, nilai_diskon = ?, kuota = ?, berlaku_sampai = ?, status_aktif = ? WHERE id = ?";
                $stmt = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($stmt, "ssiisii", $kode, $tipe_diskon, $nilai, $kuota, $berlaku_sampai, $status_aktif, $id_post);
            } else {
                $sql = "INSERT INTO vouchers (kode, tipe_diskon, nilai_diskon, kuota, berlaku_sampai, status_aktif) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($stmt, "ssiisi", $kode, $tipe_diskon, $nilai, $kuota, $berlaku_sampai, $status_aktif);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: voucher.php?status=simpan_sukses");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = ($e->getCode() === 1062)
                ? "Kode voucher tersebut sudah terdaftar."
                : "Gagal menyimpan voucher: " . $e->getMessage();
        }
    }
}

$daftar_voucher = mysqli_query($koneksi, "SELECT * FROM vouchers ORDER BY id DESC");

$judul_halaman = "Kelola Voucher - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">CRUD Kode Voucher</h3>

<?php if ($status_msg === "simpan_sukses") { ?>
    <div class="alert alert-success">Data voucher berhasil disimpan.</div>
<?php } elseif ($status_msg === "hapus_sukses") { ?>
    <div class="alert alert-info">Data voucher berhasil dihapus.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $p) echo "<li>" . htmlspecialchars($p) . "</li>"; ?></ul></div>
<?php } ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3"><?php echo $edit_data ? "Ubah Voucher" : "Tambah Voucher Baru"; ?></h5>
            <form method="POST" action="voucher.php" class="form-validasi-js">
                <input type="hidden" name="id" value="<?php echo (int) ($edit_data["id"] ?? 0); ?>">
                <div class="mb-2">
                    <label class="form-label small">Kode Voucher</label>
                    <input type="text" name="kode" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["kode"] ?? ""); ?>"
                           placeholder="Contoh: HEMAT10"
                           data-wajib="true" data-label="Kode Voucher" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Tipe Diskon</label>
                    <select name="tipe_diskon" class="form-select form-select-sm">
                        <option value="persen" <?php echo (($edit_data["tipe_diskon"] ?? "") === "persen") ? "selected" : ""; ?>>Persen (%)</option>
                        <option value="flat" <?php echo (($edit_data["tipe_diskon"] ?? "") === "flat") ? "selected" : ""; ?>>Nominal Flat (Rp)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Nilai Diskon</label>
                    <input type="number" name="nilai_diskon" min="1" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["nilai_diskon"] ?? ""); ?>"
                           data-wajib="true" data-angka="true" data-label="Nilai Diskon" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Kuota Pemakaian</label>
                    <input type="number" name="kuota" min="0" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["kuota"] ?? ""); ?>"
                           data-wajib="true" data-angka="true" data-label="Kuota" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Berlaku Sampai</label>
                    <input type="date" name="berlaku_sampai" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["berlaku_sampai"] ?? ""); ?>"
                           data-wajib="true" data-label="Tanggal Berlaku" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Status</label>
                    <select name="status_aktif" class="form-select form-select-sm">
                        <option value="1" <?php echo ((int) ($edit_data["status_aktif"] ?? 1) === 1) ? "selected" : ""; ?>>Aktif</option>
                        <option value="0" <?php echo ((int) ($edit_data["status_aktif"] ?? 1) === 0) ? "selected" : ""; ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-aksen btn-sm flex-grow-1">
                        <?php echo $edit_data ? "Simpan Perubahan" : "Tambah Voucher"; ?>
                    </button>
                    <?php if ($edit_data) { ?>
                        <a href="voucher.php" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="kartu-gelap p-3">
            <div class="table-responsive">
                <table class="table table-dark-kustom table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Diskon</th>
                            <th>Kuota</th>
                            <th>Berlaku s.d.</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($v = mysqli_fetch_assoc($daftar_voucher)) { ?>
                            <tr>
                                <td class="fw-bold teks-aksen"><?php echo htmlspecialchars($v["kode"]); ?></td>
                                <td><?php echo ($v["tipe_diskon"] === "persen") ? ((int) $v["nilai_diskon"] . "%") : ("Rp" . number_format($v["nilai_diskon"], 0, ",", ".")); ?></td>
                                <td><?php echo (int) $v["kuota"]; ?></td>
                                <td class="small"><?php echo htmlspecialchars($v["berlaku_sampai"]); ?></td>
                                <td><?php echo ((int) $v["status_aktif"] === 1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>'; ?></td>
                                <td>
                                    <a href="voucher.php?edit=<?php echo (int) $v["id"]; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                    <a href="voucher.php?hapus=<?php echo (int) $v["id"]; ?>"
                                       class="btn btn-outline-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus voucher ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once "footer_admin.php"; ?>