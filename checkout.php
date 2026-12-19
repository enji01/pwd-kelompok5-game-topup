<?php
session_start();
require_once "config/koneksi.php";

$role_aktif = $_SESSION["role"] ?? "guest";
if ($role_aktif === "admin") {
    header("Location: admin/index.php");
    exit;
}

// Tentukan mode checkout: Member dari keranjang, atau Guest dari checkout_guest (1 item)
$mode = "";
$daftar_mentah = array();
if ($role_aktif === "member" && !empty($_SESSION["keranjang"])) {
    $mode = "member";
    $daftar_mentah = $_SESSION["keranjang"];
} elseif ($role_aktif === "guest" && !empty($_SESSION["checkout_guest"])) {
    $mode = "guest";
    $daftar_mentah = array($_SESSION["checkout_guest"]);
} else {
    header("Location: index.php");
    exit;
}

// Ambil harga asli dari database (mencegah manipulasi harga dari browser)
$item_tervalidasi = array();
$subtotal_asli = 0;

$sql_harga = "SELECT p.id, p.game_id, p.nama_produk, p.harga, g.nama_game
              FROM products p
              JOIN games g ON p.game_id = g.id
              WHERE p.id = ? AND p.status_aktif = 1 LIMIT 1";
$stmt_harga = mysqli_prepare($koneksi, $sql_harga);

foreach ($daftar_mentah as $item) {
    $pid = (int) $item["product_id"];
    $qty = max(1, (int) $item["jumlah"]);
    mysqli_stmt_bind_param($stmt_harga, "i", $pid);
    mysqli_stmt_execute($stmt_harga);
    $row_p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_harga));

    if ($row_p) {
        $sub = (int) $row_p["harga"] * $qty;
        $subtotal_asli += $sub;
        $item_tervalidasi[] = array(
            "product_id" => (int) $row_p["id"],
            "game_id" => (int) $row_p["game_id"],
            "nama_game" => $row_p["nama_game"],
            "nama_produk" => $row_p["nama_produk"],
            "harga_satuan" => (int) $row_p["harga"],
            "jumlah" => $qty,
            "subtotal" => $sub,
            "akun_tujuan" => $item["akun_tujuan"]
        );
    }
}
mysqli_stmt_close($stmt_harga);

if (empty($item_tervalidasi)) {
    header("Location: index.php");
    exit;
}

$errors = array();
$info_sukses = "";
$email_pembeli = ($mode === "member") ? $_SESSION["email"] : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($mode === "guest") {
        $email_pembeli = trim($_POST["email_pembeli"] ?? "");
        if (empty($email_pembeli)) {
            $errors[] = "Email wajib diisi untuk Guest.";
        } elseif (!filter_var($email_pembeli, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format email tidak valid.";
        }
    } else {
        $email_pembeli = $_SESSION["email"];
    }

    if (empty($errors)) {
        $info_sukses = "Validasi checkout tahap awal berhasil! Email: " . $email_pembeli;
    }
}

$judul_halaman = "Checkout - AFE Store";
require_once "includes/header.php";
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="kartu-gelap p-4">
            <h4 class="mb-3">Ringkasan Pesanan (Mode <?php echo ($mode === "member") ? "Member" : "Guest 1 Item"; ?>)</h4>
            <div class="table-responsive">
                <table class="table table-dark-kustom align-middle">
                    <thead>
                        <tr>
                            <th>Game &amp; Akun</th>
                            <th>Produk</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($item_tervalidasi as $it) { ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($it["nama_game"]); ?></div>
                                    <div class="small text-secondary"><?php echo htmlspecialchars($it["akun_tujuan"]); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($it["nama_produk"]); ?></td>
                                <td><?php echo (int) $it["jumlah"]; ?></td>
                                <td class="teks-aksen">Rp<?php echo number_format($it["subtotal"], 0, ",", "."); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="kartu-gelap p-4">
            <h4 class="mb-3">Konfirmasi Checkout</h4>

            <?php if (!empty($errors)) { ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $pesan) { ?>
                            <li><?php echo htmlspecialchars($pesan); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>

            <?php if ($info_sukses !== "") { ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($info_sukses); ?></div>
            <?php } ?>

            <form method="POST" action="checkout.php" class="form-validasi-js">
                <div class="mb-3">
                    <label class="form-label">Email Transaksi</label>
                    <?php if ($mode === "guest") { ?>
                        <input type="email" name="email_pembeli" class="form-control"
                               value="<?php echo htmlspecialchars($email_pembeli); ?>"
                               placeholder="Masukkan email aktifmu"
                               data-wajib="true" data-label="Email Pembeli" required>
                    <?php } else { ?>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($email_pembeli); ?>" readonly>
                        <div class="form-text text-secondary">Menggunakan email akun Member.</div>
                    <?php } ?>
                </div>

                <?php if ($mode === "guest") { ?>
                    <div class="alert alert-secondary small">
                        Mode Guest tidak memperoleh poin dan tidak dapat menggunakan kode voucher.
                    </div>
                <?php } ?>

                <div class="d-flex justify-content-between fs-5 fw-bold border-top border-secondary pt-3 mb-3">
                    <span>Subtotal</span>
                    <span class="teks-aksen">Rp<?php echo number_format($subtotal_asli, 0, ",", "."); ?></span>
                </div>

                <button type="submit" class="btn btn-aksen w-100">
                    Buat Pesanan &amp; Lanjut Bayar
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>