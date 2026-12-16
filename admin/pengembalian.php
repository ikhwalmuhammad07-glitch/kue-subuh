<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../koneksi.php";

/* =========================
   CEK LOGIN ADMIN
========================= */

if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* =========================
   SEARCH & FILTER
========================= */

$cari = trim($_GET["cari"] ?? "");
$status = $_GET["status"] ?? "";

$sql = "
    SELECT
        pg.*,
        p.nomor_pesanan,
        p.nama_penerima,
        p.no_hp,
        p.metode_bayar,
        p.total AS total_pesanan,
        pr.nama AS nama_produk,
        u.nama AS nama_pelanggan
    FROM pengembalian pg
    JOIN pesanan p ON pg.pesanan_id = p.id
    JOIN produk pr ON pg.produk_id = pr.id
    JOIN users u ON pg.user_id = u.id
    WHERE 1=1
";

if ($cari !== "") {
    $c = $conn->real_escape_string($cari);

    $sql .= "
        AND (
            p.nomor_pesanan LIKE '%$c%'
            OR p.nama_penerima LIKE '%$c%'
            OR pr.nama LIKE '%$c%'
            OR pg.alasan LIKE '%$c%'
        )
    ";
}

if ($status !== "") {
    $s = $conn->real_escape_string($status);
    $sql .= " AND pg.status = '$s'";
}

$sql .= " ORDER BY pg.created_at DESC";

$data = $conn->query($sql);

/* =========================
   STATISTIK
========================= */

$total = $conn->query("
    SELECT COUNT(*) AS total FROM pengembalian
")->fetch_assoc()["total"];

$menunggu = $conn->query("
    SELECT COUNT(*) AS total
    FROM pengembalian
    WHERE status = 'Menunggu'
")->fetch_assoc()["total"];

$diproses = $conn->query("
    SELECT COUNT(*) AS total
    FROM pengembalian
    WHERE status = 'Diproses'
")->fetch_assoc()["total"];

$disetujui = $conn->query("
    SELECT COUNT(*) AS total
    FROM pengembalian
    WHERE status = 'Disetujui'
")->fetch_assoc()["total"];

$ditolak = $conn->query("
    SELECT COUNT(*) AS total
    FROM pengembalian
    WHERE status = 'Ditolak'
")->fetch_assoc()["total"];

/* =========================
   LIST STATUS
========================= */

$listStatus = [
    "Menunggu",
    "Diproses",
    "Disetujui",
    "Ditolak",
    "Selesai"
];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengembalian & Penukaran - Admin Kue Subuh</title>

<link rel="stylesheet" href="../assets/style.css">

<style>

/* =================================
   HALAMAN PENGEMBALIAN ADMIN
================================= */

.return-admin-page {
    width: 100%;
    max-width: 100%;
    color: #25254A;
}

.return-admin-page .page-header-admin {
    margin-bottom: 28px;
}

.return-admin-page .page-header-admin h1 {
    color: #25254A;
    font-size: 27px;
    margin-bottom: 8px;
}

.return-admin-page .page-header-admin p {
    color: #888;
    font-size: 13px;
    margin: 0;
}

/* STATISTIK */

.return-stats {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}

.return-stat-card {
    background: #fff;
    padding: 21px;
    border-radius: 14px;
    border: 1px solid #eee;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    position: relative;
    overflow: hidden;
}

.return-stat-card span {
    color: #888;
    font-size: 12px;
    font-weight: 500;
}

.return-stat-card h2 {
    color: #25254A;
    font-size: 29px;
    margin: 12px 0 0;
}

.return-stat-card.total {
    border-top: 4px solid #25254A;
}

.return-stat-card.wait {
    border-top: 4px solid #e6ad45;
}

.return-stat-card.process {
    border-top: 4px solid #5795d6;
}

.return-stat-card.done {
    border-top: 4px solid #54a878;
}

.return-stat-card.cancel {
    border-top: 4px solid #d96a6a;
}

/* CARD UTAMA */

.return-main-card {
    background: #fff;
    padding: 25px;
    border-radius: 16px;
    border: 1px solid #eee;
    box-shadow: 0 5px 20px rgba(0,0,0,.05);
}

/* TOOLBAR */

.return-toolbar {
    display: grid;
    grid-template-columns: minmax(200px, 1fr) 200px 100px;
    gap: 12px;
    margin-bottom: 25px;
}

.return-toolbar input,
.return-toolbar select {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 13px 15px;
    border: 1px solid #e2e2e2;
    border-radius: 9px;
    background: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
    color: #333;
    outline: none;
}

.return-toolbar input:focus,
.return-toolbar select:focus {
    border-color: #b58b45;
    box-shadow: 0 0 0 3px rgba(181,139,69,.10);
}

.return-toolbar button {
    border: none;
    border-radius: 9px;
    background: #25254A;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.return-toolbar button:hover {
    background: #b58b45;
}

/* TABEL */

.return-table-container {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #eee;
    border-radius: 12px;
}

.return-table {
    width: 100%;
    min-width: 1500px;
    border-collapse: collapse;
    table-layout: fixed;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
}

.return-table th {
    background: #25254A;
    color: #fff;
    text-align: left;
    padding: 16px 13px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.return-table th:first-child {
    border-radius: 10px 0 0 0;
}

.return-table th:last-child {
    border-radius: 0 10px 0 0;
}

/* Lebar kolom */

.return-table th:nth-child(1) { width: 120px; }
.return-table th:nth-child(2) { width: 160px; }
.return-table th:nth-child(3) { width: 145px; }
.return-table th:nth-child(4) { width: 115px; }
.return-table th:nth-child(5) { width: 85px; }
.return-table th:nth-child(6) { width: 170px; }
.return-table th:nth-child(7) { width: 105px; }
.return-table th:nth-child(8) { width: 175px; }
.return-table th:nth-child(9) { width: 350px; }

.return-table td {
    padding: 17px 13px;
    border-bottom: 1px solid #eee;
    vertical-align: top;
    color: #444;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.return-table tbody tr:hover {
    background: #fcfaf7;
}

.return-table tbody tr:last-child td {
    border-bottom: none;
}

.return-table td strong {
    color: #25254A;
    font-weight: 600;
}

.return-table td small {
    display: inline-block;
    color: #888;
    font-size: 11px;
    margin-top: 4px;
    line-height: 1.6;
}

/* BADGE STATUS */

.return-badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.return-badge.menunggu {
    background: #fff3d9;
    color: #a66b00;
}

.return-badge.diproses {
    background: #e6f0ff;
    color: #2863a7;
}

.return-badge.disetujui,
.return-badge.selesai {
    background: #e2f6e9;
    color: #237443;
}

.return-badge.ditolak {
    background: #ffe5e5;
    color: #bd3333;
}

/* CATATAN ADMIN */

.return-admin-note {
    display: block;
    margin-top: 9px;
    padding: 9px;
    border-radius: 8px;
    background: #f5f4fa;
    color: #666;
    font-size: 11px;
    line-height: 1.6;
}

/* NOMINAL REFUND */

.return-refund-label {
    display: block;
    margin-top: 9px;
    color: #237443;
    font-size: 11px;
    font-weight: 600;
}

/* TOMBOL FOTO */

.return-photo-btn {
    display: inline-block;
    padding: 8px 12px;
    background: #f5eee2;
    color: #8b6738;
    border-radius: 8px;
    text-decoration: none;
    font-size: 11px;
    font-weight: 600;
}

.return-photo-btn:hover {
    background: #eadcc5;
}

/* FORM AKSI */

.return-action-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: 100%;
}

.return-action-form select,
.return-action-form input,
.return-action-form textarea {
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #dedee5;
    border-radius: 8px;
    background: #fff;
    color: #333;
    font-family: 'Poppins', sans-serif;
    font-size: 11px;
    outline: none;
}

.return-action-form select:focus,
.return-action-form input:focus,
.return-action-form textarea:focus {
    border-color: #b58b45;
    box-shadow: 0 0 0 3px rgba(181,139,69,.10);
}

.return-action-form textarea {
    min-height: 75px;
    resize: vertical;
}

.return-action-form button {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 8px;
    background: #25254A;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.return-action-form button:hover {
    background: #b58b45;
}

/* DATA KOSONG */

.return-empty {
    padding: 45px 20px !important;
    text-align: center;
    color: #888 !important;
    font-size: 13px;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .return-stats {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media(max-width: 768px) {
    .return-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .return-stat-card {
        padding: 16px;
    }

    .return-stat-card h2 {
        font-size: 24px;
    }

    .return-main-card {
        padding: 16px;
    }

    .return-toolbar {
        grid-template-columns: 1fr;
    }

    .return-toolbar button {
        min-height: 44px;
    }

    .return-admin-page .page-header-admin h1 {
        font-size: 22px;
    }
}

@media(max-width: 400px) {
    .return-stats {
        grid-template-columns: 1fr 1fr;
    }
}

</style>
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <!-- CONTENT -->
    <main class="content">

        <div class="return-admin-page">

            <!-- HEADER -->
            <div class="page-header-admin">
                <div>
                    <h1>Pengembalian & Penukaran</h1>
                    <p>Kelola permintaan pengembalian dan penukaran produk pelanggan.</p>
                </div>
            </div>

            <!-- STATISTIK -->
            <div class="return-stats">

                <div class="return-stat-card total">
                    <span>Total Permintaan</span>
                    <h2><?= (int)$total ?></h2>
                </div>

                <div class="return-stat-card wait">
                    <span>Menunggu</span>
                    <h2><?= (int)$menunggu ?></h2>
                </div>

                <div class="return-stat-card process">
                    <span>Diproses</span>
                    <h2><?= (int)$diproses ?></h2>
                </div>

                <div class="return-stat-card done">
                    <span>Disetujui</span>
                    <h2><?= (int)$disetujui ?></h2>
                </div>

                <div class="return-stat-card cancel">
                    <span>Ditolak</span>
                    <h2><?= (int)$ditolak ?></h2>
                </div>

            </div>

            <!-- TABEL DAN FILTER -->
            <div class="return-main-card">

                <form method="GET" class="return-toolbar">

                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari pelanggan / nomor pesanan / produk..."
                        value="<?= h($cari) ?>"
                    >

                    <select name="status">
                        <option value="">Semua Status</option>

                        <?php foreach ($listStatus as $s): ?>
                            <option
                                value="<?= h($s) ?>"
                                <?= $status === $s ? "selected" : "" ?>
                            >
                                <?= h($s) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>

                    <button type="submit">
                        🔍 Cari
                    </button>

                </form>

                <!-- TABEL -->
                <div class="return-table-container">

                    <table class="return-table">

                        <thead>
                            <tr>
                                <th>No Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Produk</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Alasan</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Aksi Admin</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($data && $data->num_rows > 0): ?>

                            <?php while ($r = $data->fetch_assoc()): ?>

                                <?php
                                $statusClass = strtolower($r["status"]);

                                if (!in_array($statusClass, [
                                    "menunggu",
                                    "diproses",
                                    "disetujui",
                                    "ditolak",
                                    "selesai"
                                ], true)) {
                                    $statusClass = "menunggu";
                                }
                                ?>

                                <tr>

                                    <!-- NOMOR PESANAN -->
                                    <td>
                                        <strong>
                                            #<?= h($r["nomor_pesanan"]) ?>
                                        </strong>
                                        <br>
                                        <small>
                                            <?= date("d/m/Y H:i", strtotime($r["created_at"])) ?>
                                        </small>
                                    </td>

                                    <!-- PELANGGAN -->
                                    <td>
                                        <strong>
                                            <?= h($r["nama_pelanggan"]) ?>
                                        </strong>
                                        <br>
                                        <small>
                                            <?= h($r["no_hp"]) ?>
                                        </small>
                                    </td>

                                    <!-- PRODUK -->
                                    <td>
                                        <strong>
                                            <?= h($r["nama_produk"]) ?>
                                        </strong>
                                    </td>

                                    <!-- JENIS -->
                                    <td>
                                        <?= h($r["jenis"]) ?>
                                    </td>

                                    <!-- JUMLAH -->
                                    <td>
                                        <strong>
                                            <?= (int)$r["jumlah"] ?> pcs
                                        </strong>
                                    </td>

                                    <!-- ALASAN -->
                                    <td>
                                        <strong>
                                            <?= h($r["alasan"]) ?>
                                        </strong>

                                        <?php if (!empty($r["deskripsi"])): ?>
                                            <br>
                                            <small>
                                                <?= h($r["deskripsi"]) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>

                                    <!-- FOTO BUKTI -->
                                    <td>
                                        <?php if (!empty($r["bukti_foto"])): ?>

                                            <a
                                                href="../uploads/retur/<?= rawurlencode(basename($r["bukti_foto"])) ?>"
                                                target="_blank"
                                                class="return-photo-btn"
                                            >
                                                📷 Lihat Foto
                                            </a>

                                        <?php else: ?>

                                            <small>Tidak ada foto</small>

                                        <?php endif; ?>
                                    </td>

                                    <!-- STATUS -->
                                    <td>

                                        <span class="return-badge <?= h($statusClass) ?>">
                                            <?= h($r["status"]) ?>
                                        </span>

                                        <?php if (!empty($r["keputusan_admin"])): ?>
                                            <div class="return-admin-note">
                                                <?= nl2br(h($r["keputusan_admin"])) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ((int)$r["nominal_refund"] > 0): ?>
                                            <span class="return-refund-label">
                                                Refund:
                                                Rp<?= number_format($r["nominal_refund"], 0, ",", ".") ?>
                                            </span>
                                        <?php endif; ?>

                                    </td>

                                    <!-- AKSI ADMIN -->
                                    <td>

                                        <form
                                            action="update_pengembalian.php"
                                            method="POST"
                                            class="return-action-form"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$r["id"] ?>"
                                            >

                                            <select name="status" required>
                                                <?php foreach ($listStatus as $s): ?>
                                                    <option
                                                        value="<?= h($s) ?>"
                                                        <?= $r["status"] === $s ? "selected" : "" ?>
                                                    >
                                                        <?= h($s) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <input
                                                type="number"
                                                name="nominal_refund"
                                                min="0"
                                                max="<?= (int)$r["total_pesanan"] ?>"
                                                value="<?= (int)$r["nominal_refund"] ?>"
                                                placeholder="Nominal refund (Rp)"
                                            >

                                            <textarea
                                                name="keputusan_admin"
                                                placeholder="Tulis catatan keputusan admin..."
                                                rows="3"
                                            ><?= h($r["keputusan_admin"] ?? "") ?></textarea>

                                            <button type="submit">
                                                💾 Simpan Perubahan
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="return-empty">
                                    📦 Belum ada permintaan pengembalian atau penukaran.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </main>

</div>

</body>
</html>
