
<?php
session_start();
require "../koneksi.php";

/* CEK ADMIN */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* HARUS POST */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ./pesanan.php");
    exit;
}

/* AMBIL DATA */
$id = (int)($_POST["pesanan_id"] ?? 0);
$statusPengiriman = trim($_POST["status_pengiriman"] ?? "");
$redirect = $_POST["redirect"] ?? "";

if ($id <= 0) {
    die("ID pesanan tidak valid.");
}

/* AMBIL DATA PESANAN */
$stmt = $conn->prepare("
    SELECT
        kurir,
        nomor_resi,
        status_pengiriman,
        status,
        tanggal_dikirim,
        tanggal_diterima
    FROM pesanan
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Gagal mengambil pesanan: " . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

$statusPesanan = trim($pesanan["status"] ?? "");

/*
|--------------------------------------------------------------------------
| PROSES PEMBATALAN
|--------------------------------------------------------------------------
| Pembatalan diteruskan ke update_status.php agar proses status pembayaran,
| stok, dan notifikasi tetap menggunakan mekanisme yang sudah ada.
*/
if ($statusPengiriman === "Batalkan Pesanan") {

    if (in_array($statusPesanan, ["Selesai", "Dibatalkan"], true)) {
        die("Pesanan yang sudah selesai atau dibatalkan tidak dapat dibatalkan lagi.");
    }

    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Membatalkan Pesanan</title>
    </head>
    <body>
        <p>Sedang memproses pembatalan pesanan...</p>

        <form id="formBatal" action="./update_status.php" method="POST">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <input type="hidden" name="status" value="Dibatalkan">
        </form>

        <script>
            document.getElementById("formBatal").submit();
        </script>

        <noscript>
            <button type="submit" form="formBatal">
                Lanjutkan Pembatalan
            </button>
        </noscript>
    </body>
    </html>
    <?php
    exit;
}

/* CEK METODE PENGIRIMAN */
$kurir = trim($pesanan["kurir"] ?? "");
$isPickup = ($kurir === "Ambil di Tempat");

/* STATUS YANG DIIZINKAN */
if ($isPickup) {
    $statusDiizinkan = [
        "Belum Diproses",
        "Siap Diambil",
        "Sudah Diambil"
    ];
} else {
    $statusDiizinkan = [
        "Belum Diproses",
        "Diproses",
        "Dikirim",
        "Diterima",
        "Gagal Dikirim"
    ];
}

/* VALIDASI STATUS */
if (!in_array($statusPengiriman, $statusDiizinkan, true)) {
    die("Status tidak sesuai dengan metode pengiriman.");
}

/* PESANAN DIBATALKAN TIDAK BOLEH DIAMBIL */
if (
    $statusPesanan === "Dibatalkan" &&
    $statusPengiriman === "Sudah Diambil"
) {
    die("Pesanan yang sudah dibatalkan tidak dapat ditandai sudah diambil.");
}

/* PESANAN SELESAI TIDAK PERLU DIUBAH PENGIRIMANNYA */
if ($statusPesanan === "Selesai") {
    die("Pesanan yang sudah selesai tidak dapat diubah lagi.");
}

/* PERTAHANKAN NOMOR RESI */
$nomorResi = trim(
    $_POST["nomor_resi"] ?? ($pesanan["nomor_resi"] ?? "")
);

/* TANGGAL PENGIRIMAN DAN PENERIMAAN */
$tanggalDikirim = $pesanan["tanggal_dikirim"];
$tanggalDiterima = $pesanan["tanggal_diterima"];

/* JIKA DIKIRIM */
if (
    !$isPickup &&
    $statusPengiriman === "Dikirim" &&
    empty($tanggalDikirim)
) {
    $tanggalDikirim = date("Y-m-d H:i:s");
}

/* JIKA DITERIMA ATAU DIAMBIL */
if (
    (
        (!$isPickup && $statusPengiriman === "Diterima") ||
        ($isPickup && $statusPengiriman === "Sudah Diambil")
    ) &&
    empty($tanggalDiterima)
) {
    $tanggalDiterima = date("Y-m-d H:i:s");
}

/* UPDATE STATUS PENGIRIMAN */
$update = $conn->prepare("
    UPDATE pesanan
    SET
        nomor_resi = ?,
        status_pengiriman = ?,
        tanggal_dikirim = ?,
        tanggal_diterima = ?
    WHERE id = ?
");

if (!$update) {
    die("Gagal menyiapkan update: " . $conn->error);
}

$update->bind_param(
    "ssssi",
    $nomorResi,
    $statusPengiriman,
    $tanggalDikirim,
    $tanggalDiterima,
    $id
);

if (!$update->execute()) {
    die("Gagal memperbarui status pengiriman: " . $update->error);
}

$update->close();

/*
|--------------------------------------------------------------------------
| OTOMATIS SELESAIKAN PESANAN AMBIL DI TEMPAT
|--------------------------------------------------------------------------
*/
if (
    $isPickup &&
    $statusPengiriman === "Sudah Diambil" &&
    $statusPesanan !== "Selesai"
) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Menyelesaikan Pesanan</title>
    </head>
    <body>
        <p>Pesanan sudah diambil. Sedang menyelesaikan pesanan...</p>

        <form id="formSelesai" action="./update_status.php" method="POST">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <input type="hidden" name="status" value="Selesai">
        </form>

        <script>
            document.getElementById("formSelesai").submit();
        </script>

        <noscript>
            <button type="submit" form="formSelesai">
                Lanjutkan Penyelesaian Pesanan
            </button>
        </noscript>
    </body>
    </html>
    <?php
    exit;
}

/* KEMBALI KE HALAMAN */
if ($redirect === "pesanan") {
    header("Location: ./pesanan.php?pengiriman=berhasil");
    exit;
}

header(
    "Location: ./detail_pesanan.php?id=" .
    $id .
    "&pengiriman=berhasil"
);
exit;
