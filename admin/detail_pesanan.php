<?php
session_start();
require "../koneksi.php";

if(!isset($_SESSION["user"])){
    header("Location: ../login.php");
    exit;
}

$id = (int)($_GET["id"] ?? 0);

/* Data pesanan */
$stmt = $conn->prepare("
SELECT *
FROM pesanan
WHERE id=?
");
$stmt->bind_param("i",$id);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if(!$pesanan){
    die("Pesanan tidak ditemukan");
}

/* Detail produk */
$detail = $conn->prepare("
SELECT d.*, p.nama, p.gambar
FROM detail_pesanan d
JOIN produk p ON d.produk_id = p.id
WHERE d.pesanan_id = ?
");
$detail->bind_param("i",$id);
$detail->execute();
$items = $detail->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Pesanan</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin">

    <!-- SIDEBAR -->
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

    <!-- CONTENT -->
    <main class="content">

        <div class="page-header-admin">
            <div>
                <h1>Detail Pesanan #<?= htmlspecialchars($pesanan["nomor_pesanan"]) ?></h1>
                <p><?= date("d M Y H:i", strtotime($pesanan["created_at"])) ?></p>
            </div>

            <a href="pesanan.php" class="btn-back">← Kembali</a>
        </div>

        <!-- INFO -->
        <div class="detail-grid">

            <div class="detail-box">
                <h3>👤 Pelanggan</h3>

                <p><b><?= htmlspecialchars($pesanan["nama_penerima"]) ?></b></p>
                <p><?= htmlspecialchars($pesanan["no_hp"]) ?></p>
                <p><?= htmlspecialchars($pesanan["alamat"]) ?></p>
            </div>

            <div class="detail-box">
                <h3>📦 Informasi</h3>

                <p><b>Status :</b> <?= $pesanan["status"] ?></p>
                <p><b>Kurir :</b> <?= $pesanan["kurir"] ?></p>
                <p><b>Pembayaran :</b> <?= $pesanan["metode_bayar"] ?></p>
            </div>

        </div>

        <!-- ITEM -->
        <div class="admin-card">

            <h2>Item Pesanan</h2>

            <?php while($i=$items->fetch_assoc()): ?>

            <div class="detail-item">

                <img src="../assets/<?= $i["gambar"] ?>" alt="">

                <div class="item-info">
                    <h4><?= htmlspecialchars($i["nama"]) ?></h4>
                    <small>
                        <?= $i["qty"] ?> × Rp <?= number_format($i["harga"],0,",",".") ?>
                    </small>
                </div>

                <strong>
                    Rp <?= number_format($i["subtotal"],0,",",".") ?>
                </strong>

            </div>

            <?php endwhile; ?>

            <hr>

            <div class="detail-total">
                <span>Total Pembayaran</span>

                <h2>
                    Rp <?= number_format($pesanan["total"],0,",",".") ?>
                </h2>
            </div>

        </div>

    </main>

</div>

</body>
</html>