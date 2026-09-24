<?php
session_start();
require "../koneksi.php";

$bulan = (int)($_GET['bulan'] ?? date("m"));
$tahun = (int)($_GET['tahun'] ?? date("Y"));

/* TOTAL BULANAN */
$stmt = $conn->prepare("
SELECT
COALESCE(SUM(total),0) pemasukan
FROM pemasukan_bulanan
WHERE MONTH(tanggal)=?
AND YEAR(tanggal)=?
");
$stmt->bind_param("ii",$bulan,$tahun);
$stmt->execute();
$pemasukan = $stmt->get_result()->fetch_assoc()['pemasukan'];

$stmt = $conn->prepare("
SELECT
COALESCE(SUM(nominal),0) pengeluaran
FROM pengeluaran_bulanan
WHERE MONTH(tanggal)=?
AND YEAR(tanggal)=?
");
$stmt->bind_param("ii",$bulan,$tahun);
$stmt->execute();
$pengeluaran = $stmt->get_result()->fetch_assoc()['pengeluaran'];

$laba = $pemasukan - $pengeluaran;

/* RIWAYAT PEMASUKAN */
$stmt = $conn->prepare("
SELECT *
FROM pemasukan_bulanan
WHERE MONTH(tanggal)=?
AND YEAR(tanggal)=?
ORDER BY tanggal DESC,id DESC
");
$stmt->bind_param("ii",$bulan,$tahun);
$stmt->execute();
$masuk = $stmt->get_result();

/* RIWAYAT PENGELUARAN */
$stmt = $conn->prepare("
SELECT *
FROM pengeluaran_bulanan
WHERE MONTH(tanggal)=?
AND YEAR(tanggal)=?
ORDER BY tanggal DESC,id DESC
");
$stmt->bind_param("ii",$bulan,$tahun);
$stmt->execute();
$keluar = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Keuangan Bulanan</title>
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
        <h1>Keuangan Bulanan</h1>
        <p>Laporan pemasukan & pengeluaran setiap bulan</p>
    </div>
</div>

<!-- FILTER -->
<div class="admin-card">

<form method="GET" class="filter-form">

<select name="bulan">
<?php for($i=1;$i<=12;$i++): ?>
<option value="<?= $i ?>" <?= $bulan==$i?'selected':'' ?>>
<?= date("F",mktime(0,0,0,$i,1)) ?>
</option>
<?php endfor; ?>
</select>

<select name="tahun">
<?php for($y=2025;$y<=2035;$y++): ?>
<option value="<?= $y ?>" <?= $tahun==$y?'selected':'' ?>>
<?= $y ?>
</option>
<?php endfor; ?>
</select>

<button class="btn-save">
Tampilkan
</button>

</form>

</div>

<!-- TOTAL -->
<div class="stats">

<div class="stat-card green">
<h4>💰 Pemasukan</h4>
<h2>Rp <?= number_format($pemasukan,0,',','.') ?></h2>
</div>

<div class="stat-card red">
<h4>💸 Pengeluaran</h4>
<h2>Rp <?= number_format($pengeluaran,0,',','.') ?></h2>
</div>

<div class="stat-card blue">
<h4>📈 Laba Bersih</h4>
<h2>Rp <?= number_format($laba,0,',','.') ?></h2>
</div>

</div>

<!-- RIWAYAT PEMASUKAN -->
<div class="admin-card">

<h3>Riwayat Pemasukan Bulanan</h3>

<table class="table">

<tr>
<th>No</th>
<th>Pelanggan</th>
<th>Tanggal</th>
<th>Total</th>
</tr>

<?php while($m=$masuk->fetch_assoc()): ?>

<tr>

<td>#<?= $m['nomor_pesanan'] ?></td>

<td><?= htmlspecialchars($m['nama_penerima']) ?></td>

<td><?= date("d M Y",strtotime($m['tanggal'])) ?></td>

<td style="color:#2E7D32;font-weight:700;">
Rp <?= number_format($m['total'],0,',','.') ?>
</td>

</tr>

<?php endwhile; ?>

</table>

</div>

<!-- RIWAYAT PENGELUARAN -->
<div class="admin-card">

<h3>Riwayat Pengeluaran Bulanan</h3>

<table class="table">

<tr>
<th>Tanggal</th>
<th>Keterangan</th>
<th>Nominal</th>
</tr>

<?php while($k=$keluar->fetch_assoc()): ?>

<tr>

<td><?= date("d M Y",strtotime($k['tanggal'])) ?></td>

<td><?= htmlspecialchars($k['keterangan']) ?></td>

<td style="color:#C62828;font-weight:700;">
Rp <?= number_format($k['nominal'],0,',','.') ?>
</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</main>
</div>

</body>
</html>