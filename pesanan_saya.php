<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user"]["id"];

/* Ambil semua pesanan user */
$stmt = $conn->prepare("
SELECT *
FROM pesanan
WHERE user_id=?
ORDER BY created_at DESC
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result = $stmt->get_result();

$title = "Pesanan Saya";
require "header.php";
?>

<section class="orders-page">

<div class="orders-header">
    <h1>📦 Pesanan Saya</h1>
    <p>Lacak status pesanan, pembayaran, dan refund Anda.</p>
</div>

<?php if($result->num_rows==0): ?>

<div class="empty-order">
    <div class="empty-icon">🛒</div>
    <h2>Belum ada pesanan</h2>
    <p>Yuk pilih kue favoritmu terlebih dahulu.</p>
    <a href="produk.php" class="btn-dark">Belanja Sekarang</a>
</div>

<?php else: ?>

<?php while($p=$result->fetch_assoc()): ?>

<?php
/* Progress */
$step=1;
if($p["status"]=="Diproses") $step=2;
if($p["status"]=="Diantar" || $p["status"]=="Siap Ambil") $step=3;
if($p["status"]=="Selesai") $step=4;

/* Detail */
$detail=$conn->query("
SELECT d.*, pr.nama
FROM detail_pesanan d
JOIN produk pr ON d.produk_id=pr.id
WHERE d.pesanan_id=".$p["id"]
);

/* Review */
$cek=$conn->prepare("
SELECT id FROM review
WHERE pesanan_id=? LIMIT 1
");
$cek->bind_param("i",$p["id"]);
$cek->execute();
$sudahReview=$cek->get_result()->num_rows;
?>

<div class="tracking-card">

    <!-- HEADER -->
    <div class="tracking-header">

        <div>
            <span class="tracking-badge <?= strtolower(str_replace(' ','-',$p["status"])) ?>">
                <?= strtoupper($p["status"]) ?>
            </span>

            <h2>#<?= e($p["nomor_pesanan"]) ?></h2>
            <p><?= date("d M Y • H:i",strtotime($p["created_at"])) ?></p>
        </div>

        <div class="header-total">
            Rp <?= number_format($p["total"],0,",",".") ?>
        </div>

    </div>

    <!-- PROGRESS -->
    <div class="tracking-progress">

        <div class="step <?= $step>=1?'active':'' ?>">
            <div class="circle">📝</div>
            <small>Pesanan</small>
        </div>

        <div class="line <?= $step>=2?'active':'' ?>"></div>

        <div class="step <?= $step>=2?'active':'' ?>">
            <div class="circle">👩‍🍳</div>
            <small>Diproses</small>
        </div>

        <div class="line <?= $step>=3?'active':'' ?>"></div>

        <div class="step <?= $step>=3?'active':'' ?>">
            <div class="circle">
                <?= $p["kurir"]=="Ambil di Tempat" ? "🏪" : "🚚" ?>
            </div>
            <small><?= $p["kurir"]=="Ambil di Tempat" ? "Siap Ambil" : "Delivery" ?></small>
        </div>

        <div class="line <?= $step>=4?'active':'' ?>"></div>

        <div class="step <?= $step>=4?'active':'' ?>">
            <div class="circle">✅</div>
            <small>Selesai</small>
        </div>

    </div>

    <hr class="track-divider">

    <!-- CONTENT -->
    <div class="tracking-content">

        <!-- ITEM -->
        <div class="tracking-items">

            <h3>🧾 Item Pesanan</h3>

            <?php
            $subtotalProduk=0;
            while($d=$detail->fetch_assoc()):
                $subtotalProduk += $d["subtotal"];
            ?>

            <div class="item-row">
                <div>
                    <strong><?= e($d["nama"]) ?></strong><br>
                    <small><?= $d["qty"] ?> × Rp <?= number_format($d["harga"],0,",",".") ?></small>
                </div>

                <span>Rp <?= number_format($d["subtotal"],0,",",".") ?></span>
            </div>

            <?php endwhile; ?>

            <div class="item-row">
                <div>Ongkir</div>

                <span>
                <?php
                if($p["kurir"]=="Ambil di Tempat"){
                    echo "Gratis";
                }else{
                    echo "Rp ".number_format($p["total"]-$subtotalProduk,0,",",".");
                }
                ?>
                </span>
            </div>

            <div class="total-row">
                <span>Total</span>
                <strong>Rp <?= number_format($p["total"],0,",",".") ?></strong>
            </div>

        </div>

        <!-- INFO -->
        <div class="tracking-info">

            <h3>📍 Alamat</h3>
            <p><strong><?= e($p["nama_penerima"]) ?></strong></p>
            <p><?= e($p["alamat"]) ?></p>

            <br>

            <h3>💳 Pembayaran</h3>
            <p><?= e($p["metode_bayar"]) ?></p>

            <br>

            <h3>🚚 Kurir</h3>
            <p><?= e($p["kurir"]) ?></p>

            <br>

            <h3>📞 No HP</h3>
            <p><?= e($p["no_hp"]) ?></p>

        </div>

    </div>

    <!-- ACTION -->
    <div class="tracking-action">

        <?php if($p["status"]=="Menunggu Pembayaran"): ?>

            <?php if($p["metode_bayar"]=="Transfer Bank"): ?>

                <a href="pembayaran.php?id=<?= $p["id"] ?>" class="btn-review">
                    💳 Bayar Sekarang
                </a>

            <?php elseif($p["metode_bayar"]=="QRIS"): ?>

                <a href="pembayaran_qris.php?id=<?= $p["id"] ?>" class="btn-review">
                    📱 Bayar QRIS
                </a>

            <?php else: ?>

                <div class="review-done">
                    💵 Pembayaran dilakukan saat pesanan diterima (COD)
                </div>

            <?php endif; ?>

            <form action="batalkan_pesanan.php" method="post">
                <input type="hidden" name="id" value="<?= $p["id"] ?>">
                <button class="btn-outline">
                    ❌ Batalkan Pesanan
                </button>
            </form>

        <?php elseif($p["status"]=="Menunggu Verifikasi"): ?>

            <div class="review-done">
                ⏳ Bukti pembayaran sedang diverifikasi admin.
            </div>

            <form action="batalkan_pesanan.php" method="post">
                <input type="hidden" name="id" value="<?= $p["id"] ?>">
                <button class="btn-outline">
                    ❌ Batalkan Pesanan
                </button>
            </form>

        <?php elseif($p["status"]=="Menunggu Refund"): ?>

            <div class="refund-wait">
                <strong>💸 Refund Sedang Diproses</strong><br>
                Dana akan dikembalikan maksimal 1×24 jam setelah diverifikasi admin.
            </div>

        <?php elseif($p["status"]=="Refund Berhasil"): ?>

            <div class="refund-success">
                <strong>💰 Refund Berhasil</strong><br>
                Dana telah berhasil dikembalikan ke metode pembayaran Anda.
            </div>

        <?php elseif($p["status"]=="Selesai" && !$sudahReview): ?>

            <a href="review.php?id=<?= $p["id"] ?>" class="btn-review">
                ⭐ Beri Rating & Review
            </a>

        <?php elseif($sudahReview): ?>

            <div class="review-done">
                ⭐ Terima kasih! Review Anda sudah terkirim.
            </div>

        <?php endif; ?>

    </div>

</div>

<?php endwhile; ?>
<?php endif; ?>

</section>

<?php require "footer.php"; ?>