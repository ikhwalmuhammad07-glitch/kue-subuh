<?php
require "koneksi.php";

$pesan = "";
$berhasil = false;

if(isset($_POST["reset"])){

    $email = trim($_POST["email"]);
    $password = md5($_POST["password"]);

    $cek = $conn->prepare("SELECT id FROM users WHERE email=?");
    $cek->bind_param("s",$email);
    $cek->execute();

    if($cek->get_result()->num_rows > 0){

        $update = $conn->prepare("
            UPDATE users
            SET password=?
            WHERE email=?
        ");

        $update->bind_param("ss",$password,$email);
        $update->execute();

        $berhasil = true;

    }else{

        $pesan = "Email tidak ditemukan!";

    }

}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Lupa Password - Kue Subuh</title>

<link rel="stylesheet" href="assets/style.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
</head>

<body class="auth-body">

<div class="auth-layout">

    <!-- KIRI -->
    <div class="auth-left">
        <div class="overlay"></div>

        <div class="brand">
            Kue<span>Subuh</span>
        </div>

        <div class="hero-text">
            <small>—</small>

            <h1>
                Atur ulang <span>kata</span><br>sandi akunmu.
            </h1>

            <p>
                Masukkan email yang terdaftar dan buat password baru.
            </p>
        </div>
    </div>

    <!-- KANAN -->
    <div class="auth-right">

        <img src="assets/Logo3.jpeg" class="logo-auth">

        <div class="tabs">
            <a href="login.php">MASUK</a>
            <a href="register.php">DAFTAR</a>
        </div>

        <h2>Lupa Kata Sandi</h2>
        <p>Ganti password akun Kue Subuh.</p>

        <?php if($berhasil): ?>

            <div class="success-box">
                ✅ Password berhasil diubah.
                <br><br>
                <a href="login.php"><b>Kembali ke Login</b></a>
            </div>

        <?php else: ?>

            <?php if($pesan!=""): ?>
                <div class="alert"><?= $pesan ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">

                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    placeholder="Masukkan email"
                    required
                >

                <label>Password Baru</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Minimal 6 karakter"
                    minlength="6"
                    required
                >

                <button
                    type="submit"
                    name="reset"
                    class="btn-auth"
                >
                    GANTI PASSWORD
                </button>

            </form>

        <?php endif; ?>

        <div class="bottom-link">
            Sudah ingat password?
            <a href="login.php">Masuk di sini</a>
        </div>

    </div>

</div>

<script>
const images = [
    "assets/BG1.jpeg",
    "assets/BG2.jpeg",
    "assets/BG3.jpeg",
    "assets/BG4.jpeg"
];

const bg = document.querySelector(".auth-left");
let index = 0;

function gantiBackground(){
    bg.style.backgroundImage = `url('${images[index]}')`;
    index = (index + 1) % images.length;
}

gantiBackground();
setInterval(gantiBackground,3500);
</script>

</body>
</html>