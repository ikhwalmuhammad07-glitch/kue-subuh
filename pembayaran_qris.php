<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "functions.php";
require_once "koneksi.php";
require_once "midtrans_config.php";

/* =========================
   CEK LOGIN
========================= */
if (!isset($_SESSION["user"]["id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];
$id = (int) ($_GET["id"] ?? 0);

/* =========================
   AMBIL DATA PESANAN
========================= */
$stmt = $conn->prepare(
    "SELECT * FROM pesanan WHERE id = ? AND user_id = ? LIMIT 1"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit;
}

if (strtoupper(trim($pesanan["metode_bayar"])) !== "QRIS") {
    header("Location: pesanan_saya.php");
    exit;
}

/* =========================
   CEK STATUS PEMBAYARAN
========================= */
$statusPesanan = strtolower(trim($pesanan["status"] ?? ""));
$statusMidtrans = strtolower(trim($pesanan["midtrans_transaction_status"] ?? ""));

$statusGagal = ["expire", "cancel", "deny"];

$pembayaranBerhasil =
    in_array($statusMidtrans, ["settlement", "capture"]) ||
    in_array($statusPesanan, ["diproses", "selesai"]);

$pembayaranDibatalkan =
    $statusPesanan === "dibatalkan" ||
    in_array($statusMidtrans, $statusGagal);

$expiryTimestamp = !empty($pesanan["midtrans_expiry_time"])
    ? strtotime($pesanan["midtrans_expiry_time"])
    : time() + 86400;

$waktuHabis = !empty($pesanan["midtrans_expiry_time"])
    && $expiryTimestamp <= time();

/* =========================
   BUAT QRIS JIKA DIPERLUKAN
========================= */
$errorMidtrans = "";
$qrUrl = $pesanan["midtrans_qr_url"] ?? "";

if (
    !$pembayaranBerhasil &&
    !$pembayaranDibatalkan &&
    !$waktuHabis &&
    (
        empty($pesanan["midtrans_order_id"]) ||
        empty($qrUrl)
    )
) {
    try {
        $orderId = "KS-" . $id . "-" . time();

        $params = [
            "payment_type" => "qris",
            "transaction_details" => [
                "order_id" => $orderId,
                "gross_amount" => (int) $pesanan["total"]
            ],
            "customer_details" => [
                "first_name" => $pesanan["nama_penerima"],
                "phone" => $pesanan["no_hp"]
            ]
        ];

        $response = \Midtrans\CoreApi::charge($params);

        $transactionId = $response->transaction_id ?? "";
        $qrString = $response->qr_string ?? "";
        $qrUrl = "";

        if (!empty($response->actions)) {
            foreach ($response->actions as $action) {
                if (
                    isset($action->name) &&
                    $action->name === "generate-qr-code"
                ) {
                    $qrUrl = $action->url;
                    break;
                }
            }
        }

        if (!$transactionId || !$qrUrl) {
            throw new Exception(
                "Midtrans belum memberikan gambar QRIS. Silakan coba lagi."
            );
        }

        $transactionStatus = $response->transaction_status ?? "pending";

        $expiryTime = !empty($response->expiry_time)
            ? date("Y-m-d H:i:s", strtotime($response->expiry_time))
            : null;

        $update = $conn->prepare(
            "UPDATE pesanan SET
                midtrans_order_id = ?,
                midtrans_transaction_id = ?,
                midtrans_qr_string = ?,
                midtrans_qr_url = ?,
                midtrans_transaction_status = ?,
                midtrans_expiry_time = ?
             WHERE id = ? AND user_id = ?"
        );

        $update->bind_param(
            "ssssssii",
            $orderId,
            $transactionId,
            $qrString,
            $qrUrl,
            $transactionStatus,
            $expiryTime,
            $id,
            $user_id
        );

        $update->execute();

        $pesanan["midtrans_order_id"] = $orderId;
        $pesanan["midtrans_transaction_id"] = $transactionId;
        $pesanan["midtrans_qr_string"] = $qrString;
        $pesanan["midtrans_qr_url"] = $qrUrl;
        $pesanan["midtrans_transaction_status"] = $transactionStatus;
        $pesanan["midtrans_expiry_time"] = $expiryTime;

        $statusMidtrans = strtolower($transactionStatus);
        $qrUrl = $pesanan["midtrans_qr_url"];

        $expiryTimestamp = !empty($expiryTime)
            ? strtotime($expiryTime)
            : time() + 86400;

    } catch (Exception $e) {
        $errorMidtrans = $e->getMessage();
    }
}

/* =========================
   STATUS AKHIR UNTUK TAMPILAN
========================= */
$statusMidtrans = strtolower(trim(
    $pesanan["midtrans_transaction_status"] ?? ""
));

$statusPesanan = strtolower(trim($pesanan["status"] ?? ""));

$pembayaranBerhasil =
    in_array($statusMidtrans, ["settlement", "capture"]) ||
    in_array($statusPesanan, ["diproses", "selesai"]);

$pembayaranDibatalkan =
    $statusPesanan === "dibatalkan" ||
    in_array($statusMidtrans, $statusGagal);

$waktuHabis = !empty($pesanan["midtrans_expiry_time"])
    && strtotime($pesanan["midtrans_expiry_time"]) <= time();

$total = $pesanan["total"];
$title = "Pembayaran QRIS";

require "header.php";
?>

<section class="payment-modern">
<div class="pay-grid">

    <div class="pay-left">

        <?php if ($pembayaranBerhasil): ?>

            <span class="badge-wait">PEMBAYARAN BERHASIL</span>

            <h1>Pembayaran Berhasil!</h1>

            <p class="subtitle">
                Terima kasih. Pembayaran pesanan Anda sudah diterima.
            </p>

            <div style="padding:20px;background:#e5f7eb;color:#176b35;border-radius:12px;margin:20px 0;">
                <strong>Pembayaran telah berhasil dikonfirmasi oleh Midtrans.</strong>
            </div>

            <a href="pesanan_saya.php">Lihat Pesanan Saya</a>

        <?php elseif ($pembayaranDibatalkan || $waktuHabis): ?>

            <span class="badge-wait">PEMBAYARAN BERAKHIR</span>

            <h1>Pembayaran Kedaluwarsa</h1>

            <p class="subtitle">
                Waktu pembayaran untuk pesanan ini telah habis.
                Pesanan Anda sudah atau sedang diproses sebagai pesanan dibatalkan.
            </p>

            <div style="padding:20px;background:#ffe5e5;color:#a40000;border-radius:12px;margin:20px 0;line-height:1.7;">
                <strong>QRIS sudah tidak berlaku.</strong><br>
                Silakan kembali ke halaman pesanan untuk melihat status terbaru.
            </div>

            <a href="pesanan_saya.php">Kembali ke Pesanan Saya</a>

        <?php elseif ($errorMidtrans): ?>

            <span class="badge-wait">PEMBAYARAN QRIS</span>

            <h1>Pembayaran QRIS</h1>

            <div style="padding:15px;background:#ffe5e5;color:#a40000;border-radius:10px;margin:20px 0;">
                <b>Gagal membuat QRIS:</b><br>
                <?= htmlspecialchars($errorMidtrans) ?>
            </div>

            <a href="pembayaran_qris.php?id=<?= $id ?>">
                Coba Lagi
            </a>

        <?php else: ?>

            <span class="badge-wait">MENUNGGU PEMBAYARAN</span>

            <h1>Pembayaran QRIS</h1>

            <p class="subtitle">
                Scan QR Code menggunakan DANA, OVO, GoPay, ShopeePay,
                atau Mobile Banking.
            </p>

            <div class="count-box">
                <small>Batas waktu pembayaran</small>
                <h2 id="countdown">Memuat...</h2>
            </div>

            <div class="total-card">
                <span>Total yang harus dibayar</span>
                <h2>Rp <?= number_format($total, 0, ",", ".") ?></h2>
            </div>

            <div class="qris-card">
                <img
                    src="qris_image.php?id=<?= $id ?>&v=<?= time() ?>"
                    alt="QRIS Pembayaran"
                    style="
                        width:260px;
                        max-width:100%;
                        height:auto;
                        display:block;
                        margin:0 auto;
                        object-fit:contain;
                    "
                >

                <p>QRIS Kue Subuh Bakery</p>
                <small>QRIS khusus untuk pesanan ini</small>
            </div>

            <div class="cara-box">
                <h3>Cara Pembayaran</h3>
                <ol>
                    <li>Buka aplikasi e-wallet atau Mobile Banking.</li>
                    <li>Pilih menu Scan QRIS.</li>
                    <li>Scan QR Code yang tampil di halaman ini.</li>
                    <li>Pastikan nominal pembayaran sesuai.</li>
                    <li>Selesaikan pembayaran melalui aplikasi.</li>
                </ol>
            </div>

        <?php endif; ?>

    </div>

    <div class="pay-right">

        <h2>Ringkasan Pesanan</h2>

        <div class="order-card">
            <strong>Pesanan #<?= sprintf("%03d", $pesanan["id"]) ?></strong>

            <div class="row">
                <span>Total Bayar</span>
                <strong>Rp <?= number_format($total, 0, ",", ".") ?></strong>
            </div>

            <div class="row">
                <span>Metode Pembayaran</span>
                <strong>QRIS</strong>
            </div>
        </div>

        <?php if (!$pembayaranBerhasil && !$pembayaranDibatalkan && !$waktuHabis && !$errorMidtrans): ?>
            <p style="line-height:1.7;">
                Setelah pembayaran berhasil, status pesanan akan
                diperbarui oleh sistem Midtrans.
            </p>
        <?php endif; ?>

    </div>

</div>
</section>

<?php if (!$pembayaranBerhasil && !$pembayaranDibatalkan && !$errorMidtrans): ?>

<script>
let batasWaktu = <?= (int) $expiryTimestamp ?> * 1000;

function updateCountdown() {
    const sekarang = Date.now();
    let sisa = Math.max(0, Math.floor((batasWaktu - sekarang) / 1000));

    let jam = Math.floor(sisa / 3600);
    let menit = Math.floor((sisa % 3600) / 60);
    let detik = sisa % 60;

    const elemen = document.getElementById("countdown");

    if (elemen) {
        if (sisa <= 0) {
            elemen.textContent = "Waktu pembayaran habis";
        } else {
            elemen.textContent =
                String(jam).padStart(2, "0") + ":" +
                String(menit).padStart(2, "0") + ":" +
                String(detik).padStart(2, "0");
        }
    }
}

updateCountdown();
setInterval(updateCountdown, 1000);
</script>

<script>
const idPesanan = <?= (int) $id ?>;
let intervalPembayaran = null;

async function cekPembayaran() {
    try {
        const response = await fetch(
            "cek_status_midtrans.php?id=" + idPesanan
        );

        const hasil = await response.json();

        if (hasil.success && hasil.paid) {
            clearInterval(intervalPembayaran);

            alert("Pembayaran berhasil! Terima kasih.");
            window.location.href = "pesanan_saya.php";
            return;
        }

        if (
            hasil.success &&
            (
                hasil.order_status === "Dibatalkan" ||
                ["expire", "cancel", "deny"].includes(
                    String(hasil.transaction_status || "").toLowerCase()
                )
            )
        ) {
            clearInterval(intervalPembayaran);
            window.location.reload();
        }

    } catch (error) {
        console.log("Gagal mengecek pembayaran:", error);
    }
}

cekPembayaran();

intervalPembayaran = setInterval(
    cekPembayaran,
    5000
);
</script>

<?php endif; ?>

<?php require "footer.php"; ?>
