<?php
session_start();
if (isset($_SESSION["user_id"])) {
    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

require_once "config/koneksi.php";

$errors = array();
$email = "";
$status = $_GET["status"] ?? "";
$pesan_info = $_GET["pesan"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email)) {
        $errors[] = "Email wajib diisi.";
    }
    if (empty($password)) {
        $errors[] = "Password wajib diisi.";
    }

    if (empty($errors)) {
        $sql = "SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($hasil);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            if ($user["role"] === "admin") {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $errors[] = "Email atau password salah.";
        }
    }
}

$judul_halaman = "Login - AFE Store";
require_once "includes/header.php";
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="kartu-gelap p-4">
            <h3 class="mb-3">Login Akun</h3>

            <?php if ($status === "daftar_sukses") { ?>
                <div class="alert alert-success">Pendaftaran berhasil! Silakan login dengan akun barumu.</div>
            <?php } elseif ($status === "logout") { ?>
                <div class="alert alert-info">Kamu telah berhasil keluar dari sistem.</div>
            <?php } ?>

            <?php if ($pesan_info === "wajib_login") { ?>
                <div class="alert alert-warning">Silakan login sebagai Member untuk mengakses keranjang atau riwayat.</div>
            <?php } elseif ($pesan_info === "akses_ditolak") { ?>
                <div class="alert alert-danger">Akses ditolak! Halaman tersebut khusus untuk Admin.</div>
            <?php } ?>

            <?php if (!empty($errors)) { ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $pesan) { ?>
                            <li><?php echo htmlspecialchars($pesan); ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>

            <form method="POST" action="login.php" class="form-validasi-js">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?php echo htmlspecialchars($email); ?>"
                           data-wajib="true" data-label="Email" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           data-wajib="true" data-label="Password" required>
                </div>
                <button type="submit" class="btn btn-aksen w-100">Masuk</button>
            </form>
            <p class="mt-3 mb-0 small text-center text-secondary">
                Belum punya akun Member? <a href="register.php" class="teks-aksen text-decoration-none">Daftar di sini</a>
            </p>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
