<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$items = cartItems($conn);

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}

/* =========================
   DATA PEMBELI
========================= */
$user_id    = $_SESSION["user"]["id"];
$nama       = trim($_POST["nama"]);
$telepon    = trim($_POST["telepon"]);
$alamat     = trim($_POST["alamat"]);
$pembayaran = $_POST["pembayaran"];
$metode     = $_POST["kurir"];
$jarak      = (int) ($_POST["jarak"] ?? 0);
$promo      = strtoupper(trim($_POST["promo"] ?? ""));

/* =========================
   HITUNG SUBTOTAL
========================= */
$subtotal = cartTotal($conn);

/* =========================
   VALIDASI MINIMAL BELANJA
========================= */
if (($metode == "Delivery" || $metode == "SPX") && $subtotal < 30000) {
    $_SESSION["error"] = "Minimal pembelian Rp30.000 untuk pengiriman.";
    header("Location: checkout.php");
    exit;
}

/* =========================
   ONGKIR & KURIR
========================= */
$ongkir = 0;
$kurir  = $metode;

if ($metode == "Ambil di Tempat") {

    $kurir  = "Ambil di Tempat";
    $ongkir = 0;

} elseif ($metode == "Delivery") {

    // Delivery maksimal 10 km
    if ($jarak > 10) {
        $_SESSION["error"] = "Delivery hanya tersedia untuk jarak maksimal 10 km.";
        header("Location: checkout.php");
        exit;
    }

    if ($jarak <= 3) {
        $ongkir = 3000;
    } elseif ($jarak <= 7) {
        $ongkir = 5000;
    } else {
        $ongkir = 8000;
    }

    // Gratis ongkir
    if ($subtotal >= 75000) {
        $ongkir = 0;
    }

    $kurir = "Delivery";

} elseif ($metode == "SPX") {

    // SPX hanya 11–15 km
    if ($jarak < 11 || $jarak > 15) {
        $_SESSION["error"] = "SPX hanya tersedia untuk jarak 11–15 km.";
        header("Location: checkout.php");
        exit;
    }

    $kurir  = "SPX Express";
    $ongkir = 15000;
}

/* =========================
   DISKON PROMO
========================= */
$diskon = 0;

if ($promo == "HEMAT5K" && $subtotal >= 30000) {
    $diskon = 5000;
}

/* =========================
   TOTAL
========================= */
$total  = $subtotal + $ongkir - $diskon;
$status = "Menunggu";

/* =========================
   SIMPAN PESANAN
========================= */
$stmt = $conn->prepare("
    INSERT INTO pesanan
    (user_id, nama_penerima, no_hp, alamat, metode_bayar, kurir, total, status)
    VALUES (?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "isssssis",
    $user_id,
    $nama,
    $telepon,
    $alamat,
    $pembayaran,
    $kurir,
    $total,
    $status
);

$stmt->execute();
$idPesanan = $conn->insert_id;

/* =========================
   NOMOR PESANAN
========================= */
$nomor = str_pad($idPesanan, 3, "0", STR_PAD_LEFT);

$update = $conn->prepare("
    UPDATE pesanan
    SET nomor_pesanan=?
    WHERE id=?
");

$update->bind_param("si", $nomor, $idPesanan);
$update->execute();

/* =========================
   SIMPAN DETAIL PESANAN
========================= */
$detail = $conn->prepare("
    INSERT INTO detail_pesanan
    (pesanan_id, produk_id, qty, harga, subtotal)
    VALUES (?,?,?,?,?)
");

$stok = $conn->prepare("
    UPDATE produk
    SET stok = stok - ?
    WHERE id=?
");

foreach ($items as $item) {

    $sub = $item["qty"] * $item["harga"];

    $detail->bind_param(
        "iiiii",
        $idPesanan,
        $item["id"],
        $item["qty"],
        $item["harga"],
        $sub
    );
    $detail->execute();

    $stok->bind_param(
        "ii",
        $item["qty"],
        $item["id"]
    );
    $stok->execute();
}

/* =========================
   KOSONGKAN KERANJANG
========================= */
unset($_SESSION["cart"]);

/* =========================
   REDIRECT
========================= */
header("Location: sukses.php?id=".$idPesanan);
exit;
?>