<?php
session_start();
require "koneksi.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$id      = (int)$_POST["id"];
$user_id = $_SESSION["user"]["id"];

/* =========================
   AMBIL DATA PESANAN
========================= */
$cek = $conn->prepare("
SELECT status, total, nomor_pesanan
FROM pesanan
WHERE id=? AND user_id=?
");
$cek->bind_param("ii", $id, $user_id);
$cek->execute();

$pesanan = $cek->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit;
}

/* =========================
   HANYA BISA DIBATALKAN SEKALI
========================= */
if (
    $pesanan["status"] == "Menunggu Pembayaran" ||
    $pesanan["status"] == "Menunggu Verifikasi"
) {

    /* Kembalikan stok */
    $detail = $conn->prepare("
        SELECT produk_id, qty
        FROM detail_pesanan
        WHERE pesanan_id=?
    ");
    $detail->bind_param("i", $id);
    $detail->execute();

    $hasil = $detail->get_result();

    while ($d = $hasil->fetch_assoc()) {

        $stok = $conn->prepare("
            UPDATE produk
            SET stok = stok + ?
            WHERE id=?
        ");
        $stok->bind_param("ii", $d["qty"], $d["produk_id"]);
        $stok->execute();
    }

    /* Ubah status */
    $ubah = $conn->prepare("
        UPDATE pesanan
        SET status='Dibatalkan'
        WHERE id=? AND user_id=?
    ");
    $ubah->bind_param("ii", $id, $user_id);
    $ubah->execute();

    /* =========================
       NOTIFIKASI PELANGGAN
    ========================= */
    $nominal = number_format($pesanan["total"], 0, ",", ".");

    $judul = "Dana Berhasil Dikembalikan";
    $pesan = "Dana sebesar Rp $nominal untuk pesanan #".$pesanan["nomor_pesanan"]." telah berhasil dikembalikan ke metode pembayaran Anda.";
    $icon  = "💰";

    $notif = $conn->prepare("
        INSERT INTO notifikasi (user_id, judul, pesan, icon)
        VALUES (?,?,?,?)
    ");

    $notif->bind_param(
        "isss",
        $user_id,
        $judul,
        $pesan,
        $icon
    );

    $notif->execute();
}

header("Location: pesanan_saya.php");
exit;
?>