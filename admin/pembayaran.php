
<?php
session_start();
require_once "../koneksi.php";

/* ==============================
   CEK AKSES ADMIN
============================== */
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

/* ==============================
   FUNGSI BANTU
============================== */
function amanBayar($data) {
    return htmlspecialchars((string)($data ?? ""), ENT_QUOTES, "UTF-8");
}

function rupiahBayar($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function tanggalBayar($tanggal) {
    if (!$tanggal) return "-";
    return date("d/m/Y H:i", strtotime($tanggal));
}

function badgePembayaran($status, $metode) {
    if ($metode === "COD" && $status !== "Berhasil") {
        return '<span class="status-badge cod">Bayar di Tempat</span>';
    }

    switch ($status) {
        case "Berhasil":
            return '<span class="status-badge berhasil">Berhasil</span>';

        case "Belum Dibayar":
            return '<span class="status-badge menunggu">Belum Dibayar</span>';

        case "Refund Berhasil":
            return '<span class="status-badge refund">Refund Berhasil</span>';

        default:
            return '<span class="status-badge lainnya">' . amanBayar($status) . '</span>';
    }
}

/* ==============================
   FILTER DAN PENCARIAN
============================== */
$cari = trim($_GET["cari"] ?? "");
$filterMetode = trim($_GET["metode"] ?? "");
$filterStatus = trim($_GET["status"] ?? "");

$halaman = max(1, (int)($_GET["halaman"] ?? 1));
$batas = 10;
$mulai = ($halaman - 1) * $batas;

$kondisi = [];
$parameter = [];
$tipe = "";

if ($cari !== "") {
    $kondisi[] = "(p.nomor_pesanan LIKE ? OR p.nama_penerima LIKE ? OR u.nama LIKE ?)";
    $keyword = "%".$cari."%";

    $parameter[] = $keyword;
    $parameter[] = $keyword;
    $parameter[] = $keyword;
    $tipe .= "sss";
}

if ($filterMetode !== "") {
    $kondisi[] = "p.metode_bayar = ?";
    $parameter[] = $filterMetode;
    $tipe .= "s";
}

if ($filterStatus !== "") {
    $kondisi[] = "p.status_pembayaran = ?";
    $parameter[] = $filterStatus;
    $tipe .= "s";
}

$where = count($kondisi) ? "WHERE " . implode(" AND ", $kondisi) : "";

/* ==============================
   STATISTIK PEMBAYARAN
============================== */
$statistik = $conn->query("
    SELECT
        COUNT(*) AS total_transaksi,
        SUM(CASE WHEN status_pembayaran = 'Berhasil' THEN 1 ELSE 0 END) AS berhasil,
        SUM(CASE WHEN status_pembayaran = 'Belum Dibayar'
            AND metode_bayar != 'COD' THEN 1 ELSE 0 END) AS belum_dibayar,
        SUM(CASE WHEN status_pembayaran = 'Refund Berhasil' THEN 1 ELSE 0 END) AS refund,
        COALESCE(SUM(CASE
            WHEN status_pembayaran = 'Berhasil' THEN total
            ELSE 0
        END), 0) AS total_pemasukan
    FROM pesanan
");

$stat = $statistik->fetch_assoc();

/* ==============================
   TOTAL DATA SESUAI FILTER
============================== */
$sqlJumlah = "
    SELECT COUNT(*) AS jumlah
    FROM pesanan p
    LEFT JOIN users u ON u.id = p.user_id
    $where
";

$stmtJumlah = $conn->prepare($sqlJumlah);

if ($tipe !== "") {
    $stmtJumlah->bind_param($tipe, ...$parameter);
}

$stmtJumlah->execute();
$totalData = $stmtJumlah->get_result()->fetch_assoc()["jumlah"];

$totalHalaman = max(1, (int)ceil($totalData / $batas));

/* ==============================
   AMBIL DAFTAR PEMBAYARAN
============================== */
$sql = "
    SELECT
        p.id,
        p.nomor_pesanan,
        p.nama_penerima,
        p.user_id,
        u.nama AS nama_user,
        p.metode_bayar,
        p.status_pembayaran,
        p.total,
        p.created_at,
        p.bukti_bayar,
        p.midtrans_order_id,
        p.midtrans_transaction_id,
        p.midtrans_transaction_status,
        p.midtrans_expiry_time,
        p.midtrans_va_number,
        p.midtrans_va_bank
    FROM pesanan p
    LEFT JOIN users u ON u.id = p.user_id
    $where
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

$tipeData = $tipe . "ii";
$parameterData = $parameter;
$parameterData[] = $batas;
$parameterData[] = $mulai;

$stmt->bind_param($tipeData, ...$parameterData);
$stmt->execute();

$dataPembayaran = $stmt->get_result();

/* ==============================
   DETAIL PEMBAYARAN
============================== */
$detail = null;

if (isset($_GET["detail"])) {
    $idDetail = (int)$_GET["detail"];

    $stmtDetail = $conn->prepare("
        SELECT
            p.*,
            u.nama AS nama_user
        FROM pesanan p
        LEFT JOIN users u ON u.id = p.user_id
        WHERE p.id = ?
        LIMIT 1
    ");

    $stmtDetail->bind_param("i", $idDetail);
    $stmtDetail->execute();

    $detail = $stmtDetail->get_result()->fetch_assoc();
}

/* ==============================
   URL PAGINATION
============================== */
function urlHalaman($nomor) {
    $params = $_GET;
    $params["halaman"] = $nomor;
    unset($params["detail"]);

    return "?" . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manajemen Pembayaran | Kue Subuh</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    min-height: 100%;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: 'Poppins', sans-serif;
    background: #f7f6f3;
    color: #25254a;
}

/* Sidebar dan isi halaman berada berdampingan */
.admin-layout {
    display: flex;
    align-items: stretch;
    width: 100%;
    min-height: 100vh;
}

.main-content {
    flex: 1;
    min-width: 0;
    width: calc(100% - 270px);
    margin-left: 0;
    padding: 30px;
    min-height: 100vh;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.page-header h1 {
    font-size: 25px;
    font-weight: 700;
}

.page-header p {
    font-size: 13px;
    color: #85859a;
    margin-top: 5px;
}

.header-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: #25254a;
    color: #e9c77b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 19px;
    border: 1px solid #eeece7;
    box-shadow: 0 3px 12px rgba(0,0,0,.025);
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.icon-navy { background: #eeeeF7; color: #25254a; }
.icon-green { background: #e5f6ed; color: #20965c; }
.icon-orange { background: #fff1df; color: #d58a28; }
.icon-red { background: #ffe9e9; color: #d84c4c; }
.icon-gold { background: #fff6df; color: #bb913a; }

.stat-card small {
    font-size: 11px;
    color: #85859a;
}

.stat-card h2 {
    font-size: 23px;
    margin-top: 5px;
    font-weight: 700;
}

.stat-card .nominal {
    font-size: 18px;
}

.panel {
    background: white;
    border: 1px solid #eeece7;
    border-radius: 16px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,.025);
}

.panel-title {
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 18px;
}

.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.filter-form input,
.filter-form select {
    height: 43px;
    border: 1px solid #e5e3df;
    border-radius: 9px;
    padding: 0 13px;
    font-family: inherit;
    font-size: 12px;
    outline: none;
    background: white;
}

.filter-form input {
    flex: 1;
    min-width: 200px;
}

.filter-form select {
    min-width: 160px;
}

.filter-form input:focus,
.filter-form select:focus {
    border-color: #b99b55;
}

.btn {
    height: 43px;
    padding: 0 17px;
    border: none;
    border-radius: 9px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.btn-primary {
    background: #25254a;
    color: white;
}

.btn-reset {
    background: #f1f0ed;
    color: #55556b;
}

.btn-detail {
    background: #eeeeF7;
    color: #25254a;
    padding: 8px 11px;
    font-size: 11px;
    border-radius: 7px;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

thead {
    background: #f8f7f4;
}

th {
    color: #77778c;
    font-size: 11px;
    font-weight: 600;
    padding: 14px 12px;
    text-align: left;
    white-space: nowrap;
}

td {
    border-bottom: 1px solid #f0efec;
    padding: 15px 12px;
    font-size: 12px;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fcfbf8;
}

.order-number {
    font-weight: 700;
    color: #25254a;
}

.customer-name {
    font-weight: 600;
}

.sub-text {
    display: block;
    color: #9999a8;
    font-size: 10px;
    margin-top: 4px;
}

.status-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 600;
    white-space: nowrap;
}

.berhasil { background: #e4f5eb; color: #208451; }
.menunggu { background: #fff1da; color: #b7791f; }
.refund { background: #e9e9f8; color: #5555a0; }
.cod { background: #e6f0ff; color: #3266a5; }
.lainnya { background: #f0efed; color: #666; }

.empty {
    text-align: center;
    padding: 50px 15px;
    color: #999;
}

.empty i {
    font-size: 35px;
    margin-bottom: 12px;
}

.pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 20px;
    font-size: 11px;
    color: #888;
}

.page-links {
    display: flex;
    gap: 6px;
}

.page-links a {
    padding: 8px 12px;
    background: #f3f2ef;
    color: #555;
    text-decoration: none;
    border-radius: 7px;
}

.page-links a.active {
    background: #25254a;
    color: white;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.detail-item {
    background: #faf9f6;
    border-radius: 10px;
    padding: 14px;
}

.detail-item small {
    color: #999;
    font-size: 10px;
    display: block;
    margin-bottom: 6px;
}

.detail-item strong {
    font-size: 13px;
    overflow-wrap: anywhere;
}

.bukti {
    max-width: 100%;
    width: 400px;
    border-radius: 12px;
    border: 1px solid #eee;
    margin-top: 12px;
}

.back-link {
    display: inline-block;
    color: #25254a;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 15px;
}

@media(max-width:1200px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media(max-width:900px) {
    .main-content {
        padding: 20px 15px;
    }
}

@media(max-width:768px) {
    .admin-layout {
        display: block;
    }

    .main-content {
        width: 100%;
        min-height: auto;
        padding: 20px 15px;
    }
}

@media(max-width:600px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .stat-card {
        padding: 14px;
    }

    .stat-card h2 {
        font-size: 19px;
    }

    .stat-card .nominal {
        font-size: 15px;
    }

    .panel {
        padding: 15px;
    }

    .detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

<?php
if (file_exists(__DIR__ . "/sidebar.php")) {
    include __DIR__ . "/sidebar.php";
}
?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Manajemen Pembayaran</h1>
            <p>Kelola dan pantau seluruh transaksi pembayaran Kue Subuh.</p>
        </div>

        <div class="header-icon">
            <i class="fa-solid fa-wallet"></i>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Transaksi</small>
                <div class="stat-icon icon-navy">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
            <h2><?= number_format((int)$stat["total_transaksi"]) ?></h2>
            <small>Seluruh pesanan</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Pembayaran Berhasil</small>
                <div class="stat-icon icon-green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <h2><?= number_format((int)$stat["berhasil"]) ?></h2>
            <small>Transaksi berhasil</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Belum Dibayar</small>
                <div class="stat-icon icon-orange">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>
            <h2><?= number_format((int)$stat["belum_dibayar"]) ?></h2>
            <small>Di luar transaksi COD</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Refund Berhasil</small>
                <div class="stat-icon icon-red">
                    <i class="fa-solid fa-rotate-left"></i>
                </div>
            </div>
            <h2><?= number_format((int)$stat["refund"]) ?></h2>
            <small>Transaksi dikembalikan</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <small>Total Pembayaran Berhasil</small>
                <div class="stat-icon icon-gold">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
            </div>
            <h2 class="nominal"><?= rupiahBayar($stat["total_pemasukan"]) ?></h2>
            <small>Akumulasi transaksi berstatus Berhasil</small>
        </div>

    </div>

    <!-- DETAIL PEMBAYARAN -->
    <?php if ($detail): ?>

        <div class="panel">

            <a href="pembayaran.php" class="back-link">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke daftar pembayaran
            </a>

            <h3 class="panel-title">
                Detail Pembayaran #<?= amanBayar($detail["nomor_pesanan"]) ?>
            </h3>

            <div class="detail-grid">

                <div class="detail-item">
                    <small>Nomor Pesanan</small>
                    <strong><?= amanBayar($detail["nomor_pesanan"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Nama Pelanggan</small>
                    <strong><?= amanBayar($detail["nama_penerima"] ?: $detail["nama_user"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Metode Pembayaran</small>
                    <strong><?= amanBayar($detail["metode_bayar"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Status Pembayaran</small>
                    <?= badgePembayaran($detail["status_pembayaran"], $detail["metode_bayar"]) ?>
                </div>

                <div class="detail-item">
                    <small>Total Pembayaran</small>
                    <strong><?= rupiahBayar($detail["total"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Tanggal Transaksi</small>
                    <strong><?= tanggalBayar($detail["created_at"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Status Pesanan</small>
                    <strong><?= amanBayar($detail["status"]) ?></strong>
                </div>

                <div class="detail-item">
                    <small>Nomor Telepon</small>
                    <strong><?= amanBayar($detail["no_hp"] ?: "-") ?></strong>
                </div>

                <div class="detail-item">
                    <small>ID Order Midtrans</small>
                    <strong><?= amanBayar($detail["midtrans_order_id"] ?: "-") ?></strong>
                </div>

                <div class="detail-item">
                    <small>ID Transaksi Midtrans</small>
                    <strong><?= amanBayar($detail["midtrans_transaction_id"] ?: "-") ?></strong>
                </div>

                <div class="detail-item">
                    <small>Status Transaksi Midtrans</small>
                    <strong><?= amanBayar($detail["midtrans_transaction_status"] ?: "-") ?></strong>
                </div>

                <div class="detail-item">
                    <small>Nomor Virtual Account</small>
                    <strong>
                        <?= amanBayar($detail["midtrans_va_bank"] ?: "") ?>
                        <?= amanBayar($detail["midtrans_va_number"] ?: "-") ?>
                    </strong>
                </div>

                <div class="detail-item">
                    <small>Batas Pembayaran</small>
                    <strong><?= tanggalBayar($detail["midtrans_expiry_time"]) ?></strong>
                </div>

            </div>

            <?php if (!empty($detail["bukti_bayar"])): ?>

                <div style="margin-top:25px;">
                    <h4 style="font-size:14px;">Bukti Pembayaran</h4>

                    <?php
                    $namaBukti = basename($detail["bukti_bayar"]);
                    $pathBukti = "../uploads/bukti_pembayaran/" . rawurlencode($namaBukti);
                    ?>

                    <a href="<?= amanBayar($pathBukti) ?>" target="_blank">
                        <img src="<?= amanBayar($pathBukti) ?>"
                             class="bukti"
                             alt="Bukti pembayaran">
                    </a>
                </div>

            <?php else: ?>

                <p style="margin-top:22px;font-size:12px;color:#999;">
                    <i class="fa-solid fa-circle-info"></i>
                    Tidak ada bukti transfer yang diunggah.
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- DAFTAR PEMBAYARAN -->
    <div class="panel">

        <h3 class="panel-title">
            <i class="fa-solid fa-list" style="color:#b99b55;margin-right:7px;"></i>
            Daftar Transaksi Pembayaran
        </h3>

        <form method="GET" class="filter-form">

            <input
                type="text"
                name="cari"
                placeholder="Cari nomor pesanan atau nama pelanggan..."
                value="<?= amanBayar($cari) ?>"
            >

            <select name="metode">
                <option value="">Semua Metode</option>

                <?php
                $metodeList = [
                    "Transfer Bank",
                    "QRIS",
                    "COD",
                    "Virtual Account BCA"
                ];

                foreach ($metodeList as $metode):
                ?>
                    <option value="<?= amanBayar($metode) ?>"
                        <?= $filterMetode === $metode ? "selected" : "" ?>>
                        <?= amanBayar($metode) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select name="status">
                <option value="">Semua Status</option>

                <?php
                $statusList = [
                    "Belum Dibayar",
                    "Berhasil",
                    "Refund Berhasil"
                ];

                foreach ($statusList as $status):
                ?>
                    <option value="<?= amanBayar($status) ?>"
                        <?= $filterStatus === $status ? "selected" : "" ?>>
                        <?= amanBayar($status) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Cari
            </button>

            <a href="pembayaran.php" class="btn btn-reset">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>

        </form>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NO. PESANAN</th>
                        <th>PELANGGAN</th>
                        <th>METODE</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                        <th>TANGGAL</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($dataPembayaran->num_rows > 0): ?>

                    <?php $no = $mulai + 1; ?>

                    <?php while ($row = $dataPembayaran->fetch_assoc()): ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <span class="order-number">
                                    #<?= amanBayar($row["nomor_pesanan"] ?: $row["id"]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="customer-name">
                                    <?= amanBayar($row["nama_penerima"] ?: ($row["nama_user"] ?: "Pelanggan")) ?>
                                </span>
                                <span class="sub-text">
                                    ID User: <?= (int)$row["user_id"] ?>
                                </span>
                            </td>

                            <td><?= amanBayar($row["metode_bayar"]) ?></td>

                            <td>
                                <strong><?= rupiahBayar($row["total"]) ?></strong>
                            </td>

                            <td>
                                <?= badgePembayaran(
                                    $row["status_pembayaran"],
                                    $row["metode_bayar"]
                                ) ?>
                            </td>

                            <td>
                                <?= tanggalBayar($row["created_at"]) ?>
                            </td>

                            <td>
                                <a href="?detail=<?= (int)$row["id"] ?>"
                                   class="btn btn-detail">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">
                            <div class="empty">
                                <i class="fa-solid fa-wallet"></i>
                                <p>Belum ada transaksi pembayaran ditemukan.</p>
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- PAGINATION -->
        <div class="pagination">

            <span>
                Menampilkan
                <?= $totalData > 0 ? $mulai + 1 : 0 ?>
                -
                <?= min($mulai + $batas, $totalData) ?>
                dari <?= number_format($totalData) ?> transaksi
            </span>

            <div class="page-links">

                <?php if ($halaman > 1): ?>
                    <a href="<?= amanBayar(urlHalaman($halaman - 1)) ?>">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                <?php endif; ?>

                <?php for (
                    $i = max(1, $halaman - 2);
                    $i <= min($totalHalaman, $halaman + 2);
                    $i++
                ): ?>

                    <a href="<?= amanBayar(urlHalaman($i)) ?>"
                       class="<?= $i === $halaman ? "active" : "" ?>">
                        <?= $i ?>
                    </a>

                <?php endfor; ?>

                <?php if ($halaman < $totalHalaman): ?>
                    <a href="<?= amanBayar(urlHalaman($halaman + 1)) ?>">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                <?php endif; ?>

            </div>

        </div>

    </div>

</main>

</div>

</body>
</html>
