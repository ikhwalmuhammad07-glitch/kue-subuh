<?php
require "koneksi.php";
session_start();

$id = (int)($_GET['id'] ?? 0);

$pesanan = $conn->query("
SELECT * FROM pesanan
WHERE id=$id
")->fetch_assoc();

if(!$pesanan){
    header("Location: pesanan_saya.php");
    exit;
}

$total = $pesanan['total'];
$title = "Pembayaran";
require "header.php";
?>

<section class="payment-modern">

<div class="pay-grid">

    <!-- KIRI -->
    <div class="pay-left">

        <div class="badge-wait">
            MENUNGGU PEMBAYARAN
        </div>

        <h1>Transfer Bank</h1>

        <p class="subtitle">
            Selesaikan pembayaran sebelum batas waktu agar pesanan diproses.
        </p>

        <div class="count-box">
            <small>Batas Waktu Pembayaran</small>
            <h2 id="countdown">24 : 00 : 00</h2>
        </div>

        <div class="total-card">
            <span>Total Pembayaran</span>
            <h2>Rp <?= number_format($total,0,",",".") ?></h2>
        </div>

        <div class="bank-tabs">
            <button type="button" class="bank active" onclick="pilihBank('BCA','1234567890',this)">BCA</button>
            <button type="button" class="bank" onclick="pilihBank('Mandiri','9876543210',this)">Mandiri</button>
            <button type="button" class="bank" onclick="pilihBank('BNI','1122334455',this)">BNI</button>
        </div>

        <div class="rekening-box">

            <small>Nomor Rekening</small>

            <div class="rekening-row">
                <h3 id="rekening">1234567890</h3>

                <button type="button" class="copy-btn" onclick="copyRek()">
                    Salin
                </button>
            </div>

            <hr>

            <small>Bank Tujuan</small>
            <h4 id="namaBank">BCA</h4>

            <small>Atas Nama</small>
            <h4>Kue Subuh Bakery</h4>

        </div>

        <div class="cara-box">

            <h3>Cara Pembayaran</h3>

            <ol>
                <li>Buka aplikasi Mobile Banking.</li>
                <li>Pilih menu Transfer.</li>
                <li>Masukkan nomor rekening di atas.</li>
                <li>Transfer sesuai total pembayaran.</li>
                <li>Upload bukti pembayaran.</li>
            </ol>

        </div>

    </div>

    <!-- KANAN -->
    <div class="pay-right">

        <h2>Ringkasan Pesanan</h2>

        <div class="order-card">

            <div class="row">
                <span>No Pesanan</span>
                <b>#<?= sprintf("%03d",$pesanan['id']) ?></b>
            </div>

            <div class="row">
                <span>Nama</span>
                <b><?= htmlspecialchars($pesanan['nama_penerima']) ?></b>
            </div>

            <div class="row">
                <span>Metode</span>
                <b>Transfer Bank</b>
            </div>

            <hr>

            <div class="row total">
                <span>Total</span>
                <h3>Rp <?= number_format($total,0,",",".") ?></h3>
            </div>

        </div>

        <form action="upload_bukti.php" method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id" value="<?= $id ?>">

            <label class="upload-area">

                <input type="file" name="bukti" accept="image/*" hidden required>

                <div class="upload-content">
                    📷
                    <h4>Upload Bukti Transfer</h4>
                    <p>Klik untuk memilih gambar</p>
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

    let h = Math.floor(waktu/3600);
    let m = Math.floor((waktu%3600)/60);
    let s = waktu%60;

    document.getElementById("countdown").innerHTML =
        String(h).padStart(2,"0")+" : "+
        String(m).padStart(2,"0")+" : "+
        String(s).padStart(2,"0");

    if(waktu>0) waktu--;

},1000);

function pilihBank(bank,rek,el){

    document.getElementById("namaBank").innerHTML = bank;
    document.getElementById("rekening").innerHTML = rek;

    document.querySelectorAll(".bank").forEach(b=>b.classList.remove("active"));
    el.classList.add("active");
}

function copyRek(){

    const teks = document.getElementById("rekening").innerText;
    navigator.clipboard.writeText(teks);

    alert("Nomor rekening berhasil disalin!");
}
</script>

<?php require "footer.php"; ?>