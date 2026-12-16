<?php
session_start();
require_once "config/koneksi.php";

$slug = trim($_GET["slug"] ?? "");
$sql_game = "SELECT * FROM games WHERE slug = ? AND status_aktif = 1 LIMIT 1";
$stmt_game = mysqli_prepare($koneksi, $sql_game);
mysqli_stmt_bind_param($stmt_game, "s", $slug);
mysqli_stmt_execute($stmt_game);
$game = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_game));
mysqli_stmt_close($stmt_game);

if (!$game) {
    $judul_halaman = "Game Tidak Ditemukan";
    require_once "includes/header.php";
    echo '<div class="alert alert-danger">Game tidak ditemukan atau sedang nonaktif. <a href="index.php" class="alert-link">Kembali ke Katalog</a></div>';
    require_once "includes/footer.php";
    exit;
}

// Ambil paket produk aktif milik game ini
$sql_produk = "SELECT id, nama_produk, harga FROM products WHERE game_id = ? AND status_aktif = 1 ORDER BY harga ASC";
$stmt_produk = mysqli_prepare($koneksi, $sql_produk);
mysqli_stmt_bind_param($stmt_produk, "i", $game["id"]);
mysqli_stmt_execute($stmt_produk);
$daftar_produk = mysqli_stmt_get_result($stmt_produk);

$errors = array();
$info_akun = "";
$player_id = "";
$server_id = "";
$product_id_terpilih = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $player_id = trim($_POST["player_id"] ?? "");
    $server_id = trim($_POST["server_id"] ?? "");
    $product_id_terpilih = (int) ($_POST["product_id"] ?? 0);
    $aksi = $_POST["aksi"] ?? "cek";

    if (empty($player_id)) {
        $errors[] = "ID Pemain wajib diisi.";
    }
    if ($game["tipe_form"] !== "ff" && empty($server_id)) {
        $errors[] = "Server ID / Region wajib diisi untuk game ini.";
    }
    if ($aksi === "lanjut" && $product_id_terpilih <= 0) {
        $errors[] = "Pilih salah satu paket item top-up terlebih dahulu.";
    }

    // Validasi ke database dummy lokal
    $pemain = null;
    if (empty($errors)) {
        if ($game["tipe_form"] === "ff") {
            $sql_cek = "SELECT nickname FROM dummy_players WHERE game_id = ? AND player_id = ? LIMIT 1";
            $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
            mysqli_stmt_bind_param($stmt_cek, "is", $game["id"], $player_id);
        } else {
            $sql_cek = "SELECT nickname FROM dummy_players WHERE game_id = ? AND player_id = ? AND server_id = ? LIMIT 1";
            $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
            mysqli_stmt_bind_param($stmt_cek, "iss", $game["id"], $player_id, $server_id);
        }
        mysqli_stmt_execute($stmt_cek);
        $pemain = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$pemain) {
            $errors[] = "Data tidak ditemukan. Pastikan kembali Player ID atau informasi akun yang kamu masukkan sudah benar.";
        } else {
            $info_akun = "Akun ditemukan! Nickname: " . $pemain["nickname"];
        }
    }

    // Jika validasi akun cocok DAN pengguna menekan tombol lanjut beli/keranjang
    if (empty($errors) && $pemain && $aksi === "lanjut") {
        $sql_prod = "SELECT id, nama_produk, harga FROM products WHERE id = ? AND game_id = ? AND status_aktif = 1 LIMIT 1";
        $stmt_prod = mysqli_prepare($koneksi, $sql_prod);
        mysqli_stmt_bind_param($stmt_prod, "ii", $product_id_terpilih, $game["id"]);
        mysqli_stmt_execute($stmt_prod);
        $produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_prod));
        mysqli_stmt_close($stmt_prod);

        if (!$produk) {
            $errors[] = "Paket produk yang dipilih tidak valid.";
        } else {
            $akun_tujuan = ($server_id !== "")
                ? $player_id . " (" . $server_id . ") - " . $pemain["nickname"]
                : $player_id . " - " . $pemain["nickname"];

            $role_saat_ini = $_SESSION["role"] ?? "guest";
            if ($role_saat_ini === "admin") {
                $errors[] = "Akun Admin tidak dapat melakukan pembelian. Silakan logout atau gunakan akun Member.";
            } elseif ($role_saat_ini === "member") {
                if (!isset($_SESSION["keranjang"]) || !is_array($_SESSION["keranjang"])) {
                    $_SESSION["keranjang"] = array();
                }
                // Jika produk dan akun tujuan sama sudah ada di keranjang, cukup tambah jumlahnya
                $sudah_ada = false;
                foreach ($_SESSION["keranjang"] as $idx => $item_lama) {
                    if ((int) $item_lama["product_id"] === (int) $produk["id"] && $item_lama["akun_tujuan"] === $akun_tujuan) {
                        $_SESSION["keranjang"][$idx]["jumlah"] += 1;
                        $sudah_ada = true;
                        break;
                    }
                }
                if (!$sudah_ada) {
                    $_SESSION["keranjang"][] = array(
                        "product_id" => (int) $produk["id"],
                        "game_id" => (int) $game["id"],
                        "nama_game" => $game["nama_game"],
                        "nama_produk" => $produk["nama_produk"],
                        "harga" => (int) $produk["harga"],
                        "jumlah" => 1,
                        "akun_tujuan" => $akun_tujuan
                    );
                }
                header("Location: keranjang.php?status=ditambah");
                exit;
            } else {
                // Jalur Guest: simpan tepat 1 item dan langsung ke checkout
                $_SESSION["checkout_guest"] = array(
                    "product_id" => (int) $produk["id"],
                    "game_id" => (int) $game["id"],
                    "nama_game" => $game["nama_game"],
                    "nama_produk" => $produk["nama_produk"],
                    "harga" => (int) $produk["harga"],
                    "jumlah" => 1,
                    "akun_tujuan" => $akun_tujuan
                );
                header("Location: checkout.php");
                exit;
            }
        }
    }
}

$judul_halaman = $game["nama_game"] . " - AFE Store";
require_once "includes/header.php";
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="kartu-gelap overflow-hidden">
            <?php
            $path_gambar = "assets/img/" . ($game["gambar"] ?? "");
            $ada_gambar = !empty($game["gambar"]) && file_exists($path_gambar);
            ?>
            <div class="cover-game-wrap">
                <?php if ($ada_gambar) { ?>
                    <img src="<?php echo htmlspecialchars($path_gambar); ?>"
                         alt="<?php echo htmlspecialchars($game["nama_game"]); ?>">
                <?php } else { ?>
                    <div class="w-100 h-100 d-flex align-items-center justify-content-center font-outfit fs-3 fw-bold teks-aksen">
                        <?php echo htmlspecialchars($game["nama_game"]); ?>
                    </div>
                <?php } ?>
            </div>
            <div class="p-4">
                <span class="badge bg-aksen text-dark mb-2">PROSES SIMULASI INSTAN</span>
                <h3 class="fw-bold mb-2"><?php echo htmlspecialchars($game["nama_game"]); ?></h3>
                <p class="text-secondary small mb-3"><?php echo htmlspecialchars($game["deskripsi"]); ?></p>
                <hr class="border-secondary border-opacity-25">
                <ol class="small text-secondary ps-3 mb-0">
                    <li class="mb-1">Masukkan data akun pemain sesuai format.</li>
                    <li class="mb-1">Pilih nominal item top-up.</li>
                    <li>Klik lanjut untuk validasi akun &amp; pembayaran.</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if (!empty($errors)) { ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $pesan) { ?>
                        <li><?php echo htmlspecialchars($pesan); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <?php if ($info_akun !== "" && empty($errors)) { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($info_akun); ?></div>
        <?php } ?>

        <form method="POST" action="game.php?slug=<?php echo urlencode($game["slug"]); ?>" class="form-validasi-js">
            <div class="kartu-gelap p-4 mb-3">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="lingkaran-step">1</span>
                    <h5 class="mb-0">Masukkan Data Akun Pemain</h5>
                </div>
                <div class="row g-3">
                    <?php if ($game["tipe_form"] === "mlbb") { ?>
                        <div class="col-md-7">
                            <label class="form-label small text-secondary">User ID</label>
                            <input type="text" name="player_id" class="form-control"
                                   value="<?php echo htmlspecialchars($player_id); ?>"
                                   placeholder="Contoh: 12345678"
                                   data-wajib="true" data-angka="true" data-label="User ID" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small text-secondary">Server ID</label>
                            <input type="text" name="server_id" class="form-control"
                                   value="<?php echo htmlspecialchars($server_id); ?>"
                                   placeholder="Contoh: 1234"
                                   data-wajib="true" data-angka="true" data-label="Server ID" required>
                        </div>
                    <?php } elseif ($game["tipe_form"] === "ff") { ?>
                        <div class="col-12">
                            <label class="form-label small text-secondary">Player ID</label>
                            <input type="text" name="player_id" class="form-control"
                                   value="<?php echo htmlspecialchars($player_id); ?>"
                                   placeholder="Contoh: 987654321"
                                   data-wajib="true" data-angka="true" data-label="Player ID" required>
                        </div>
                    <?php } elseif ($game["tipe_form"] === "genshin") { ?>
                        <div class="col-md-7">
                            <label class="form-label small text-secondary">UID</label>
                            <input type="text" name="player_id" class="form-control"
                                   value="<?php echo htmlspecialchars($player_id); ?>"
                                   placeholder="Contoh: 800123456"
                                   data-wajib="true" data-angka="true" data-label="UID" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small text-secondary">Server Region</label>
                            <select name="server_id" class="form-select" data-wajib="true" data-label="Server Region" required>
                                <option value="">-- Pilih Region --</option>
                                <?php foreach (array("Asia", "America", "Europe", "TW, HK, MO") as $reg) { ?>
                                    <option value="<?php echo $reg; ?>" <?php echo ($server_id === $reg) ? "selected" : ""; ?>>
                                        <?php echo $reg; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>
                </div>
                <div class="mt-3">
                    <button type="submit" name="aksi" value="cek" class="btn btn-outline-aksen btn-sm">
                        Cek Validasi Akun
                    </button>
                </div>
            </div>

            <div class="kartu-gelap p-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="lingkaran-step">2</span>
                    <h5 class="mb-0">Pilih Nominal Top-Up</h5>
                </div>
                <div class="row g-3 mb-4">
                    <?php while ($prod = mysqli_fetch_assoc($daftar_produk)) { ?>
                        <div class="col-md-6">
                            <input type="radio" class="btn-check pilihan-paket-radio"
                                   name="product_id"
                                   id="prod-<?php echo (int) $prod["id"]; ?>"
                                   value="<?php echo (int) $prod["id"]; ?>"
                                   <?php echo ($product_id_terpilih === (int) $prod["id"]) ? "checked" : ""; ?>>
                            <label class="pilihan-paket-label" for="prod-<?php echo (int) $prod["id"]; ?>">
                                <div class="fw-semibold"><?php echo htmlspecialchars($prod["nama_produk"]); ?></div>
                                <div class="teks-aksen small fw-bold harga-angka mt-1">
                                    Rp<?php echo number_format($prod["harga"], 0, ",", "."); ?>
                                </div>
                            </label>
                        </div>
                    <?php } ?>
                </div>

                <button type="submit" name="aksi" value="lanjut" class="btn btn-aksen w-100 py-2">
                    <?php echo (($_SESSION["role"] ?? "guest") === "member") ? "Tambah ke Keranjang (Member)" : "Beli Sekarang 1 Item (Guest)"; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
