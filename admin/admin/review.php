<?php
session_start();
require "../koneksi.php";

$data = $conn->query("
SELECT r.*, p.nama AS produk, p.gambar, u.nama
FROM review r
JOIN produk p ON r.produk_id = p.id
JOIN users u ON r.user_id = u.id
ORDER BY r.created_at DESC
");
?>

<!DOCTYPE html>
<html>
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
    <a href="pesanan.php">🛵 Pesanan</a>
    <a href="keuangan.php">💰 Keuangan</a>
    <a href="review.php" class="active">⭐ Review</a>
</aside>

<main class="content">

<h1>⭐ Review Pelanggan</h1>

<?php while($r=$data->fetch_assoc()): ?>

<div class="review-admin">

    <img src="../assets/<?= $r['gambar'] ?>">

    <div class="review-info">

        <h3><?= htmlspecialchars($r['produk']) ?></h3>

        <p>
            👤 <?= htmlspecialchars($r['nama']) ?>
        </p>

        <div class="star">
            <?= str_repeat("⭐",$r['rating']) ?>
        </div>

        <p><?= htmlspecialchars($r['komentar']) ?></p>

        <small>
            <?= date("d M Y H:i",strtotime($r['created_at'])) ?>
        </small>

    </div>

</div>

<?php endwhile; ?>

</main>
</div>

</body>
</html>