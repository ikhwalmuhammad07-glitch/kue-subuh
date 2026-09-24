<?php
session_start();
require "../koneksi.php";

if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"]!="admin"){
    header("Location: ../login.php");
    exit;
}

$review = $conn->query("
SELECT
    r.*,
    p.nama AS nama_produk,
    p.gambar,
    u.nama AS nama_user
FROM review r
JOIN produk p ON r.produk_id = p.id
JOIN users u ON r.user_id = u.id
ORDER BY r.id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Review Pelanggan</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin">

<aside class="sidebar">
    <h2>Kue Subuh</h2>

    <a href="dashboard.php">📊 Dashboard</a>
    <a href="produk.php">📦 Produk</a>
    <a href="pesanan.php">🚚 Pesanan</a>

    <p class="menu-title">KEUANGAN</p>

    <a href="keuangan_harian.php">💰 Keuangan Harian</a>
    <a href="keuangan_bulanan.php">📅 Keuangan Bulanan</a>

    <a href="../index.php" target="_blank">🌐 Lihat Website</a>
    <a href="review.php">⭐ Review Pelanggan</a>
    <a href="../logout.php">🚪 Logout</a>
</aside>

<main class="content">

<div class="page-header-admin">
    <div>
        <h1>⭐ Review Pelanggan</h1>
        <p>Semua ulasan yang diberikan pelanggan</p>
    </div>
</div>

<?php if($review->num_rows==0): ?>

<div class="admin-card" style="text-align:center">
    <h3>Belum ada review</h3>
    <p>Review akan muncul setelah pelanggan menyelesaikan pesanan.</p>
</div>

<?php else: ?>

<?php while($r=$review->fetch_assoc()): ?>

<div class="admin-card review-card-admin">

    <img src="../assets/<?= htmlspecialchars($r["gambar"]) ?>" class="review-img">

    <div class="review-content">

        <div class="review-top">
            <h3><?= htmlspecialchars($r["nama_produk"]) ?></h3>

            <span>
                <?= isset($r["created_at"])
                    ? date("d M Y",strtotime($r["created_at"]))
                    : "" ?>
            </span>
        </div>

        <p><strong>👤 <?= htmlspecialchars($r["nama_user"]) ?></strong></p>

        <div class="review-stars">
            <?= str_repeat("⭐",$r["rating"]) ?>
        </div>

        <p class="review-text">
            <?= nl2br(htmlspecialchars($r["komentar"])) ?>
        </p>

    </div>

</div>

<?php endwhile; ?>

<?php endif; ?>

</main>
</div>

</body>
</html>