<?php
session_start();
require "koneksi.php";

$id  = (int) ($_POST["id"] ?? 0);
$qty = (int) ($_POST["qty"] ?? 1);

$redirect = $_POST["redirect"] ?? "produk.php";

/* Cek stok produk */
$stmt = $conn->prepare("SELECT stok FROM produk WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();

if ($produk) {

    $stok = (int) $produk["stok"];
    $qty  = max(1, min($qty, $stok));

    if (isset($_SESSION["cart"][$id])) {

        $_SESSION["cart"][$id] += $qty;

        if ($_SESSION["cart"][$id] > $stok) {
            $_SESSION["cart"][$id] = $stok;
        }

    } else {

        $_SESSION["cart"][$id] = $qty;

    }
}

/* Total item keranjang */
$totalItem = array_sum($_SESSION["cart"] ?? []);

/* Jika request AJAX */
if (
    isset($_SERVER["HTTP_X_REQUESTED_WITH"]) &&
    strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest"
) {

    header("Content-Type: application/json");
    echo json_encode([
        "success" => true,
        "cart"    => $totalItem
    ]);
    exit;
}

/* Form biasa */
header("Location: " . $redirect);
exit;
?>