
<?php
require_once "functions.php";

/* Jumlah notifikasi */
$jumlahNotif = 0;

if(isset($_SESSION["user"])){
    global $conn;

    $uid = (int)$_SESSION["user"]["id"];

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

    <!-- FAVICON KUE SUBUH -->
<link rel="icon" type="image/png" sizes="256x256"
      href="/assets/favicon-kue-subuh.png?v=2">

<link rel="shortcut icon"
      href="/assets/favicon-kue-subuh.ico?v=2">
      
    <!-- FONT -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/style.css">

    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>

<body>

<header class="navbar">

    <div class="nav-container">

        <!-- LOGO -->
        <a href="index.php" class="logo">
            <img src="assets/l=Logo3.jpeg" alt="Kue Subuh">

            <div class="logo-text">
                <h2>Kue Subuh</h2>
            </div>
        </a>

        <!-- TOMBOL HAMBURGER HP -->
        <button class="mobile-menu-toggle"
                id="mobileMenuToggle"
                type="button"
                aria-label="Buka menu"
                aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- MENU -->
        <nav class="nav-menu" id="navMenu">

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

            <a href="index.php#kontak">
                Kontak
            </a>

            <details class="nav-dropdown">
                <summary>Informasi <i class="fa-solid fa-chevron-down"></i></summary>

                <div class="dropdown-content">

                    <a href="blog.php">Blog & Berita</a>

                    <a href="faq.php">FAQ</a>

                    <a href="syarat_ketentuan.php">
                        Syarat & Ketentuan
                    </a>

                    <a href="kebijakan_privasi.php">
                        Kebijakan Privasi
                    </a>

                </div>
            </details>

        </nav>

        <!-- KANAN -->
        <div class="nav-right">

            <a href="keranjang.php" class="cart-icon">
                <i class="fa-solid fa-cart-shopping"></i>

                <?php if(cartCount()>0): ?>
                    <span><?= cartCount() ?></span>
                <?php endif; ?>
            </a>

            <?php if(isset($_SESSION["user"])): ?>

                <a href="notifikasi.php" class="notif-btn">
                    <i class="fa-solid fa-bell"></i>

                    <?php if($jumlahNotif>0): ?>
                        <span class="notif-badge"><?= $jumlahNotif ?></span>
                    <?php endif; ?>
                </a>

                <a href="pesanan_saya.php" class="btn-outline">
                    <i class="fa-solid fa-box"></i> Pesanan
                </a>

                <?php if($_SESSION["user"]["role"]=="admin"): ?>
                    <a href="admin/dashboard.php" class="btn-nav">
                        Admin
                    </a>
                <?php endif; ?>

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

<script>
document.addEventListener("DOMContentLoaded", function(){

    const toggle = document.getElementById("mobileMenuToggle");
    const navbar = document.querySelector(".navbar");

    if(toggle && navbar){

        toggle.addEventListener("click", function(){

            navbar.classList.toggle("mobile-open");

            const terbuka = navbar.classList.contains("mobile-open");

            toggle.setAttribute("aria-expanded", terbuka);

            toggle.innerHTML = terbuka
                ? '<i class="fa-solid fa-xmark"></i>'
                : '<i class="fa-solid fa-bars"></i>';

        });

    }

});
</script>

<main>
