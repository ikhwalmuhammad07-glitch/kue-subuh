<?php
session_start();
require "koneksi.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id    = $_SESSION["user"]["id"];
$pesanan_id = (int) $_POST["pesanan"];
$produk_id  = (int) $_POST["produk"];
$rating     = (int) $_POST["rating"];
$komentar   = trim($_POST["komentar"]);

/* Cek agar tidak review 2x */
$cek = $conn->prepare("SELECT id FROM review WHERE pesanan_id=? LIMIT 1");
$cek->bind_param("i", $pesanan_id);
$cek->execute();

if ($cek->get_result()->num_rows == 0) {

    $stmt = $conn->prepare("
        INSERT INTO review
        (pesanan_id, produk_id, user_id, rating, komentar)
        VALUES (?,?,?,?,?)
    ");

    $stmt->bind_param(
        "iiiis",
        $pesanan_id,
        $produk_id,
        $user_id,
        $rating,
        $komentar
    );

    $stmt->execute();
}

header("Location: pesanan_saya.php");
exit;
?>