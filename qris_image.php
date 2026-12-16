<?php
ob_start();

require_once "koneksi.php";
require_once "functions.php";
require_once __DIR__ . "/midtrans_config.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION["user"]["id"])) {
    http_response_code(403);
    exit("Akses ditolak");
}

$user_id = (int) $_SESSION["user"]["id"];
$id = (int) ($_GET["id"] ?? 0);

// Ambil URL QRIS milik pesanan pengguna
$stmt = $conn->prepare(
    "SELECT midtrans_qr_url FROM pesanan
     WHERE id = ? AND user_id = ? LIMIT 1"
);

$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

if (!$data || empty($data["midtrans_qr_url"])) {
    http_response_code(404);
    exit("QRIS tidak ditemukan");
}

$url = $data["midtrans_qr_url"];

// Validasi URL Midtrans
$host = parse_url($url, PHP_URL_HOST);

if (!in_array($host, [
    "api.sandbox.midtrans.com",
    "api.midtrans.com"
], true)) {
    http_response_code(400);
    exit("URL QRIS tidak valid");
}

// Ambil gambar dari Midtrans
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD => \Midtrans\Config::$serverKey . ":",
    CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HTTPHEADER => [
        "Accept: image/png,image/jpeg,image/*"
    ]
]);

$image = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$curlError = curl_error($ch);

curl_close($ch);

// Periksa respons Midtrans
if ($image === false || $status !== 200) {
    http_response_code(502);
    exit("Gagal mengambil gambar QRIS: " . $curlError);
}

// Pastikan isi benar-benar gambar
$imageInfo = getimagesizefromstring($image);

if ($imageInfo === false) {
    http_response_code(502);
    exit("Data QRIS bukan gambar yang valid");
}

// Bersihkan output lain sebelum mengirim gambar
if (ob_get_length()) {
    ob_clean();
}

header("Content-Type: " . $imageInfo["mime"]);
header("Content-Length: " . strlen($image));
header("Cache-Control: no-store, no-cache, must-revalidate");

echo $image;
exit;