<?php
session_start();
require "../koneksi.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

/* =========================
   TANGGAL HARI INI
========================= */
$today = date("Y-m-d");

/* =========================
   STATISTIK TOKO
========================= */
$jmlProduk = $conn->query("
    SELECT COUNT(*) AS total FROM produk
")->fetch_assoc()['total'];

$jmlUser = $conn->query("
    SELECT COUNT(*) AS total FROM users
")->fetch_assoc()['total'];

$jmlPesanan = $conn->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE DATE(created_at)='$today'
")->fetch_assoc()['total'];

$dibatalkan = $conn->query("
    SELECT COUNT(*) AS total
    FROM pesanan
    WHERE status='Dibatalkan'
    AND DATE(created_at)='$today'
")->fetch_assoc()['total'];

/* =========================
   KEUANGAN HARI INI
========================= */
$pemasukanHari = $conn->query("
    SELECT COALESCE(SUM(total),0) AS total
    FROM pesanan
    WHERE status='Selesai'
    AND DATE(created_at)='$today'
")->fetch_assoc()['total'];

$pengeluaranHari = $conn->query("
    SELECT COALESCE(SUM(nominal),0) AS total
    FROM pengeluaran
    WHERE tanggal='$today'
")->fetch_assoc()['total'];

$labaHari = $pemasukanHari - $pengeluaranHari;

/* =========================
   GRAFIK LABA
========================= */
$grafik = $conn->query("
    SELECT tanggal, laba
    FROM reset_harian
    ORDER BY tanggal DESC
    LIMIT 30
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Admin</title>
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

        <!-- HEADER -->
        <div class="page-header-admin">
            <div>
                <h1>Dashboard Admin</h1>
                <p>Selamat datang di Sistem Kue Subuh</p>
            </div>
        </div>

        <!-- KEUANGAN -->
        <div class="stats">

            <div class="stat-card green">
                <h4>💰 Pemasukan Hari Ini</h4>
                <h2>Rp <?= number_format($pemasukanHari,0,',','.') ?></h2>
            </div>

            <div class="stat-card red">
                <h4>💸 Pengeluaran Hari Ini</h4>
                <h2>Rp <?= number_format($pengeluaranHari,0,',','.') ?></h2>
            </div>

            <div class="stat-card blue">
                <h4>📈 Laba Hari Ini</h4>
                <h2>Rp <?= number_format($labaHari,0,',','.') ?></h2>
            </div>

        </div>

        <!-- STATISTIK TOKO -->
        <div class="admin-grid">

            <div class="stat">
                <h3>📦 Produk</h3>
                <h2><?= $jmlProduk ?></h2>
            </div>

            <div class="stat">
                <h3>👥 Pelanggan</h3>
                <h2><?= $jmlUser ?></h2>
            </div>

            <div class="stat">
                <h3>🛵 Pesanan Hari Ini</h3>
                <h2><?= $jmlPesanan ?></h2>
            </div>

            <div class="stat-card cancel">
                <h4>❌ Dibatalkan Hari Ini</h4>
                <h2><?= $dibatalkan ?></h2>
            </div>

        </div>

        <!-- GRAFIK LABA -->
        <div class="admin-card">

            <h3>📊 Statistik Laba 30 Hari Terakhir</h3>

            <table class="table">
                <tr>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Laba</th>
                </tr>

                <?php while($g=$grafik->fetch_assoc()): ?>
                <tr>

                    <td><?= date("d M Y",strtotime($g['tanggal'])) ?></td>

                    <td>
                        <?php if($g['laba']>=0): ?>
                            <span class="status selesai">🟢 Untung</span>
                        <?php else: ?>
                            <span class="status dibatalkan">🔴 Rugi</span>
                        <?php endif; ?>
                    </td>

                    <td style="font-weight:700;color:<?= $g['laba']>=0 ? '#2E7D32' : '#C62828' ?>;">
                        Rp <?= number_format(abs($g['laba']),0,',','.') ?>
                    </td>

                </tr>
                <?php endwhile; ?>

            </table>

        </div>

        <!-- RINGKASAN -->
        <div class="admin-card">

            <h3>📅 Ringkasan Hari Ini</h3>

            <p>
                Tanggal :
                <strong><?= date("d F Y") ?></strong>
            </p>

            <p>
                Hari ini terdapat
                <strong><?= $jmlPesanan ?></strong> pesanan,
                dengan laba sementara sebesar
                <strong>Rp <?= number_format($labaHari,0,',','.') ?></strong>.
            </p>

            <p>
                Pesanan yang dibatalkan hari ini:
                <strong><?= $dibatalkan ?></strong> pesanan.
            </p>

        </div>

    </main>

</div>

</body>
</html>