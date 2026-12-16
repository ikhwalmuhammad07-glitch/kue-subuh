<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pesanan_saya.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];
$pesanan_id = (int) ($_POST["pesanan_id"] ?? 0);
$detail_id = (int) ($_POST["detail_pesanan_id"] ?? 0);
$jenis = $_POST["jenis"] ?? "";
$jumlah = (int) ($_POST["jumlah"] ?? 0);
$alasan = trim($_POST["alasan"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

/* Validasi input */
if (
    $pesanan_id <= 0 ||
    $detail_id <= 0 ||
    $jumlah <= 0 ||
    !in_array($jenis, ["Pengembalian", "Penukaran"], true) ||
    !in_array($alasan, [
        "Produk rusak",
        "Produk basi",
        "Pesanan tidak sesuai",
        "Produk kurang",
        "Lainnya"
    ], true)
) {
    die("Data pengajuan tidak valid.");
}

/* Pastikan pesanan milik user dan sudah selesai */
$stmt = $conn->prepare("
    SELECT id
    FROM pesanan
    WHERE id = ? AND user_id = ? AND status = 'Selesai'
    LIMIT 1
");
$stmt->bind_param("ii", $pesanan_id, $user_id);
$stmt->execute();

if (!$stmt->get_result()->fetch_assoc()) {
    die("Pesanan tidak ditemukan atau belum selesai.");
}

/* Pastikan detail produk benar-benar milik pesanan */
$stmt = $conn->prepare("
    SELECT id, produk_id, qty, harga
    FROM detail_pesanan
    WHERE id = ? AND pesanan_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $detail_id, $pesanan_id);
$stmt->execute();
$detail = $stmt->get_result()->fetch_assoc();

if (!$detail) {
    die("Produk pesanan tidak ditemukan.");
}

/* Hitung jumlah yang sudah diajukan dan belum ditolak */
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(jumlah), 0) AS total_diajukan
    FROM pengembalian
    WHERE detail_pesanan_id = ?
      AND status != 'Ditolak'
");
$stmt->bind_param("i", $detail_id);
$stmt->execute();
$dataPengajuan = $stmt->get_result()->fetch_assoc();

$sisa = (int)$detail["qty"] - (int)$dataPengajuan["total_diajukan"];

if ($jumlah > $sisa || $sisa <= 0) {
    die("Jumlah melebihi sisa produk yang dapat diajukan.");
}

/* Upload foto bukti */
$namaFoto = null;

if (
    isset($_FILES["bukti_foto"]) &&
    $_FILES["bukti_foto"]["error"] !== UPLOAD_ERR_NO_FILE
) {
    if ($_FILES["bukti_foto"]["error"] !== UPLOAD_ERR_OK) {
        die("Upload foto gagal.");
    }

    if ($_FILES["bukti_foto"]["size"] > 2 * 1024 * 1024) {
        die("Ukuran foto maksimal 2 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES["bukti_foto"]["tmp_name"]);

    $formatFoto = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($formatFoto[$mime])) {
        die("Format foto harus JPG, PNG, atau WEBP.");
    }

    $folder = __DIR__ . "/uploads/retur/";

    if (!is_dir($folder)) {
        if (!mkdir($folder, 0755, true)) {
            die("Folder upload tidak dapat dibuat.");
        }
    }

    $namaFoto = bin2hex(random_bytes(16)) . "." . $formatFoto[$mime];

    if (!move_uploaded_file(
        $_FILES["bukti_foto"]["tmp_name"],
        $folder . $namaFoto
    )) {
        die("Foto gagal disimpan.");
    }
}

/* Hitung nominal refund berdasarkan harga item */
$nominalRefund = $jumlah * (int)$detail["harga"];

/* Simpan pengajuan */
$stmt = $conn->prepare("
    INSERT INTO pengembalian
    (
        pesanan_id,
        detail_pesanan_id,
        user_id,
        produk_id,
        jenis,
        jumlah,
        alasan,
        deskripsi,
        bukti_foto,
        status,
        nominal_refund
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu', ?)
");

$produk_id = (int)$detail["produk_id"];

$stmt->bind_param(
    "iiiisisssi",
    $pesanan_id,
    $detail_id,
    $user_id,
    $produk_id,
    $jenis,
    $jumlah,
    $alasan,
    $deskripsi,
    $namaFoto,
    $nominalRefund
);

if ($stmt->execute()) {
    header("Location: pesanan_saya.php");
    exit;
}

/* Hapus foto jika penyimpanan database gagal */
if ($namaFoto && file_exists($folder . $namaFoto)) {
    unlink($folder . $namaFoto);
}

die("Pengajuan gagal disimpan: " . $conn->error);
?>
