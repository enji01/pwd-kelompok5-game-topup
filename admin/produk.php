<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$errors = array();
$status_msg = $_GET["status"] ?? "";

if (isset($_GET["hapus"])) {
    $id_hapus = (int) $_GET["hapus"];
    $stmt_del = mysqli_prepare($koneksi, "DELETE FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
    try {
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);
        header("Location: produk.php?status=hapus_sukses");
        exit;
    } catch (mysqli_sql_exception $e) {
        mysqli_stmt_close($stmt_del);
        $errors[] = ($e->getCode() === 1451)
            ? "Produk tidak dapat dihapus karena sudah tercatat pada riwayat transaksi. Nonaktifkan saja statusnya."
            : "Gagal menghapus produk: " . $e->getMessage();
    }
}

$edit_data = null;
if (isset($_GET["edit"])) {
    $id_edit = (int) $_GET["edit"];
    $stmt_e = mysqli_prepare($koneksi, "SELECT * FROM products WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_e, "i", $id_edit);
    mysqli_stmt_execute($stmt_e);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_post = (int) ($_POST["id"] ?? 0);
    $game_id = (int) ($_POST["game_id"] ?? 0);
    $nama_produk = trim($_POST["nama_produk"] ?? "");
    $harga_str = trim($_POST["harga"] ?? "");
    $status_aktif = (int) ($_POST["status_aktif"] ?? 1);

    if ($game_id <= 0) $errors[] = "Pilih game terlebih dahulu.";
    if (empty($nama_produk)) $errors[] = "Nama produk wajib diisi.";
    if (!ctype_digit($harga_str) || (int) $harga_str <= 0) $errors[] = "Harga harus berupa angka lebih dari 0.";

    if (empty($errors)) {
        $harga = (int) $harga_str;
        if ($id_post > 0) {
            $sql = "UPDATE products SET game_id = ?, nama_produk = ?, harga = ?, status_aktif = ? WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "isiii", $game_id, $nama_produk, $harga, $status_aktif, $id_post);
        } else {
            $sql = "INSERT INTO products (game_id, nama_produk, harga, status_aktif) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "isii", $game_id, $nama_produk, $harga, $status_aktif);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: produk.php?status=simpan_sukses");
        exit;
    }
}

$daftar_game = mysqli_query($koneksi, "SELECT id, nama_game FROM games ORDER BY nama_game ASC");
$daftar_produk = mysqli_query($koneksi, "SELECT p.*, g.nama_game FROM products p JOIN games g ON p.game_id = g.id ORDER BY g.nama_game ASC, p.harga ASC");

$judul_halaman = "Kelola Produk & Harga - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">CRUD Produk &amp; Harga</h3>

<?php if ($status_msg === "simpan_sukses") { ?>
    <div class="alert alert-success">Data produk berhasil disimpan.</div>
<?php } elseif ($status_msg === "hapus_sukses") { ?>
    <div class="alert alert-info">Data produk berhasil dihapus.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $p) echo "<li>" . htmlspecialchars($p) . "</li>"; ?></ul></div>
<?php } ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3"><?php echo $edit_data ? "Ubah Produk" : "Tambah Produk Baru"; ?></h5>
            <form method="POST" action="produk.php" class="form-validasi-js">
                <input type="hidden" name="id" value="<?php echo (int) ($edit_data["id"] ?? 0); ?>">
                <div class="mb-2">
                    <label class="form-label small">Game</label>
                    <select name="game_id" class="form-select form-select-sm" data-wajib="true" data-label="Game" required>
                        <option value="">-- Pilih Game --</option>
                        <?php while ($gm = mysqli_fetch_assoc($daftar_game)) { ?>
                            <option value="<?php echo (int) $gm["id"]; ?>" <?php echo ((int) ($edit_data["game_id"] ?? 0) === (int) $gm["id"]) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($gm["nama_game"]); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Nama Item / Paket</label>
                    <input type="text" name="nama_produk" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["nama_produk"] ?? ""); ?>"
                           data-wajib="true" data-label="Nama Produk" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Harga (Rp)</label>
                    <input type="number" name="harga" min="1" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["harga"] ?? ""); ?>"
                           data-wajib="true" data-angka="true" data-label="Harga" required>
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
                        <?php echo $edit_data ? "Simpan Perubahan" : "Tambah Produk"; ?>
                    </button>
                    <?php if ($edit_data) { ?>
                        <a href="produk.php" class="btn btn-outline-secondary btn-sm">Batal</a>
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
                            <th>Game</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($pr = mysqli_fetch_assoc($daftar_produk)) { ?>
                            <tr>
                                <td class="small text-secondary"><?php echo htmlspecialchars($pr["nama_game"]); ?></td>
                                <td class="fw-semibold"><?php echo htmlspecialchars($pr["nama_produk"]); ?></td>
                                <td class="teks-aksen">Rp<?php echo number_format($pr["harga"], 0, ",", "."); ?></td>
                                <td><?php echo ((int) $pr["status_aktif"] === 1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>'; ?></td>
                                <td>
                                    <a href="produk.php?edit=<?php echo (int) $pr["id"]; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                    <a href="produk.php?hapus=<?php echo (int) $pr["id"]; ?>"
                                       class="btn btn-outline-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus produk ini?');">Hapus</a>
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