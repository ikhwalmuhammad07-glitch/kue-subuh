<?php
require_once "functions.php";

/* Jumlah notifikasi */
$jumlahNotif = 0;

if(isset($_SESSION["user"])){
    global $conn;

    $uid = $_SESSION["user"]["id"];

    $q = $conn->query("
        SELECT COUNT(*) AS total
        FROM notifikasi
        WHERE user_id = $uid
        AND dibaca = 0
    ");

    if($q){
        $jumlahNotif = $q->fetch_assoc()["total"];
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? "Kue Subuh") ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body>

<header class="navbar">

    <div class="nav-container">

        <!-- LOGO -->
        <a href="index.php" class="logo">
            <img src="assets/logo3.jpeg" alt="Kue Subuh">

            <div class="logo-text">
                <h2>Kue Subuh</h2>
            </div>
        </a>

        <!-- MENU -->
        <nav class="nav-menu">

            <a href="index.php"
               class="<?= ($title=="Beranda") ? 'active' : '' ?>">
               Beranda
            </a>

            <a href="about.php"
               class="<?= ($title=="Tentang") ? 'active' : '' ?>">
               Tentang
            </a>

            <a href="produk.php"
               class="<?= ($title=="Produk") ? 'active' : '' ?>">
               Produk
            </a>

            <a href="index.php#kontak"
               class="<?= ($title=="Kontak") ? 'active' : '' ?>">
               Kontak
            </a>

            <a href="faq.php"
               class="<?= ($title=="FAQ") ? 'active' : '' ?>">
               FAQ
            </a>

        </nav>

        <!-- KANAN -->
        <div class="nav-right">

            <!-- Keranjang -->
            <a href="keranjang.php" class="cart-icon">
                <i class="fa-solid fa-cart-shopping"></i>

                <?php if(cartCount()>0): ?>
                    <span><?= cartCount() ?></span>
                <?php endif; ?>
            </a>

            <?php if(isset($_SESSION["user"])): ?>

                <!-- Notifikasi -->
                <a href="notifikasi.php" class="notif-btn">
                    <i class="fa-solid fa-bell"></i>

                    <?php if($jumlahNotif>0): ?>
                        <span class="notif-badge"><?= $jumlahNotif ?></span>
                    <?php endif; ?>
                </a>

                <!-- Pesanan -->
                <a href="pesanan_saya.php" class="btn-outline">
                    <i class="fa-solid fa-box"></i> Pesanan
                </a>

                <!-- Admin -->
                <?php if($_SESSION["user"]["role"]=="admin"): ?>
                    <a href="admin/dashboard.php" class="btn-nav">
                        Admin
                    </a>
                <?php endif; ?>

                <!-- Profil -->
                <a href="akun.php" class="user-nav">
                    <img src="assets/profile2.jpg" alt="">
                    <span><?= htmlspecialchars($_SESSION["user"]["nama"]) ?></span>
                </a>

            <?php else: ?>

                <a href="login.php" class="btn-outline">
                    Login
                </a>

                <a href="register.php" class="btn-nav">
                    Daftar
                </a>

            <?php endif; ?>

        </div>

    </div>

</header>

<main>