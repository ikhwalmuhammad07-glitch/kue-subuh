<?php
session_start();
require "koneksi.php";

if(!isset($_SESSION["user"])){
    header("Location: login.php");
    exit;
}

$id      = (int)$_POST["id"];
$user_id = $_SESSION["user"]["id"];

/* Pastikan pesanan milik user & masih Menunggu */
$cek = $conn->prepare("
SELECT id
FROM pesanan
WHERE id=? AND user_id=? AND status='Menunggu'
");
$cek->bind_param("ii",$id,$user_id);
$cek->execute();

if($cek->get_result()->num_rows){

    /* Ambil detail produk */
    $detail = $conn->prepare("
    SELECT produk_id, qty
    FROM detail_pesanan
    WHERE pesanan_id=?
    ");
    $detail->bind_param("i",$id);
    $detail->execute();

    $data = $detail->get_result();

    /* Kembalikan stok */
    while($d = $data->fetch_assoc()){

        $stok = $conn->prepare("
        UPDATE produk
        SET stok = stok + ?
        WHERE id=?
        ");

        $stok->bind_param("ii",$d["qty"],$d["produk_id"]);
        $stok->execute();
    }

    /* Ubah status */
    $ubah = $conn->prepare("
UPDATE pesanan
SET status='Dibatalkan'
WHERE id=? AND user_id=?
");
$ubah->bind_param("ii",$id,$user_id);
$ubah->execute();
}

header("Location: pesanan_saya.php");
exit;
?>