
<?php
session_start();
require "../koneksi.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

$today = date("Y-m-d");

/* =========================
   STATISTIK TOKO
========================= */

$jmlProduk = $conn->query("
    SELECT COUNT(*) AS total FROM produk
")->fetch_assoc()['total'];

$jmlUser = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE role='customer'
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
   GRAFIK PESANAN 7 HARI
========================= */

$pesananHarian = [];

for ($i = 6; $i >= 0; $i--) {
    $tanggal = date("Y-m-d", strtotime("-$i days"));
    $pesananHarian[$tanggal] = 0;
}

$dataPesanan = $conn->query("
    SELECT DATE(created_at) AS tanggal, COUNT(*) AS total
    FROM pesanan
    WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
");

while ($row = $dataPesanan->fetch_assoc()) {
    $pesananHarian[$row['tanggal']] = (int)$row['total'];
}

$labelPesanan = [];
$nilaiPesanan = [];

foreach ($pesananHarian as $tanggal => $jumlah) {
    $labelPesanan[] = date("d M", strtotime($tanggal));
    $nilaiPesanan[] = $jumlah;
}

/* =========================
   PRODUK TERLARIS
========================= */

$produkTerlaris = $conn->query("
    SELECT
        id,
        nama,
        terjual AS total_terjual
    FROM produk
    WHERE terjual > 0
    ORDER BY terjual DESC
    LIMIT 5
");

$labelProduk = [];
$nilaiProduk = [];

while ($row = $produkTerlaris->fetch_assoc()) {
    $labelProduk[] = $row['nama'];
    $nilaiProduk[] = (int)$row['total_terjual'];
}

/* =========================
   STATISTIK STATUS PESANAN
========================= */

$dataStatus = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM pesanan
    GROUP BY status
");

$labelStatus = [];
$nilaiStatus = [];

while ($row = $dataStatus->fetch_assoc()) {
    $labelStatus[] = $row['status'];
    $nilaiStatus[] = (int)$row['total'];
}

/* =========================
   RIWAYAT LABA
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin - Kue Subuh</title>

<!-- FAVICON KUE SUBUH -->
<link rel="icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=7">
<link rel="shortcut icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=7">

<link rel="stylesheet" href="../assets/style.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.analytics-section {
    margin-top: 25px;
}

.analytics-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.analytics-card {
    background: #fff;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 5px 15px rgba(0,0,0,.06);
    min-width: 0;
}

.analytics-card h3 {
    color: #25254A;
    margin: 0 0 20px;
    font-size: 17px;
}

.chart-container {
    position: relative;
    height: 280px;
}

.analytics-full {
    grid-column: 1 / -1;
}

.analytics-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.analytics-summary-item {
    background: #fff;
    padding: 18px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,.05);
}

.analytics-summary-item p {
    color: #777;
    margin: 0 0 8px;
    font-size: 13px;
}

.analytics-summary-item h2 {
    color: #25254A;
    margin: 0;
    font-size: 23px;
}

.analytics-table {
    width: 100%;
    border-collapse: collapse;
}

.analytics-table th,
.analytics-table td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

.analytics-table th {
    background: #f7f6f2;
    color: #25254A;
}

.analytics-profit {
    color: #2E7D32;
    font-weight: 700;
}

.analytics-loss {
    color: #C62828;
    font-weight: 700;
}

/* PERAPIAN AREA DASHBOARD */
.admin .content {
    min-width: 0;
    flex: 1;
    box-sizing: border-box;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .analytics-grid {
        grid-template-columns: 1fr;
    }

    .analytics-full {
        grid-column: auto;
    }

    .analytics-summary {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 600px) {
    .analytics-card {
        padding: 15px;
    }

    .chart-container {
        height: 240px;
    }
}
</style>
</head>

<body>

<div class="admin">

    <!-- SIDEBAR BERSAMA -->
    <?php include "sidebar.php"; ?>

    <!-- CONTENT -->
    <main class="content">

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

        <!-- ANALITIK -->
        <div class="analytics-section">

            <h2 style="color:#25254A;">
                📊 Analitik & Statistik Toko
            </h2>

            <p style="color:#777;">
                Informasi perkembangan penjualan dan aktivitas toko
            </p>

            <div class="analytics-summary">

                <div class="analytics-summary-item">
                    <p>Total Produk</p>
                    <h2><?= $jmlProduk ?></h2>
                </div>

                <div class="analytics-summary-item">
                    <p>Total Pelanggan</p>
                    <h2><?= $jmlUser ?></h2>
                </div>

                <div class="analytics-summary-item">
                    <p>Total Pesanan Hari Ini</p>
                    <h2><?= $jmlPesanan ?></h2>
                </div>

            </div>

            <div class="analytics-grid">

                <!-- GRAFIK PESANAN -->
                <div class="analytics-card">
                    <h3>📈 Pesanan 7 Hari Terakhir</h3>

                    <div class="chart-container">
                        <canvas id="pesananChart"></canvas>
                    </div>
                </div>

                <!-- PRODUK TERLARIS -->
                <div class="analytics-card">
                    <h3>🏆 5 Produk Terlaris</h3>

                    <div class="chart-container">
                        <canvas id="produkChart"></canvas>
                    </div>
                </div>

                <!-- STATUS PESANAN -->
                <div class="analytics-card analytics-full">
                    <h3>📦 Statistik Status Pesanan</h3>

                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

            </div>

        </div>

        <!-- RIWAYAT LABA -->
        <div class="admin-card">

            <h3>📊 Riwayat Laba 30 Hari Terakhir</h3>

            <div style="overflow-x:auto;">

                <table class="analytics-table">

                    <tr>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Laba</th>
                    </tr>

                    <?php if ($grafik && $grafik->num_rows > 0): ?>

                        <?php while($g = $grafik->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= date("d M Y",strtotime($g['tanggal'])) ?>
                            </td>

                            <td>
                                <?php if($g['laba'] >= 0): ?>
                                    <span class="status selesai">🟢 Untung</span>
                                <?php else: ?>
                                    <span class="status dibatalkan">🔴 Rugi</span>
                                <?php endif; ?>
                            </td>

                            <td class="<?= $g['laba'] >= 0 ? 'analytics-profit' : 'analytics-loss' ?>">

                                <?= $g['laba'] < 0 ? '-' : '' ?>

                                Rp <?= number_format(abs($g['laba']),0,',','.') ?>

                            </td>

                        </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" style="text-align:center;color:#888;">
                                Belum ada riwayat laba.
                            </td>
                        </tr>

                    <?php endif; ?>

                </table>

            </div>

        </div>

        <!-- RINGKASAN -->
        <div class="admin-card">

            <h3>📅 Ringkasan Hari Ini</h3>

            <p>
                Tanggal:
                <strong><?= date("d F Y") ?></strong>
            </p>

            <p>
                Hari ini terdapat
                <strong><?= $jmlPesanan ?></strong> pesanan,
                dengan laba sementara sebesar
                <strong>
                    Rp <?= number_format($labaHari,0,',','.') ?>
                </strong>.
            </p>

            <p>
                Pesanan yang dibatalkan hari ini:
                <strong><?= $dibatalkan ?></strong> pesanan.
            </p>

        </div>

    </main>
</div>

<script>
const labelPesanan = <?= json_encode($labelPesanan) ?>;
const nilaiPesanan = <?= json_encode($nilaiPesanan) ?>;

const labelProduk = <?= json_encode($labelProduk) ?>;
const nilaiProduk = <?= json_encode($nilaiProduk) ?>;

const labelStatus = <?= json_encode($labelStatus) ?>;
const nilaiStatus = <?= json_encode($nilaiStatus) ?>;

/* GRAFIK PESANAN */
new Chart(document.getElementById('pesananChart'), {
    type: 'line',

    data: {
        labels: labelPesanan,

        datasets: [{
            label: 'Jumlah Pesanan',
            data: nilaiPesanan,
            borderColor: '#25254A',
            backgroundColor: 'rgba(37,37,74,0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 4
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: true
            }
        },

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                }
            }
        }
    }
});

/* GRAFIK PRODUK TERLARIS */
new Chart(document.getElementById('produkChart'), {
    type: 'bar',

    data: {
        labels: labelProduk,

        datasets: [{
            label: 'Jumlah Terjual',
            data: nilaiProduk,
            backgroundColor: '#B58B45',
            borderRadius: 6
        }]
    },

    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            x: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                }
            }
        }
    }
});

/* GRAFIK STATUS PESANAN */
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',

    data: {
        labels: labelStatus,

        datasets: [{
            data: nilaiStatus,

            backgroundColor: [
                '#B58B45',
                '#25254A',
                '#4CAF50',
                '#E57373',
                '#64B5F6',
                '#9575CD',
                '#FFB74D'
            ],

            borderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

</body>
</html>
