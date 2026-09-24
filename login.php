<?php
require "koneksi.php";
session_start();

if(isset($_POST['login'])){

    $email = trim($_POST['email']);
    $pass  = md5($_POST['password']);

    $q = $conn->prepare("SELECT * FROM users WHERE email=? AND password=?");
    $q->bind_param("ss",$email,$pass);
    $q->execute();

    $user = $q->get_result()->fetch_assoc();

    if($user){
        $_SESSION["user"] = $user;
        header("Location:index.php");
        exit;
    }

    $error = "Email atau password salah!";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Masuk - Kue Subuh</title>

<link rel="stylesheet" href="assets/style.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

</head>

<body class="auth-body">

<div class="auth-layout">

    <!-- ================= LEFT ================= -->

    <div class="auth-left">

        <div class="overlay"></div>

        <div class="brand">
            Kue<span>Subuh</span>
        </div>

        <div class="hero-text">

            <small>—</small>

            <h1>
                Kehangatan yang menunggumu
                <span>setiap</span><br>
                fajar tiba.
            </h1>

            <p>
                Masuk untuk memesan kue subuh favoritmu,
                atau daftar sebagai bagian dari keluarga Kue Subuh.
            </p>

        </div>

    </div>

    <!-- ================= RIGHT ================= -->

    <div class="auth-right">

        <img src="assets/Logo3.jpeg" class="logo-auth">

        <div class="tabs">

            <a class="active">MASUK</a>

            <a href="register.php">DAFTAR</a>

        </div>

        <h2>Selamat Datang Kembali</h2>

        <p>Masuk untuk memesan kue subuh favoritmu.</p>

        <?php if(isset($error)): ?>

            <div class="alert">
                <?= $error ?>
            </div>

        <?php endif; ?>

        <form method="post" class="auth-form">

            <label>Email</label>

            <input
                type="email"
                name="email"
                placeholder="Masukkan email"
                required
            >

            <label>Kata Sandi</label>

            <input
                type="password"
                name="password"
                placeholder="Masukkan kata sandi"
                required
            >

            <!-- LUPA PASSWORD -->
            <div class="forgot-wrap">

                <a href="lupa_password.php" class="forgot-link">
                    Lupa kata sandi?
                </a>

            </div>

            <button
                type="submit"
                name="login"
                class="btn-auth"
            >
                MASUK
            </button>

        </form>

        <div class="bottom-link">

            Belum punya akun?

            <a href="register.php">
                Daftar di sini
            </a>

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