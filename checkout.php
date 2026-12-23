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

// Jika Member, ambil saldo poin terbaru dari tabel users
$saldo_poin = 0;
if ($mode === "member") {
    $stmt_u = mysqli_prepare($koneksi, "SELECT poin FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_u, "i", $_SESSION["user_id"]);
    mysqli_stmt_execute($stmt_u);
    $row_u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_u));
    mysqli_stmt_close($stmt_u);
    $saldo_poin = (int) ($row_u["poin"] ?? 0);
}

$errors = array();
$info_voucher = "";
$email_pembeli = ($mode === "member") ? $_SESSION["email"] : "";
$kode_voucher = "";
$kode_voucher_valid = "";
$pakai_poin = false;
$potongan_voucher = 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "checkout";

    if ($mode === "guest") {
        $email_pembeli = trim($_POST["email_pembeli"] ?? "");
        if ($aksi === "checkout") {
            if (empty($email_pembeli)) {
                $errors[] = "Email wajib diisi untuk Guest.";
            } elseif (!filter_var($email_pembeli, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Format email tidak valid.";
            }
        }
    } else {
        $email_pembeli = $_SESSION["email"];
    }

    $potongan_poin = 0;
    $poin_dipakai = 0;
    $voucher_id = null;

    // Member boleh menggabungkan Kode Voucher dan Switch Poin (1 Poin = Rp1)
    if ($mode === "member") {
        $kode_voucher = strtoupper(trim($_POST["kode_voucher"] ?? ""));
        $pakai_poin = isset($_POST["pakai_poin"]) && $_POST["pakai_poin"] === "1";

        if ($aksi === "cek_voucher" && $kode_voucher === "") {
            $errors[] = "Masukkan kode voucher terlebih dahulu sebelum menekan Gunakan.";
        } elseif ($kode_voucher !== "") {
            $stmt_v = mysqli_prepare($koneksi, "SELECT * FROM vouchers WHERE kode = ? AND status_aktif = 1 LIMIT 1");
            mysqli_stmt_bind_param($stmt_v, "s", $kode_voucher);
            mysqli_stmt_execute($stmt_v);
            $v = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_v));
            mysqli_stmt_close($stmt_v);

            if (!$v) {
                $errors[] = "Kode voucher tidak ditemukan atau sedang nonaktif.";
            } elseif ((int) $v["kuota"] <= 0) {
                $errors[] = "Kuota penggunaan voucher sudah habis.";
            } elseif ($v["berlaku_sampai"] < date("Y-m-d")) {
                $errors[] = "Kode voucher sudah melewati batas tanggal berlaku.";
            } else {
                $voucher_id = (int) $v["id"];
                $kode_voucher_valid = $v["kode"];
                if ($v["tipe_diskon"] === "persen") {
                    $potongan_voucher = (int) floor($subtotal_asli * (int) $v["nilai_diskon"] / 100);
                } else {
                    $potongan_voucher = (int) $v["nilai_diskon"];
                }
                $potongan_voucher = min($subtotal_asli, $potongan_voucher);
                $info_voucher = "Voucher " . $kode_voucher_valid . " tersedia! Potongan sebesar Rp" . number_format($potongan_voucher, 0, ",", ".") . ".";
            }
        }

        // Hitung potongan poin jika saklar ON dan aksi adalah checkout
        if ($aksi === "checkout" && $pakai_poin) {
            if ($saldo_poin <= 0) {
                $errors[] = "Saldo poinmu tidak mencukupi (saldo saat ini: 0 poin).";
            } else {
                $sisa_tagihan = max(0, $subtotal_asli - $potongan_voucher);
                $poin_dipakai = min($saldo_poin, $sisa_tagihan);
                $potongan_poin = $poin_dipakai; // 1 poin = Rp1
            }
        }
    }

    if ($aksi === "checkout" && empty($errors)) {
        $potongan = $potongan_voucher + $potongan_poin;
        $total_akhir = max(0, $subtotal_asli - $potongan);
        $kode_invoice = "INV-" . date("YmdHis") . "-" . rand(100, 999);
        $user_id_simpan = ($mode === "member") ? (int) $_SESSION["user_id"] : null;
        $game_id_utama = $item_tervalidasi[0]["game_id"];
        $akun_tujuan_utama = $item_tervalidasi[0]["akun_tujuan"];
        if (count($item_tervalidasi) > 1) {
            $akun_tujuan_utama .= " (+ " . (count($item_tervalidasi) - 1) . " item lainnya)";
        }

        $sql_trx = "INSERT INTO transaksi
            (kode_invoice, user_id, email_pembeli, game_id, akun_tujuan, voucher_id,
             poin_digunakan, potongan_harga, subtotal, total, poin_didapat, status_pembayaran, status_pesanan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'Pending', 'Menunggu Pembayaran')";
        $stmt_trx = mysqli_prepare($koneksi, $sql_trx);
        mysqli_stmt_bind_param(
            $stmt_trx,
            "sisisiiiii",
            $kode_invoice,
            $user_id_simpan,
            $email_pembeli,
            $game_id_utama,
            $akun_tujuan_utama,
            $voucher_id,
            $poin_dipakai,
            $potongan,
            $subtotal_asli,
            $total_akhir
        );

        if (mysqli_stmt_execute($stmt_trx)) {
            $transaksi_id = mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt_trx);

            $sql_dt = "INSERT INTO detail_transaksi (transaksi_id, product_id, akun_tujuan, jumlah, harga_satuan, subtotal)
                       VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_dt = mysqli_prepare($koneksi, $sql_dt);
            foreach ($item_tervalidasi as $det) {
                mysqli_stmt_bind_param(
                    $stmt_dt,
                    "iisiii",
                    $transaksi_id,
                    $det["product_id"],
                    $det["akun_tujuan"],
                    $det["jumlah"],
                    $det["harga_satuan"],
                    $det["subtotal"]
                );
                mysqli_stmt_execute($stmt_dt);
            }
            mysqli_stmt_close($stmt_dt);

            if ($mode === "member") {
                unset($_SESSION["keranjang"]);
            } else {
                unset($_SESSION["checkout_guest"]);
            }

            header("Location: pembayaran.php?invoice=" . urlencode($kode_invoice));
            exit;
        } else {
            $errors[] = "Gagal membuat transaksi: " . mysqli_stmt_error($stmt_trx);
            mysqli_stmt_close($stmt_trx);
        }
    }
}

$sisa_setelah_voucher = max(0, $subtotal_asli - $potongan_voucher);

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
                                <td class="teks-aksen harga-angka">Rp<?php echo number_format($it["subtotal"], 0, ",", "."); ?></td>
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

            <?php if ($info_voucher !== "" && empty($errors)) { ?>
                <div class="alert alert-success small"><?php echo htmlspecialchars($info_voucher); ?></div>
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

                <?php if ($mode === "member") { ?>
                    <div class="mb-3">
                        <label for="kode_voucher" class="form-label">Kode Voucher (Opsional)</label>
                        <div class="input-group">
                            <input type="text" id="kode_voucher" name="kode_voucher"
                                   value="<?php echo htmlspecialchars($kode_voucher); ?>"
                                   placeholder="Kosongkan jika tidak memakai voucher"
                                   class="form-control">
                            <button type="submit" name="aksi" value="cek_voucher" formnovalidate
                                    class="btn btn-outline-aksen">
                                Gunakan
                            </button>
                        </div>
                        <div class="form-text text-secondary">Klik Gunakan untuk mengecek voucher, atau kosongkan bila tidak memakai.</div>
                    </div>

                    <div class="p-3 rounded-3 border border-secondary border-opacity-25 bg-dark bg-opacity-50 mb-3">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">Gunakan Poin Saldo</div>
                                <div class="small text-secondary">
                                    <?php if ($saldo_poin > 0) { ?>
                                        Tersedia <strong class="teks-aksen"><?php echo number_format($saldo_poin, 0, ",", "."); ?> poin</strong>
                                        (senilai Rp<?php echo number_format($saldo_poin, 0, ",", "."); ?>)
                                    <?php } else { ?>
                                        Saldo poin saat ini masih <strong class="text-light">0 poin</strong>
                                    <?php } ?>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       id="switchPakaiPoin" name="pakai_poin" value="1"
                                       style="width: 2.6rem; height: 1.35rem; cursor: pointer;"
                                       <?php echo ($saldo_poin <= 0) ? "disabled" : ""; ?>
                                       <?php echo ($pakai_poin && $saldo_poin > 0) ? "checked" : ""; ?>>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="alert alert-secondary small">
                        Mode Guest tidak memperoleh poin dan tidak dapat menggunakan kode voucher.
                    </div>
                <?php } ?>

                <div class="border-top border-secondary border-opacity-25 pt-3 mb-3">
                    <div class="d-flex justify-content-between small text-secondary mb-1">
                        <span>Subtotal</span>
                        <span class="harga-angka">Rp<?php echo number_format($subtotal_asli, 0, ",", "."); ?></span>
                    </div>
                    <?php if ($mode === "member" && $potongan_voucher > 0) { ?>
                        <div class="d-flex justify-content-between small text-secondary mb-1">
                            <span>Potongan Voucher (<?php echo htmlspecialchars($kode_voucher_valid); ?>)</span>
                            <span class="text-success harga-angka">-Rp<?php echo number_format($potongan_voucher, 0, ",", "."); ?></span>
                        </div>
                    <?php } ?>
                    <?php if ($mode === "member") { ?>
                        <div class="d-flex justify-content-between small text-secondary mb-2">
                            <span>Potongan Poin</span>
                            <span id="previewPotonganPoin" class="text-success harga-angka">Rp0</span>
                        </div>
                    <?php } ?>
                    <div class="d-flex justify-content-between fs-5 fw-bold">
                        <span>Estimasi Total</span>
                        <span id="previewTotalBayar" class="teks-aksen harga-angka">
                            Rp<?php echo number_format($sisa_setelah_voucher, 0, ",", "."); ?>
                        </span>
                    </div>
                </div>

                <button type="submit" name="aksi" value="checkout" class="btn btn-aksen w-100">
                    Buat Pesanan &amp; Lanjut Bayar
                </button>
            </form>
        </div>
    </div>
</div>

<?php if ($mode === "member") { ?>
<script>
function perbaruiPreviewPoin() {
    var sisaSetelahVoucher = <?php echo (int) $sisa_setelah_voucher; ?>;
    var saldoPoin = <?php echo (int) $saldo_poin; ?>;
    var switchPoin = document.getElementById("switchPakaiPoin");
    var elPotongan = document.getElementById("previewPotonganPoin");
    var elTotal = document.getElementById("previewTotalBayar");

    var terpotongPoin = (switchPoin && switchPoin.checked) ? Math.min(saldoPoin, sisaSetelahVoucher) : 0;
    var totalAkhir = Math.max(0, sisaSetelahVoucher - terpotongPoin);

    if (elPotongan) {
        elPotongan.textContent = (terpotongPoin > 0 ? "-Rp" : "Rp") + terpotongPoin.toLocaleString("id-ID");
    }
    if (elTotal) {
        elTotal.textContent = "Rp" + totalAkhir.toLocaleString("id-ID");
    }
}

var sw = document.getElementById("switchPakaiPoin");
if (sw) {
    sw.addEventListener("change", perbaruiPreviewPoin);
}
document.addEventListener("DOMContentLoaded", perbaruiPreviewPoin);
</script>
<?php } ?>

<?php require_once "includes/footer.php"; ?>
