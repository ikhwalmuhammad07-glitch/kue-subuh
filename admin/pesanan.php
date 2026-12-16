<?php
session_start();
require "../koneksi.php";

/* =========================
   SEARCH & FILTER
========================= */
$cari   = $_GET['cari'] ?? "";
$status = $_GET['status'] ?? "";

$sql = "SELECT * FROM pesanan WHERE 1=1";

if($cari != ""){
    $cari = $conn->real_escape_string($cari);
    $sql .= " AND (nama_penerima LIKE '%$cari%' OR nomor_pesanan LIKE '%$cari%')";
}

if($status != ""){
    $status = $conn->real_escape_string($status);
    $sql .= " AND status='$status'";
}

$sql .= " ORDER BY created_at DESC";
$data = $conn->query($sql);

/* =========================
   STATISTIK
========================= */
$total = $conn->query("SELECT COUNT(*) total FROM pesanan")->fetch_assoc()['total'];

$menunggu = $conn->query("
SELECT COUNT(*) total FROM pesanan
WHERE status='Menunggu Pembayaran'
")->fetch_assoc()['total'];

$diproses = $conn->query("
SELECT COUNT(*) total FROM pesanan
WHERE status='Diproses'
")->fetch_assoc()['total'];

$selesai = $conn->query("
SELECT COUNT(*) total FROM pesanan
WHERE status='Selesai'
")->fetch_assoc()['total'];

$dibatalkan = $conn->query("
SELECT COUNT(*) total FROM pesanan
WHERE status='Dibatalkan'
")->fetch_assoc()['total'];

/* =========================
   LIST STATUS
========================= */
$list = [
    "Menunggu Pembayaran",
    "Menunggu Verifikasi",
    "Diproses",
    "Diantar",
    "Selesai",
    "Dibatalkan"
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Pesanan</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin">

<!-- SIDEBAR -->
<aside class="sidebar">
    <h2>Kue Subuh</h2>

    <a href="dashboard.php">📊 Dashboard</a>
    <a href="produk.php">📦 Produk</a>
    <a href="pesanan.php" class="active">🚚 Pesanan</a>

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
        <h1>Pesanan</h1>
        <p>Kelola pesanan pelanggan Kue Subuh</p>
    </div>
</div>

<!-- KARTU STATISTIK -->
<div class="order-stats">

    <div class="order-card total">
        <span>Total Pesanan</span>
        <h2><?= $total ?></h2>
    </div>

    <div class="order-card wait">
        <span>Menunggu Bayar</span>
        <h2><?= $menunggu ?></h2>
    </div>

    <div class="order-card process">
        <span>Diproses</span>
        <h2><?= $diproses ?></h2>
    </div>

    <div class="order-card done">
        <span>Selesai</span>
        <h2><?= $selesai ?></h2>
    </div>

    <div class="order-card cancel">
        <span>Dibatalkan</span>
        <h2><?= $dibatalkan ?></h2>
    </div>

</div>

<!-- FILTER -->
<div class="admin-card">

<form method="GET" class="order-toolbar">

    <input
        type="text"
        name="cari"
        placeholder="🔍 Cari nama / nomor pesanan"
        value="<?= htmlspecialchars($cari) ?>"
    >

    <select name="status">
        <option value="">Semua Status</option>

        <?php foreach($list as $s): ?>
        <option value="<?= $s ?>" <?= ($status==$s)?'selected':'' ?>>
            <?= $s ?>
        </option>
        <?php endforeach; ?>

    </select>

    <button class="btn-filter">Cari</button>

</form>

<!-- TABEL -->
<table class="table">

<tr>
    <th>No</th>
    <th>Pelanggan</th>
    <th>Pembayaran</th>
    <th>Kurir</th>
    <th>Total</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>

<?php while($p = $data->fetch_assoc()): ?>

<tr>

<td><strong>#<?= htmlspecialchars($p['nomor_pesanan']) ?></strong></td>

<td>
    <strong><?= htmlspecialchars($p['nama_penerima']) ?></strong><br>
    <small><?= htmlspecialchars($p['no_hp']) ?></small>
</td>

<td><?= htmlspecialchars($p['metode_bayar']) ?></td>

<td>
<?php
switch($p['kurir']){
    case "Delivery":
        echo "🚚 Delivery";
        break;

    case "SPX":
    case "SPX Express":
        echo "📦 SPX Express";
        break;

    case "Ambil di Tempat":
        echo "🏪 Ambil di Tempat";
        break;

    default:
        echo htmlspecialchars($p['kurir']);
}
?>
</td>

<td>
    Rp <?= number_format($p['total'],0,',','.') ?>
</td>

<td>

<?php
$class="menunggu";

switch($p['status']){

    case "Menunggu Verifikasi":
        $class="verifikasi";
        break;

    case "Diproses":
        $class="diproses";
        break;

    case "Diantar":
        $class="diantar";
        break;

    case "Selesai":
        $class="selesai";
        break;

    case "Dibatalkan":
        $class="dibatalkan";
        break;
}
?>

<span class="status <?= $class ?>">
    <?= htmlspecialchars($p['status']) ?>
</span>

</td>

<td>

<form action="update_status.php" method="POST" class="aksi-form">

    <input type="hidden" name="id" value="<?= $p['id'] ?>">

    <select name="status" class="status-select">

        <?php foreach($list as $s): ?>

        <option
            value="<?= $s ?>"
            <?= ($p['status']==$s)?'selected':'' ?>
        >
            <?= $s ?>
        </option>

        <?php endforeach; ?>

    </select>

    <a href="detail_pesanan.php?id=<?= $p['id'] ?>" class="btn-detail">
        👁
    </a>

    <button type="submit" class="btn-save">
        ✓
    </button>

</form>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</main>
</div>

</body>
</html>