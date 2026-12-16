
<?php
session_start();
require "../koneksi.php";

/* CEK ADMIN */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

function aman($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

function formatRupiah($nilai) {
    return "Rp " . number_format((int)$nilai, 0, ",", ".");
}

/* SEARCH & FILTER */
$cari = trim($_GET["cari"] ?? "");
$status = trim($_GET["status"] ?? "");

$sql = "SELECT * FROM pesanan WHERE 1=1";

if ($cari !== "") {
    $cariSQL = $conn->real_escape_string($cari);
    $sql .= " AND (
        nama_penerima LIKE '%$cariSQL%'
        OR nomor_pesanan LIKE '%$cariSQL%'
        OR nomor_resi LIKE '%$cariSQL%'
    )";
}

if ($status !== "") {
    $statusSQL = $conn->real_escape_string($status);
    $sql .= " AND status = '$statusSQL'";
}

$sql .= " ORDER BY created_at DESC, id DESC";
$data = $conn->query($sql);

if (!$data) {
    die("Gagal mengambil data pesanan: " . $conn->error);
}

/* STATISTIK */
$total = $conn->query("SELECT COUNT(*) AS total FROM pesanan")->fetch_assoc()["total"];
$menunggu = $conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status = 'Menunggu Pembayaran'")->fetch_assoc()["total"];
$diproses = $conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status = 'Diproses'")->fetch_assoc()["total"];
$selesai = $conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status = 'Selesai'")->fetch_assoc()["total"];
$dibatalkan = $conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status = 'Dibatalkan'")->fetch_assoc()["total"];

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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan - Admin Kue Subuh</title>
<link rel="stylesheet" href="../assets/style.css">

<style>
.info-pengiriman {
    min-width: 150px;
    line-height: 1.6;
}
.info-pengiriman small {
    display: block;
    color: #777;
}
.status-pengiriman {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #f1eee8;
    color: #65563d;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.resi-pesanan {
    display: block;
    margin-top: 5px;
    font-size: 11px;
    color: #25254A;
    font-weight: 600;
    word-break: break-word;
}
.ongkir-info {
    font-size: 12px;
    color: #777;
    margin-top: 4px;
}
.table {
    min-width: 1100px;
}
.table-wrapper {
    width: 100%;
    overflow-x: auto;
}
.aksi-area {
    min-width: 200px;
}
.aksi-form {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 8px;
}
.status-select {
    width: 155px;
    min-width: 135px;
    max-width: 160px;
    padding: 9px;
    border: 1px solid #ddd;
    border-radius: 9px;
    background: white;
    font-size: 13px;
}
.btn-save {
    min-width: 42px;
    height: 38px;
    border: none;
    border-radius: 8px;
    background: #a77d35;
    color: white;
    font-size: 19px;
    font-weight: bold;
    cursor: pointer;
}
.btn-save:hover {
    background: #89652b;
}
.btn-detail {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
    height: 38px;
    border-radius: 8px;
    background: #f1eee8;
    color: #25254A;
    text-decoration: none;
}
.btn-detail:hover {
    background: #e6dfd2;
}
.label-aksi {
    display: block;
    margin: 3px 0 5px;
    color: #777;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
}
.label-pickup {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    background: #fff4dc;
    color: #8a6422;
    font-size: 11px;
    font-weight: 600;
}
.label-kurir {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 6px;
    background: #edf1fb;
    color: #344b80;
    font-size: 11px;
    font-weight: 600;
}
.option-batal {
    color: #b42318;
    font-weight: bold;
}
@media(max-width: 750px) {
    .table {
        min-width: 1100px;
    }
}
</style>
</head>

<body>
<div class="admin">
<?php include "sidebar.php"; ?>

<main class="content">

<div class="page-header-admin">
    <div>
        <h1>Pesanan</h1>
        <p>Kelola pesanan dan pengiriman pelanggan Kue Subuh</p>
    </div>
</div>

<div class="order-stats">
    <div class="order-card total">
        <span>Total Pesanan</span>
        <h2><?= (int)$total ?></h2>
    </div>
    <div class="order-card wait">
        <span>Menunggu Bayar</span>
        <h2><?= (int)$menunggu ?></h2>
    </div>
    <div class="order-card process">
        <span>Diproses</span>
        <h2><?= (int)$diproses ?></h2>
    </div>
    <div class="order-card done">
        <span>Selesai</span>
        <h2><?= (int)$selesai ?></h2>
    </div>
    <div class="order-card cancel">
        <span>Dibatalkan</span>
        <h2><?= (int)$dibatalkan ?></h2>
    </div>
</div>

<div class="admin-card">

<form method="GET" class="order-toolbar">
    <input
        type="text"
        name="cari"
        placeholder="🔍 Cari nama / nomor pesanan / resi"
        value="<?= aman($cari) ?>"
    >

    <select name="status">
        <option value="">Semua Status</option>
        <?php foreach ($list as $s): ?>
            <option value="<?= aman($s) ?>" <?= ($status === $s) ? "selected" : "" ?>>
                <?= aman($s) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn-filter">Cari</button>
    <a href="pesanan.php" class="btn-filter" style="text-decoration:none;">Reset</a>
</form>

<div class="table-wrapper">
<table class="table">
<tr>
    <th>No</th>
    <th>Pelanggan</th>
    <th>Pembayaran</th>
    <th>Kurir</th>
    <th>Ongkir</th>
    <th>Total</th>
    <th>Status Pesanan</th>
    <th>Pengiriman</th>
    <th>Aksi</th>
</tr>

<?php if ($data->num_rows > 0): ?>
<?php while ($p = $data->fetch_assoc()): ?>

<?php
$kurir = trim($p["kurir"] ?? "");
$isPickup = ($kurir === "Ambil di Tempat");

$statusKirim = trim($p["status_pengiriman"] ?? "");
if ($statusKirim === "") {
    $statusKirim = "Belum Diproses";
}

if ($isPickup) {
    $listPengiriman = [
        "Belum Diproses",
        "Siap Diambil",
        "Sudah Diambil"
    ];
} else {
    $listPengiriman = [
        "Belum Diproses",
        "Diproses",
        "Dikirim",
        "Diterima",
        "Gagal Dikirim"
    ];
}

if (!in_array($statusKirim, $listPengiriman, true)) {
    $statusKirim = "Belum Diproses";
}

$class = "menunggu";
switch ($p["status"]) {
    case "Menunggu Verifikasi":
        $class = "verifikasi";
        break;
    case "Diproses":
        $class = "diproses";
        break;
    case "Diantar":
        $class = "diantar";
        break;
    case "Selesai":
        $class = "selesai";
        break;
    case "Dibatalkan":
        $class = "dibatalkan";
        break;
}

$bisaDibatalkan = !in_array(
    $p["status"],
    ["Selesai", "Dibatalkan"],
    true
);
?>

<tr>
    <td><strong>#<?= aman($p["nomor_pesanan"]) ?></strong></td>

    <td>
        <strong><?= aman($p["nama_penerima"]) ?></strong>
        <br>
        <small><?= aman($p["no_hp"]) ?></small>
    </td>

    <td><?= aman($p["metode_bayar"]) ?></td>

    <td>
        <?php if ($isPickup): ?>
            <span class="label-pickup">🏪 Ambil di Tempat</span>
        <?php elseif ($kurir === "Delivery"): ?>
            <span class="label-kurir">🚚 Delivery</span>
        <?php elseif ($kurir === "SPX" || $kurir === "SPX Express"): ?>
            <span class="label-kurir">📦 SPX Express</span>
        <?php else: ?>
            <?= aman($kurir ?: "-") ?>
        <?php endif; ?>

        <div class="ongkir-info">
            Jarak: <?= (int)($p["jarak"] ?? 0) ?> km
        </div>
    </td>

    <td>
        <strong><?= formatRupiah($p["ongkir"] ?? 0) ?></strong>
        <?php if ((int)($p["diskon"] ?? 0) > 0): ?>
            <div class="ongkir-info">
                Diskon: <?= formatRupiah($p["diskon"]) ?>
            </div>
        <?php endif; ?>
    </td>

    <td><strong><?= formatRupiah($p["total"]) ?></strong></td>

    <td>
        <span class="status <?= aman($class) ?>">
            <?= aman($p["status"]) ?>
        </span>
    </td>

    <td>
        <div class="info-pengiriman">
            <span class="status-pengiriman">
                <?= aman($statusKirim) ?>
            </span>

            <?php if (!empty($p["estimasi_pengiriman"])): ?>
                <small>Estimasi: <?= aman($p["estimasi_pengiriman"]) ?></small>
            <?php endif; ?>

            <?php if (!empty($p["nomor_resi"])): ?>
                <span class="resi-pesanan">
                    Resi: <?= aman($p["nomor_resi"]) ?>
                </span>
            <?php endif; ?>

            <?php if (!empty($p["tanggal_dikirim"])): ?>
                <small>
                    Dikirim:
                    <?= date("d/m/Y H:i", strtotime($p["tanggal_dikirim"])) ?>
                </small>
            <?php endif; ?>

            <?php if (!empty($p["tanggal_diterima"])): ?>
                <small>
                    Diterima:
                    <?= date("d/m/Y H:i", strtotime($p["tanggal_diterima"])) ?>
                </small>
            <?php endif; ?>
        </div>
    </td>

    <td>
        <div class="aksi-area">

            <span class="label-aksi">
                <?= $isPickup ? "Status Pengambilan" : "Status Pengiriman" ?>
            </span>

            <form
                action="update_pengiriman.php"
                method="POST"
                class="aksi-form"
                onsubmit="return konfirmasiAksi(this);"
            >
                <input type="hidden" name="pesanan_id" value="<?= (int)$p["id"] ?>">
                <input type="hidden" name="nomor_resi" value="<?= aman($p["nomor_resi"] ?? "") ?>">
                <input type="hidden" name="redirect" value="pesanan">

                <select name="status_pengiriman" class="status-select" required>
                    <?php foreach ($listPengiriman as $sk): ?>
                        <option value="<?= aman($sk) ?>" <?= ($statusKirim === $sk) ? "selected" : "" ?>>
                            <?= aman($sk) ?>
                        </option>
                    <?php endforeach; ?>

                    <?php if ($bisaDibatalkan): ?>
                        <option value="Batalkan Pesanan" class="option-batal">
                            ⛔ Batalkan Pesanan
                        </option>
                    <?php endif; ?>
                </select>

                <button type="submit" class="btn-save" title="Simpan">✓</button>
            </form>

            <a
                href="detail_pesanan.php?id=<?= (int)$p["id"] ?>"
                class="btn-detail"
                title="Lihat detail pesanan"
            >👁</a>
        </div>
    </td>
</tr>

<?php endwhile; ?>
<?php else: ?>
<tr>
    <td colspan="9" style="text-align:center;padding:25px;">
        Belum ada pesanan yang sesuai dengan pencarian atau filter.
    </td>
</tr>
<?php endif; ?>

</table>
</div>

<p style="margin-top:15px;color:#777;">
    Menampilkan <?= $data->num_rows ?> pesanan.
</p>

</div>
</main>
</div>

<script>
function konfirmasiAksi(form) {
    const pilihan = form.querySelector('[name="status_pengiriman"]').value;

    if (pilihan === "Batalkan Pesanan") {
        return confirm(
            "Yakin ingin membatalkan pesanan ini?\n\n" +
            "Jika pembayaran QRIS sudah berhasil, status pembayaran akan menjadi Menunggu Refund."
        );
    }

    return true;
}
</script>

</body>
</html>
