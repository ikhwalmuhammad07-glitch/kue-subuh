<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Aman untuk output HTML */
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/* Format Rupiah */
function rupiah($angka)
{
    return "Rp " . number_format($angka, 0, ",", ".");
}

/* Jumlah item di keranjang */
function cartCount()
{
    return array_sum($_SESSION["cart"] ?? []);
}

/* Ambil semua produk di keranjang */
function cartItems($conn)
{
    $hasil = [];
    $cart = $_SESSION["cart"] ?? [];

    if (empty($cart)) {
        return $hasil;
    }

    $ids = array_map("intval", array_keys($cart));

    $sql = "SELECT * FROM produk
            WHERE id IN (" . implode(",", $ids) . ")";

    $query = $conn->query($sql);

    while ($p = $query->fetch_assoc()) {
        $p["qty"] = $cart[$p["id"]];
        $p["subtotal"] = $p["qty"] * $p["harga"];
        $hasil[] = $p;
    }

    return $hasil;
}

/* Total belanja */
function cartTotal($conn)
{
    $total = 0;

    foreach (cartItems($conn) as $item) {
        $total += $item["subtotal"];
    }

    return $total;
}
?>