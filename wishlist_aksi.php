
<?php
require "koneksi.php";
require_once "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];
$aksi = $_POST["aksi"] ?? "";

if ($aksi === "tambah") {

    $produk_id = (int) ($_POST["produk_id"] ?? 0);

    // Pastikan produk tersedia di database
    $cek = $conn->prepare("SELECT id FROM produk WHERE id = ?");
    $cek->bind_param("i", $produk_id);
    $cek->execute();

    if ($cek->get_result()->num_rows > 0) {
        // INSERT IGNORE mencegah produk tersimpan dua kali
        $stmt = $conn->prepare("
            INSERT IGNORE INTO wishlist (user_id, produk_id)
            VALUES (?, ?)
        ");
        $stmt->bind_param("ii", $user_id, $produk_id);
        $stmt->execute();
        $stmt->close();
    }

    $cek->close();

} elseif ($aksi === "hapus") {

    $wishlist_id = (int) ($_POST["wishlist_id"] ?? 0);

    $stmt = $conn->prepare("
        DELETE FROM wishlist
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $wishlist_id, $user_id);
    $stmt->execute();
    $stmt->close();

} elseif ($aksi === "keranjang") {

    $produk_id = (int) ($_POST["produk_id"] ?? 0);

    $stmt = $conn->prepare("
        SELECT stok FROM produk WHERE id = ?
    ");
    $stmt->bind_param("i", $produk_id);
    $stmt->execute();
    $produk = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($produk && $produk["stok"] > 0) {
        $qty_sekarang = (int) ($_SESSION["cart"][$produk_id] ?? 0);

        if ($qty_sekarang < (int) $produk["stok"]) {
            $_SESSION["cart"][$produk_id] = $qty_sekarang + 1;
        }
    }
}

header("Location: wishlist.php");
exit;
