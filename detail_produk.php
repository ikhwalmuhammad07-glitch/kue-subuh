<?php

require "koneksi.php";
require "functions.php";

$id = (int)($_GET["id"] ?? 0);


/* =========================
   AMBIL DATA PRODUK
========================= */

$produk = $conn->query("
    SELECT 
        p.*,
        COALESCE(AVG(r.rating), 0) AS rata,
        COUNT(r.id) AS total_review
    FROM produk p
    LEFT JOIN review r 
        ON p.id = r.produk_id
    WHERE p.id = $id
    GROUP BY p.id
")->fetch_assoc();


/* =========================
   CEK PRODUK
========================= */

if (!$produk) {
    header("Location: produk.php");
    exit;
}


/* =========================
   AMBIL SEMUA REVIEW
========================= */

$review = $conn->query("
    SELECT 
        r.*,
        u.nama
    FROM review r
    JOIN users u 
        ON r.user_id = u.id
    WHERE r.produk_id = $id
    ORDER BY r.created_at DESC
");


$title = $produk["nama"];

require "header.php";

?>

<!-- =========================
     TOMBOL KEMBALI
========================= -->

<div class="back-produk">
    <a href="produk.php">← Kembali ke Produk</a>
</div>


<section class="detail-page">

    <div class="detail-grid">


        <!-- =========================
             GAMBAR PRODUK
        ========================= -->

        <div class="detail-image">

            <img 
                src="assets/<?= htmlspecialchars($produk['gambar']) ?>"
                alt="<?= htmlspecialchars($produk['nama']) ?>"
            >

        </div>


        <!-- =========================
             INFORMASI PRODUK
        ========================= -->

        <div class="detail-info">

            <h1>
                <?= htmlspecialchars($produk["nama"]) ?>
            </h1>


            <!-- RATING -->

            <div class="rating-detail">

                ⭐ <?= number_format($produk["rata"], 1) ?>

                <span>
                    (<?= $produk["total_review"] ?> review)
                </span>

            </div>


            <!-- HARGA -->

            <h2 class="harga-detail">

                Rp <?= number_format(
                    $produk["harga"],
                    0,
                    ",",
                    "."
                ) ?>

            </h2>


            <!-- DESKRIPSI -->

            <p class="desc-detail">

                <?= htmlspecialchars($produk["deskripsi"]) ?>

            </p>


            <!-- STOK -->

            <p class="stok-detail">

                📦 Stok tersedia:

                <strong>
                    <?= $produk["stok"] ?>
                </strong>

            </p>


            <!-- =========================
                 TAMBAH KE KERANJANG
            ========================= -->

            <?php if ($produk["stok"] > 0): ?>

                <form 
                    action="tambah_keranjang.php"
                    method="post"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $produk["id"] ?>"
                    >


                    <div class="qty-wrap">

                        <button
                            type="button"
                            id="minus"
                        >
                            −
                        </button>


                        <input
                            id="qty"
                            name="qty"
                            type="number"
                            value="1"
                            min="1"
                            max="<?= $produk["stok"] ?>"
                        >


                        <button
                            type="button"
                            id="plus"
                        >
                            +
                        </button>

                    </div>


                    <button
                        type="submit"
                        class="btn-dark"
                    >
                        🛒 Tambah ke Keranjang
                    </button>

                </form>

            <?php else: ?>

                <button
                    class="btn-dark"
                    disabled
                    style="opacity:.6; cursor:not-allowed;"
                >
                    Stok Habis
                </button>

            <?php endif; ?>


            <!-- =========================
                 TOMBOL WISHLIST
            ========================= -->

            <?php if (isset($_SESSION["user"])): ?>

                <form
                    action="wishlist_aksi.php"
                    method="POST"
                    class="detail-wishlist-form"
                >

                    <input
                        type="hidden"
                        name="aksi"
                        value="tambah"
                    >

                    <input
                        type="hidden"
                        name="produk_id"
                        value="<?= (int)$produk["id"] ?>"
                    >

                    <button
                        type="submit"
                        class="btn-wishlist-detail"
                    >
                        ♡ Tambahkan ke Wishlist
                    </button>

                </form>

            <?php else: ?>

                <a
                    href="login.php"
                    class="btn-wishlist-detail"
                >
                    ♡ Login untuk Menyimpan Favorit
                </a>

            <?php endif; ?>

        </div>

    </div>



    <!-- =========================
         REVIEW PELANGGAN
    ========================= -->

    <div class="review-section">

        <h2>
            ⭐ Semua Review Pelanggan
        </h2>


        <?php if ($review->num_rows == 0): ?>

            <div class="no-review">

                Belum ada review untuk produk ini.

            </div>


        <?php else: ?>


            <?php while ($r = $review->fetch_assoc()): ?>


                <div class="review-card">


                    <!-- DATA PELANGGAN -->

                    <div class="review-head">


                        <div class="avatar">

                            <?= strtoupper(
                                substr(
                                    $r["nama"],
                                    0,
                                    1
                                )
                            ) ?>

                        </div>


                        <div>

                            <strong>
                                <?= htmlspecialchars(
                                    $r["nama"]
                                ) ?>
                            </strong>


                            <div class="review-star">

                                <?= str_repeat(
                                    "⭐",
                                    (int)$r["rating"]
                                ) ?>

                            </div>

                        </div>

                    </div>



                    <!-- KOMENTAR PELANGGAN -->

                    <p class="customer-review-text">

                        <?= nl2br(
                            htmlspecialchars(
                                $r["komentar"]
                            )
                        ) ?>

                    </p>



                    <!-- BALASAN ADMIN -->

                    <?php if (
                        !empty($r["balasan_admin"])
                    ): ?>

                        <div class="admin-reply-customer">


                            <div class="admin-reply-title">

                                💬 Balasan Kue Subuh

                            </div>


                            <p>

                                <?= nl2br(
                                    htmlspecialchars(
                                        $r["balasan_admin"]
                                    )
                                ) ?>

                            </p>


                        </div>

                    <?php endif; ?>


                </div>


            <?php endwhile; ?>


        <?php endif; ?>

    </div>

</section>



<!-- =========================
     JAVASCRIPT QUANTITY
========================= -->

<script>

const qty = document.getElementById("qty");

if (qty) {

    const plus = document.getElementById("plus");
    const minus = document.getElementById("minus");


    plus.onclick = function () {

        if (
            parseInt(qty.value) <
            parseInt(qty.max)
        ) {

            qty.value++;

        }

    };


    minus.onclick = function () {

        if (
            parseInt(qty.value) > 1
        ) {

            qty.value--;

        }

    };

}

</script>


<?php require "footer.php"; ?>
