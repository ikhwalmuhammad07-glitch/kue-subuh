<?php
require "koneksi.php";
require "functions.php";

$id = (int)$_GET["id"];

$produk = $conn->query("
SELECT p.*,
COALESCE(AVG(r.rating),0) rata,
COUNT(r.id) total_review
FROM produk p
LEFT JOIN review r ON p.id=r.produk_id
WHERE p.id=$id
")->fetch_assoc();

if(!$produk){
    header("Location: produk.php");
    exit;
}

$review = $conn->query("
SELECT r.*, u.nama
FROM review r
JOIN users u ON r.user_id=u.id
WHERE r.produk_id=$id
ORDER BY r.created_at DESC
");

$title = $produk["nama"];
require "header.php";
?>

<!-- Tombol Kembali -->
<div class="back-produk">
    <a href="produk.php">← Kembali ke Produk</a>
</div>

<section class="detail-page">

<div class="detail-grid">

    <div class="detail-image">
        <img src="assets/<?= $produk['gambar'] ?>">
    </div>

    <div class="detail-info">

        <h1><?= htmlspecialchars($produk["nama"]) ?></h1>

        <div class="rating-detail">
            ⭐ <?= number_format($produk["rata"],1) ?>
            <span>(<?= $produk["total_review"] ?> review)</span>
        </div>

        <h2 class="harga-detail">
            Rp <?= number_format($produk["harga"],0,",",".") ?>
        </h2>

        <p class="desc-detail">
            <?= htmlspecialchars($produk["deskripsi"]) ?>
        </p>

        <p class="stok-detail">
            📦 Stok tersedia: <strong><?= $produk["stok"] ?></strong>
        </p>

        <?php if($produk["stok"]>0): ?>

        <form action="tambah_keranjang.php" method="post">

            <input type="hidden" name="id" value="<?= $produk["id"] ?>">

            <div class="qty-wrap">

                <button type="button" id="minus">−</button>

                <input
                    id="qty"
                    name="qty"
                    type="number"
                    value="1"
                    min="1"
                    max="<?= $produk["stok"] ?>">

                <button type="button" id="plus">+</button>

            </div>

            <button class="btn-dark">
                🛒 Tambah ke Keranjang
            </button>

        </form>

        <?php endif; ?>

    </div>

</div>

<div class="review-section">

    <h2>⭐ Semua Review Pelanggan</h2>

    <?php if($review->num_rows==0): ?>

        <div class="no-review">
            Belum ada review untuk produk ini.
        </div>

    <?php else: ?>

        <?php while($r=$review->fetch_assoc()): ?>

        <div class="review-card">

            <div class="review-head">

                <div class="avatar">
                    <?= strtoupper(substr($r["nama"],0,1)) ?>
                </div>

                <div>
                    <strong><?= htmlspecialchars($r["nama"]) ?></strong>

                    <div class="review-star">
                        <?= str_repeat("⭐",$r["rating"]) ?>
                    </div>
                </div>

            </div>

            <p><?= htmlspecialchars($r["komentar"]) ?></p>

        </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

</section>

<script>
const qty=document.getElementById("qty");

if(qty){

document.getElementById("plus").onclick=()=>{

if(parseInt(qty.value)<parseInt(qty.max))
qty.value++;

}

document.getElementById("minus").onclick=()=>{

if(parseInt(qty.value)>1)
qty.value--;

}

}
</script>

<?php require "footer.php"; ?>