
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

/* =========================
   AMBIL SEMUA PENGATURAN
   TERMASUK YANG NONAKTIF
========================= */
$pengaturanPengiriman = [];

$queryPengiriman = $conn->query("
    SELECT
        kode_metode,
        nama_metode,
        jarak_min,
        jarak_max,
        biaya,
        minimal_belanja,
        gratis_min_belanja,
        estimasi_pengiriman,
        aktif
    FROM pengaturan_pengiriman
    ORDER BY id ASC
");

if ($queryPengiriman) {
    while ($row = $queryPengiriman->fetch_assoc()) {
        $pengaturanPengiriman[] = [
            "kode" => $row["kode_metode"],
            "nama" => $row["nama_metode"],
            "jarak_min" => (int) $row["jarak_min"],
            "jarak_max" => (int) $row["jarak_max"],
            "biaya" => (int) $row["biaya"],
            "minimal_belanja" => (int) $row["minimal_belanja"],
            "gratis_min_belanja" => (int) $row["gratis_min_belanja"],
            "estimasi" => $row["estimasi_pengiriman"] ?? "",
            "aktif" => (int) $row["aktif"]
        ];
    }
}

$pengaturanJSON = json_encode(
    $pengaturanPengiriman,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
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

        <?php if (isset($_SESSION["error"])): ?>
            <div class="error-box">
                <?= htmlspecialchars($_SESSION["error"], ENT_QUOTES, "UTF-8"); ?>
                <?php unset($_SESSION["error"]); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="proses_pesanan.php" id="checkoutForm">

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
                <option value="Virtual Account BCA">Virtual Account BCA</option>
            </select>

            <label>Kode Promo</label>
            <input
                type="text"
                name="promo"
                id="promoInput"
                placeholder="Contoh: HEMAT5K"
            >

            <small class="promo-note">
                🎁 Gunakan kode <b>HEMAT5K</b> untuk potongan Rp5.000 (Min. Rp30.000)
            </small>

            <label>Metode Pengiriman</label>

            <div class="radio-group">

                <label class="radio-card" id="cardDelivery">
                    <input
                        type="radio"
                        name="kurir"
                        value="Delivery"
                        id="radioDelivery"
                    >
                    <div>
                        <strong>🚚 Delivery</strong>
                        <p>0–10 km</p>
                        <small id="infoDelivery">Ongkir mengikuti pengaturan toko</small>
                        <small class="status-metode" id="statusDelivery"></small>
                    </div>
                </label>

                <label class="radio-card" id="cardSPX">
                    <input
                        type="radio"
                        name="kurir"
                        value="SPX"
                        id="radioSPX"
                    >
                    <div>
                        <strong>📦 SPX Express</strong>
                        <p>11–15 km</p>
                        <small id="infoSPX">Ongkir mengikuti pengaturan toko</small>
                        <small class="status-metode" id="statusSPX"></small>
                    </div>
                </label>

                <label class="radio-card" id="cardAmbil">
                    <input
                        type="radio"
                        name="kurir"
                        value="Ambil di Tempat"
                        id="radioAmbil"
                    >
                    <div>
                        <strong>🏪 Ambil di Tempat</strong>
                        <p>Datang langsung ke toko</p>
                        <small id="infoAmbil">Tanpa ongkir jika metode aktif</small>
                        <small class="status-metode" id="statusAmbil"></small>
                    </div>
                </label>

            </div>

            <div id="pesanPengiriman" class="promo-info" style="display:none;"></div>

            <button class="btn-checkout" type="submit" id="btnCheckout">
                Buat Pesanan
            </button>

        </form>

    </div>

    <!-- RINGKASAN -->
    <div class="summary">

        <h3>Ringkasan Pesanan</h3>

        <?php foreach ($items as $p): ?>
        <div class="summary-item">

            <img
                src="assets/<?= e($p["gambar"]) ?>"
                alt="<?= e($p["nama"]) ?>"
            >

            <div class="summary-info">
                <h4><?= e($p["nama"]) ?></h4>
                <small>
                    <?= $p["qty"] ?> × <?= rupiah($p["harga"]) ?>
                </small>
            </div>

            <strong><?= rupiah($p["subtotal"]) ?></strong>

        </div>
        <?php endforeach; ?>

        <hr>

        <div class="sum-row">
            <span>Subtotal</span>
            <strong>Rp <?= number_format($subtotal, 0, ",", ".") ?></strong>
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
            Pilih metode pengiriman untuk melihat biaya dan estimasi
        </div>

        <div class="sum-row total">
            <span>Total</span>
            <strong id="grandTotal">
                Rp <?= number_format($subtotal, 0, ",", ".") ?>
            </strong>
        </div>

    </div>

</div>

</section>

<style>
/* Tampilan metode yang dinonaktifkan */
.radio-card.metode-nonaktif {
    opacity: 0.45;
    cursor: not-allowed;
    filter: grayscale(0.7);
}

.radio-card.metode-nonaktif input {
    cursor: not-allowed;
}

.radio-card.metode-aktif {
    opacity: 1;
    cursor: pointer;
}

.status-metode {
    display: block;
    margin-top: 5px;
    font-weight: 600;
}

.status-metode.nonaktif {
    color: #b3261e;
}

.status-metode.aktif {
    color: #287a42;
}
</style>

<script>
const subtotal = <?= (int) $subtotal ?>;
const pengaturanPengiriman = <?= $pengaturanJSON ?: "[]" ?>;

const jarak = document.getElementById("jarak");
const promoInput = document.getElementById("promoInput");

const radioDelivery = document.getElementById("radioDelivery");
const radioSPX = document.getElementById("radioSPX");
const radioAmbil = document.getElementById("radioAmbil");

const ongkirElement = document.getElementById("ongkir");
const totalElement = document.getElementById("grandTotal");
const diskonElement = document.getElementById("diskon");
const infoElement = document.getElementById("promoInfo");
const pesanPengiriman = document.getElementById("pesanPengiriman");
const btnCheckout = document.getElementById("btnCheckout");

const metode = {
    "Delivery": {
        radio: radioDelivery,
        card: document.getElementById("cardDelivery"),
        info: document.getElementById("infoDelivery"),
        status: document.getElementById("statusDelivery")
    },
    "SPX": {
        radio: radioSPX,
        card: document.getElementById("cardSPX"),
        info: document.getElementById("infoSPX"),
        status: document.getElementById("statusSPX")
    },
    "Ambil di Tempat": {
        radio: radioAmbil,
        card: document.getElementById("cardAmbil"),
        info: document.getElementById("infoAmbil"),
        status: document.getElementById("statusAmbil")
    }
};

function rupiah(angka) {
    return "Rp " + Number(angka).toLocaleString("id-ID");
}

function cariPengaturan(kode, km) {
    return pengaturanPengiriman.find(item =>
        item.kode === kode &&
        km >= item.jarak_min &&
        km <= item.jarak_max
    );
}

function pengaturanAktif(kode, km) {
    const data = cariPengaturan(kode, km);
    return data && data.aktif === 1 ? data : null;
}

function cariJarakAktif(kode) {
    return pengaturanPengiriman.find(item =>
        item.kode === kode && item.aktif === 1
    );
}

function aturTampilanMetode() {

    const km = parseInt(jarak.value || 0);

    const daftar = [
        {
            kode: "Delivery",
            data: pengaturanAktif("Delivery", km)
        },
        {
            kode: "SPX",
            data: pengaturanAktif("SPX", km)
        },
        {
            kode: "Ambil di Tempat",
            data: pengaturanAktif("Ambil di Tempat", 0)
        }
    ];

    daftar.forEach(item => {

        const elemen = metode[item.kode];
        const aktif = !!item.data;

        elemen.radio.disabled = !aktif;

        elemen.card.classList.toggle(
            "metode-nonaktif",
            !aktif
        );

        elemen.card.classList.toggle(
            "metode-aktif",
            aktif
        );

        elemen.status.textContent = aktif
            ? "● Aktif"
            : "● Tidak tersedia";

        elemen.status.className = aktif
            ? "status-metode aktif"
            : "status-metode nonaktif";

        if (item.data) {

            let teks = rupiah(item.data.biaya);

            if (item.data.gratis_min_belanja > 0) {
                teks += " • Gratis min. " +
                    rupiah(item.data.gratis_min_belanja);
            }

            elemen.info.textContent = teks;

        } else {

            const dataLain = cariJarakAktif(item.kode);

            if (dataLain) {
                elemen.info.textContent =
                    "Tidak tersedia untuk jarak yang dipilih";
            } else {
                elemen.info.textContent =
                    "Dinonaktifkan oleh admin";
            }
        }
    });

    /* Jika metode yang dipilih tidak tersedia,
       pilih metode aktif yang sesuai atau ambil di tempat. */
    const terpilih = document.querySelector('input[name="kurir"]:checked');

    if (!terpilih || terpilih.disabled) {

        radioDelivery.checked = false;
        radioSPX.checked = false;
        radioAmbil.checked = false;

        if (pengaturanAktif("Delivery", km)) {
            radioDelivery.checked = true;
        } else if (pengaturanAktif("SPX", km)) {
            radioSPX.checked = true;
        } else if (pengaturanAktif("Ambil di Tempat", 0)) {
            radioAmbil.checked = true;
        }
    }

    const pilihan = document.querySelector('input[name="kurir"]:checked');

    btnCheckout.disabled = !pilihan;

    if (!pilihan) {
        pesanPengiriman.style.display = "block";
        pesanPengiriman.textContent =
            "Tidak ada metode pengiriman yang tersedia untuk pilihan jarak ini.";
    } else {
        pesanPengiriman.style.display = "none";
    }
}

function hitungTotal() {

    aturTampilanMetode();

    const pilihan = document.querySelector('input[name="kurir"]:checked');

    let biaya = 0;
    let potongan = 0;
    let info = "";

    if (pilihan) {

        const kode = pilihan.value;
        const km = kode === "Ambil di Tempat"
            ? 0
            : parseInt(jarak.value || 0);

        const data = pengaturanAktif(kode, km);

        if (data) {

            biaya = data.biaya;

            if (subtotal < data.minimal_belanja) {
                info =
                    "Minimal belanja " +
                    rupiah(data.minimal_belanja) +
                    " untuk metode ini.";
            }

            if (
                data.gratis_min_belanja > 0 &&
                subtotal >= data.gratis_min_belanja
            ) {
                biaya = 0;
                info = "🎉 Gratis ongkir!";
            }

            if (data.estimasi) {
                info += (info ? " • " : "") +
                    "Estimasi: " + data.estimasi;
            }

        } else {

            info = "Metode pengiriman tidak tersedia.";
        }
    }

    /* Promo HEMAT5K */
    if (
        promoInput.value.trim().toUpperCase() === "HEMAT5K" &&
        subtotal >= 30000
    ) {
        potongan = 5000;
        info += (info ? " • " : "") +
            "🎁 Promo HEMAT5K digunakan";
    }

    ongkirElement.textContent = rupiah(biaya);
    diskonElement.textContent = rupiah(potongan);
    totalElement.textContent = rupiah(subtotal + biaya - potongan);
    infoElement.textContent = info ||
        "Pilih metode pengiriman untuk melihat biaya dan estimasi";
}

jarak.addEventListener("change", hitungTotal);
promoInput.addEventListener("input", hitungTotal);

document.querySelectorAll('input[name="kurir"]').forEach(radio => {
    radio.addEventListener("change", hitungTotal);
});

/* Pemeriksaan awal */
hitungTotal();

/* Cegah checkout jika tidak ada metode aktif */
document.getElementById("checkoutForm").addEventListener("submit", function(event) {

    const pilihan = document.querySelector('input[name="kurir"]:checked');

    if (!pilihan || pilihan.disabled) {
        event.preventDefault();
        alert("Silakan pilih metode pengiriman yang tersedia.");
    }
});
</script>

<?php require "footer.php"; ?>
