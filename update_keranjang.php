<?php
session_start();
require "koneksi.php";

$id     = (int) $_POST["id"];
$aksi   = $_POST["aksi"];
$scroll = $_POST["scroll"] ?? 0;

/* Ambil stok produk */
$stmt = $conn->prepare("SELECT stok FROM produk WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stok = $stmt->get_result()->fetch_assoc()["stok"] ?? 0;

/* Qty saat ini */
$qty = $_SESSION["cart"][$id] ?? 1;

/* Aksi keranjang */
if ($aksi == "tambah" && $qty < $stok) {

    $_SESSION["cart"][$id]++;

} elseif ($aksi == "kurang") {

    if ($qty > 1) {
        $_SESSION["cart"][$id]--;
    } else {
        unset($_SESSION["cart"][$id]);
    }

} elseif ($aksi == "set") {

    $baru = (int) $_POST["qty"];

    if ($baru < 1) {
        unset($_SESSION["cart"][$id]);
    } else {
        $_SESSION["cart"][$id] = min($baru, $stok);
    }
}

/* Kembali ke posisi scroll sebelumnya */
header("Location: keranjang.php?scroll=".$scroll);
exit;
?>