<?php
require_once "koneksi.php";
require_once "functions.php";

$gambarProduk = [];

/* Ambil gambar produk untuk thumbnail artikel */
$qGambar = $conn->query("
    SELECT gambar
    FROM produk
    WHERE gambar IS NOT NULL
    AND gambar <> ''
    LIMIT 3
");

if ($qGambar) {
    while ($row = $qGambar->fetch_assoc()) {
        $gambarProduk[] = $row['gambar'];
    }
}

/* Data artikel blog */
$artikel = [
    [
        "slug" => "mengenal-kue-tradisional",
        "judul" => "Mengenal Kue Tradisional Indonesia yang Tetap Digemari",
        "tanggal" => "03 Desember 2026",
        "kategori" => "Kue Tradisional",
        "gambar" => $gambarProduk[0] ?? "default.png",
        "ringkasan" => "Kue tradisional memiliki cita rasa khas dan menjadi bagian dari kekayaan kuliner Indonesia.",
        "isi" => [
            "Indonesia memiliki beragam kue tradisional dengan bentuk, rasa, dan bahan yang berbeda-beda. Setiap daerah memiliki ciri khas tersendiri yang membuat kuliner tradisional tetap menarik untuk dinikmati.",
            "Beberapa jenis kue tradisional dibuat menggunakan bahan seperti tepung beras, tepung ketan, santan, gula merah, dan kelapa. Perpaduan bahan tersebut menghasilkan rasa yang khas dan tekstur yang beragam.",
            "Melalui Kue Subuh, kami ingin ikut memperkenalkan dan menghadirkan aneka kue yang dapat menemani sarapan serta momen hangat bersama keluarga."
        ]
    ],
    [
        "slug" => "tips-menyimpan-kue",
        "judul" => "Tips Menyimpan Kue agar Tetap Enak dan Tidak Cepat Basi",
        "tanggal" => "03 Desember 2026",
        "kategori" => "Tips & Trik",
        "gambar" => $gambarProduk[1] ?? "default.png",
        "ringkasan" => "Penyimpanan yang tepat membantu menjaga rasa, tekstur, dan kualitas kue.",
        "isi" => [
            "Kue merupakan makanan yang memiliki daya simpan berbeda-beda, tergantung bahan dan cara pembuatannya. Kue basah umumnya lebih mudah mengalami perubahan rasa dan tekstur dibandingkan kue kering.",
            "Simpan kue di dalam wadah bersih dan tertutup agar terlindung dari debu serta udara luar. Untuk jenis kue tertentu, penyimpanan di dalam lemari pendingin dapat membantu menjaga kualitasnya.",
            "Sebelum dikonsumsi, perhatikan kondisi kue. Jika terdapat perubahan bau, warna, atau tekstur yang tidak normal, sebaiknya jangan dikonsumsi."
        ]
    ],
    [
        "slug" => "pentingnya-sarapan",
        "judul" => "Menemani Pagi dengan Sarapan dan Kue Favorit",
        "tanggal" => "03 Desember 2026",
        "kategori" => "Inspirasi",
        "gambar" => $gambarProduk[2] ?? "default.png",
        "ringkasan" => "Awali pagi dengan hidangan sederhana yang bisa dinikmati bersama keluarga.",
        "isi" => [
            "Pagi hari menjadi waktu yang tepat untuk memulai aktivitas dengan suasana yang menyenangkan. Menyediakan waktu untuk sarapan dapat membantu memenuhi kebutuhan energi sebelum menjalani kegiatan.",
            "Aneka kue basah, roti, dan camilan tradisional bisa menjadi pilihan pelengkap sarapan. Pilih hidangan yang sesuai dengan selera dan kebutuhan masing-masing.",
            "Kue Subuh hadir dengan aneka pilihan kue segar untuk menemani pagi dan menciptakan momen hangat bersama orang-orang tersayang."
        ]
    ]
];

/* Periksa artikel yang dipilih */
$slug = $_GET['artikel'] ?? '';
$artikelAktif = null;

foreach ($artikel as $item) {
    if ($item['slug'] === $slug) {
        $artikelAktif = $item;
        break;
    }
}

$title = $artikelAktif ? "Detail Artikel" : "Blog & Berita";

require "header.php";
?>

<section class="page-header">
    <small>CERITA DARI KUE SUBUH</small>

    <?php if ($artikelAktif): ?>
        <h1>Detail Artikel</h1>
        <p>Informasi dan cerita menarik seputar dunia kue</p>
    <?php else: ?>
        <h1>Blog & Berita</h1>
        <p>Temukan cerita, inspirasi, dan informasi seputar kue</p>
    <?php endif; ?>
</section>

<section class="blog-page">

<?php if ($artikelAktif): ?>

    <!-- DETAIL ARTIKEL -->

    <a href="blog.php" class="blog-back">
        <i class="fa-solid fa-arrow-left"></i>
        Kembali ke Blog
    </a>

    <article class="blog-detail">

        <?php
        $fileGambar = "assets/" . basename($artikelAktif['gambar']);

        if (!file_exists($fileGambar)) {
            $fileGambar = "assets/default.png";
        }
        ?>

        <img
            src="<?= e($fileGambar) ?>"
            alt="<?= e($artikelAktif['judul']) ?>"
            class="blog-detail-image"
        >

        <div class="blog-detail-content">

            <span class="blog-category">
                <?= e($artikelAktif['kategori']) ?>
            </span>

            <p class="blog-date">
                <i class="fa-regular fa-calendar"></i>
                <?= e($artikelAktif['tanggal']) ?>
            </p>

            <h2><?= e($artikelAktif['judul']) ?></h2>

            <?php foreach ($artikelAktif['isi'] as $paragraf): ?>
                <p><?= e($paragraf) ?></p>
            <?php endforeach; ?>

        </div>

    </article>

<?php else: ?>

    <!-- DAFTAR ARTIKEL -->

    <div class="blog-heading">
        <h2>Artikel Terbaru</h2>
        <p>Berbagai informasi menarik untuk menemani hari Anda.</p>
    </div>

    <div class="blog-grid">

        <?php foreach ($artikel as $item): ?>

            <?php
            $fileGambar = "assets/" . basename($item['gambar']);

            if (!file_exists($fileGambar)) {
                $fileGambar = "assets/default.png";
            }
            ?>

            <article class="blog-card">

                <a href="blog.php?artikel=<?= urlencode($item['slug']) ?>"
                   class="blog-image-link">

                    <div class="blog-image">
                        <img
                            src="<?= e($fileGambar) ?>"
                            alt="<?= e($item['judul']) ?>"
                        >
                    </div>

                </a>

                <div class="blog-card-content">

                    <span class="blog-category">
                        <?= e($item['kategori']) ?>
                    </span>

                    <p class="blog-date">
                        <i class="fa-regular fa-calendar"></i>
                        <?= e($item['tanggal']) ?>
                    </p>

                    <h3>
                        <a href="blog.php?artikel=<?= urlencode($item['slug']) ?>">
                            <?= e($item['judul']) ?>
                        </a>
                    </h3>

                    <p class="blog-excerpt">
                        <?= e($item['ringkasan']) ?>
                    </p>

                    <a href="blog.php?artikel=<?= urlencode($item['slug']) ?>"
                       class="blog-read-more">
                        Baca Selengkapnya
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

</section>

<?php require "footer.php"; ?>
