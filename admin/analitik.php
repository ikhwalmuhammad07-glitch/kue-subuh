
<?php
session_start();
require "../koneksi.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* =========================================
   CEK ADMIN
========================================= */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* =========================================
   FUNGSI BANTU
========================================= */
function analitikH($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function analitikRupiah($value) {
    return "Rp " . number_format((float)$value, 0, ",", ".");
}

function analitikTanggal($value) {
    if (!$value) return "-";
    return date("d M Y", strtotime($value));
}

function analitikAmbilSemua($conn, $sql, $start, $end) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start, $end);
    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    $stmt->close();
    return $data;
}

function analitikAmbilSatu($conn, $sql, $start, $end) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start, $end);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $data ?: [];
}

/* =========================================
   FILTER PERIODE
========================================= */
$filter = $_GET["periode"] ?? "30hari";

$daftarFilter = [
    "7hari",
    "30hari",
    "bulan",
    "custom"
];

if (!in_array($filter, $daftarFilter, true)) {
    $filter = "30hari";
}

$hariIni = date("Y-m-d");
$tanggalMulai = $hariIni;
$tanggalAkhir = $hariIni;

if ($filter === "7hari") {
    $tanggalMulai = date("Y-m-d", strtotime("-6 days"));
}

elseif ($filter === "30hari") {
    $tanggalMulai = date("Y-m-d", strtotime("-29 days"));
}

elseif ($filter === "bulan") {
    $tanggalMulai = date("Y-m-01");
}

elseif ($filter === "custom") {

    $mulaiInput = $_GET["mulai"] ?? $hariIni;
    $akhirInput = $_GET["akhir"] ?? $hariIni;

    $cekMulai = DateTime::createFromFormat("!Y-m-d", $mulaiInput);
    $cekAkhir = DateTime::createFromFormat("!Y-m-d", $akhirInput);

    if (
        $cekMulai &&
        $cekMulai->format("Y-m-d") === $mulaiInput &&
        $cekAkhir &&
        $cekAkhir->format("Y-m-d") === $akhirInput &&
        $mulaiInput <= $akhirInput
    ) {
        $tanggalMulai = $mulaiInput;
        $tanggalAkhir = $akhirInput;
    } else {
        $tanggalMulai = date("Y-m-d", strtotime("-29 days"));
        $tanggalAkhir = $hariIni;
    }
}

$mulaiDatetime = $tanggalMulai . " 00:00:00";
$akhirDatetime = $tanggalAkhir . " 23:59:59";

/* =========================================
   1. ANALITIK PENJUALAN
   Hanya pesanan berstatus SELESAI
========================================= */
$dataPenjualan = analitikAmbilSatu(
    $conn,
    "
    SELECT
        COUNT(*) AS jumlah_pesanan,
        COALESCE(SUM(total), 0) AS total_penjualan,
        COALESCE(AVG(total), 0) AS rata_transaksi
    FROM pesanan
    WHERE status = 'Selesai'
    AND created_at BETWEEN ? AND ?
    ",
    $mulaiDatetime,
    $akhirDatetime
);

$jumlahPesanan = (int)($dataPenjualan["jumlah_pesanan"] ?? 0);
$totalPenjualan = (float)($dataPenjualan["total_penjualan"] ?? 0);
$rataTransaksi = (float)($dataPenjualan["rata_transaksi"] ?? 0);

/* =========================================
   2. ANALITIK KEUANGAN
   Berdasarkan catatan pemasukan/pengeluaran
========================================= */
$dataKeuangan = analitikAmbilSatu(
    $conn,
    "
    SELECT
        COALESCE(SUM(nominal), 0) AS total
    FROM pemasukan
    WHERE tanggal BETWEEN ? AND ?
    ",
    $tanggalMulai,
    $tanggalAkhir
);

$totalPemasukan = (float)($dataKeuangan["total"] ?? 0);

$dataPengeluaran = analitikAmbilSatu(
    $conn,
    "
    SELECT
        COALESCE(SUM(nominal), 0) AS total
    FROM pengeluaran
    WHERE tanggal BETWEEN ? AND ?
    ",
    $tanggalMulai,
    $tanggalAkhir
);

$totalPengeluaran = (float)($dataPengeluaran["total"] ?? 0);
$labaKeuangan = $totalPemasukan - $totalPengeluaran;

/* =========================================
   3. PRODUK TERLARIS
========================================= */
$produkTerlaris = analitikAmbilSemua(
    $conn,
    "
    SELECT
        pr.id,
        pr.nama,
        COALESCE(SUM(dp.qty), 0) AS jumlah_terjual,
        COALESCE(SUM(dp.subtotal), 0) AS omzet
    FROM detail_pesanan dp
    INNER JOIN pesanan p ON p.id = dp.pesanan_id
    INNER JOIN produk pr ON pr.id = dp.produk_id
    WHERE p.status = 'Selesai'
    AND p.created_at BETWEEN ? AND ?
    GROUP BY pr.id, pr.nama
    ORDER BY jumlah_terjual DESC, omzet DESC
    LIMIT 10
    ",
    $mulaiDatetime,
    $akhirDatetime
);

/* =========================================
   4. PRODUK PALING SEDIKIT TERJUAL
========================================= */
$produkKurangLaku = analitikAmbilSemua(
    $conn,
    "
    SELECT
        pr.id,
        pr.nama,
        COALESCE(SUM(dp.qty), 0) AS jumlah_terjual,
        COALESCE(SUM(dp.subtotal), 0) AS omzet
    FROM detail_pesanan dp
    INNER JOIN pesanan p ON p.id = dp.pesanan_id
    INNER JOIN produk pr ON pr.id = dp.produk_id
    WHERE p.status = 'Selesai'
    AND p.created_at BETWEEN ? AND ?
    GROUP BY pr.id, pr.nama
    ORDER BY jumlah_terjual ASC, omzet ASC
    LIMIT 10
    ",
    $mulaiDatetime,
    $akhirDatetime
);

/* =========================================
   5. PELANGGAN TERBAIK
========================================= */
$pelangganTerbaik = analitikAmbilSemua(
    $conn,
    "
    SELECT
        u.id,
        u.nama,
        u.email,
        COUNT(p.id) AS jumlah_transaksi,
        COALESCE(SUM(p.total), 0) AS total_belanja
    FROM pesanan p
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.status = 'Selesai'
    AND p.created_at BETWEEN ? AND ?
    GROUP BY u.id, u.nama, u.email
    ORDER BY total_belanja DESC
    LIMIT 10
    ",
    $mulaiDatetime,
    $akhirDatetime
);

/* =========================================
   6. ANALITIK STOK BAHAN BAKU
========================================= */
$stokBahan = [];

$queryStok = $conn->query("
    SELECT
        id,
        nama_bahan,
        satuan,
        stok,
        stok_minimum
    FROM bahan_baku
    ORDER BY
        CASE
            WHEN stok <= stok_minimum THEN 0
            ELSE 1
        END ASC,
        stok ASC
");

while ($row = $queryStok->fetch_assoc()) {
    $stokBahan[] = $row;
}

$totalBahan = count($stokBahan);
$stokMenipis = 0;
$stokAman = 0;

foreach ($stokBahan as $bahan) {
    if ((float)$bahan["stok"] <= (float)$bahan["stok_minimum"]) {
        $stokMenipis++;
    } else {
        $stokAman++;
    }
}

/* =========================================
   7. GRAFIK PENJUALAN DAN PENGELUARAN
========================================= */
$dataGrafikPenjualan = analitikAmbilSemua(
    $conn,
    "
    SELECT
        DATE(created_at) AS tanggal,
        COALESCE(SUM(total), 0) AS total
    FROM pesanan
    WHERE status = 'Selesai'
    AND created_at BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY tanggal ASC
    ",
    $mulaiDatetime,
    $akhirDatetime
);

$dataGrafikPengeluaran = analitikAmbilSemua(
    $conn,
    "
    SELECT
        tanggal,
        COALESCE(SUM(nominal), 0) AS total
    FROM pengeluaran
    WHERE tanggal BETWEEN ? AND ?
    GROUP BY tanggal
    ORDER BY tanggal ASC
    ",
    $tanggalMulai,
    $tanggalAkhir
);

$mapPenjualan = [];
foreach ($dataGrafikPenjualan as $row) {
    $mapPenjualan[$row["tanggal"]] = (float)$row["total"];
}

$mapPengeluaran = [];
foreach ($dataGrafikPengeluaran as $row) {
    $mapPengeluaran[$row["tanggal"]] = (float)$row["total"];
}

$labelGrafik = [];
$nilaiPenjualan = [];
$nilaiPengeluaran = [];

$cursor = new DateTime($tanggalMulai);
$batas = new DateTime($tanggalAkhir);

while ($cursor <= $batas) {
    $key = $cursor->format("Y-m-d");

    $labelGrafik[] = $cursor->format("d/m");
    $nilaiPenjualan[] = $mapPenjualan[$key] ?? 0;
    $nilaiPengeluaran[] = $mapPengeluaran[$key] ?? 0;

    $cursor->modify("+1 day");
}

/* =========================================
   8. STATUS PESANAN
========================================= */
$statusPesanan = analitikAmbilSemua(
    $conn,
    "
    SELECT
        status,
        COUNT(*) AS jumlah
    FROM pesanan
    WHERE created_at BETWEEN ? AND ?
    GROUP BY status
    ORDER BY jumlah DESC
    ",
    $mulaiDatetime,
    $akhirDatetime
);

$labelStatus = [];
$nilaiStatus = [];

foreach ($statusPesanan as $status) {
    $labelStatus[] = $status["status"];
    $nilaiStatus[] = (int)$status["jumlah"];
}

/* =========================================
   JSON GRAFIK
========================================= */
$jsonLabel = json_encode(
    $labelGrafik,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

$jsonPenjualan = json_encode($nilaiPenjualan);
$jsonPengeluaran = json_encode($nilaiPengeluaran);

$jsonStatus = json_encode($labelStatus);
$jsonNilaiStatus = json_encode($nilaiStatus);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Analitik Lanjutan - Kue Subuh</title>
    <?php include "favicon.php"; ?>

    <link rel="stylesheet" href="../assets/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .analytics-page {
            padding-bottom: 40px;
            font-family: 'Poppins', sans-serif;
        }

        .analytics-header {
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:15px;
            flex-wrap:wrap;
            margin-bottom:25px;
        }

        .analytics-header h1 {
            margin:0 0 6px;
            color:#25254A;
            font-size:27px;
        }

        .analytics-header p {
            margin:0;
            color:#888;
            font-size:13px;
        }

        .analytics-filter {
            background:#fff;
            padding:20px;
            border-radius:15px;
            box-shadow:0 4px 18px rgba(0,0,0,.04);
            margin-bottom:25px;
        }

        .analytics-filter form {
            display:flex;
            align-items:end;
            gap:12px;
            flex-wrap:wrap;
        }

        .analytics-field {
            display:flex;
            flex-direction:column;
            gap:7px;
        }

        .analytics-field label {
            font-size:12px;
            color:#555;
            font-weight:600;
        }

        .analytics-field input,
        .analytics-field select {
            padding:11px 13px;
            border:1px solid #e5e5e5;
            border-radius:9px;
            font-family:inherit;
            min-width:145px;
            outline:none;
        }

        .analytics-btn {
            border:0;
            padding:12px 19px;
            border-radius:9px;
            background:#25254A;
            color:white;
            cursor:pointer;
            font-family:inherit;
            font-weight:600;
        }

        .analytics-period {
            margin:0 0 20px;
            color:#777;
            font-size:13px;
        }

        .analytics-stats {
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:16px;
            margin-bottom:25px;
        }

        .analytics-stat {
            background:#fff;
            padding:21px;
            border-radius:15px;
            box-shadow:0 4px 18px rgba(0,0,0,.04);
            border-left:4px solid #25254A;
        }

        .analytics-stat.green {border-left-color:#2e8b57;}
        .analytics-stat.red {border-left-color:#d9534f;}
        .analytics-stat.gold {border-left-color:#d6a84f;}
        .analytics-stat.blue {border-left-color:#4263a5;}

        .analytics-stat p {
            color:#888;
            margin:0 0 9px;
            font-size:12px;
        }

        .analytics-stat h2 {
            margin:0;
            color:#25254A;
            font-size:22px;
            overflow-wrap:anywhere;
        }

        .analytics-stat small {
            display:block;
            margin-top:7px;
            color:#999;
            font-size:11px;
        }

        .analytics-grid {
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:20px;
            margin-bottom:22px;
        }

        .analytics-card {
            background:#fff;
            padding:22px;
            border-radius:15px;
            box-shadow:0 4px 18px rgba(0,0,0,.04);
            min-width:0;
        }

        .analytics-card h3 {
            margin:0 0 7px;
            color:#25254A;
            font-size:16px;
        }

        .analytics-card .subtext {
            margin:0 0 20px;
            color:#999;
            font-size:11px;
        }

        .analytics-chart {
            height:300px;
            position:relative;
            width:100%;
        }

        .analytics-table-wrap {
            width:100%;
            overflow-x:auto;
        }

        .analytics-table {
            width:100%;
            border-collapse:collapse;
            min-width:460px;
        }

        .analytics-table th {
            background:#f8f7f4;
            color:#777;
            font-size:11px;
            text-align:left;
            padding:13px 12px;
            white-space:nowrap;
        }

        .analytics-table td {
            padding:13px 12px;
            border-bottom:1px solid #f0f0f0;
            color:#444;
            font-size:12px;
        }

        .analytics-table tr:last-child td {
            border-bottom:0;
        }

        .analytics-empty {
            text-align:center;
            padding:25px !important;
            color:#999 !important;
        }

        .analytics-badge {
            display:inline-block;
            padding:5px 9px;
            border-radius:20px;
            font-size:10px;
            font-weight:600;
        }

        .analytics-badge.low {
            background:#fff0ed;
            color:#c44d3d;
        }

        .analytics-badge.safe {
            background:#e8f5ed;
            color:#2e8b57;
        }

        .analytics-stock-summary {
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            margin-bottom:17px;
        }

        .analytics-stock-summary span {
            background:#f8f7f4;
            border-radius:9px;
            padding:9px 12px;
            font-size:11px;
            color:#555;
        }

        .analytics-note {
            margin-top:15px;
            padding:13px 15px;
            border-radius:10px;
            background:#f8f7f4;
            color:#777;
            font-size:11px;
            line-height:1.7;
        }

        @media(max-width:1100px) {
            .analytics-stats {
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:700px) {
            .analytics-grid {
                grid-template-columns:1fr;
            }

            .analytics-stats {
                grid-template-columns:1fr 1fr;
                gap:10px;
            }

            .analytics-stat {
                padding:15px;
            }

            .analytics-stat h2 {
                font-size:17px;
            }

            .analytics-header h1 {
                font-size:22px;
            }

            .analytics-filter form {
                align-items:stretch;
            }

            .analytics-field,
            .analytics-field input,
            .analytics-field select,
            .analytics-btn {
                width:100%;
            }
        }

        @media(max-width:400px) {
            .analytics-stats {
                grid-template-columns:1fr;
            }
        }
    </style>
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <main class="content analytics-page">

        <!-- HEADER -->
        <div class="analytics-header">
            <div>
                <h1>Analitik Lanjutan</h1>
                <p>Pusat analisis performa dan perkembangan bisnis Kue Subuh.</p>
            </div>
        </div>

        <!-- FILTER -->
        <div class="analytics-filter">

            <form method="GET">

                <div class="analytics-field">
                    <label>Periode Analitik</label>

                    <select name="periode" id="periodeAnalitik" onchange="aturFilterAnalitik()">
                        <option value="7hari" <?= $filter === "7hari" ? "selected" : "" ?>>7 Hari Terakhir</option>
                        <option value="30hari" <?= $filter === "30hari" ? "selected" : "" ?>>30 Hari Terakhir</option>
                        <option value="bulan" <?= $filter === "bulan" ? "selected" : "" ?>>Bulan Ini</option>
                        <option value="custom" <?= $filter === "custom" ? "selected" : "" ?>>Rentang Tanggal</option>
                    </select>
                </div>

                <div class="analytics-field" id="filterMulai" style="<?= $filter === "custom" ? "" : "display:none;" ?>">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="mulai" value="<?= analitikH($tanggalMulai) ?>">
                </div>

                <div class="analytics-field" id="filterAkhir" style="<?= $filter === "custom" ? "" : "display:none;" ?>">
                    <label>Tanggal Akhir</label>
                    <input type="date" name="akhir" value="<?= analitikH($tanggalAkhir) ?>">
                </div>

                <button type="submit" class="analytics-btn">
                    Tampilkan Analitik
                </button>

            </form>

        </div>

        <p class="analytics-period">
            Periode:
            <strong><?= analitikTanggal($tanggalMulai) ?></strong>
            sampai
            <strong><?= analitikTanggal($tanggalAkhir) ?></strong>
        </p>

        <!-- STATISTIK PENJUALAN -->
        <div class="analytics-stats">

            <div class="analytics-stat green">
                <p>💰 Total Penjualan Selesai</p>
                <h2><?= analitikRupiah($totalPenjualan) ?></h2>
                <small>Berdasarkan pesanan berstatus Selesai</small>
            </div>

            <div class="analytics-stat blue">
                <p>🛒 Pesanan Selesai</p>
                <h2><?= number_format($jumlahPesanan, 0, ",", ".") ?></h2>
                <small>Jumlah transaksi selesai</small>
            </div>

            <div class="analytics-stat gold">
                <p>🧾 Rata-rata Transaksi</p>
                <h2><?= analitikRupiah($rataTransaksi) ?></h2>
                <small>Rata-rata nilai setiap pesanan selesai</small>
            </div>

            <div class="analytics-stat red">
                <p>⚠️ Stok Bahan Menipis</p>
                <h2><?= number_format($stokMenipis, 0, ",", ".") ?></h2>
                <small>Dari <?= $totalBahan ?> jenis bahan baku</small>
            </div>

        </div>

        <!-- KEUANGAN -->
        <div class="analytics-stats">

            <div class="analytics-stat green">
                <p>📥 Pemasukan Tercatat</p>
                <h2><?= analitikRupiah($totalPemasukan) ?></h2>
                <small>Dari tabel pemasukan</small>
            </div>

            <div class="analytics-stat red">
                <p>📤 Pengeluaran Tercatat</p>
                <h2><?= analitikRupiah($totalPengeluaran) ?></h2>
                <small>Dari tabel pengeluaran</small>
            </div>

            <div class="analytics-stat blue">
                <p>📈 Selisih Keuangan</p>
                <h2><?= analitikRupiah($labaKeuangan) ?></h2>
                <small>Pemasukan dikurangi pengeluaran</small>
            </div>

            <div class="analytics-stat gold">
                <p>📦 Total Jenis Bahan Baku</p>
                <h2><?= number_format($totalBahan, 0, ",", ".") ?></h2>
                <small><?= number_format($stokAman, 0, ",", ".") ?> bahan masih di atas stok minimum</small>
            </div>

        </div>

        <!-- GRAFIK -->
        <div class="analytics-grid">

            <div class="analytics-card">
                <h3>📊 Grafik Penjualan dan Pengeluaran</h3>
                <p class="subtext">Penjualan pesanan selesai dibanding pengeluaran tercatat.</p>

                <div class="analytics-chart">
                    <canvas id="grafikPenjualan"></canvas>
                </div>
            </div>

            <div class="analytics-card">
                <h3>📌 Distribusi Status Pesanan</h3>
                <p class="subtext">Jumlah pesanan berdasarkan status pada periode terpilih.</p>

                <div class="analytics-chart">
                    <canvas id="grafikStatus"></canvas>
                </div>
            </div>

        </div>

        <!-- PRODUK TERLARIS DAN KURANG LAKU -->
        <div class="analytics-grid">

            <div class="analytics-card">
                <h3>🏆 Produk Terlaris</h3>
                <p class="subtext">10 produk dengan jumlah penjualan tertinggi.</p>

                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>Terjual</th>
                                <th>Omzet</th>
                            </tr>
                        </thead>
                        <tbody>

                        <?php if (count($produkTerlaris) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach ($produkTerlaris as $produk): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= analitikH($produk["nama"]) ?></strong></td>
                                    <td><?= number_format($produk["jumlah_terjual"], 0, ",", ".") ?></td>
                                    <td><?= analitikRupiah($produk["omzet"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="analytics-empty">Belum ada penjualan selesai pada periode ini.</td></tr>
                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

            <div class="analytics-card">
                <h3>📉 Produk Paling Sedikit Terjual</h3>
                <p class="subtext">Produk yang sudah terjual tetapi memiliki jumlah penjualan terendah.</p>

                <div class="analytics-table-wrap">
                    <table class="analytics-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>Terjual</th>
                                <th>Omzet</th>
                            </tr>
                        </thead>
                        <tbody>

                        <?php if (count($produkKurangLaku) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach ($produkKurangLaku as $produk): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= analitikH($produk["nama"]) ?></td>
                                    <td><?= number_format($produk["jumlah_terjual"], 0, ",", ".") ?></td>
                                    <td><?= analitikRupiah($produk["omzet"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="analytics-empty">Belum ada data produk terjual.</td></tr>
                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- PELANGGAN -->
        <div class="analytics-card" style="margin-bottom:22px;">
            <h3>👑 Pelanggan Terbaik</h3>
            <p class="subtext">10 pelanggan dengan nilai belanja tertinggi pada periode terpilih.</p>

            <div class="analytics-table-wrap">
                <table class="analytics-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Pelanggan</th>
                            <th>Email</th>
                            <th>Transaksi Selesai</th>
                            <th>Total Belanja</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if (count($pelangganTerbaik) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($pelangganTerbaik as $pelanggan): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= analitikH($pelanggan["nama"]) ?></strong></td>
                                <td><?= analitikH($pelanggan["email"]) ?></td>
                                <td><?= number_format($pelanggan["jumlah_transaksi"], 0, ",", ".") ?></td>
                                <td><?= analitikRupiah($pelanggan["total_belanja"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="analytics-empty">Belum ada transaksi pelanggan yang selesai.</td></tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

        <!-- STOK BAHAN BAKU -->
        <div class="analytics-card">
            <h3>📦 Analisis Kondisi Stok Bahan Baku</h3>
            <p class="subtext">Pemantauan stok saat ini dibandingkan dengan batas minimum masing-masing bahan.</p>

            <div class="analytics-stock-summary">
                <span>📦 Total bahan: <strong><?= $totalBahan ?></strong></span>
                <span>✅ Stok aman: <strong><?= $stokAman ?></strong></span>
                <span>⚠️ Stok menipis: <strong><?= $stokMenipis ?></strong></span>
            </div>

            <div class="analytics-table-wrap">
                <table class="analytics-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bahan</th>
                            <th>Stok Sekarang</th>
                            <th>Stok Minimum</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if (count($stokBahan) > 0): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($stokBahan as $bahan): ?>

                            <?php
                            $isLow = (float)$bahan["stok"] <= (float)$bahan["stok_minimum"];
                            ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= analitikH($bahan["nama_bahan"]) ?></strong></td>
                                <td>
                                    <?= rtrim(rtrim(number_format((float)$bahan["stok"], 4, ",", "."), "0"), ",") ?>
                                    <?= analitikH($bahan["satuan"]) ?>
                                </td>
                                <td>
                                    <?= rtrim(rtrim(number_format((float)$bahan["stok_minimum"], 4, ",", "."), "0"), ",") ?>
                                    <?= analitikH($bahan["satuan"]) ?>
                                </td>
                                <td>
                                    <?php if ($isLow): ?>
                                        <span class="analytics-badge low">Stok Menipis</span>
                                    <?php else: ?>
                                        <span class="analytics-badge safe">Stok Aman</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="analytics-empty">Belum ada data bahan baku.</td></tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <div class="analytics-note">
                <strong>Catatan analitik:</strong>
                Data penjualan dihitung dari pesanan berstatus Selesai.
                Data pemasukan dan pengeluaran dihitung terpisah dari catatan keuangan.
                Karena keduanya berasal dari sumber data berbeda, jangan menjumlahkan
                total penjualan dengan pemasukan tercatat sebagai satu angka.
                Analisis stok di halaman ini menggunakan stok saat ini, bukan riwayat
                pemakaian bahan baku.
            </div>
        </div>

    </main>
</div>

<script>
function aturFilterAnalitik() {
    const periode = document.getElementById("periodeAnalitik").value;
    const mulai = document.getElementById("filterMulai");
    const akhir = document.getElementById("filterAkhir");

    if (periode === "custom") {
        mulai.style.display = "flex";
        akhir.style.display = "flex";
    } else {
        mulai.style.display = "none";
        akhir.style.display = "none";
    }
}

document.addEventListener("DOMContentLoaded", function() {

    const formatRupiah = function(value) {
        return "Rp " + Number(value).toLocaleString("id-ID");
    };

    /* GRAFIK PENJUALAN */
    const canvasPenjualan = document.getElementById("grafikPenjualan");

    if (canvasPenjualan && typeof Chart !== "undefined") {
        new Chart(canvasPenjualan, {
            type: "line",
            data: {
                labels: <?= $jsonLabel ?>,
                datasets: [
                    {
                        label: "Penjualan Selesai",
                        data: <?= $jsonPenjualan ?>,
                        borderColor: "#2e8b57",
                        backgroundColor: "rgba(46,139,87,.12)",
                        tension: .35,
                        fill: true
                    },
                    {
                        label: "Pengeluaran Tercatat",
                        data: <?= $jsonPengeluaran ?>,
                        borderColor: "#d9534f",
                        backgroundColor: "rgba(217,83,79,.10)",
                        tension: .35,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: "index"
                },
                plugins: {
                    legend: {
                        position: "bottom"
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ": " + formatRupiah(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return formatRupiah(value);
                            }
                        }
                    }
                }
            }
        });
    }

    /* GRAFIK STATUS */
    const canvasStatus = document.getElementById("grafikStatus");

    if (
        canvasStatus &&
        typeof Chart !== "undefined" &&
        <?= count($statusPesanan) ?> > 0
    ) {
        new Chart(canvasStatus, {
            type: "doughnut",
            data: {
                labels: <?= $jsonStatus ?>,
                datasets: [{
                    data: <?= $jsonNilaiStatus ?>,
                    backgroundColor: [
                        "#2e8b57",
                        "#d6a84f",
                        "#4263a5",
                        "#d9534f",
                        "#8e6bbf",
                        "#48a6a6",
                        "#e38b45"
                    ],
                    borderWidth: 2,
                    borderColor: "#ffffff"
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: "bottom"
                    }
                }
            }
        });
    }

});
</script>

</body>
</html>
