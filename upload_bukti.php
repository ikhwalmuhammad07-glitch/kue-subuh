<?php
session_start();
require "koneksi.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$id = (int) $_POST["id"];

if (!isset($_FILES["bukti"])) {
    die("Bukti pembayaran belum dipilih.");
}

// Folder penyimpanan
$folder = "uploads/bukti/";

if (!is_dir($folder)) {
    mkdir($folder, 0777, true);
}

$file = $_FILES["bukti"];

// Validasi ekstensi
$ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
$izin = ["jpg", "jpeg", "png", "webp"];

if (!in_array($ext, $izin)) {
    die("Format gambar harus JPG, PNG, atau WEBP.");
}

// Nama file unik
$namaFile = "TRF_" . time() . "_" . $id . "." . $ext;
$tujuan = $folder . $namaFile;

// Upload
if (move_uploaded_file($file["tmp_name"], $tujuan)) {

    $status = "Menunggu Verifikasi";

    $stmt = $conn->prepare("
        UPDATE pesanan
        SET bukti_bayar=?, status=?
        WHERE id=?
    ");

    $stmt->bind_param("ssi", $namaFile, $status, $id);
    $stmt->execute();

    header("Location: pesanan_saya.php?upload=berhasil");
    exit;

} else {
    die("Upload bukti pembayaran gagal.");
}
?>
