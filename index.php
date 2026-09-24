<?php
require "koneksi.php";
$title = "Beranda";
require "header.php";

/* Produk Pilihan */
$pilihan = $conn->query("
    SELECT * FROM produk
    ORDER BY id DESC
    LIMIT 4
");

/* Produk Terlaris */
$terlaris = $conn->query("
SELECT *
FROM produk
ORDER BY terjual DESC
LIMIT 4
");
?>

<section class="hero">

    <!-- Background Slideshow -->
    <div class="hero-bg">
        <img src="assets/BG5.jpeg" class="bg-slide active" alt="">
        <img src="assets/BG6.jpeg" class="bg-slide" alt="">
        <img src="assets/BG7.jpeg" class="bg-slide" alt="">
    </div>

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <div class="hero-text">
            <small>— WANGI, LEMBUT & FRESH SEJAK SUBUH —⁠</small>

            <h1>
                Pagi Lebih Manis Bareng <span>Kue Subuh</span> Favoritmu<br>
            </h1>

            <p>
                Dari klepon lumer, lemper gurih, sampai bolu kukus yang lembut — semua dibuat fresh fajar ini khusus buat nemenin momen minum teh dan ngopi pagimu

            <div class="hero-btn">
                <a href="produk.php" class="btn-dark">LIHAT PRODUK</a>
                <a href="keranjang.php" class="btn-light">ISI KERANJANG</a>
            </div>
        </div>

    </div>

    <!-- Indikator -->
    <div class="hero-dots">
        <span class="dot active"></span>
        <span class="dot"></span>
        <span class="dot"></span>
    </div>

</section>

<section class="info-bar">

    <div class="info-item">
        <div class="info-icon">🚚</div>
        <div class="info-text">
            <h4>Gratis Ongkir</h4>
            <p>Minimal pembelian Rp75.000 (Delivery)</p>
        </div>
    </div>

    <div class="info-item">
        <div class="info-icon">⏰</div>
        <div class="info-text">
            <h4>Layanan 04.00 – 10.00</h4>
            <p>Fresh dipanggang setiap hari</p>
        </div>
    </div>

    <div class="info-item">
        <div class="info-icon">🔒</div>
        <div class="info-text">
            <h4>Pembayaran Aman</h4>
            <p>Transfer, QRIS & COD Delivery</p>
        </div>
    </div>

</section>


<!-- ================= PRODUK PILIHAN ================= -->

<section class="produk">

    <div class="section-title">
        <h2>✨ Produk Pilihan</h2>
        <p>Kue segar pilihan yang baru dibuat hari ini</p>
    </div>

    <div class="grid">

    <?php while($p=$pilihan->fetch_assoc()): ?>

        <article class="card">

            <div class="card-img">
                <img src="assets/<?= e($p['gambar']) ?>" alt="<?= e($p['nama']) ?>">
            </div>

            <div class="card-body">

                <h3><?= e($p['nama']) ?></h3>

                <p class="harga">
                    Rp <?= number_format($p['harga'],0,',','.') ?>
                </p>

                <p class="stok">
                    📦 Stok: <?= $p['stok'] ?> pcs
                </p>

                <p class="desc"><?= e($p['deskripsi']) ?></p>

                <?php if($p['stok']>0): ?>

                <form method="post" action="tambah_keranjang.php" class="home-form">

                    <input type="hidden" name="id" value="<?= $p['id'] ?>">

                    <input type="hidden" name="redirect" value="index.php">

                    <input type="hidden" name="scroll" class="scroll-input">

                    <button class="btn-card">
                        Tambah
                    </button>

                </form>

                <?php else: ?>

                <button class="btn-habis" disabled>
                    Stok Habis
                </button>

                <?php endif; ?>

            </div>

        </article>

    <?php endwhile; ?>

    </div>

</section>


<!-- ================= PRODUK TERLARIS ================= -->

<section class="produk">

    <div class="section-title">
        <h2>🏆 Produk Terlaris</h2>
        <p>Paling banyak dipesan oleh pelanggan</p>
    </div>

    <div class="grid">

    <?php while($p=$terlaris->fetch_assoc()): ?>

        <article class="card">

            <div class="card-img">
                <img src="assets/<?= e($p['gambar']) ?>" alt="<?= e($p['nama']) ?>">
            </div>

            <div class="card-body">

                <h3><?= e($p['nama']) ?></h3>

                <span class="badge-best">
                    🔥 <?= $p['terjual'] ?> Terjual
                </span>

                <p class="harga">
                    Rp <?= number_format($p['harga'],0,',','.') ?>
                </p>

                <p class="stok">
                    📦 Stok: <?= $p['stok'] ?> pcs
                </p>

                <p class="desc"><?= e($p['deskripsi']) ?></p>

                <?php if($p['stok']>0): ?>

                <form method="post" action="tambah_keranjang.php" class="home-form">

                    <input type="hidden" name="id" value="<?= $p['id'] ?>">

                    <input type="hidden" name="redirect" value="index.php">

                    <input type="hidden" name="scroll" class="scroll-input">

                    <button class="btn-card">
                        Tambah
                    </button>

                </form>

                <?php else: ?>

                <button class="btn-habis" disabled>
                    Stok Habis
                </button>

                <?php endif; ?>

            </div>

        </article>

    <?php endwhile; ?>

    </div>

</section>


<script>
// ================= HERO SLIDESHOW =================
const slides = document.querySelectorAll(".bg-slide");
const dots = document.querySelectorAll(".dot");

let current = 0;

function showSlide(index){
    slides.forEach(s => s.classList.remove("active"));
    dots.forEach(d => d.classList.remove("active"));

    slides[index].classList.add("active");
    dots[index].classList.add("active");
}

setInterval(() => {
    current = (current + 1) % slides.length;
    showSlide(current);
}, 4000);

// ================= TAMBAH KERANJANG TANPA RELOAD =================
document.querySelectorAll(".home-form").forEach(form => {

    form.addEventListener("submit", async (e) => {

        e.preventDefault();

        const btn = form.querySelector(".btn-card");
        const data = new FormData(form);

        const res = await fetch("tambah_keranjang.php", {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            },
            body: data
        });

        const json = await res.json();

        // Update badge keranjang
        const badge = document.querySelector(".cart span");
        if (badge) badge.textContent = json.cart;

        // Efek tombol
        btn.innerHTML = "✓ Ditambah";
        btn.disabled = true;

        setTimeout(() => {
            btn.innerHTML = "Tambah";
            btn.disabled = false;
        }, 700);

    });

});
</script>


<?php require "footer.php"; ?>

