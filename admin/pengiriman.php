
<?php
session_start();
require "../koneksi.php";

/* =========================
   CEK HAK AKSES ADMIN
========================= */
if (
    !isset($_SESSION['user']) ||
    ($_SESSION['user']['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$tipePesan = "";
$dataEdit = null;

/* =========================
   FUNGSI REDIRECT PESAN
========================= */
function kembaliPengiriman($pesan, $tipe = "success") {
    $_SESSION['pesan_pengiriman'] = $pesan;
    $_SESSION['tipe_pengiriman'] = $tipe;

    header("Location: pengiriman.php");
    exit;
}

/* =========================
   PESAN NOTIFIKASI
========================= */
if (isset($_SESSION['pesan_pengiriman'])) {
    $pesan = $_SESSION['pesan_pengiriman'];
    $tipePesan = $_SESSION['tipe_pengiriman'] ?? "success";

    unset($_SESSION['pesan_pengiriman']);
    unset($_SESSION['tipe_pengiriman']);
}

/* =========================
   SIMPAN / EDIT PENGIRIMAN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    $id = (int) ($_POST['id'] ?? 0);
    $kode = trim($_POST['kode_metode'] ?? "");
    $biaya = (int) ($_POST['biaya'] ?? 0);
    $jarakMin = (int) ($_POST['jarak_min'] ?? 0);
    $jarakMax = (int) ($_POST['jarak_max'] ?? 0);
    $minimalBelanja = (int) ($_POST['minimal_belanja'] ?? 0);
    $gratisMinBelanja = (int) ($_POST['gratis_min_belanja'] ?? 0);
    $estimasi = trim($_POST['estimasi_pengiriman'] ?? "");
    $aktif = isset($_POST['aktif']) ? 1 : 0;

    $metodeValid = [
        'Delivery',
        'SPX',
        'Ambil di Tempat'
    ];

    if (!in_array($kode, $metodeValid, true)) {
        kembaliPengiriman("Metode pengiriman tidak valid.", "error");
    }

    if (
        $biaya < 0 ||
        $minimalBelanja < 0 ||
        $gratisMinBelanja < 0 ||
        $jarakMin < 0 ||
        $jarakMax < 0
    ) {
        kembaliPengiriman("Nilai tarif dan jarak tidak boleh negatif.", "error");
    }

    if ($estimasi === "") {
        kembaliPengiriman("Estimasi pengiriman wajib diisi.", "error");
    }

    /* Nama metode disesuaikan dengan kode */
    if ($kode === "SPX") {
        $nama = "SPX Express";
    } elseif ($kode === "Ambil di Tempat") {
        $nama = "Ambil di Tempat";
        $jarakMin = 0;
        $jarakMax = 0;
        $biaya = 0;
        $gratisMinBelanja = 0;
    } else {
        $nama = "Delivery";
    }

    if ($kode !== "Ambil di Tempat" && $jarakMax < $jarakMin) {
        kembaliPengiriman("Jarak maksimal harus lebih besar atau sama dengan jarak minimal.", "error");
    }

    if ($kode === "Delivery" && ($jarakMin < 1 || $jarakMax > 10)) {
        kembaliPengiriman("Jarak Delivery harus berada dalam rentang 1–10 km.", "error");
    }

    if ($kode === "SPX" && ($jarakMin < 11 || $jarakMax > 15)) {
        kembaliPengiriman("Jarak SPX harus berada dalam rentang 11–15 km.", "error");
    }

    if ($kode === "Delivery" && $gratisMinBelanja > 0 && $gratisMinBelanja < $minimalBelanja) {
        kembaliPengiriman("Minimal gratis ongkir tidak boleh lebih kecil dari minimal belanja.", "error");
    }

    try {

        /* Cek rentang jarak yang bertabrakan */
        if ($kode !== "Ambil di Tempat") {

            $cekBentrok = $conn->prepare("
                SELECT id
                FROM pengaturan_pengiriman
                WHERE kode_metode = ?
                AND id <> ?
                AND NOT (jarak_max < ? OR jarak_min > ?)
                LIMIT 1
            ");

            $cekBentrok->bind_param(
                "siii",
                $kode,
                $id,
                $jarakMin,
                $jarakMax
            );

            $cekBentrok->execute();
            $hasilBentrok = $cekBentrok->get_result();

            if ($hasilBentrok->num_rows > 0) {
                kembaliPengiriman("Rentang jarak tersebut sudah digunakan oleh tarif lain.", "error");
            }
        }

        if ($id > 0) {

            $stmt = $conn->prepare("
                UPDATE pengaturan_pengiriman
                SET kode_metode = ?,
                    nama_metode = ?,
                    jarak_min = ?,
                    jarak_max = ?,
                    biaya = ?,
                    minimal_belanja = ?,
                    gratis_min_belanja = ?,
                    estimasi_pengiriman = ?,
                    aktif = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "ssiiiiisii",
                $kode,
                $nama,
                $jarakMin,
                $jarakMax,
                $biaya,
                $minimalBelanja,
                $gratisMinBelanja,
                $estimasi,
                $aktif,
                $id
            );

            if (!$stmt->execute()) {
                throw new Exception("Gagal memperbarui tarif pengiriman.");
            }

            kembaliPengiriman("Tarif pengiriman berhasil diperbarui.");

        } else {

            $stmt = $conn->prepare("
                INSERT INTO pengaturan_pengiriman
                (
                    kode_metode,
                    nama_metode,
                    jarak_min,
                    jarak_max,
                    biaya,
                    minimal_belanja,
                    gratis_min_belanja,
                    estimasi_pengiriman,
                    aktif
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssiiiiiisi",
                $kode,
                $nama,
                $jarakMin,
                $jarakMax,
                $biaya,
                $minimalBelanja,
                $gratisMinBelanja,
                $estimasi,
                $aktif
            );

            if (!$stmt->execute()) {
                throw new Exception("Gagal menambahkan tarif pengiriman.");
            }

            kembaliPengiriman("Metode pengiriman berhasil ditambahkan.");
        }

    } catch (Throwable $e) {
        error_log("Pengiriman admin: " . $e->getMessage());
        kembaliPengiriman("Terjadi kesalahan saat menyimpan data pengiriman.", "error");
    }
}

/* =========================
   AKTIF / NONAKTIF
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        kembaliPengiriman("Data pengiriman tidak valid.", "error");
    }

    $stmt = $conn->prepare("
        UPDATE pengaturan_pengiriman
        SET aktif = IF(aktif = 1, 0, 1)
        WHERE id = ?
    ");

    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows >= 0) {
        kembaliPengiriman("Status metode pengiriman berhasil diperbarui.");
    }

    kembaliPengiriman("Gagal memperbarui status pengiriman.", "error");
}

/* =========================
   HAPUS PENGIRIMAN
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        kembaliPengiriman("Data pengiriman tidak valid.", "error");
    }

    $cek = $conn->prepare("
        SELECT id
        FROM pengaturan_pengiriman
        WHERE id = ?
    ");

    $cek->bind_param("i", $id);
    $cek->execute();

    if ($cek->get_result()->num_rows === 0) {
        kembaliPengiriman("Data pengiriman tidak ditemukan.", "error");
    }

    $hapus = $conn->prepare("
        DELETE FROM pengaturan_pengiriman
        WHERE id = ?
    ");

    $hapus->bind_param("i", $id);

    if ($hapus->execute()) {
        kembaliPengiriman("Metode pengiriman berhasil dihapus.");
    }

    kembaliPengiriman("Gagal menghapus metode pengiriman.", "error");
}

/* =========================
   DATA UNTUK EDIT
========================= */
if (isset($_GET['edit'])) {

    $idEdit = (int) $_GET['edit'];

    $stmtEdit = $conn->prepare("
        SELECT *
        FROM pengaturan_pengiriman
        WHERE id = ?
        LIMIT 1
    ");

    $stmtEdit->bind_param("i", $idEdit);
    $stmtEdit->execute();

    $dataEdit = $stmtEdit->get_result()->fetch_assoc();

    if (!$dataEdit) {
        kembaliPengiriman("Data pengiriman tidak ditemukan.", "error");
    }
}

/* =========================
   AMBIL SEMUA DATA
========================= */
$dataPengiriman = [];

$query = $conn->query("
    SELECT *
    FROM pengaturan_pengiriman
    ORDER BY
        CASE
            WHEN kode_metode = 'Delivery' THEN 1
            WHEN kode_metode = 'SPX' THEN 2
            ELSE 3
        END,
        jarak_min ASC,
        id ASC
");

if ($query) {
    while ($row = $query->fetch_assoc()) {
        $dataPengiriman[] = $row;
    }
}

$totalMetode = count($dataPengiriman);
$totalAktif = 0;
$totalNonaktif = 0;

foreach ($dataPengiriman as $row) {
    if ((int) $row['aktif'] === 1) {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
}

function h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiahPengiriman($angka) {
    return "Rp " . number_format((int) $angka, 0, ',', '.');
}

$title = "Manajemen Pengiriman";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> - Kue Subuh</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .pengiriman-page {
            width: 100%;
            color: #25254A;
        }

        .pengiriman-page * {
            box-sizing: border-box;
        }

        .pengiriman-page .page-header-admin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .pengiriman-page .page-header-admin h1 {
            margin: 0 0 7px;
            font-size: 28px;
            color: #25254A;
        }

        .pengiriman-page .page-header-admin p {
            margin: 0;
            color: #777;
        }

        .pengiriman-page .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .pengiriman-page .stat-card {
            padding: 22px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.045);
            border: 1px solid #eee;
        }

        .pengiriman-page .stat-card span {
            display: block;
            color: #777;
            font-size: 13px;
            margin-bottom: 9px;
        }

        .pengiriman-page .stat-card strong {
            font-size: 27px;
            color: #25254A;
        }

        .pengiriman-page .panel {
            background: #fff;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,.045);
            border: 1px solid #eee;
        }

        .pengiriman-page .panel-title {
            margin: 0 0 20px;
            font-size: 19px;
            color: #25254A;
        }

        .pengiriman-page .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .pengiriman-page .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .pengiriman-page .form-group.full {
            grid-column: 1 / -1;
        }

        .pengiriman-page label {
            font-size: 13px;
            font-weight: 600;
            color: #444;
        }

        .pengiriman-page input,
        .pengiriman-page select {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            background: #fff;
            color: #333;
        }

        .pengiriman-page input:focus,
        .pengiriman-page select:focus {
            border-color: #B58B45;
            box-shadow: 0 0 0 3px rgba(181,139,69,.12);
        }

        .pengiriman-page .form-check {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
        }

        .pengiriman-page .form-check input {
            width: 17px;
            height: 17px;
            accent-color: #B58B45;
        }

        .pengiriman-page .form-check label {
            font-size: 14px;
        }

        .pengiriman-page .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 22px;
            flex-wrap: wrap;
        }

        .pengiriman-page .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .pengiriman-page .btn-primary {
            background: #25254A;
            color: #fff;
        }

        .pengiriman-page .btn-primary:hover {
            background: #393967;
        }

        .pengiriman-page .btn-gold {
            background: #B58B45;
            color: #fff;
        }

        .pengiriman-page .btn-light {
            background: #eee;
            color: #333;
        }

        .pengiriman-page .btn-edit {
            background: #eee9dc;
            color: #76551e;
            padding: 8px 11px;
        }

        .pengiriman-page .btn-delete {
            background: #fde8e8;
            color: #b42318;
            padding: 8px 11px;
        }

        .pengiriman-page .btn-toggle {
            background: #e8f5ec;
            color: #247442;
            padding: 8px 11px;
        }

        .pengiriman-page .alert {
            padding: 14px 17px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .pengiriman-page .alert.success {
            background: #e8f5ec;
            color: #247442;
        }

        .pengiriman-page .alert.error {
            background: #fde8e8;
            color: #b42318;
        }

        .pengiriman-page .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .pengiriman-page table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
        }

        .pengiriman-page th {
            padding: 14px 12px;
            background: #f7f6f3;
            color: #555;
            font-size: 12px;
            text-align: left;
            white-space: nowrap;
        }

        .pengiriman-page td {
            padding: 15px 12px;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            vertical-align: middle;
        }

        .pengiriman-page .metode-name {
            font-weight: 700;
            color: #25254A;
        }

        .pengiriman-page .badge-status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .pengiriman-page .badge-aktif {
            background: #e5f5e9;
            color: #247442;
        }

        .pengiriman-page .badge-nonaktif {
            background: #f1f1f1;
            color: #777;
        }

        .pengiriman-page .action-group {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .pengiriman-page .action-group form {
            margin: 0;
        }

        .pengiriman-page .empty-state {
            padding: 35px;
            text-align: center;
            color: #888;
        }

        .pengiriman-page .info-note {
            margin-top: 15px;
            padding: 13px 15px;
            background: #faf8f3;
            border-left: 4px solid #B58B45;
            border-radius: 6px;
            color: #665a43;
            font-size: 12px;
            line-height: 1.7;
        }

        @media(max-width: 900px) {
            .pengiriman-page .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 600px) {
            .pengiriman-page .stats-grid,
            .pengiriman-page .form-grid {
                grid-template-columns: 1fr;
            }

            .pengiriman-page .panel {
                padding: 18px;
            }

            .pengiriman-page .page-header-admin h1 {
                font-size: 23px;
            }

            .pengiriman-page .form-group.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <main class="content">
        <div class="pengiriman-page">

            <div class="page-header-admin">
                <div>
                    <h1>Manajemen Pengiriman</h1>
                    <p>Atur metode, tarif, jarak, dan estimasi pengiriman Kue Subuh.</p>
                </div>
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="alert <?= $tipePesan === 'error' ? 'error' : 'success' ?>">
                    <?= h($pesan) ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <span>Total Tarif Pengiriman</span>
                    <strong><?= $totalMetode ?></strong>
                </div>

                <div class="stat-card">
                    <span>Metode Aktif</span>
                    <strong><?= $totalAktif ?></strong>
                </div>

                <div class="stat-card">
                    <span>Metode Nonaktif</span>
                    <strong><?= $totalNonaktif ?></strong>
                </div>
            </div>

            <!-- FORM TAMBAH / EDIT -->
            <section class="panel" id="form-pengiriman">

                <h2 class="panel-title">
                    <?= $dataEdit ? '✏️ Edit Tarif Pengiriman' : '➕ Tambah Tarif Pengiriman' ?>
                </h2>

                <form method="POST" action="pengiriman.php">

                    <input type="hidden" name="id" value="<?= h($dataEdit['id'] ?? 0) ?>">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Metode Pengiriman</label>

                            <select name="kode_metode" id="kode_metode" required>
                                <option value="">-- Pilih Metode --</option>

                                <option value="Delivery"
                                    <?= (($dataEdit['kode_metode'] ?? '') === 'Delivery') ? 'selected' : '' ?>>
                                    Delivery
                                </option>

                                <option value="SPX"
                                    <?= (($dataEdit['kode_metode'] ?? '') === 'SPX') ? 'selected' : '' ?>>
                                    SPX Express
                                </option>

                                <option value="Ambil di Tempat"
                                    <?= (($dataEdit['kode_metode'] ?? '') === 'Ambil di Tempat') ? 'selected' : '' ?>>
                                    Ambil di Tempat
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Biaya Pengiriman (Rp)</label>
                            <input
                                type="number"
                                name="biaya"
                                min="0"
                                required
                                value="<?= h($dataEdit['biaya'] ?? 0) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label>Jarak Minimal (km)</label>
                            <input
                                type="number"
                                name="jarak_min"
                                min="0"
                                required
                                value="<?= h($dataEdit['jarak_min'] ?? 1) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label>Jarak Maksimal (km)</label>
                            <input
                                type="number"
                                name="jarak_max"
                                min="0"
                                required
                                value="<?= h($dataEdit['jarak_max'] ?? 3) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label>Minimal Belanja (Rp)</label>
                            <input
                                type="number"
                                name="minimal_belanja"
                                min="0"
                                required
                                value="<?= h($dataEdit['minimal_belanja'] ?? 30000) ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label>Minimal Gratis Ongkir (Rp)</label>
                            <input
                                type="number"
                                name="gratis_min_belanja"
                                min="0"
                                required
                                value="<?= h($dataEdit['gratis_min_belanja'] ?? 75000) ?>"
                            >
                        </div>

                        <div class="form-group full">
                            <label>Estimasi Pengiriman</label>
                            <input
                                type="text"
                                name="estimasi_pengiriman"
                                maxlength="100"
                                placeholder="Contoh: 1–2 jam"
                                required
                                value="<?= h($dataEdit['estimasi_pengiriman'] ?? '') ?>"
                            >
                        </div>

                        <div class="form-group full">
                            <div class="form-check">
                                <input
                                    type="checkbox"
                                    name="aktif"
                                    id="aktif"
                                    value="1"
                                    <?= !isset($dataEdit['aktif']) || (int) $dataEdit['aktif'] === 1 ? 'checked' : '' ?>
                                >
                                <label for="aktif">Aktifkan metode pengiriman</label>
                            </div>
                        </div>

                    </div>

                    <div class="form-actions">
                        <button type="submit" name="simpan" class="btn btn-primary">
                            <?= $dataEdit ? 'Simpan Perubahan' : 'Tambah Pengiriman' ?>
                        </button>

                        <?php if ($dataEdit): ?>
                            <a href="pengiriman.php" class="btn btn-light">
                                Batal Edit
                            </a>
                        <?php endif; ?>
                    </div>

                </form>

                <div class="info-note">
                    <strong>Catatan:</strong><br>
                    Delivery menggunakan jarak 1–10 km.
                    SPX Express menggunakan jarak 11–15 km.
                    Ambil di Tempat tidak dikenakan ongkir.
                    Rentang jarak yang sama pada metode yang sama tidak dapat didaftarkan dua kali.
                </div>

            </section>

            <!-- TABEL TARIF -->
            <section class="panel">

                <h2 class="panel-title">📋 Daftar Tarif Pengiriman</h2>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Metode</th>
                                <th>Jarak</th>
                                <th>Biaya</th>
                                <th>Min. Belanja</th>
                                <th>Gratis Ongkir</th>
                                <th>Estimasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($dataPengiriman)): ?>

                            <tr>
                                <td colspan="9" class="empty-state">
                                    Belum ada data tarif pengiriman.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($dataPengiriman as $index => $row): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <span class="metode-name">
                                            <?= h($row['nama_metode']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if ($row['kode_metode'] === 'Ambil di Tempat'): ?>
                                            Tanpa batas jarak
                                        <?php else: ?>
                                            <?= (int) $row['jarak_min'] ?>–<?= (int) $row['jarak_max'] ?> km
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= rupiahPengiriman($row['biaya']) ?></strong>
                                    </td>

                                    <td>
                                        <?= rupiahPengiriman($row['minimal_belanja']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $row['gratis_min_belanja'] > 0
                                            ? rupiahPengiriman($row['gratis_min_belanja'])
                                            : '-' ?>
                                    </td>

                                    <td><?= h($row['estimasi_pengiriman']) ?></td>

                                    <td>
                                        <?php if ((int) $row['aktif'] === 1): ?>
                                            <span class="badge-status badge-aktif">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-nonaktif">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="action-group">

                                            <a
                                                href="pengiriman.php?edit=<?= (int) $row['id'] ?>#form-pengiriman"
                                                class="btn btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST" action="pengiriman.php">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button
                                                    type="submit"
                                                    name="toggle"
                                                    class="btn btn-toggle"
                                                >
                                                    <?= (int) $row['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>

                                            <form
                                                method="POST"
                                                action="pengiriman.php"
                                                onsubmit="return confirm('Yakin ingin menghapus metode pengiriman ini?');"
                                            >
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button
                                                    type="submit"
                                                    name="hapus"
                                                    class="btn btn-delete"
                                                >
                                                    Hapus
                                                </button>
                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>

            </section>

        </div>
    </main>

</div>

<script>
const pilihanMetode = document.getElementById("kode_metode");
const inputJarakMin = document.querySelector('[name="jarak_min"]');
const inputJarakMax = document.querySelector('[name="jarak_max"]');
const inputBiaya = document.querySelector('[name="biaya"]');
const inputGratis = document.querySelector('[name="gratis_min_belanja"]');

function aturFormMetode() {
    if (pilihanMetode.value === "Ambil di Tempat") {
        inputJarakMin.value = 0;
        inputJarakMax.value = 0;
        inputBiaya.value = 0;
        inputGratis.value = 0;

        inputJarakMin.readOnly = true;
        inputJarakMax.readOnly = true;
        inputBiaya.readOnly = true;
        inputGratis.readOnly = true;

    } else {
        inputJarakMin.readOnly = false;
        inputJarakMax.readOnly = false;
        inputBiaya.readOnly = false;
        inputGratis.readOnly = false;

        if (pilihanMetode.value === "Delivery") {
            inputJarakMin.min = 1;
            inputJarakMin.max = 10;
            inputJarakMax.min = 1;
            inputJarakMax.max = 10;
        } else if (pilihanMetode.value === "SPX") {
            inputJarakMin.min = 11;
            inputJarakMin.max = 15;
            inputJarakMax.min = 11;
            inputJarakMax.max = 15;
        }
    }
}

pilihanMetode.addEventListener("change", aturFormMetode);
aturFormMetode();
</script>

</body>
</html>
