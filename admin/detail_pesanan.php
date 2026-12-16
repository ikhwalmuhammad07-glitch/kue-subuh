
<?php
session_start();
require "../koneksi.php";

/* CEK HAK AKSES ADMIN */
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

/* FUNGSI BANTU */
function aman($data) {
    return htmlspecialchars((string)($data ?? ""), ENT_QUOTES, "UTF-8");
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

/* ID PESANAN */
$id = (int)($_GET["id"] ?? $_POST["id"] ?? 0);

if ($id <= 0) {
    die("ID pesanan tidak valid.");
}

/*
|--------------------------------------------------------------------------
| PROSES PERUBAHAN STATUS REFUND
|--------------------------------------------------------------------------
| Proses uang tetap dilakukan manual melalui dashboard Midtrans.
| Halaman ini hanya memperbarui status pembayaran di website.
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["aksi_refund"])) {

    $aksiRefund = trim($_POST["aksi_refund"]);

    $stmtCek = $conn->prepare("
        SELECT status, status_pembayaran
        FROM pesanan
        WHERE id = ?
        LIMIT 1
    ");

    if (!$stmtCek) {
        die("Gagal memeriksa pesanan: " . $conn->error);
    }

    $stmtCek->bind_param("i", $id);
    $stmtCek->execute();
    $dataRefund = $stmtCek->get_result()->fetch_assoc();
    $stmtCek->close();

    if (!$dataRefund) {
        die("Pesanan tidak ditemukan.");
    }

    if ($dataRefund["status"] !== "Dibatalkan") {
        die("Refund hanya dapat dikelola untuk pesanan yang sudah dibatalkan.");
    }

    $statusLama = $dataRefund["status_pembayaran"];

    if (
        $aksiRefund === "proses" &&
        $statusLama === "Menunggu Refund"
    ) {
        $statusBaru = "Refund Diproses";
    } elseif (
        $aksiRefund === "berhasil" &&
        $statusLama === "Refund Diproses"
    ) {
        $statusBaru = "Refund Berhasil";
    } else {
        die("Perubahan status refund tidak valid.");
    }

    $updateRefund = $conn->prepare("
        UPDATE pesanan
        SET status_pembayaran = ?
        WHERE id = ?
          AND status = 'Dibatalkan'
          AND status_pembayaran = ?
    ");

    if (!$updateRefund) {
        die("Gagal menyiapkan perubahan refund: " . $conn->error);
    }

    $updateRefund->bind_param(
        "sis",
        $statusBaru,
        $id,
        $statusLama
    );

    if (!$updateRefund->execute()) {
        die("Gagal memperbarui refund: " . $updateRefund->error);
    }

    $berhasil = $updateRefund->affected_rows;
    $updateRefund->close();

    if ($berhasil <= 0) {
        die("Status refund tidak berubah. Silakan muat ulang halaman.");
    }

    header("Location: detail_pesanan.php?id=" . $id . "&refund=berhasil");
    exit;
}

/* AMBIL DATA PESANAN */
$stmt = $conn->prepare("SELECT * FROM pesanan WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

/* AMBIL DETAIL PRODUK */
$detail = $conn->prepare("
    SELECT d.*, p.nama, p.gambar
    FROM detail_pesanan d
    JOIN produk p ON d.produk_id = p.id
    WHERE d.pesanan_id = ?
");

$detail->bind_param("i", $id);
$detail->execute();
$items = $detail->get_result();

/* HITUNG SUBTOTAL */
$subtotal = 0;

while ($item = $items->fetch_assoc()) {
    $subtotal += (float)$item["subtotal"];
}

$items->data_seek(0);

/* DATA PENGIRIMAN */
$statusPengiriman = $pesanan["status_pengiriman"] ?: "Belum Diproses";

/* PILIHAN STATUS BERDASARKAN KURIR */
if (trim($pesanan["kurir"] ?? "") === "Ambil di Tempat") {
    $daftarStatusPengiriman = [
        "Belum Diproses",
        "Siap Diambil",
        "Sudah Diambil"
    ];
} else {
    $daftarStatusPengiriman = [
        "Belum Diproses",
        "Diproses",
        "Dikirim",
        "Diterima",
        "Gagal Dikirim"
    ];
}

/* ONGKIR DAN DISKON */
$ongkir = (float)($pesanan["ongkir"] ?? 0);
$diskon = (float)($pesanan["diskon"] ?? 0);

/* STATUS PEMBAYARAN */
$statusPembayaran = trim($pesanan["status_pembayaran"] ?? "Belum Dibayar");
$statusPesanan = trim($pesanan["status"] ?? "");

$isPesananDibatalkan = ($statusPesanan === "Dibatalkan");
$isMenungguRefund = ($statusPembayaran === "Menunggu Refund");
$isRefundDiproses = ($statusPembayaran === "Refund Diproses");
$isRefundBerhasil = ($statusPembayaran === "Refund Berhasil");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Detail Pesanan</title>

<link rel="stylesheet" href="../assets/style.css">

<style>
.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.detail-box,
.pengiriman-box {
    background: #fff;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.detail-box h3,
.pengiriman-box h2 {
    color: #25254A;
    margin-top: 0;
    margin-bottom: 16px;
}

.detail-box p {
    margin: 9px 0;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.admin-card {
    background: #fff;
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 25px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 14px 0;
    border-bottom: 1px solid #eee;
}

.detail-item img {
    width: 75px;
    height: 75px;
    object-fit: cover;
    border-radius: 10px;
}

.item-info {
    flex: 1;
    min-width: 0;
}

.item-info h4 {
    margin: 0 0 7px;
    color: #25254A;
}

.item-info small {
    color: #777;
}

.detail-item strong {
    white-space: nowrap;
}

.rincian-total {
    max-width: 400px;
    margin-left: auto;
    padding-top: 15px;
}

.rincian-total .baris {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin: 10px 0;
}

.detail-total {
    border-top: 1px solid #ddd;
    margin-top: 15px;
    padding-top: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.detail-total h2 {
    color: #25254A;
    margin: 0;
}

.pengiriman-box {
    margin-bottom: 25px;
}

.form-pengiriman {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

.form-pengiriman .form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-pengiriman label {
    font-weight: 600;
    color: #25254A;
}

.form-pengiriman input,
.form-pengiriman select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
}

.form-pengiriman .full {
    grid-column: 1 / -1;
}

.btn-simpan-pengiriman {
    background: #25254A;
    color: #fff;
    border: none;
    padding: 12px 22px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.btn-simpan-pengiriman:hover {
    background: #3b3b70;
}

.info-tanggal {
    background: #FAF8F5;
    padding: 14px;
    border-radius: 9px;
    margin-top: 18px;
    line-height: 1.8;
}

.pesan-pengiriman,
.pesan-refund {
    padding: 13px 16px;
    background: #edf8ef;
    color: #246b35;
    border-radius: 8px;
    margin-bottom: 20px;
}

.info-metode {
    background: #FAF8F5;
    padding: 12px 15px;
    border-radius: 8px;
    margin-bottom: 18px;
    color: #555;
    font-size: 14px;
}

/* AREA REFUND */
.refund-box {
    background: #fff;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
    border-left: 5px solid #a77d35;
}

.refund-box h2 {
    color: #25254A;
    margin-top: 0;
}

.refund-status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    background: #fff4dc;
    color: #8a6422;
    font-size: 13px;
    font-weight: 700;
}

.refund-info {
    background: #FAF8F5;
    padding: 15px;
    border-radius: 9px;
    margin: 15px 0;
    line-height: 1.7;
    color: #555;
}

.btn-refund {
    display: inline-block;
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    background: #25254A;
    color: white;
    font-weight: 600;
    cursor: pointer;
}

.btn-refund:hover {
    background: #3b3b70;
}

.btn-refund-selesai {
    background: #287a45;
}

.refund-berhasil {
    background: #edf8ef;
    color: #246b35;
    padding: 15px;
    border-radius: 9px;
    line-height: 1.7;
}

.refund-perhatian {
    color: #8a6422;
    font-size: 13px;
    line-height: 1.6;
}

@media(max-width: 750px) {
    .detail-grid,
    .form-pengiriman {
        grid-template-columns: 1fr;
    }

    .form-pengiriman .full {
        grid-column: auto;
    }

    .detail-item {
        flex-wrap: wrap;
    }

    .detail-item strong {
        width: 100%;
        text-align: right;
    }

    .detail-total {
        align-items: flex-start;
        flex-direction: column;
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
                <h1>Detail Pesanan #<?= aman($pesanan["nomor_pesanan"]) ?></h1>
                <p><?= date("d M Y H:i", strtotime($pesanan["created_at"])) ?></p>
            </div>

            <a href="pesanan.php" class="btn-back">← Kembali</a>
        </div>

        <?php if (isset($_GET["pengiriman"]) && $_GET["pengiriman"] === "berhasil"): ?>
            <div class="pesan-pengiriman">
                Data pengiriman berhasil diperbarui.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET["refund"]) && $_GET["refund"] === "berhasil"): ?>
            <div class="pesan-refund">
                Status refund berhasil diperbarui.
            </div>
        <?php endif; ?>

        <!-- INFORMASI PELANGGAN DAN PESANAN -->
        <div class="detail-grid">

            <div class="detail-box">
                <h3>👤 Pelanggan</h3>

                <p><b><?= aman($pesanan["nama_penerima"]) ?></b></p>
                <p><?= aman($pesanan["no_hp"]) ?></p>
                <p><?= aman($pesanan["alamat"]) ?></p>
            </div>

            <div class="detail-box">
                <h3>📦 Informasi Pesanan</h3>

                <p><b>Status Pesanan:</b> <?= aman($pesanan["status"]) ?></p>
                <p><b>Kurir:</b> <?= aman($pesanan["kurir"]) ?></p>
                <p><b>Jarak:</b> <?= aman($pesanan["jarak"]) ?> km</p>
                <p><b>Metode Pembayaran:</b> <?= aman($pesanan["metode_bayar"]) ?></p>
                <p><b>Status Pembayaran:</b> <?= aman($statusPembayaran) ?></p>
                <p><b>Estimasi:</b> <?= aman($pesanan["estimasi_pengiriman"] ?: "-") ?></p>
            </div>

        </div>

        <!-- MANAJEMEN REFUND -->
        <?php if ($isPesananDibatalkan && ($isMenungguRefund || $isRefundDiproses || $isRefundBerhasil)): ?>

            <div class="refund-box">

                <h2>💰 Pengelolaan Refund</h2>

                <p>
                    Status Pembayaran:
                    <span class="refund-status">
                        <?= aman($statusPembayaran) ?>
                    </span>
                </p>

                <p><b>Metode Pembayaran:</b> <?= aman($pesanan["metode_bayar"]) ?></p>
                <p><b>Jumlah Pembayaran:</b> <?= rupiah($pesanan["total"]) ?></p>

                <?php if ($isMenungguRefund): ?>

                    <div class="refund-info">
                        Pelanggan sudah membayar pesanan yang dibatalkan.
                        Admin perlu memproses pengembalian dana melalui dashboard Midtrans terlebih dahulu.
                    </div>

                    <p class="refund-perhatian">
                        Setelah refund benar-benar diajukan melalui Midtrans,
                        klik tombol berikut untuk memperbarui statusnya.
                    </p>

                    <form method="POST" onsubmit="return confirm('Apakah refund sudah mulai diproses melalui Midtrans?');">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="aksi_refund" value="proses">

                        <button type="submit" class="btn-refund">
                            Tandai Refund Diproses
                        </button>
                    </form>

                <?php elseif ($isRefundDiproses): ?>

                    <div class="refund-info">
                        Refund sedang diproses. Pastikan dana benar-benar sudah dikembalikan
                        ke pelanggan melalui Midtrans sebelum menandainya berhasil.
                    </div>

                    <form method="POST" onsubmit="return confirm('Apakah dana refund sudah benar-benar berhasil dikembalikan kepada pelanggan?');">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="aksi_refund" value="berhasil">

                        <button type="submit" class="btn-refund btn-refund-selesai">
                            Tandai Refund Berhasil
                        </button>
                    </form>

                <?php elseif ($isRefundBerhasil): ?>

                    <div class="refund-berhasil">
                        <b>✓ Refund Berhasil</b><br>
                        Status pembayaran sudah ditandai berhasil dikembalikan.
                    </div>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- ITEM PESANAN -->
        <div class="admin-card">

            <h2>Item Pesanan</h2>

            <?php if ($items->num_rows > 0): ?>

                <?php while ($i = $items->fetch_assoc()): ?>

                    <div class="detail-item">

                        <img
                            src="../assets/<?= aman($i["gambar"]) ?>"
                            alt="<?= aman($i["nama"]) ?>"
                        >

                        <div class="item-info">
                            <h4><?= aman($i["nama"]) ?></h4>

                            <small>
                                <?= aman($i["qty"]) ?> × <?= rupiah($i["harga"]) ?>
                            </small>
                        </div>

                        <strong><?= rupiah($i["subtotal"]) ?></strong>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>Belum ada detail produk.</p>

            <?php endif; ?>

            <div class="rincian-total">

                <div class="baris">
                    <span>Subtotal Produk</span>
                    <b><?= rupiah($subtotal) ?></b>
                </div>

                <div class="baris">
                    <span>Ongkos Kirim</span>
                    <b><?= rupiah($ongkir) ?></b>
                </div>

                <div class="baris">
                    <span>Diskon</span>
                    <b>- <?= rupiah($diskon) ?></b>
                </div>

                <div class="detail-total">
                    <span><b>Total Pembayaran</b></span>
                    <h2><?= rupiah($pesanan["total"]) ?></h2>
                </div>

            </div>

        </div>

        <!-- MANAJEMEN PENGIRIMAN -->
        <div class="pengiriman-box">

            <h2>🚚 Manajemen Pengiriman</h2>

            <div class="info-metode">
                <?php if (trim($pesanan["kurir"] ?? "") === "Ambil di Tempat"): ?>
                    🏪 Pesanan ini menggunakan metode Ambil di Tempat.
                    Status akan mengikuti proses pengambilan oleh pelanggan.
                <?php else: ?>
                    🚚 Pesanan ini menggunakan layanan pengiriman kurir.
                    Admin dapat memperbarui status dan nomor resi.
                <?php endif; ?>
            </div>

            <?php if (!$isPesananDibatalkan && $statusPesanan !== "Selesai"): ?>

                <form action="update_pengiriman.php" method="POST">

                    <input type="hidden" name="pesanan_id" value="<?= $id ?>">

                    <div class="form-pengiriman">

                        <div class="form-group">
                            <label for="nomor_resi">Nomor Resi</label>

                            <input
                                type="text"
                                id="nomor_resi"
                                name="nomor_resi"
                                value="<?= aman($pesanan["nomor_resi"]) ?>"
                                placeholder="Masukkan nomor resi jika tersedia"
                                maxlength="100"
                            >
                        </div>

                        <div class="form-group">
                            <label for="status_pengiriman">Status Pengiriman</label>

                            <select name="status_pengiriman" id="status_pengiriman" required>
                                <?php foreach ($daftarStatusPengiriman as $status): ?>
                                    <option
                                        value="<?= aman($status) ?>"
                                        <?= $statusPengiriman === $status ? "selected" : "" ?>
                                    >
                                        <?= aman($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group full">
                            <button type="submit" class="btn-simpan-pengiriman">
                                Simpan Pengiriman
                            </button>
                        </div>

                    </div>

                </form>

            <?php else: ?>

                <div class="info-metode">
                    Pengiriman tidak dapat diubah karena pesanan sudah
                    <?= aman($statusPesanan) ?>.
                </div>

            <?php endif; ?>

            <div class="info-tanggal">

                <b>Riwayat Pengiriman</b><br>

                Tanggal Dikirim:
                <?= !empty($pesanan["tanggal_dikirim"])
                    ? date("d M Y H:i", strtotime($pesanan["tanggal_dikirim"]))
                    : "Belum dikirim" ?>

                <br>

                Tanggal Diterima:
                <?= !empty($pesanan["tanggal_diterima"])
                    ? date("d M Y H:i", strtotime($pesanan["tanggal_diterima"]))
                    : "Belum diterima" ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>
