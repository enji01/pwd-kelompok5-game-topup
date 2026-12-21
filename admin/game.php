<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$errors = array();
$status_msg = $_GET["status"] ?? "";

// Proses Hapus Data
if (isset($_GET["hapus"])) {
    $id_hapus = (int) $_GET["hapus"];
    $stmt_del = mysqli_prepare($koneksi, "DELETE FROM games WHERE id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
    try {
        mysqli_stmt_execute($stmt_del);
        mysqli_stmt_close($stmt_del);
        header("Location: game.php?status=hapus_sukses");
        exit;
    } catch (mysqli_sql_exception $e) {
        mysqli_stmt_close($stmt_del);
        if ($e->getCode() === 1451) {
            $errors[] = "Game tidak dapat dihapus karena masih memiliki data produk atau transaksi. Ubah status aktif menjadi Nonaktif saja.";
        } else {
            $errors[] = "Gagal menghapus game: " . $e->getMessage();
        }
    }
}

// Ambil data untuk mode Edit jika ?edit= ada
$edit_data = null;
if (isset($_GET["edit"])) {
    $id_edit = (int) $_GET["edit"];
    $stmt_e = mysqli_prepare($koneksi, "SELECT * FROM games WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_e, "i", $id_edit);
    mysqli_stmt_execute($stmt_e);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

// Proses Tambah / Ubah Data
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_post = (int) ($_POST["id"] ?? 0);
    $nama_game = trim($_POST["nama_game"] ?? "");
    $slug = strtolower(trim($_POST["slug"] ?? ""));
    $tipe_form = $_POST["tipe_form"] ?? "";
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $gambar = trim($_POST["gambar"] ?? "");
    $status_aktif = (int) ($_POST["status_aktif"] ?? 1);

    if (empty($nama_game)) $errors[] = "Nama game wajib diisi.";
    if (empty($slug)) $errors[] = "Slug wajib diisi (contoh: mobile-legends).";
    if (!in_array($tipe_form, array("mlbb", "ff", "genshin"), true)) $errors[] = "Tipe form tidak valid.";
    if (empty($deskripsi)) $errors[] = "Deskripsi wajib diisi.";

    if (empty($errors)) {
        try {
            if ($id_post > 0) {
                $sql = "UPDATE games SET nama_game = ?, slug = ?, tipe_form = ?, deskripsi = ?, gambar = ?, status_aktif = ? WHERE id = ?";
                $stmt = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($stmt, "sssssii", $nama_game, $slug, $tipe_form, $deskripsi, $gambar, $status_aktif, $id_post);
            } else {
                $sql = "INSERT INTO games (nama_game, slug, tipe_form, deskripsi, gambar, status_aktif) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($koneksi, $sql);
                mysqli_stmt_bind_param($stmt, "sssssi", $nama_game, $slug, $tipe_form, $deskripsi, $gambar, $status_aktif);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: game.php?status=simpan_sukses");
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $errors[] = "Slug sudah dipakai game lain, gunakan slug yang unik.";
            } else {
                $errors[] = "Gagal menyimpan data: " . $e->getMessage();
            }
        }
    }
}

$daftar_game = mysqli_query($koneksi, "SELECT * FROM games ORDER BY id DESC");

$judul_halaman = "Kelola Data Game - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">CRUD Data Game</h3>

<?php if ($status_msg === "simpan_sukses") { ?>
    <div class="alert alert-success">Data game berhasil disimpan.</div>
<?php } elseif ($status_msg === "hapus_sukses") { ?>
    <div class="alert alert-info">Data game berhasil dihapus.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $p) { ?>
                <li><?php echo htmlspecialchars($p); ?></li>
            <?php } ?>
        </ul>
    </div>
<?php } ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3"><?php echo $edit_data ? "Ubah Game" : "Tambah Game Baru"; ?></h5>
            <form method="POST" action="game.php" class="form-validasi-js">
                <input type="hidden" name="id" value="<?php echo (int) ($edit_data["id"] ?? 0); ?>">
                <div class="mb-2">
                    <label class="form-label small">Nama Game</label>
                    <input type="text" name="nama_game" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["nama_game"] ?? ""); ?>"
                           data-wajib="true" data-label="Nama Game" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Slug URL</label>
                    <input type="text" name="slug" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["slug"] ?? ""); ?>"
                           placeholder="contoh: mobile-legends"
                           data-wajib="true" data-label="Slug" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Tipe Form Akun</label>
                    <select name="tipe_form" class="form-select form-select-sm" required>
                        <?php foreach (array("mlbb" => "MLBB (User + Server ID)", "ff" => "Free Fire (Player ID)", "genshin" => "Genshin (UID + Region)") as $k => $lbl) { ?>
                            <option value="<?php echo $k; ?>" <?php echo (($edit_data["tipe_form"] ?? "") === $k) ? "selected" : ""; ?>>
                                <?php echo $lbl; ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Nama File Gambar (di assets/img/)</label>
                    <input type="text" name="gambar" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["gambar"] ?? ""); ?>" placeholder="mlbb.jpg">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="form-control form-control-sm"
                              data-wajib="true" data-label="Deskripsi" required><?php echo htmlspecialchars($edit_data["deskripsi"] ?? ""); ?></textarea>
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
                        <?php echo $edit_data ? "Simpan Perubahan" : "Tambah Game"; ?>
                    </button>
                    <?php if ($edit_data) { ?>
                        <a href="game.php" class="btn btn-outline-secondary btn-sm">Batal</a>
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
                            <th>Slug</th>
                            <th>Form</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($g = mysqli_fetch_assoc($daftar_game)) { ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($g["nama_game"]); ?></td>
                                <td class="small text-secondary"><?php echo htmlspecialchars($g["slug"]); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($g["tipe_form"]); ?></span></td>
                                <td><?php echo ((int) $g["status_aktif"] === 1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Nonaktif</span>'; ?></td>
                                <td>
                                    <a href="game.php?edit=<?php echo (int) $g["id"]; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                    <a href="game.php?hapus=<?php echo (int) $g["id"]; ?>"
                                       class="btn btn-outline-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus game ini?');">Hapus</a>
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