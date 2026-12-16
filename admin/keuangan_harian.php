<?php
session_start();
require "../koneksi.php";

/* ======================================
   SIMPAN PEMASUKAN
====================================== */
if(isset($_POST['simpan_pemasukan'])){

    $tgl = $_POST['tanggal'];
    $ket = trim($_POST['keterangan']);
    $nom = (int)$_POST['nominal'];

    $stmt = $conn->prepare("
        INSERT INTO pemasukan (tanggal, keterangan, nominal)
        VALUES (?,?,?)
    ");
    $stmt->bind_param("ssi",$tgl,$ket,$nom);
    $stmt->execute();

    // Tetap di tanggal yang dipilih
    header("Location: keuangan_harian.php?tanggal=".$tgl);
    exit;
}

/* ======================================
   SIMPAN PENGELUARAN
====================================== */
if(isset($_POST['simpan_pengeluaran'])){

    $tgl = $_POST['tanggal'];
    $ket = trim($_POST['keterangan']);
    $nom = (int)$_POST['nominal'];

    $stmt = $conn->prepare("
        INSERT INTO pengeluaran (tanggal, keterangan, nominal)
        VALUES (?,?,?)
    ");
    $stmt->bind_param("ssi",$tgl,$ket,$nom);
    $stmt->execute();

    // Tetap di tanggal yang dipilih
    header("Location: keuangan_harian.php?tanggal=".$tgl);
    exit;
}

/* ======================================
   TANGGAL YANG DIPILIH
====================================== */
$today = $_GET['tanggal'] ?? date("Y-m-d");

/* ======================================
   TOTAL HARIAN
====================================== */

$pemasukanHari = $conn->query("
    SELECT COALESCE(SUM(nominal),0) AS total
    FROM pemasukan
    WHERE tanggal='$today'
")->fetch_assoc()['total'];

$pengeluaranHari = $conn->query("
    SELECT COALESCE(SUM(nominal),0) AS total
    FROM pengeluaran
    WHERE tanggal='$today'
")->fetch_assoc()['total'];

$labaHari = $pemasukanHari - $pengeluaranHari;

/* ======================================
   RIWAYAT
====================================== */

$riwayatMasuk = $conn->query("
    SELECT *
    FROM pemasukan
    WHERE tanggal='$today'
    ORDER BY id DESC
");

$riwayatKeluar = $conn->query("
    SELECT *
    FROM pengeluaran
    WHERE tanggal='$today'
    ORDER BY id DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Keuangan Harian</title>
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
        <a href="pengembalian.php">↩️ Pengembalian & Penukaran</a>

        <p class="menu-title">INVENTORI</p>
        <a href="manajemen_stok.php">🥣 Manajemen Stok</a>
        <a href="resep_produk.php">🧁 Resep Produk</a>

        <p class="menu-title">KEUANGAN</p>
        <a href="laporan_keuangan.php">💰 Laporan Keuangan</a>

        <p class="menu-title">LOYALITAS PELANGGAN</p>
        <a href="reward.php">🎁 Persetujuan Reward</a>
        <a href="review.php">⭐ Review Pelanggan</a>

        <p class="menu-title">LAINNYA</p>
        <a href="../index.php" target="_blank">🌐 Lihat Website</a>
        <a href="../logout.php">🚪 Logout</a>
    </aside>


<!-- CONTENT -->
<main class="content">

<div class="page-header-admin" style="display:flex;justify-content:space-between;align-items:center;">

    <div>
        <h1>Keuangan Harian</h1>
        <p>Kelola kas harian Kue Subuh</p>
    </div>

    <a href="reset_harian.php?tanggal=<?= $today ?>"
       class="btn-reset"
       onclick="return confirm('Yakin ingin reset harian? Semua data akan dipindahkan ke Keuangan Bulanan.')">
       🔄 Reset Harian
    </a>

</div>

<?php if(isset($_GET['reset'])): ?>
<div class="success-box">
    ✅ Kas harian berhasil dipindahkan ke laporan bulanan.
</div>
<?php endif; ?>

<!-- FILTER TANGGAL -->
<div class="admin-card">
<form method="GET" class="filter-form" style="display:flex;gap:10px;align-items:center;">
    <label><b>Tanggal :</b></label>
    <input type="date" name="tanggal" value="<?= $today ?>" required>
    <button class="btn-save">Lihat</button>
</form>
</div>

<!-- STATISTIK -->
<div class="stats">

    <div class="stat-card green">
        <h4>💰 Pemasukan</h4>
        <h2>Rp <?= number_format($pemasukanHari,0,',','.') ?></h2>
    </div>

    <div class="stat-card red">
        <h4>💸 Pengeluaran</h4>
        <h2>Rp <?= number_format($pengeluaranHari,0,',','.') ?></h2>
    </div>

    <div class="stat-card blue">
        <h4>📈 Laba</h4>
        <h2>Rp <?= number_format($labaHari,0,',','.') ?></h2>
    </div>

</div>

<!-- FORM INPUT -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">



<!-- PENGELUARAN -->
<div class="admin-card">

    <h3>💸 Tambah Pengeluaran</h3>

    <form method="POST" class="admin-form">

        <label>Tanggal</label>
        <input type="date" name="tanggal" value="<?= $today ?>" required>

        <label>Nominal</label>
        <input type="number" name="nominal" placeholder="50000" required>

        <label>Keterangan</label>
        <input type="text" name="keterangan" placeholder="Beli Tepung" required>

        <button type="submit" name="simpan_pengeluaran" class="btn-save">
            Simpan Pengeluaran
        </button>

    </form>

</div>

</div>

<!-- RIWAYAT PEMASUKAN -->
<div class="admin-card">

<h3>Riwayat Pemasukan (<?= date("d M Y",strtotime($today)) ?>)</h3>

<table class="table">

<tr>
    <th>Tanggal</th>
    <th>Keterangan</th>
    <th>Nominal</th>
</tr>

<?php if($riwayatMasuk->num_rows > 0): ?>

<?php while($m = $riwayatMasuk->fetch_assoc()): ?>

<tr>
    <td><?= date("d M Y", strtotime($m['tanggal'])) ?></td>
    <td><?= htmlspecialchars($m['keterangan']) ?></td>
    <td style="color:#2E7D32;font-weight:700;">
        Rp <?= number_format($m['nominal'],0,',','.') ?>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="3" style="text-align:center;color:#888;">
        Belum ada pemasukan
    </td>
</tr>

<?php endif; ?>

</table>

</div>

<!-- RIWAYAT PENGELUARAN -->
<div class="admin-card">

<h3>Riwayat Pengeluaran</h3>

<table class="table">

<tr>
    <th>Tanggal</th>
    <th>Keterangan</th>
    <th>Nominal</th>
</tr>

<?php if($riwayatKeluar->num_rows > 0): ?>

<?php while($k = $riwayatKeluar->fetch_assoc()): ?>

<tr>
    <td><?= date("d M Y", strtotime($k['tanggal'])) ?></td>
    <td><?= htmlspecialchars($k['keterangan']) ?></td>
    <td style="color:#C62828;font-weight:700;">
        Rp <?= number_format($k['nominal'],0,',','.') ?>
    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="3" style="text-align:center;color:#888;">
        Belum ada pengeluaran
    </td>
</tr>

<?php endif; ?>

</table>

</div>

</main>
</div>

</body>
</html>