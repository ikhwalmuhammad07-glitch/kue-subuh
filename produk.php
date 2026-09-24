<?php
require "koneksi.php";
$title = "Produk";
require "header.php";

/* Produk + Rating */
$r = $conn->query("
SELECT p.*,
COALESCE(AVG(rv.rating),0) AS rata_rating,
COUNT(rv.id) AS jumlah_review
FROM produk p
LEFT JOIN review rv ON p.id = rv.produk_id
GROUP BY p.id
ORDER BY p.id DESC
");
?>

<section class="page-header">
    <small>KATALOG KUE</small>
    <h1>Produk Kue Subuh</h1>
    <p>Kue segar dipanggang setiap hari</p>
</section>

<section class="produk-list">
    <div class="grid">

        <?php while($p = $r->fetch_assoc()): ?>

        <a href="detail_produk.php?id=<?= $p['id'] ?>" class="produk-link">

            <article class="card">

                <div class="card-img">
                    <?php if(!empty($p['gambar']) && file_exists("assets/".$p['gambar'])): ?>
                        <img src="assets/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>">
                    <?php else: ?>
                        <img src="assets/default.png" alt="Produk">
                    <?php endif; ?>
                </div>

                <div class="card-body">

                    <h3><?= htmlspecialchars($p['nama']) ?></h3>

                    <div class="rating-box">
                        ⭐ <?= number_format($p['rata_rating'],1) ?>
                        <span>(<?= $p['jumlah_review'] ?> review)</span>
                    </div>

                    <p class="harga">
                        Rp <?= number_format($p['harga'],0,',','.') ?>
                    </p>

                    <p class="stok">
                        📦 Stok <?= $p['stok'] ?> pcs
                    </p>

                    <p class="desc">
                        <?= htmlspecialchars($p['deskripsi']) ?>
                    </p>

                    <?php if($p['stok']>0): ?>
                        <div class="btn-card">Lihat Detail</div>
                    <?php else: ?>
                        <div class="btn-habis">Stok Habis</div>
                    <?php endif; ?>

                </div>

            </article>

        </a>

        <?php endwhile; ?>

    </div>
</section>

<?php require "footer.php"; ?>