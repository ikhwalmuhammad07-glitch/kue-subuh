<?php
require "koneksi.php";
session_start();

if(isset($_POST['daftar'])){

    $nama  = $_POST['nama'];
    $email = $_POST['email'];
    $pass  = md5($_POST['password']);

    $stmt = $conn->prepare("
        INSERT INTO users(nama,email,password,role)
        VALUES(?,?,?,'customer')
    ");

    $stmt->bind_param("sss",$nama,$email,$pass);
    $stmt->execute();

    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar - Kue Subuh</title>
<link rel="stylesheet" href="assets/style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
</head>
<body class="auth-body">

<div class="auth-layout">

    <div class="auth-left">
        <div class="overlay"></div>

        <div class="brand">Kue<span>Subuh</span></div>

        <div class="hero-text">
            <small>—</small>

            <h1>Bergabung bersama <span>Kue</span> Subuh.</h1>

            <p>
                Daftar sekarang dan nikmati berbagai kue tradisional
                hangat setiap pagi.
            </p>
        </div>
    </div>

    <div class="auth-right">

        <img src="assets/Logo3.jpeg" class="logo-auth">

        <div class="tabs">
            <a href="login.php">MASUK</a>
            <a class="active">DAFTAR</a>
        </div>

        <h2>Buat Akun Baru</h2>

        <form method="post" class="auth-form">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Kata Sandi</label>
            <input type="password" name="password" required>

            <button name="daftar" class="btn-auth">
                DAFTAR
            </button>

        </form>

        <div class="bottom-link">
            Sudah punya akun?
            <a href="login.php">Masuk</a>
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
let i = 0;

function changeBackground(){
    bg.style.backgroundImage = `url('${images[i]}')`;
    i = (i + 1) % images.length;
}

changeBackground();
setInterval(changeBackground, 3500);
</script>
</body>

</html>