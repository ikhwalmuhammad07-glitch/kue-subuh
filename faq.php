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

    <!-- PENCARIAN FAQ -->
    <div class="faq-search">
        <input
            type="text"
            id="faqSearch"
            placeholder="Cari pertanyaan yang ingin kamu ketahui..."
        >
    </div>

    <div class="faq-list">

        <div class="faq-item">
            <button type="button" class="faq-question">
                Jam berapa Kue Subuh buka?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Kami melayani pesanan setiap hari mulai pukul
                <b>04.00 – 10.00 WIB</b>.</p>
            </div>
        </div>

        <div class="faq-item">
            <button type="button" class="faq-question">
                Apakah ada gratis ongkir?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Ya! Gratis ongkir berlaku untuk pesanan Delivery
                dengan minimal belanja <b>Rp75.000</b>.</p>
            </div>
        </div>

        <div class="faq-item">
            <button type="button" class="faq-question">
                Bagaimana cara menggunakan kode promo?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Masukkan kode <b>HEMAT5K</b> saat checkout.
                Promo memberikan potongan Rp5.000 untuk pembelian
                minimal Rp30.000.</p>
            </div>
        </div>

        <div class="faq-item">
            <button type="button" class="faq-question">
                Bisa ambil langsung di toko?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Bisa. Pilih metode pengambilan
                <b>Ambil di Tempat</b> saat checkout dan tidak
                dikenakan ongkir.</p>
            </div>
        </div>

        <div class="faq-item">
            <button type="button" class="faq-question">
                Metode pembayaran apa saja?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Kami menerima <b>COD, Transfer Bank,</b>
                dan <b>QRIS</b>.</p>
            </div>
        </div>

        <!-- FAQ PESANAN TAMPAH -->
        <div class="faq-item">
            <button type="button" class="faq-question">
                Bagaimana cara memesan kue tampah?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Pelanggan dapat memilih produk atau paket
                tampah yang tersedia di halaman produk,
                kemudian memasukkannya ke keranjang dan
                melanjutkan proses checkout.</p>
            </div>
        </div>

        <div class="faq-item">
            <button type="button" class="faq-question">
                Apakah pesanan kue tampah harus dilakukan H-1?
                <span>+</span>
            </button>
            <div class="faq-answer">
                <p>Untuk pemesanan kue tampah, lakukan pemesanan
                minimal satu hari sebelum tanggal pengambilan
                atau pengiriman (H-1).</p>
            </div>
        </div>

    </div>

    <div id="faqNotFound" style="display:none;">
        <p>Pertanyaan tidak ditemukan. Silakan coba kata kunci lain.</p>
    </div>

</section>

<script>
// ACCORDION FAQ
document.querySelectorAll(".faq-question").forEach(btn => {

    btn.addEventListener("click", () => {

        const item = btn.parentElement;
        const isActive = item.classList.contains("active");

        // Tutup semua pertanyaan lainnya
        document.querySelectorAll(".faq-item").forEach(other => {
            other.classList.remove("active");
            other.querySelector("span").textContent = "+";
        });

        // Buka pertanyaan yang dipilih
        if (!isActive) {
            item.classList.add("active");
            btn.querySelector("span").textContent = "−";
        }

    });

});

// PENCARIAN FAQ
const faqSearch = document.getElementById("faqSearch");
const faqItems = document.querySelectorAll(".faq-item");
const faqNotFound = document.getElementById("faqNotFound");

faqSearch.addEventListener("input", function() {

    const keyword = this.value.toLowerCase().trim();
    let found = 0;

    faqItems.forEach(item => {

        const text = item.textContent.toLowerCase();

        if (text.includes(keyword)) {
            item.style.display = "";
            found++;
        } else {
            item.style.display = "none";
            item.classList.remove("active");
            item.querySelector("span").textContent = "+";
        }

    });

    faqNotFound.style.display = found === 0 ? "block" : "none";

});
</script>

<?php require "footer.php"; ?>
