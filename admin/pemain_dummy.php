<?php
require_once "cek_admin.php";
require_once "../config/koneksi.php";

$errors = array();
$status_msg = $_GET["status"] ?? "";

if (isset($_GET["hapus"])) {
    $id_hapus = (int) $_GET["hapus"];
    $stmt_del = mysqli_prepare($koneksi, "DELETE FROM dummy_players WHERE id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
    mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);
    header("Location: pemain_dummy.php?status=hapus_sukses");
    exit;
}

$edit_data = null;
if (isset($_GET["edit"])) {
    $id_edit = (int) $_GET["edit"];
    $stmt_e = mysqli_prepare($koneksi, "SELECT * FROM dummy_players WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_e, "i", $id_edit);
    mysqli_stmt_execute($stmt_e);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_e));
    mysqli_stmt_close($stmt_e);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_post = (int) ($_POST["id"] ?? 0);
    $game_id = (int) ($_POST["game_id"] ?? 0);
    $player_id = trim($_POST["player_id"] ?? "");
    $server_id_raw = trim($_POST["server_id"] ?? "");
    $server_id = ($server_id_raw === "") ? null : $server_id_raw;
    $nickname = trim($_POST["nickname"] ?? "");

    if ($game_id <= 0) $errors[] = "Pilih game terlebih dahulu.";
    if (empty($player_id)) $errors[] = "Player ID / UID wajib diisi.";
    if (empty($nickname)) $errors[] = "Nickname wajib diisi.";

    if (empty($errors)) {
        if ($id_post > 0) {
            $sql = "UPDATE dummy_players SET game_id = ?, player_id = ?, server_id = ?, nickname = ? WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "isssi", $game_id, $player_id, $server_id, $nickname, $id_post);
        } else {
            $sql = "INSERT INTO dummy_players (game_id, player_id, server_id, nickname) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "isss", $game_id, $player_id, $server_id, $nickname);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: pemain_dummy.php?status=simpan_sukses");
        exit;
    }
}

$daftar_game = mysqli_query($koneksi, "SELECT id, nama_game FROM games ORDER BY nama_game ASC");
$daftar_dummy = mysqli_query($koneksi, "SELECT dp.*, g.nama_game FROM dummy_players dp JOIN games g ON dp.game_id = g.id ORDER BY dp.id DESC");

$judul_halaman = "Kelola Pemain Dummy - Admin";
require_once "header_admin.php";
?>

<h3 class="mb-3">CRUD Data Pemain Dummy</h3>

<?php if ($status_msg === "simpan_sukses") { ?>
    <div class="alert alert-success">Data pemain dummy berhasil disimpan.</div>
<?php } elseif ($status_msg === "hapus_sukses") { ?>
    <div class="alert alert-info">Data pemain dummy berhasil dihapus.</div>
<?php } ?>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $p) echo "<li>" . htmlspecialchars($p) . "</li>"; ?></ul></div>
<?php } ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="kartu-gelap p-3">
            <h5 class="mb-3"><?php echo $edit_data ? "Ubah Akun Dummy" : "Tambah Akun Dummy"; ?></h5>
            <form method="POST" action="pemain_dummy.php" class="form-validasi-js">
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
                    <label class="form-label small">Player ID / User ID / UID</label>
                    <input type="text" name="player_id" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["player_id"] ?? ""); ?>"
                           data-wajib="true" data-label="Player ID" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Server ID / Region (kosongkan jika Free Fire)</label>
                    <input type="text" name="server_id" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["server_id"] ?? ""); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Nickname</label>
                    <input type="text" name="nickname" class="form-control form-control-sm"
                           value="<?php echo htmlspecialchars($edit_data["nickname"] ?? ""); ?>"
                           data-wajib="true" data-label="Nickname" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-aksen btn-sm flex-grow-1">
                        <?php echo $edit_data ? "Simpan Perubahan" : "Tambah Akun"; ?>
                    </button>
                    <?php if ($edit_data) { ?>
                        <a href="pemain_dummy.php" class="btn btn-outline-secondary btn-sm">Batal</a>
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
                            <th>Player ID / UID</th>
                            <th>Server / Region</th>
                            <th>Nickname</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($dp = mysqli_fetch_assoc($daftar_dummy)) { ?>
                            <tr>
                                <td class="small text-secondary"><?php echo htmlspecialchars($dp["nama_game"]); ?></td>
                                <td><?php echo htmlspecialchars($dp["player_id"]); ?></td>
                                <td><?php echo htmlspecialchars($dp["server_id"] ?? "-"); ?></td>
                                <td class="fw-semibold teks-aksen"><?php echo htmlspecialchars($dp["nickname"]); ?></td>
                                <td>
                                    <a href="pemain_dummy.php?edit=<?php echo (int) $dp["id"]; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                    <a href="pemain_dummy.php?hapus=<?php echo (int) $dp["id"]; ?>"
                                       class="btn btn-outline-danger btn-sm"
                                       onclick="return confirm('Yakin ingin menghapus akun dummy ini?');">Hapus</a>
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