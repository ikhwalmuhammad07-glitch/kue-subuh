<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$title = "Checkout";
require "header.php";

$items = cartItems($conn);
$subtotal = cartTotal($conn);

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}
?>

<section class="page-header">
    <small>CHECKOUT</small>
    <h1>Checkout Pesanan</h1>
    <p>Lengkapi data diri sebelum membuat pesanan</p>
</section>

<section class="checkout-page">

<div class="checkout-grid">

    <!-- FORM -->
    <div class="checkout-form">

        <h2>Data Pembeli</h2>

        <?php if(isset($_SESSION["error"])): ?>
            <div class="error-box">
                <?= $_SESSION["error"]; unset($_SESSION["error"]); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="proses_pesanan.php">

            <label>Nama Lengkap</label>
            <input type="text" name="nama" required>

            <label>Email</label>
            <input type="email" name="email" required>

            <label>Nomor Telepon</label>
            <input type="text" name="telepon" required>

            <label>Alamat Lengkap</label>
            <textarea name="alamat" rows="4" required></textarea>

            <label>Jarak dari Toko</label>
            <select name="jarak" id="jarak" required>
                <option value="">-- Pilih Jarak --</option>
                <option value="3">0–3 km</option>
                <option value="7">4–7 km</option>
                <option value="10">8–10 km</option>
                <option value="15">11–15 km</option>
            </select>

            <label>Metode Pembayaran</label>
            <select name="pembayaran" required>
                <option value="">-- Pilih --</option>
                <option value="COD">COD</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="QRIS">QRIS</option>
            </select>

            <label>Kode Promo</label>
            <input
                type="text"
                name="promo"
                id="promoInput"
                placeholder="Contoh: HEMAT5K">

            <small class="promo-note">
                🎁 Gunakan kode <b>HEMAT5K</b> untuk potongan Rp5.000 (Min. Rp30.000)
            </small>

            <label>Metode Pengiriman</label>

            <div class="radio-group">

                <label class="radio-card">
                    <input type="radio" name="kurir" value="Delivery" checked>
                    <div>
                        <strong>🚚 Delivery</strong>
                        <p>0–10 km</p>
                        <small>Gratis ongkir min. Rp75.000</small>
                    </div>
                </label>

                <label class="radio-card">
                    <input type="radio" name="kurir" value="SPX">
                    <div>
                        <strong>📦 SPX Express</strong>
                        <p>11–15 km</p>
                        <small>Ongkir Rp15.000</small>
                    </div>
                </label>

                <label class="radio-card">
                    <input type="radio" name="kurir" value="Ambil di Tempat">
                    <div>
                        <strong>🏪 Ambil di Tempat</strong>
                        <p>Datang langsung ke toko</p>
                        <small>Tanpa ongkir</small>
                    </div>
                </label>

            </div>

            <button class="btn-checkout" type="submit">
                Buat Pesanan
            </button>

        </form>

    </div>

    <!-- RINGKASAN -->
    <div class="summary">

        <h3>Ringkasan Pesanan</h3>

        <?php foreach($items as $p): ?>
        <div class="summary-item">

            <img src="assets/<?= e($p['gambar']) ?>" alt="<?= e($p['nama']) ?>">

            <div class="summary-info">
                <h4><?= e($p['nama']) ?></h4>
                <small><?= $p['qty'] ?> × <?= rupiah($p['harga']) ?></small>
            </div>

            <strong><?= rupiah($p['subtotal']) ?></strong>

        </div>
        <?php endforeach; ?>

        <hr>

        <div class="sum-row">
            <span>Subtotal</span>
            <strong>Rp <?= number_format($subtotal,0,",",".") ?></strong>
        </div>

        <div class="sum-row">
            <span>Diskon</span>
            <strong id="diskon">Rp 0</strong>
        </div>

        <div class="sum-row">
            <span>Ongkir</span>
            <strong id="ongkir">Rp 0</strong>
        </div>

        <div class="promo-info" id="promoInfo">
            🎁 Gratis ongkir min. Rp75.000 (Delivery)
        </div>

        <div class="sum-row total">
            <span>Total</span>
            <strong id="grandTotal">
                Rp <?= number_format($subtotal,0,",",".") ?>
            </strong>
        </div>

    </div>

</div>

</section>

<script>
const subtotal = <?= $subtotal ?>;

const jarak = document.getElementById("jarak");
const promoInput = document.getElementById("promoInput");

const delivery = document.querySelector('input[value="Delivery"]');
const spx = document.querySelector('input[value="SPX"]');
const ambil = document.querySelector('input[value="Ambil di Tempat"]');

const ongkir = document.getElementById("ongkir");
const total = document.getElementById("grandTotal");
const diskon = document.getElementById("diskon");
const info = document.getElementById("promoInfo");

function rupiah(n){
    return "Rp " + n.toLocaleString("id-ID");
}

function hitungTotal(){

    let km = parseInt(jarak.value || 0);

    // Reset
    delivery.disabled = false;

    // Belanja di bawah 30rb
    if(subtotal < 30000){
        delivery.disabled = true;

        if(delivery.checked){
            ambil.checked = true;
        }
    }

    // 11–15 km wajib SPX
    if(km === 15){
        delivery.disabled = true;
        spx.checked = true;
    }

    const kurir = document.querySelector('input[name="kurir"]:checked').value;

    let biaya = 0;
    let potongan = 0;

    if(kurir === "Ambil di Tempat"){

        biaya = 0;
        info.innerHTML = "🏪 Ambil di Tempat • Tanpa ongkir";

    }

    else if(kurir === "Delivery"){

        if(km <= 3) biaya = 3000;
        else if(km <= 7) biaya = 5000;
        else biaya = 8000;

        if(subtotal >= 75000){
            biaya = 0;
            info.innerHTML = "🎉 Gratis Ongkir Delivery";
        }else{
            info.innerHTML = "🚚 Delivery aktif";
        }

    }

    else if(kurir === "SPX"){

        biaya = 15000;
        info.innerHTML = "📦 SPX Express (11–15 km)";

    }

    // Promo
    if(promoInput.value.trim().toUpperCase() === "HEMAT5K" && subtotal >= 30000){
        potongan = 5000;
        info.innerHTML += "<br>🎁 Promo HEMAT5K digunakan";
    }

    ongkir.innerHTML = rupiah(biaya);
    diskon.innerHTML = rupiah(potongan);
    total.innerHTML = rupiah(subtotal + biaya - potongan);
}

jarak.addEventListener("change", hitungTotal);
promoInput.addEventListener("keyup", hitungTotal);

document.querySelectorAll('input[name="kurir"]').forEach(r=>{
    r.addEventListener("change", hitungTotal);
});

hitungTotal();
</script>

<?php require "footer.php"; ?>