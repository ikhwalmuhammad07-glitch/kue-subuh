<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"]["id"])) {
    header("Location: login.php");
    exit;
}

$id = (int) ($_GET["id"] ?? 0);
$user_id = (int) $_SESSION["user"]["id"];

$stmt = $conn->prepare("
    SELECT *
    FROM pesanan
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan || $pesanan["metode_bayar"] !== "Virtual Account BCA") {
    header("Location: pesanan_saya.php");
    exit;
}

if (empty($pesanan["midtrans_va_number"])) {
    die("Nomor Virtual Account tidak ditemukan.");
}

$title = "Pembayaran Virtual Account";
require "header.php";

$expiryTimestamp = !empty($pesanan["midtrans_expiry_time"])
    ? strtotime($pesanan["midtrans_expiry_time"])
    : 0;
?>

<section class="page-header">
    <small>PEMBAYARAN</small>
    <h1>Virtual Account BCA</h1>
    <p>Selesaikan pembayaran pesanan Kue Subuh kamu</p>
</section>

<section class="checkout-page">
    <div class="checkout-form" style="max-width:650px;margin:auto;text-align:center;">

        <h2>Nomor Virtual Account</h2>

        <p>Silakan transfer melalui BCA menggunakan nomor berikut.</p>

        <div style="background:#f7f3ed;padding:25px;border-radius:15px;margin:25px 0;">
            <small>Bank BCA</small>

            <h2 id="vaNumber" style="letter-spacing:2px;">
                <?= e($pesanan["midtrans_va_number"]) ?>
            </h2>

            <button type="button" class="btn-checkout" onclick="salinVA()">
                Salin Nomor VA
            </button>
        </div>

        <div style="margin:20px 0;">
            <small>Total Pembayaran</small>
            <h2><?= rupiah($pesanan["total"]) ?></h2>
        </div>

        <p>
            Nomor Pesanan:
            <strong><?= e($pesanan["nomor_pesanan"]) ?></strong>
        </p>

        <p>
            Status:
            <strong id="statusBayar">
                <?= e($pesanan["midtrans_transaction_status"] ?? "pending") ?>
            </strong>
        </p>

        <?php if ($expiryTimestamp): ?>
            <p>
                Batas pembayaran:
                <strong>
                    <?= date("d-m-Y H:i", $expiryTimestamp) ?>
                </strong>
            </p>
        <?php endif; ?>

        <div id="pesanStatus" style="margin-top:20px;"></div>

        <p style="margin-top:25px;color:#777;">
            Setelah pembayaran berhasil, status pesanan akan diperbarui otomatis.
        </p>

    </div>
</section>

<script>
function salinVA() {
    const nomor = document.getElementById("vaNumber").innerText.trim();

    navigator.clipboard.writeText(nomor).then(() => {
        alert("Nomor Virtual Account berhasil disalin!");
    }).catch(() => {
        alert("Silakan salin nomor VA secara manual.");
    });
}

const idPesanan = <?= (int) $id ?>;

async function cekPembayaran() {
    try {
        const response = await fetch(
            "cek_status_midtrans.php?id=" + idPesanan
        );

        const hasil = await response.json();

        if (!hasil.success) return;

        const status = hasil.transaction_status;

        document.getElementById("statusBayar").innerText = status;

        if (hasil.paid) {
            clearInterval(intervalPembayaran);

            document.getElementById("pesanStatus").innerHTML =
                "<h3 style='color:green;'>Pembayaran berhasil!</h3>" +
                "<p>Terima kasih. Pesanan kamu sedang diproses.</p>";

            setTimeout(() => {
                window.location.href = "pesanan_saya.php";
            }, 3000);

        } else if (status === "expire" || status === "cancel" || status === "deny") {
            clearInterval(intervalPembayaran);

            document.getElementById("pesanStatus").innerHTML =
                "<h3 style='color:red;'>Transaksi tidak dapat dilanjutkan.</h3>";
        }

    } catch (error) {
        console.log("Gagal mengecek pembayaran:", error);
    }
}

cekPembayaran();

const intervalPembayaran = setInterval(cekPembayaran, 10000);
</script>

<?php require "footer.php"; ?>
