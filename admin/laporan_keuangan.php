<?php
session_start();
require "../koneksi.php";

/* =========================================================
   CEK ADMIN
========================================================= */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   FUNGSI REDIRECT PESAN
========================================================= */
function kembaliDenganPesan($pesan, $url)
{
    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = " . json_encode($url) . ";
    </script>";
    exit;
}

/* =========================================================
   MODE LAPORAN
========================================================= */
$mode = $_GET["mode"] ?? "harian";

if (!in_array($mode, ["harian", "bulanan"], true)) {
    $mode = "harian";
}

/* =========================================================
   FILTER TANGGAL
========================================================= */
$tanggal = $_GET["tanggal"] ?? date("Y-m-d");

$date = DateTime::createFromFormat("!Y-m-d", $tanggal);

if (!$date || $date->format("Y-m-d") !== $tanggal) {
    $tanggal = date("Y-m-d");
}

$bulan = (int)($_GET["bulan"] ?? date("m"));
$tahun = (int)($_GET["tahun"] ?? date("Y"));

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int)date("m");
}

if ($tahun < 2025 || $tahun > 2035) {
    $tahun = (int)date("Y");
}

/* =========================================================
   NAMA BULAN
========================================================= */
$namaBulan = [
    1 => "Januari",
    2 => "Februari",
    3 => "Maret",
    4 => "April",
    5 => "Mei",
    6 => "Juni",
    7 => "Juli",
    8 => "Agustus",
    9 => "September",
    10 => "Oktober",
    11 => "November",
    12 => "Desember"
];

/* =========================================================
   PROSES SIMPAN PEMASUKAN
   BOLEH MESKIPUN TANGGAL SUDAH DIREKAP
========================================================= */
if (isset($_POST["simpan_pemasukan"])) {

    $tgl = $_POST["tanggal"] ?? "";
    $ket = trim($_POST["keterangan"] ?? "");
    $nom = (int)($_POST["nominal"] ?? 0);

    $dateInput = DateTime::createFromFormat("!Y-m-d", $tgl);

    if (!$dateInput || $dateInput->format("Y-m-d") !== $tgl) {
        kembaliDenganPesan(
            "Tanggal tidak valid.",
            "laporan_keuangan.php"
        );
    }

    if ($ket === "" || $nom <= 0) {
        kembaliDenganPesan(
            "Keterangan dan nominal harus diisi dengan benar.",
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );
    }

    try {

        $stmt = $conn->prepare("
            INSERT INTO pemasukan
            (tanggal, keterangan, nominal)
            VALUES (?, ?, ?)
        ");

        $stmt->bind_param("ssi", $tgl, $ket, $nom);
        $stmt->execute();
        $stmt->close();

        kembaliDenganPesan(
            "Pemasukan berhasil disimpan!",
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );

    } catch (Throwable $e) {

        kembaliDenganPesan(
            "Gagal menyimpan pemasukan: " . $e->getMessage(),
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );
    }
}

/* =========================================================
   PROSES SIMPAN PENGELUARAN
   BOLEH MESKIPUN TANGGAL SUDAH DIREKAP
========================================================= */
if (isset($_POST["simpan_pengeluaran"])) {

    $tgl = $_POST["tanggal"] ?? "";
    $ket = trim($_POST["keterangan"] ?? "");
    $nom = (int)($_POST["nominal"] ?? 0);

    $dateInput = DateTime::createFromFormat("!Y-m-d", $tgl);

    if (!$dateInput || $dateInput->format("Y-m-d") !== $tgl) {
        kembaliDenganPesan(
            "Tanggal tidak valid.",
            "laporan_keuangan.php"
        );
    }

    if ($ket === "" || $nom <= 0) {
        kembaliDenganPesan(
            "Keterangan dan nominal harus diisi dengan benar.",
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );
    }

    try {

        $stmt = $conn->prepare("
            INSERT INTO pengeluaran
            (tanggal, keterangan, nominal)
            VALUES (?, ?, ?)
        ");

        $stmt->bind_param("ssi", $tgl, $ket, $nom);
        $stmt->execute();
        $stmt->close();

        kembaliDenganPesan(
            "Pengeluaran berhasil disimpan!",
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );

    } catch (Throwable $e) {

        kembaliDenganPesan(
            "Gagal menyimpan pengeluaran: " . $e->getMessage(),
            "laporan_keuangan.php?mode=harian&tanggal=" . urlencode($tgl)
        );
    }
}

/* =========================================================
   VARIABEL DEFAULT
========================================================= */
$pemasukan = 0;
$pengeluaran = 0;
$laba = 0;

$riwayatMasuk = null;
$riwayatKeluar = null;
$rekapHarian = null;

$masukBulanan = null;
$keluarBulanan = null;
$rekapPengeluaranBulanan = null;

/* =========================================================
   LAPORAN HARIAN
========================================================= */
if ($mode === "harian") {

    /* TOTAL PEMASUKAN */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pemasukan
        WHERE tanggal = ?
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pemasukan = (int)$hasil["total"];

    $stmt->close();

    /* TOTAL PENGELUARAN */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pengeluaran
        WHERE tanggal = ?
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pengeluaran = (int)$hasil["total"];

    $stmt->close();

    /* CEK STATUS REKAP */
    $stmt = $conn->prepare("
        SELECT id, pemasukan, pengeluaran, laba
        FROM reset_harian
        WHERE tanggal = ?
        LIMIT 1
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $rekapHarian = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    /* LABA BERSIH */
    $laba = $pemasukan - $pengeluaran;

    /* DATA GRAFIK 7 HARI SAMPAI TANGGAL TERPILIH */
    $grafikLabel = [];
    $grafikMasuk = [];
    $grafikKeluar = [];
    $grafikLaba = [];

    $tanggalAkhirGrafik = new DateTime($tanggal);
    $tanggalMulaiGrafik = (clone $tanggalAkhirGrafik)->modify("-6 days");

    $tanggalMulaiString = $tanggalMulaiGrafik->format("Y-m-d");
    $tanggalAkhirString = $tanggalAkhirGrafik->format("Y-m-d");

    $dataGrafik = [];

    $stmt = $conn->prepare("
        SELECT tanggal, COALESCE(SUM(nominal), 0) AS total
        FROM pemasukan
        WHERE tanggal BETWEEN ? AND ?
        GROUP BY tanggal
    ");
    $stmt->bind_param("ss", $tanggalMulaiString, $tanggalAkhirString);
    $stmt->execute();
    $hasilGrafik = $stmt->get_result();

    while ($barisGrafik = $hasilGrafik->fetch_assoc()) {
        $dataGrafik[$barisGrafik["tanggal"]]["masuk"] = (int)$barisGrafik["total"];
    }
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT tanggal, COALESCE(SUM(nominal), 0) AS total
        FROM pengeluaran
        WHERE tanggal BETWEEN ? AND ?
        GROUP BY tanggal
    ");
    $stmt->bind_param("ss", $tanggalMulaiString, $tanggalAkhirString);
    $stmt->execute();
    $hasilGrafik = $stmt->get_result();

    while ($barisGrafik = $hasilGrafik->fetch_assoc()) {
        $dataGrafik[$barisGrafik["tanggal"]]["keluar"] = (int)$barisGrafik["total"];
    }
    $stmt->close();

    for ($i = 0; $i < 7; $i++) {
        $hariGrafik = (clone $tanggalMulaiGrafik)->modify("+{$i} days");
        $keyGrafik = $hariGrafik->format("Y-m-d");

        $nilaiMasuk = $dataGrafik[$keyGrafik]["masuk"] ?? 0;
        $nilaiKeluar = $dataGrafik[$keyGrafik]["keluar"] ?? 0;

        $grafikLabel[] = $hariGrafik->format("d/m");
        $grafikMasuk[] = $nilaiMasuk;
        $grafikKeluar[] = $nilaiKeluar;
        $grafikLaba[] = $nilaiMasuk - $nilaiKeluar;
    }

    $grafikLabelJson = json_encode($grafikLabel, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $grafikMasukJson = json_encode($grafikMasuk);
    $grafikKeluarJson = json_encode($grafikKeluar);
    $grafikLabaJson = json_encode($grafikLaba);

    /* RIWAYAT PEMASUKAN */
    $stmt = $conn->prepare("
        SELECT *
        FROM pemasukan
        WHERE tanggal = ?
        ORDER BY id DESC
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $riwayatMasuk = $stmt->get_result();

    /* RIWAYAT PENGELUARAN */
    $stmt = $conn->prepare("
        SELECT *
        FROM pengeluaran
        WHERE tanggal = ?
        ORDER BY id DESC
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $riwayatKeluar = $stmt->get_result();
}

/* =========================================================
   LAPORAN BULANAN
========================================================= */
if ($mode === "bulanan") {

    /* TOTAL PEMASUKAN */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pemasukan
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?
    ");

    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pemasukan = (int)$hasil["total"];

    $stmt->close();

    /* TOTAL PENGELUARAN */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pengeluaran
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?
    ");

    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pengeluaran = (int)$hasil["total"];

    $stmt->close();

    /* LABA BERSIH */
    $laba = $pemasukan - $pengeluaran;

    /* RIWAYAT PEMASUKAN BULANAN */
    $stmt = $conn->prepare("
        SELECT *
        FROM pemasukan
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?
        ORDER BY tanggal DESC, id DESC
    ");

    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();

    $masukBulanan = $stmt->get_result();

    /* RIWAYAT PENGELUARAN BULANAN */
    $stmt = $conn->prepare("
        SELECT *
        FROM pengeluaran
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?
        ORDER BY tanggal DESC, id DESC
    ");

    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();

    $keluarBulanan = $stmt->get_result();

    /* REKAP PENGELUARAN HARIAN */
    $stmt = $conn->prepare("
        SELECT tanggal, pemasukan, pengeluaran, laba
        FROM reset_harian
        WHERE MONTH(tanggal) = ?
        AND YEAR(tanggal) = ?
        AND pengeluaran > 0
        ORDER BY tanggal DESC
    ");

    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();

    $rekapPengeluaranBulanan = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Keuangan - Kue Subuh</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <!-- CONTENT -->
    <main class="content">

        <!-- HEADER -->
        <div class="finance-page-header">
            <div>
                <h1>Laporan Keuangan</h1>
                <p>Kelola pemasukan dan pengeluaran Kue Subuh</p>
            </div>
        </div>

        <!-- PILIH MODE -->
        <div class="finance-mode">

            <a
                href="laporan_keuangan.php?mode=harian"
                class="<?= $mode === 'harian' ? 'active' : '' ?>"
            >
                📅 Harian
            </a>

            <a
                href="laporan_keuangan.php?mode=bulanan"
                class="<?= $mode === 'bulanan' ? 'active' : '' ?>"
            >
                🗓️ Bulanan
            </a>

        </div>

        <!-- FILTER HARIAN -->
        <?php if ($mode === "harian"): ?>

            <div class="finance-filter">

                <h3>📅 Pilih Tanggal</h3>

                <form method="GET">

                    <input type="hidden" name="mode" value="harian">

                    <div class="finance-field">
                        <label>Tanggal</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="finance-btn">
                        Tampilkan Laporan
                    </button>

                </form>

            </div>

        <?php endif; ?>

        <!-- FILTER BULANAN -->
        <?php if ($mode === "bulanan"): ?>

            <div class="finance-filter">

                <h3>🗓️ Pilih Bulan dan Tahun</h3>

                <form method="GET">

                    <input type="hidden" name="mode" value="bulanan">

                    <div class="finance-field">
                        <label>Bulan</label>

                        <select name="bulan">

                            <?php foreach ($namaBulan as $nomor => $nama): ?>

                                <option
                                    value="<?= $nomor ?>"
                                    <?= $bulan === $nomor ? "selected" : "" ?>
                                >
                                    <?= $nama ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="finance-field">
                        <label>Tahun</label>

                        <select name="tahun">

                            <?php for ($y = 2025; $y <= 2035; $y++): ?>

                                <option
                                    value="<?= $y ?>"
                                    <?= $tahun === $y ? "selected" : "" ?>
                                >
                                    <?= $y ?>
                                </option>

                            <?php endfor; ?>

                        </select>
                    </div>

                    <button type="submit" class="finance-btn">
                        Tampilkan Laporan
                    </button>

                </form>

            </div>

        <?php endif; ?>

        <!-- PERIODE -->
        <div class="finance-period">

            <?php if ($mode === "harian"): ?>

                <h2>
                    Laporan <?= date("d F Y", strtotime($tanggal)) ?>
                </h2>

                <p>Ringkasan keuangan pada tanggal yang dipilih</p>

            <?php else: ?>

                <h2>
                    Laporan <?= $namaBulan[$bulan] ?> <?= $tahun ?>
                </h2>

                <p>Ringkasan keuangan berdasarkan bulan yang dipilih</p>

            <?php endif; ?>

        </div>

        <!-- STATISTIK -->
        <div class="finance-stats">

            <div class="finance-stat green">
                <h4>💰 Pemasukan</h4>

                <h2>
                    Rp <?= number_format($pemasukan, 0, ",", ".") ?>
                </h2>
            </div>

            <div class="finance-stat red">
                <h4>💸 Pengeluaran</h4>

                <h2>
                    Rp <?= number_format($pengeluaran, 0, ",", ".") ?>
                </h2>
            </div>

            <div class="finance-stat blue">
                <h4>📈 Laba Bersih</h4>

                <h2>
                    Rp <?= number_format($laba, 0, ",", ".") ?>
                </h2>
            </div>

        </div>

        <!-- GRAFIK KEUANGAN HARIAN -->
        <?php if ($mode === "harian"): ?>
            <div class="finance-table-card" style="margin-top:24px; padding:24px;">
                <div style="margin-bottom:18px;">
                    <h3 style="margin:0 0 6px;">📊 Grafik Keuangan 7 Hari</h3>
                    <p style="margin:0; color:#777;">
                        Perbandingan pemasukan, pengeluaran, dan laba bersih
                        sampai <?= date("d M Y", strtotime($tanggal)) ?>.
                    </p>
                </div>
                <div style="position:relative; width:100%; height:340px;">
                    <canvas id="grafikKeuanganHarian"></canvas>
                </div>
            </div>
        <?php endif; ?>

        <!-- FORM HARIAN -->
        <?php if ($mode === "harian"): ?>

            <div class="finance-forms">

                <!-- TAMBAH PEMASUKAN -->
                <div class="finance-form-card">

                    <h3>💰 Tambah Pemasukan</h3>

                    <p>
                        Catat pemasukan dari penjualan langsung,
                        WhatsApp, dan pemasukan di luar website.
                    </p>

                    <form method="POST">

                        <label>Tanggal Pemasukan</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                            required
                        >

                        <label>Nominal Pemasukan (Rp)</label>

                        <input
                            type="number"
                            name="nominal"
                            placeholder="100000"
                            min="1"
                            required
                        >

                        <label>Keterangan</label>

                        <input
                            type="text"
                            name="keterangan"
                            placeholder="Contoh: Penjualan kue langsung"
                            required
                        >

                        <button
                            type="submit"
                            name="simpan_pemasukan"
                            class="finance-btn"
                        >
                            💰 Simpan Pemasukan
                        </button>

                    </form>

                </div>

                <!-- TAMBAH PENGELUARAN -->
                <div class="finance-form-card">

                    <h3>💸 Catat Pengeluaran Kas</h3>

                    <p>
                        Catat uang yang digunakan untuk membeli bahan
                        baku dan kebutuhan usaha.
                    </p>

                    <form method="POST">

                        <label>Tanggal Pengeluaran</label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                            required
                        >

                        <label>Nominal Pengeluaran (Rp)</label>

                        <input
                            type="number"
                            name="nominal"
                            placeholder="50000"
                            min="1"
                            required
                        >

                        <label>Keperluan / Keterangan</label>

                        <input
                            type="text"
                            name="keterangan"
                            placeholder="Contoh: Beli tepung dan gula"
                            required
                        >

                        <button
                            type="submit"
                            name="simpan_pengeluaran"
                            class="finance-btn"
                        >
                            💸 Simpan Pengeluaran
                        </button>

                    </form>

                </div>

            </div>

            <!-- STATUS REKAP -->
            <div class="finance-reset">

                <?php if ($rekapHarian): ?>

                    <div style="
                        display:inline-block;
                        padding:10px 14px;
                        border-radius:10px;
                        background:#e8f5e9;
                        color:#2e7d32;
                        font-weight:600;
                    ">
                        ✅ Tanggal ini sudah direkap.
                        Pemasukan dan pengeluaran baru tetap bisa dicatat.
                    </div>

                <?php else: ?>

                    <a
                        href="reset_harian.php?tanggal=<?= urlencode($tanggal) ?>"
                        class="reset-btn"
                        onclick="return confirm(
                            'Rekap data tanggal <?= htmlspecialchars($tanggal) ?> ke laporan bulanan?\n\nPemasukan dan pengeluaran akan ikut direkap. Data harian tidak akan dihapus.'
                        )"
                    >
                        📊 Rekap ke Bulanan
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- RIWAYAT HARIAN -->
        <?php if ($mode === "harian"): ?>

            <!-- RIWAYAT PEMASUKAN -->
            <div class="finance-table-card">

                <h3>
                    💰 Riwayat Pemasukan
                    (<?= date("d M Y", strtotime($tanggal)) ?>)
                </h3>

                <table class="finance-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($riwayatMasuk && $riwayatMasuk->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($m = $riwayatMasuk->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date("d M Y", strtotime($m["tanggal"])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($m["keterangan"]) ?>
                                </td>

                                <td class="income">
                                    Rp <?= number_format($m["nominal"], 0, ",", ".") ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada pemasukan pada tanggal ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- RIWAYAT PENGELUARAN -->
            <div class="finance-table-card">

                <h3>
                    💸 Riwayat Pengeluaran
                    (<?= date("d M Y", strtotime($tanggal)) ?>)
                </h3>

                <table class="finance-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($riwayatKeluar && $riwayatKeluar->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($k = $riwayatKeluar->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date("d M Y", strtotime($k["tanggal"])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($k["keterangan"]) ?>
                                </td>

                                <td class="expense">
                                    Rp <?= number_format($k["nominal"], 0, ",", ".") ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada pengeluaran pada tanggal ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <!-- RIWAYAT BULANAN -->
        <?php if ($mode === "bulanan"): ?>

            <!-- PEMASUKAN BULANAN -->
            <div class="finance-table-card">

                <h3>
                    💰 Riwayat Pemasukan
                    <?= $namaBulan[$bulan] ?> <?= $tahun ?>
                </h3>

                <table class="finance-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($masukBulanan && $masukBulanan->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($m = $masukBulanan->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($m["keterangan"]) ?>
                                </td>

                                <td>
                                    <?= date("d M Y", strtotime($m["tanggal"])) ?>
                                </td>

                                <td class="income">
                                    Rp <?= number_format($m["nominal"], 0, ",", ".") ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada pemasukan pada bulan ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- RIWAYAT PENGELUARAN BULANAN -->
            <div class="finance-table-card">

                <h3>
                    💸 Riwayat Pengeluaran
                    <?= $namaBulan[$bulan] ?> <?= $tahun ?>
                </h3>

                <table class="finance-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Nominal</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($keluarBulanan && $keluarBulanan->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($k = $keluarBulanan->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date("d M Y", strtotime($k["tanggal"])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($k["keterangan"]) ?>
                                </td>

                                <td class="expense">
                                    Rp <?= number_format($k["nominal"], 0, ",", ".") ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada pengeluaran pada bulan ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- REKAP PENGELUARAN HARIAN -->
            <div class="finance-table-card">

                <h3>
                    📊 Rekap Pengeluaran Harian
                    <?= $namaBulan[$bulan] ?> <?= $tahun ?>
                </h3>

                <p>
                    Ringkasan pengeluaran setiap tanggal yang sudah direkap.
                </p>

                <table class="finance-table">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Rekap</th>
                            <th>Keterangan</th>
                            <th>Total Pengeluaran</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (
                        $rekapPengeluaranBulanan &&
                        $rekapPengeluaranBulanan->num_rows > 0
                    ): ?>

                        <?php $no = 1; ?>

                        <?php while ($r = $rekapPengeluaranBulanan->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= date("d M Y", strtotime($r["tanggal"])) ?>
                                </td>

                                <td>
                                    Rekap pengeluaran harian
                                </td>

                                <td class="expense">
                                    Rp <?= number_format(
                                        $r["pengeluaran"],
                                        0,
                                        ",",
                                        "."
                                    ) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-data">
                                Belum ada rekap pengeluaran pada bulan ini.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </main>

</div>

<?php if ($mode === "harian"): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const canvas = document.getElementById("grafikKeuanganHarian");
    if (!canvas || typeof Chart === "undefined") return;

    const formatRupiah = (angka) => "Rp " + Number(angka).toLocaleString("id-ID");

    new Chart(canvas, {
        type: "line",
        data: {
            labels: <?= $grafikLabelJson ?>,
            datasets: [
                {
                    label: "Pemasukan",
                    data: <?= $grafikMasukJson ?>,
                    borderColor: "#2e8b57",
                    backgroundColor: "rgba(46, 139, 87, 0.12)",
                    tension: 0.35,
                    fill: false
                },
                {
                    label: "Pengeluaran",
                    data: <?= $grafikKeluarJson ?>,
                    borderColor: "#d9534f",
                    backgroundColor: "rgba(217, 83, 79, 0.12)",
                    tension: 0.35,
                    fill: false
                },
                {
                    label: "Laba Bersih",
                    data: <?= $grafikLabaJson ?>,
                    borderColor: "#344b8e",
                    backgroundColor: "rgba(52, 75, 142, 0.12)",
                    tension: 0.35,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: "index",
                intersect: false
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
});
</script>
<?php endif; ?>

</body>
</html>
