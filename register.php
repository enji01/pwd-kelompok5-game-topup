<?php
session_start();
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

require_once "config/koneksi.php";

$errors = array();
$nama = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi_password"] ?? "";

    // 1. Validasi data masukan di server
    if (empty($nama)) {
        $errors[] = "Nama lengkap wajib diisi.";
    } elseif (strlen($nama) > 100) {
        $errors[] = "Nama lengkap maksimal 100 karakter.";
    }

    if (empty($email)) {
        $errors[] = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }

    if (empty($password)) {
        $errors[] = "Password wajib diisi.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    } elseif ($password !== $konfirmasi) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }

    // 2. Cek apakah email sudah dipakai akun lain
    if (empty($errors)) {
        $sql_cek = "SELECT id FROM users WHERE email = ? LIMIT 1";
        $stmt_cek = mysqli_prepare($koneksi, $sql_cek);
        mysqli_stmt_bind_param($stmt_cek, "s", $email);
        mysqli_stmt_execute($stmt_cek);
        $hasil_cek = mysqli_stmt_get_result($stmt_cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $errors[] = "Email sudah terdaftar. Silakan gunakan email lain atau login.";
        }
        mysqli_stmt_close($stmt_cek);
    }

    // 3. Simpan Member baru dengan password terenkripsi
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql_simpan = "INSERT INTO users (nama, email, password, role, poin) VALUES (?, ?, ?, 'member', 0)";
        $stmt_simpan = mysqli_prepare($koneksi, $sql_simpan);
        mysqli_stmt_bind_param($stmt_simpan, "sss", $nama, $email, $password_hash);

        if (mysqli_stmt_execute($stmt_simpan)) {
            mysqli_stmt_close($stmt_simpan);
            header("Location: login.php?status=daftar_sukses");
            exit;
        } else {
            $errors[] = "Gagal mendaftar: " . mysqli_stmt_error($stmt_simpan);
            mysqli_stmt_close($stmt_simpan);
        }
    }
}

$judul_halaman = "Daftar Member - AFE Store";
require_once "includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="kartu-gelap p-4">
            <h3 class="mb-3">Daftar Akun Member</h3>
            <p class="text-secondary small">Member dapat membeli banyak item, memakai voucher, dan mengumpulkan poin.</p>

            <?php if (!empty($errors)) { ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $pesan) { ?>
                            <li><?php echo htmlspecialchars($pesan); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>

            <form method="POST" action="register.php" class="form-validasi-js" id="formRegister">
                <div class="mb-3">
                    <label for="nama" class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama"
                           value="<?php echo htmlspecialchars($nama); ?>"
                           data-wajib="true" data-label="Nama Lengkap" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?php echo htmlspecialchars($email); ?>"
                           data-wajib="true" data-label="Email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password (min. 6 karakter)</label>
                    <input type="password" class="form-control" id="password" name="password"
                           data-wajib="true" data-label="Password" required>
                </div>
                <div class="mb-3">
                    <label for="konfirmasi_password" class="form-label">Ulangi Password</label>
                    <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password"
                           data-wajib="true" data-label="Konfirmasi Password" required>
                </div>
                <button type="submit" class="btn btn-aksen w-100">Daftar Sekarang</button>
            </form>
            <p class="mt-3 mb-0 small text-center text-secondary">
                Sudah punya akun? <a href="login.php" class="teks-aksen text-decoration-none">Login di sini</a>
            </p>
        </div>
    </div>
</div>

<script>
document.getElementById("formRegister").addEventListener("submit", function (event) {
    var pass = document.getElementById("password").value;
    var konf = document.getElementById("konfirmasi_password").value;
    if (pass.length < 6) {
        alert("Password minimal 6 karakter!");
        event.preventDefault();
        return;
    }
    if (pass !== konf) {
        alert("Konfirmasi password tidak cocok!");
        event.preventDefault();
    }
});
</script>

<?php require_once "includes/footer.php"; ?>
