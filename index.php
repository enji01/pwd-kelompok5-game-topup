<?php
require_once "config/koneksi.php";

$sql_games = "SELECT id, nama_game, slug, deskripsi, gambar FROM games WHERE status_aktif = 1 ORDER BY id ASC";
$hasil_games = mysqli_query($koneksi, $sql_games);

$judul_halaman = "LimaTopUp - Katalog Game Top-Up";
require_once "includes/header.php";
?>

<div class="hero-banner mb-4">
    <h1 class="fw-bold mb-2">Simulasi Top-Up Game Cepat &amp; Mudah</h1>
    <p class="text-secondary mb-0">
        Pilih game favoritmu di bawah ini. Beli langsung 1 item sebagai <strong>Guest</strong> atau login
        <strong>Member</strong> untuk keranjang multi-item, diskon voucher, dan kumpulkan poin!
    </p>
</div>

<h4 class="mb-3">Pilih Game</h4>
<div class="row">
    <?php if (mysqli_num_rows($hasil_games) === 0) { ?>
        <div class="col-12">
            <div class="alert alert-warning">Belum ada game aktif di katalog.</div>
        </div>
    <?php } else { ?>
        <?php while ($game = mysqli_fetch_assoc($hasil_games)) { ?>
            <?php
            $path_gambar = "assets/img/" . ($game["gambar"] ?? "");
            $ada_gambar = !empty($game["gambar"]) && file_exists($path_gambar);
            ?>
            <div class="col-md-4 mb-4">
                <div class="kartu-gelap kartu-game h-100 d-flex flex-column overflow-hidden">
                    <?php if ($ada_gambar) { ?>
                        <img src="<?php echo htmlspecialchars($path_gambar); ?>"
                             alt="<?php echo htmlspecialchars($game["nama_game"]); ?>"
                             class="img-fluid" style="height: 180px; object-fit: cover;">
                    <?php } else { ?>
                        <div class="bg-dark d-flex align-items-center justify-content-center text-info fw-bold" style="height: 180px;">
                            <?php echo htmlspecialchars($game["nama_game"]); ?>
                        </div>
                    <?php } ?>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <h5 class="fw-bold"><?php echo htmlspecialchars($game["nama_game"]); ?></h5>
                        <p class="small text-secondary flex-grow-1">
                            <?php echo htmlspecialchars($game["deskripsi"]); ?>
                        </p>
                        <a href="game.php?slug=<?php echo urlencode($game["slug"]); ?>"
                           class="btn btn-info text-dark fw-semibold w-100 mt-2">
                            Top Up Sekarang
                        </a>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</div>

<?php require_once "includes/footer.php"; ?>
