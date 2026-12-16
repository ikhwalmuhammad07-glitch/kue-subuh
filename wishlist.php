
<?php
require "koneksi.php";
require_once "functions.php";

$title = "Wishlist";
require "header.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];

// Ambil wishlist milik pengguna
$stmt = $conn->prepare("
    SELECT 
        w.id AS wishlist_id,
        p.id,
        p.nama,
        p.deskripsi,
        p.harga,
        p.stok,
        p.gambar
    FROM wishlist w
    JOIN produk p ON w.produk_id = p.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<section class="page-header">
    <small>PRODUK FAVORIT</small>
    <h1>Wishlist Saya</h1>
    <p>Simpan kue favoritmu agar mudah ditemukan kembali</p>
</section>

<section class="wishlist-page">

    <?php if ($result->num_rows === 0): ?>

        <div class="empty-wishlist">
            <div class="empty-icon">♡</div>
            <h2>Wishlist Masih Kosong</h2>
            <p>Belum ada kue favorit yang kamu simpan.</p>

            <a href="produk.php" class="btn-dark">
                Jelajahi Produk
            </a>
        </div>

    <?php else: ?>

        <div class="wishlist-grid">

            <?php while ($p = $result->fetch_assoc()): ?>

                <article class="wishlist-card">

                    <div class="wishlist-image">
                        <?php if (
                            !empty($p["gambar"]) &&
                            file_exists("assets/" . $p["gambar"])
                        ): ?>
                            <img
                                src="assets/<?= e($p["gambar"]) ?>"
                                alt="<?= e($p["nama"]) ?>"
                            >
                        <?php else: ?>
                            <img src="assets/default.png" alt="Produk">
                        <?php endif; ?>
                    </div>

                    <div class="wishlist-info">

                        <h3><?= e($p["nama"]) ?></h3>

                        <p class="wishlist-price">
                            <?= rupiah($p["harga"]) ?>
                        </p>

                        <p class="wishlist-stock">
                            <?= $p["stok"] > 0
                                ? "Stok tersedia: " . (int)$p["stok"] . " pcs"
                                : "Stok habis"
                            ?>
                        </p>

                        <div class="wishlist-actions">

                            <a
                                href="detail_produk.php?id=<?= (int)$p["id"] ?>"
                                class="wishlist-detail"
                            >
                                Lihat Detail
                            </a>

                            <?php if ($p["stok"] > 0): ?>
                                <form
                                    action="wishlist_aksi.php"
                                    method="POST"
                                >
                                    <input type="hidden" name="aksi" value="keranjang">
                                    <input type="hidden" name="produk_id" value="<?= (int)$p["id"] ?>">

                                    <button type="submit" class="wishlist-cart">
                                        + Keranjang
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form
                                action="wishlist_aksi.php"
                                method="POST"
                                onsubmit="return confirm('Hapus produk ini dari wishlist?')"
                            >
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="wishlist_id" value="<?= (int)$p["wishlist_id"] ?>">

                                <button type="submit" class="wishlist-delete">
                                    Hapus
                                </button>
                            </form>

                        </div>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php endif; ?>

</section>

<?php
$stmt->close();
require "footer.php";
?>
