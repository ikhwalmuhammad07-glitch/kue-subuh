<?php
require "koneksi.php";
require "functions.php";

$id = (int)$_GET['id'];

$p = $conn->query("SELECT * FROM pesanan WHERE id=$id")->fetch_assoc();

$title = "Pesanan Berhasil";
require "header.php";
?>

<section class="checkout-page">

<div class="admin-card" style="max-width:650px;margin:auto;text-align:center;">

    <h1>🎉 Pesanan Berhasil!</h1>

    <p>Terima kasih sudah memesan di <b>Kue Subuh</b>.</p>

    <h3>Nomor Pesanan</h3>

    <div style="
        font-size:28px;
        font-weight:bold;
        color:#EE4D2D;
        letter-spacing:2px;
        margin:15px 0;
    ">
        <h2>Nomor Pesanan</h2>
    <div class="order-number">
        <?= e($p['nomor_pesanan']) ?>
    </div>

    <p>Status : <b><?= $p['status'] ?></b></p>

    <a href="pesanan_saya.php" class="btn-checkout">
        Lihat Pesanan Saya
    </a>

</div>

</section>

<?php require "footer.php"; ?>