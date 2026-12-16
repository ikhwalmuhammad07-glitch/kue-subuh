<?php
session_start();
require "koneksi.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

// Pastikan ID pesanan ada
if (!isset($_POST["id"]) || !is_numeric($_POST["id"])) {
    die("ID pesanan tidak valid.");
}

$id = (int) $_POST["id"];

// Pastikan file ada
if (!isset($_FILES["bukti"])) {
    die("Bukti pembayaran belum dipilih.");
}

$file = $_FILES["bukti"];

// Cek error upload dari PHP
if ($file["error"] !== UPLOAD_ERR_OK) {

    switch ($file["error"]) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            die("Ukuran file terlalu besar.");
        case UPLOAD_ERR_PARTIAL:
            die("File hanya ter-upload sebagian.");
        case UPLOAD_ERR_NO_FILE:
            die("Bukti pembayaran belum dipilih.");
        default:
            die("Terjadi kesalahan saat upload file. Kode: " . $file["error"]);
    }
}

// Maksimal 5 MB
if ($file["size"] > 5 * 1024 * 1024) {
    die("Ukuran bukti pembayaran maksimal 5 MB.");
}

// Folder penyimpanan
$folder = __DIR__ . "/uploads/bukti/";

// Buat folder kalau belum ada
if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        die("Folder upload tidak bisa dibuat.");
    }
}

// Pastikan folder bisa ditulis
if (!is_writable($folder)) {
    die("Folder uploads/bukti tidak bisa ditulis oleh server.");
}

// Validasi ekstensi
$ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

$izin = ["jpg", "jpeg", "png", "webp"];

if (!in_array($ext, $izin, true)) {
    die("Format gambar harus JPG, JPEG, PNG, atau WEBP.");
}

// Validasi MIME
$mime = mime_content_type($file["tmp_name"]);

$mimeIzin = [
    "image/jpeg",
    "image/png",
    "image/webp"
];

if (!in_array($mime, $mimeIzin, true)) {
    die("File yang diupload bukan gambar yang valid.");
}

// Nama file unik
$namaFile = "TRF_" . date("YmdHis") . "_" . $id . "_" . uniqid() . "." . $ext;

$tujuan = $folder . $namaFile;

// Pindahkan file
if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
    die("Upload bukti pembayaran gagal. Pastikan folder uploads/bukti bisa ditulis.");
}

// Update database
$status = "Menunggu Verifikasi";

$stmt = $conn->prepare("
    UPDATE pesanan
    SET bukti_bayar = ?, status = ?
    WHERE id = ?
");

if (!$stmt) {
    // Kalau database gagal, hapus file yang sudah ter-upload
    if (file_exists($tujuan)) {
        unlink($tujuan);
    }

    die("Gagal memperbarui pesanan: " . $conn->error);
}

$stmt->bind_param("ssi", $namaFile, $status, $id);

if (!$stmt->execute()) {
    if (file_exists($tujuan)) {
        unlink($tujuan);
    }

    die("Gagal menyimpan bukti pembayaran: " . $stmt->error);
}

$stmt->close();

// Berhasil → masuk ke halaman pesanan
header("Location: pesanan_saya.php?upload=berhasil");
exit;
?>
