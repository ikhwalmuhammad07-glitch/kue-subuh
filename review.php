<?php
require "koneksi.php";
require "functions.php";

$id = $_GET["id"];

$data = $conn->query("
SELECT d.produk_id,p.nama,p.gambar
FROM detail_pesanan d
JOIN produk p ON d.produk_id=p.id
WHERE d.pesanan_id=$id
")->fetch_assoc();

$title="Review";
require "header.php";
?>

<div class="review-page">

    <img src="assets/<?= $data['gambar'] ?>" width="180">

    <h2><?= $data['nama'] ?></h2>

    <form action="simpan_review.php" method="post">

        <input type="hidden" name="pesanan" value="<?= $id ?>">
        <input type="hidden" name="produk" value="<?= $data['produk_id'] ?>">

        <div class="stars">

            <?php for($i=5;$i>=1;$i--): ?>

            <input type="radio" id="s<?= $i ?>" name="rating" value="<?= $i ?>" required>

            <label for="s<?= $i ?>">★</label>

            <?php endfor; ?>

        </div>

        <textarea name="komentar" placeholder="Bagaimana rasa kuenya?" required></textarea>

        <button class="btn-checkout">
            Kirim Review
        </button>

    </form>

</div>

<?php require "footer.php"; ?>