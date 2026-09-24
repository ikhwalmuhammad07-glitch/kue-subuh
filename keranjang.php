<?php
require "koneksi.php";
$title = "Keranjang";
require "header.php";

$items = cartItems($conn);
$total = cartTotal($conn);
?>

<section class="page-header">
    <small>BELANJA</small>
    <h1>Keranjang Belanja</h1>
    <p>Periksa kembali pesanan Anda</p>
</section>

<section class="cart-page">

<?php if(empty($items)): ?>

    <div class="empty-cart">
        <div class="empty-icon">🛒</div>

        <h2>Keranjang Masih Kosong</h2>

        <p>Yuk pilih kue favoritmu terlebih dahulu.</p>

        <a href="produk.php" class="btn-dark">
            Lihat Produk
        </a>
    </div>

<?php else: ?>

<div class="cart-grid">

    <!-- ================= ITEM ================= -->
    <div class="cart-items">

    <?php foreach($items as $p): ?>

        <div class="cart-card">

            <img src="assets/<?= e($p['gambar']) ?>" alt="<?= e($p['nama']) ?>">

            <div class="cart-info">

                <h3><?= e($p['nama']) ?></h3>

                <p><?= e($p['deskripsi']) ?></p>

                <div class="cart-bottom">

                    <span><?= rupiah($p['harga']) ?></span>

                    <div class="qty-box">

                        <!-- Minus -->
                        <form action="update_keranjang.php" method="post" class="cart-form">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="aksi" value="kurang">
                            <input type="hidden" name="scroll" class="scroll-input">

                            <button type="submit">−</button>
                        </form>

                        <!-- Qty -->
                        <form action="update_keranjang.php" method="post" class="cart-form">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="aksi" value="set">
                            <input type="hidden" name="scroll" class="scroll-input">

                            <input
                                type="number"
                                name="qty"
                                value="<?= $p['qty'] ?>"
                                min="1"
                                max="<?= $p['stok'] ?>"
                                class="qty-input"
                                onchange="this.form.submit()">
                        </form>

                        <!-- Plus -->
                        <form action="update_keranjang.php" method="post" class="cart-form">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="aksi" value="tambah">
                            <input type="hidden" name="scroll" class="scroll-input">

                            <button type="submit">+</button>
                        </form>

                    </div>

                </div>

            </div>

            <div class="cart-subtotal">
                <?= rupiah($p['subtotal']) ?>
            </div>

        </div>

    <?php endforeach; ?>

    </div>

    <!-- ================= RINGKASAN ================= -->
    <div class="summary">

        <h3>Ringkasan Pesanan</h3>

        <div class="sum-row">
            <span>Total Item</span>
            <strong><?= cartCount() ?></strong>
        </div>

        <div class="sum-row total">
            <span>Total</span>
            <strong><?= rupiah($total) ?></strong>
        </div>

        <a href="checkout.php" class="btn-checkout">
            Checkout
        </a>

    </div>

</div>

<?php endif; ?>

</section>

<?php require "footer.php"; ?>

<script>
// ================= SIMPAN POSISI SCROLL =================

document.querySelectorAll(".cart-form").forEach(form => {

    form.addEventListener("submit", () => {

        const input = form.querySelector(".scroll-input");

        if(input){
            input.value = window.scrollY;
        }

    });

});

// ================= KEMBALIKAN SCROLL =================

window.addEventListener("load", () => {

    const y = new URLSearchParams(window.location.search).get("scroll");

    if(y){

        history.scrollRestoration = "manual";

        window.scrollTo({
            top: parseInt(y),
            behavior: "instant"
        });

    }

});
</script>