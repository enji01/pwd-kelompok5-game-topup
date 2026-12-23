<?php
require_once "config/koneksi.php";

$sql_games = "SELECT id, nama_game, slug, tipe_form, deskripsi, gambar FROM games WHERE status_aktif = 1 ORDER BY id ASC";
$hasil_games = mysqli_query($koneksi, $sql_games);

$judul_halaman = "AFE Store - Katalog Game Top-Up";
require_once "includes/header.php";
?>

<div class="promo-showcase mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <span class="badge bg-aksen text-dark mb-2">SIMULASI TOP-UP 24 JAM</span>
            <h1 class="fw-bold mb-2">Top Up Game Favoritmu Lebih Cepat</h1>
            <p class="text-secondary mb-3">
                Beli langsung 1 item tanpa login sebagai <strong>Guest</strong>, atau masuk sebagai
                <strong>Member</strong> untuk keranjang multi-item, diskon voucher, dan kumpulkan poin reward.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <div class="step-chip"><span>1</span> Pilih Game</div>
                <div class="step-chip"><span>2</span> Validasi ID Lokal</div>
                <div class="step-chip"><span>3</span> Selesaikan Simulasi</div>
            </div>
        </div>
        <div class="col-lg-4 text-lg-end">
            <div class="p-3 rounded-3 border border-secondary border-opacity-25 bg-dark bg-opacity-50 text-start">
                <div class="small teks-aksen fw-semibold mb-1">Keuntungan Member</div>
                <ul class="small text-secondary mb-0 ps-3">
                    <li>Beli banyak item sekaligus</li>
                    <li>Kumpulkan 1 poin / Rp100 (1%)</li>
                    <li>Tukar poin atau kode voucher</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Game Populer</h4>
    <div style="min-width: 240px;">
        <input type="text" id="cariGameInput" class="form-control form-control-sm"
               placeholder="Cari game (Mobile Legends, Free Fire...)">
    </div>
</div>

<div class="row g-3" id="daftarKartuGame">
    <?php if (mysqli_num_rows($hasil_games) === 0) { ?>
        <div class="col-12">
            <div class="alert alert-warning">Belum ada game aktif di katalog.</div>
        </div>
    <?php } else { ?>
        <?php while ($game = mysqli_fetch_assoc($hasil_games)) { ?>
            <?php
            $path_gambar = "assets/img/" . ($game["gambar"] ?? "");
            $ada_gambar = !empty($game["gambar"]) && file_exists($path_gambar);
            $label_format = "Player ID";
            if ($game["tipe_form"] === "mlbb") {
                $label_format = "User ID & Server";
            } elseif ($game["tipe_form"] === "genshin") {
                $label_format = "UID & Region";
            }
            ?>
            <div class="col-lg-4 col-md-6 item-kartu-game" data-nama="<?php echo htmlspecialchars(strtolower($game["nama_game"])); ?>">
                <a href="game.php?slug=<?php echo urlencode($game["slug"]); ?>" class="kartu-game-store">
                    <div class="cover-game-wrap">
                        <?php if ($ada_gambar) { ?>
                            <img src="<?php echo htmlspecialchars($path_gambar); ?>"
                                 alt="<?php echo htmlspecialchars($game["nama_game"]); ?>">
                        <?php } else { ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center font-outfit fs-4 fw-bold teks-aksen">
                                <?php echo htmlspecialchars($game["nama_game"]); ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($game["nama_game"]); ?></h5>
                            <span class="badge badge-tamu" style="font-size: 11px;"><?php echo $label_format; ?></span>
                        </div>
                        <p class="small text-secondary mb-3 flex-grow-1">
                            <?php echo htmlspecialchars($game["deskripsi"]); ?>
                        </p>
                        <div class="small fw-semibold teks-aksen">Top Up Sekarang &rarr;</div>
                    </div>
                </a>
            </div>
        <?php } ?>
    <?php } ?>
</div>

<script>
document.getElementById("cariGameInput").addEventListener("input", function () {
    var kata = this.value.trim().toLowerCase();
    document.querySelectorAll(".item-kartu-game").forEach(function (kartu) {
        var nama = kartu.dataset.nama || "";
        kartu.classList.toggle("d-none", kata !== "" && nama.indexOf(kata) === -1);
    });
});
</script>

<?php require_once "includes/footer.php"; ?>
