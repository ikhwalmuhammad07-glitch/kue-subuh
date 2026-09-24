<?php
require "koneksi.php";
$title = "FAQ";
require "header.php";
?>

<section class="page-header">
    <small>BANTUAN</small>
    <h1>Frequently Asked Questions</h1>
    <p>Pertanyaan yang sering ditanyakan pelanggan Kue Subuh</p>
</section>

<section class="faq-page">

    <div class="faq-item">
        <button class="faq-question">
            Jam berapa Kue Subuh buka?
            <span>+</span>
        </button>
        <div class="faq-answer">
            <p>Kami melayani pesanan setiap hari mulai pukul <b>04.00 – 10.00 WIB</b>.</p>
        </div>
    </div>

    <div class="faq-item">
        <button class="faq-question">
            Apakah ada gratis ongkir?
            <span>+</span>
        </button>
        <div class="faq-answer">
            <p>Ya! Gratis ongkir berlaku untuk pesanan Delivery dengan minimal belanja <b>Rp75.000</b>.</p>
        </div>
    </div>

    <div class="faq-item">
        <button class="faq-question">
            Bagaimana cara menggunakan kode promo?
            <span>+</span>
        </button>
        <div class="faq-answer">
            <p>Masukkan kode <b>HEMAT5K</b> saat checkout. Promo memberikan potongan Rp5.000 untuk pembelian minimal Rp30.000.</p>
        </div>
    </div>

    <div class="faq-item">
        <button class="faq-question">
            Bisa ambil langsung di toko?
            <span>+</span>
        </button>
        <div class="faq-answer">
            <p>Bisa. Pilih metode pengambilan <b>Ambil di Tempat</b> saat checkout dan tidak dikenakan ongkir.</p>
        </div>
    </div>

    <div class="faq-item">
        <button class="faq-question">
            Metode pembayaran apa saja?
            <span>+</span>
        </button>
        <div class="faq-answer">
            <p>Kami menerima <b>COD, Transfer Bank,</b> dan <b>QRIS</b>.</p>
        </div>
    </div>

</section>

<script>
document.querySelectorAll(".faq-question").forEach(btn=>{
    btn.addEventListener("click",()=>{

        const item = btn.parentElement;
        item.classList.toggle("active");

        const icon = btn.querySelector("span");
        icon.textContent = item.classList.contains("active") ? "−" : "+";

    });
});
</script>

<?php require "footer.php"; ?>