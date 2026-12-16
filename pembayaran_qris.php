<?php
require "koneksi.php";
session_start();

$id = (int)$_GET['id'];

$pesanan = $conn->query("SELECT * FROM pesanan WHERE id=$id")->fetch_assoc();

if(!$pesanan){
    header("Location: pesanan_saya.php");
    exit;
}

$total = $pesanan['total'];
$title = "Pembayaran QRIS";
require "header.php";
?>

<section class="payment-modern">

<div class="pay-grid">

    <!-- KIRI -->
    <div class="pay-left">

        <span class="badge-wait">MENUNGGU PEMBAYARAN</span>

        <h1>Pembayaran QRIS</h1>

        <p class="subtitle">
            Scan QR Code menggunakan DANA, OVO, GoPay, ShopeePay, atau Mobile Banking.
        </p>

        <div class="count-box">
            <small>Batas waktu pembayaran</small>
            <h2 id="countdown">24:00:00</h2>
        </div>

        <div class="total-card">
            <span>Total yang harus dibayar</span>
            <h2>Rp <?= number_format($total,0,",",".") ?></h2>
        </div>

        <div class="qris-card">
            <img src="assets/qris.png" alt="QRIS">
            <p>QRIS Kue Subuh Bakery</p>
        </div>

        <div class="cara-box">
            <h3>Cara Pembayaran</h3>
            <ol>
                <li>Buka aplikasi e-wallet atau Mobile Banking.</li>
                <li>Pilih menu <b>Scan QRIS</b>.</li>
                <li>Scan QR Code di atas.</li>
                <li>Bayar sesuai nominal.</li>
                <li>Unggah bukti pembayaran di sebelah kanan.</li>
            </ol>
        </div>

    </div>

    <!-- KANAN -->
    <div class="pay-right">

        <h2>Ringkasan Pesanan</h2>

        <div class="order-card">

            <strong>Pesanan #<?= sprintf("%03d",$pesanan['id']) ?></strong>

            <div class="row">
                <span>Total Bayar</span>
                <strong>Rp <?= number_format($total,0,",",".") ?></strong>
            </div>

        </div>

        <form action="upload_bukti.php" method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" value="<?= $id ?>">

            <h3>Unggah Bukti QRIS</h3>

            <label class="upload-area">

                <input type="file" name="bukti" hidden required accept="image/*">

                <div class="upload-content">
                    <div style="font-size:48px;">📱</div>
                    <h4>Klik untuk memilih bukti pembayaran</h4>
                    <small>Format JPG, PNG, JPEG</small>
                </div>

            </label>

            <button class="confirm-btn">
                Konfirmasi Pembayaran
            </button>

        </form>

    </div>

</div>

</section>

<script>
let waktu = 86400;

setInterval(()=>{
    let h=Math.floor(waktu/3600);
    let m=Math.floor((waktu%3600)/60);
    let s=waktu%60;

    document.getElementById("countdown").innerHTML=
        String(h).padStart(2,'0')+":"+
        String(m).padStart(2,'0')+":"+
        String(s).padStart(2,'0');

    if(waktu>0) waktu--;
},1000);
</script>

<?php require "footer.php"; ?>