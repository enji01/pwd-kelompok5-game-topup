<?php
session_start();
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: login.php?pesan=wajib_login");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $index = (int) ($_POST["index"] ?? -1);

    if ($aksi === "hapus" && isset($_SESSION["keranjang"][$index])) {
        unset($_SESSION["keranjang"][$index]);
        $_SESSION["keranjang"] = array_values($_SESSION["keranjang"]);
    } elseif ($aksi === "ubah" && isset($_SESSION["keranjang"][$index])) {
        $jumlah_baru = trim($_POST["jumlah"] ?? "0");
        if (ctype_digit($jumlah_baru) && (int) $jumlah_baru >= 1) {
            $_SESSION["keranjang"][$index]["jumlah"] = (int) $jumlah_baru;
        }
    }
    header("Location: keranjang.php");
    exit;
}

$keranjang = $_SESSION["keranjang"] ?? array();
$total_awal = 0;

$judul_halaman = "Keranjang Belanja - AFE Store";
require_once "includes/header.php";
?>

<div class="kartu-gelap p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Keranjang Belanja Member</h3>
        <a href="index.php" class="btn btn-outline-info btn-sm">+ Tambah Item Lain</a>
    </div>

    <?php if (($_GET["status"] ?? "") === "ditambah") { ?>
        <div class="alert alert-success">Item berhasil ditambahkan ke keranjang!</div>
    <?php } ?>

    <?php if (empty($keranjang)) { ?>
        <div class="alert alert-secondary mb-0">
            Keranjangmu masih kosong. Silakan pilih game di <a href="index.php" class="alert-link">Katalog Game</a>.
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-dark-kustom align-middle">
                <thead>
                    <tr>
                        <th>Game &amp; Akun Tujuan</th>
                        <th>Item</th>
                        <th>Harga Satuan</th>
                        <th style="width: 170px;">Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keranjang as $idx => $item) { ?>
                        <?php
                        $subtotal = (int) $item["harga"] * (int) $item["jumlah"];
                        $total_awal += $subtotal;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?php echo htmlspecialchars($item["nama_game"]); ?></div>
                                <div class="small text-secondary"><?php echo htmlspecialchars($item["akun_tujuan"]); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($item["nama_produk"]); ?></td>
                            <td>Rp<?php echo number_format($item["harga"], 0, ",", "."); ?></td>
                            <td>
                                <form method="POST" action="keranjang.php" class="d-flex gap-1">
                                    <input type="hidden" name="aksi" value="ubah">
                                    <input type="hidden" name="index" value="<?php echo (int) $idx; ?>">
                                    <input type="number" name="jumlah" min="1"
                                           value="<?php echo (int) $item["jumlah"]; ?>"
                                           class="form-control form-control-sm input-jumlah-item"
                                           data-harga="<?php echo (int) $item["harga"]; ?>"
                                           data-index="<?php echo (int) $idx; ?>" required>
                                    <button type="submit" class="btn btn-outline-info btn-sm">Simpan</button>
                                </form>
                            </td>
                            <td id="subtotal-<?php echo (int) $idx; ?>" class="fw-semibold text-info">
                                Rp<?php echo number_format($subtotal, 0, ",", "."); ?>
                            </td>
                            <td>
                                <form method="POST" action="keranjang.php"
                                      onsubmit="return confirm('Hapus item ini dari keranjang?');">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="index" value="<?php echo (int) $idx; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
            <div>
                <span class="text-secondary">Total Sementara:</span>
                <span id="total-keranjang" class="fs-4 fw-bold text-info ms-2">
                    Rp<?php echo number_format($total_awal, 0, ",", "."); ?>
                </span>
            </div>
            <a href="checkout.php" class="btn btn-info text-dark fw-semibold px-4">
                Lanjut ke Checkout
            </a>
        </div>
    <?php } ?>
</div>

<script>
function hitungTotalKeranjang() {
    var semuaInput = document.querySelectorAll(".input-jumlah-item");
    var totalSemua = 0;

    semuaInput.forEach(function (input) {
        var harga = parseInt(input.dataset.harga, 10);
        var qty = parseInt(input.value, 10);
        if (isNaN(qty) || qty < 1) {
            qty = 1;
            input.value = 1;
        }
        var subtotal = harga * qty;
        totalSemua += subtotal;
        var elSub = document.getElementById("subtotal-" + input.dataset.index);
        if (elSub) {
            elSub.textContent = "Rp" + subtotal.toLocaleString("id-ID");
        }
    });

    var elTotal = document.getElementById("total-keranjang");
    if (elTotal) {
        elTotal.textContent = "Rp" + totalSemua.toLocaleString("id-ID");
    }
}

document.querySelectorAll(".input-jumlah-item").forEach(function (input) {
    input.addEventListener("input", hitungTotalKeranjang);
});
</script>

<?php require_once "includes/footer.php"; ?>