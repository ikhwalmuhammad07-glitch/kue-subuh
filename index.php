
<?php
require "koneksi.php";

/* ================= PENGATURAN WEBSITE ================= */
$pengaturanWebsite = [];

$queryPengaturan = $conn->query("
    SELECT *
    FROM pengaturan_website
    ORDER BY id ASC
    LIMIT 1
");

if ($queryPengaturan && $queryPengaturan->num_rows > 0) {
    $pengaturanWebsite = $queryPengaturan->fetch_assoc();
}

/* DATA DEFAULT JIKA BELUM DIATUR */
$taglineBanner = $pengaturanWebsite['tagline']
    ?? 'WANGI, LEMBUT & FRESH SEJAK SUBUH';

$judulBanner = $pengaturanWebsite['banner_judul']
    ?? 'Pagi Lebih Manis Bareng Kue Subuh Favoritmu';

$deskripsiBanner = $pengaturanWebsite['banner_deskripsi']
    ?? 'Dari klepon lumer, lemper gurih, sampai bolu kukus yang lembut — semua dibuat fresh setiap pagi untuk menemani momen minum teh dan ngopi kamu.';

$tombolBanner = $pengaturanWebsite['banner_tombol_teks']
    ?? 'LIHAT PRODUK';

$linkBanner = $pengaturanWebsite['banner_tombol_url']
    ?? 'produk.php';


/* ================= AMBIL SEMUA BANNER AKTIF ================= */
$daftarBanner = [];

$queryBanner = $conn->query("
    SELECT gambar
    FROM banner_website
    WHERE aktif = 1
    ORDER BY urutan ASC, id ASC
");

if ($queryBanner) {
    while ($rowBanner = $queryBanner->fetch_assoc()) {

        $gambar = trim((string)($rowBanner['gambar'] ?? ''));

        if ($gambar !== '' && is_file(__DIR__ . '/' . ltrim($gambar, '/'))) {
            $daftarBanner[] = $gambar;
        }
    }
}


/* ================= BANNER DEFAULT ================= */
if (empty($daftarBanner)) {
    $daftarBanner = [
        'assets/BG5.jpeg',
        'assets/BG6.jpeg',
        'assets/BG7.jpeg'
    ];
}

$title = "Beranda";
require "header.php";


/* ================= PRODUK PILIHAN ================= */
$pilihan = $conn->query("
    SELECT p.*,
           COALESCE(AVG(r.rating), 0) AS rata_rating,
           COUNT(r.id) AS jumlah_review
    FROM produk p
    LEFT JOIN review r ON p.id = r.produk_id
    GROUP BY p.id
    ORDER BY p.id DESC
    LIMIT 4
");


/* ================= PRODUK TERLARIS ================= */
$terlaris = $conn->query("
    SELECT p.*,
           COALESCE(AVG(r.rating), 0) AS rata_rating,
           COUNT(r.id) AS jumlah_review
    FROM produk p
    LEFT JOIN review r ON p.id = r.produk_id
    GROUP BY p.id
    ORDER BY p.terjual DESC
    LIMIT 4
");
?>


<!-- ================= HERO / BANNER UTAMA ================= -->
<section class="hero">

    <div class="hero-bg">

        <?php foreach ($daftarBanner as $index => $gambar): ?>

            <img
                src="<?= e($gambar) ?>"
                class="bg-slide <?= $index === 0 ? 'active' : '' ?>"
                alt="Banner Kue Subuh"
            >

        <?php endforeach; ?>

    </div>

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <div class="hero-text">

            <small>
                — <?= e($taglineBanner) ?> —
            </small>

            <h1>
                <?= nl2br(e($judulBanner)) ?>
            </h1>

            <p>
                <?= e($deskripsiBanner) ?>
            </p>

            <div class="hero-btn">

                <a href="<?= e($linkBanner) ?>" class="btn-dark">
                    <?= e($tombolBanner) ?>
                </a>

                <a href="keranjang.php" class="btn-light">
                    ISI KERANJANG
                </a>

            </div>

        </div>

    </div>

    <div class="hero-dots">

        <?php foreach ($daftarBanner as $index => $gambar): ?>

            <span class="dot <?= $index === 0 ? 'active' : '' ?>"></span>

        <?php endforeach; ?>

    </div>

</section>


<!-- ================= INFO BAR ================= -->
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

        <?php if ($pilihan): ?>

            <?php while ($p = $pilihan->fetch_assoc()): ?>

                <article class="card">

                    <a href="detail_produk.php?id=<?= (int)$p['id'] ?>"
                       class="produk-link">

                        <div class="card-img">

                            <?php if (!empty($p['gambar']) && file_exists("assets/" . $p['gambar'])): ?>

                                <img
                                    src="assets/<?= e($p['gambar']) ?>"
                                    alt="<?= e($p['nama']) ?>"
                                >

                            <?php else: ?>

                                <img src="assets/default.png" alt="Produk">

                            <?php endif; ?>

                        </div>

                        <div class="card-body">

                            <h3><?= e($p['nama']) ?></h3>

                            <div class="rating-box">
                                ⭐ <?= number_format((float)$p['rata_rating'], 1) ?>
                                <span>(<?= (int)$p['jumlah_review'] ?> review)</span>
                            </div>

                            <p class="harga">
                                Rp <?= number_format($p['harga'], 0, ',', '.') ?>
                            </p>

                            <p class="stok">
                                📦 Stok: <?= (int)$p['stok'] ?> pcs
                            </p>

                            <p class="desc">
                                <?= e($p['deskripsi']) ?>
                            </p>

                        </div>

                    </a>

                    <div class="card-action">

                        <?php if ((int)$p['stok'] > 0): ?>

                            <form method="post"
                                  action="tambah_keranjang.php"
                                  class="home-form">

                                <input type="hidden" name="id"
                                       value="<?= (int)$p['id'] ?>">

                                <input type="hidden" name="redirect"
                                       value="index.php">

                                <button type="submit" class="btn-card">
                                    Tambah ke Keranjang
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

        <?php endif; ?>

    </div>

</section>


<!-- ================= PRODUK TERLARIS ================= -->
<section class="produk">

    <div class="section-title">
        <h2>🏆 Produk Terlaris</h2>
        <p>Paling banyak dipesan oleh pelanggan</p>
    </div>

    <div class="grid">

        <?php if ($terlaris): ?>

            <?php while ($p = $terlaris->fetch_assoc()): ?>

                <article class="card">

                    <a href="detail_produk.php?id=<?= (int)$p['id'] ?>"
                       class="produk-link">

                        <div class="card-img">

                            <?php if (!empty($p['gambar']) && file_exists("assets/" . $p['gambar'])): ?>

                                <img
                                    src="assets/<?= e($p['gambar']) ?>"
                                    alt="<?= e($p['nama']) ?>"
                                >

                            <?php else: ?>

                                <img src="assets/default.png" alt="Produk">

                            <?php endif; ?>

                        </div>

                        <div class="card-body">

                            <h3><?= e($p['nama']) ?></h3>

                            <span class="badge-best">
                                🔥 <?= (int)$p['terjual'] ?> Terjual
                            </span>

                            <div class="rating-box">
                                ⭐ <?= number_format((float)$p['rata_rating'], 1) ?>
                                <span>(<?= (int)$p['jumlah_review'] ?> review)</span>
                            </div>

                            <p class="harga">
                                Rp <?= number_format($p['harga'], 0, ',', '.') ?>
                            </p>

                            <p class="stok">
                                📦 Stok: <?= (int)$p['stok'] ?> pcs
                            </p>

                            <p class="desc">
                                <?= e($p['deskripsi']) ?>
                            </p>

                        </div>

                    </a>

                    <div class="card-action">

                        <?php if ((int)$p['stok'] > 0): ?>

                            <form method="post"
                                  action="tambah_keranjang.php"
                                  class="home-form">

                                <input type="hidden" name="id"
                                       value="<?= (int)$p['id'] ?>">

                                <input type="hidden" name="redirect"
                                       value="index.php">

                                <button type="submit" class="btn-card">
                                    Tambah ke Keranjang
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

        <?php endif; ?>

    </div>

</section>


<!-- ================= JAVASCRIPT ================= -->
<script>

// HERO SLIDESHOW
const slides = document.querySelectorAll(".bg-slide");
const dots = document.querySelectorAll(".dot");

let current = 0;

function showSlide(index) {

    slides.forEach(slide => {
        slide.classList.remove("active");
    });

    dots.forEach(dot => {
        dot.classList.remove("active");
    });

    if (slides[index]) {
        slides[index].classList.add("active");
    }

    if (dots[index]) {
        dots[index].classList.add("active");
    }
}

// Jalankan slideshow hanya jika ada lebih dari satu gambar
if (slides.length > 1) {

    setInterval(() => {

        current = (current + 1) % slides.length;

        showSlide(current);

    }, 4000);

}


// TAMBAH KERANJANG TANPA PINDAH HALAMAN
document.querySelectorAll(".home-form").forEach(form => {

    form.addEventListener("submit", async function(e) {

        e.preventDefault();

        const btn = form.querySelector(".btn-card");

        if (!btn) return;

        const teksAwal = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = "Memproses...";

        try {

            const response = await fetch("tambah_keranjang.php", {
                method: "POST",
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                },
                body: new FormData(form)
            });

            const json = await response.json();

            if (!response.ok || !json.success) {
                throw new Error(json.message || "Gagal menambahkan produk.");
            }

            btn.innerHTML = "✓ Ditambahkan";

            const cartBadge = document.querySelector(".cart-icon span");

            if (cartBadge && json.cart !== undefined) {
                cartBadge.textContent = json.cart;
            }

            setTimeout(() => {

                btn.innerHTML = teksAwal;
                btn.disabled = false;

            }, 1200);

        } catch(error) {

            alert(error.message || "Terjadi kesalahan saat menambahkan produk.");

            btn.innerHTML = teksAwal;
            btn.disabled = false;

        }

    });

});

</script>

<?php require "footer.php"; ?>
