
<?php
session_start();
require "koneksi.php";

/* =========================================
   CEK LOGIN
========================================= */
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

/* =========================================
   VALIDASI REQUEST
========================================= */
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["id"])) {
    header("Location: pesanan_saya.php");
    exit;
}

$id = (int) $_POST["id"];
$user_id = (int) $_SESSION["user"]["id"];

if ($id <= 0 || $user_id <= 0) {
    $_SESSION["error"] = "Data pesanan tidak valid.";
    header("Location: pesanan_saya.php");
    exit;
}

try {

    /* =========================================
       MULAI TRANSAKSI
    ========================================= */
    $conn->begin_transaction();

    /* =========================================
       AMBIL DAN KUNCI PESANAN
    ========================================= */
    $cek = $conn->prepare("
        SELECT id, status, total, nomor_pesanan
        FROM pesanan
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");

    $cek->bind_param("ii", $id, $user_id);
    $cek->execute();

    $pesanan = $cek->get_result()->fetch_assoc();
    $cek->close();

    if (!$pesanan) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    /* =========================================
       BATAS STATUS YANG BOLEH DIBATALKAN
    ========================================= */
    $statusLama = $pesanan["status"];

    if (!in_array($statusLama, [
        "Menunggu Pembayaran",
        "Menunggu Verifikasi"
    ], true)) {

        throw new Exception(
            "Pesanan tidak dapat dibatalkan melalui akun pelanggan. " .
            "Pesanan yang sudah diproses harus dibatalkan oleh admin."
        );
    }

    /* =========================================
       AMBIL DETAIL PESANAN
    ========================================= */
    $detail = $conn->prepare("
        SELECT produk_id, SUM(qty) AS total_qty
        FROM detail_pesanan
        WHERE pesanan_id = ?
        GROUP BY produk_id
        ORDER BY produk_id ASC
    ");

    $detail->bind_param("i", $id);
    $detail->execute();

    $hasil = $detail->get_result();

    if ($hasil->num_rows === 0) {
        throw new Exception(
            "Detail pesanan tidak ditemukan. Stok tidak dapat dikembalikan."
        );
    }

    $daftarProduk = [];

    while ($d = $hasil->fetch_assoc()) {

        $produkId = (int) $d["produk_id"];
        $qty = (int) $d["total_qty"];

        if ($produkId <= 0 || $qty <= 0) {
            throw new Exception("Data produk pesanan tidak valid.");
        }

        $daftarProduk[] = [
            "id" => $produkId,
            "qty" => $qty
        ];
    }

    $detail->close();

    /* =========================================
       KEMBALIKAN STOK PRODUK
    ========================================= */
    $kembalikan = $conn->prepare("
        UPDATE produk
        SET stok = stok + ?
        WHERE id = ?
    ");

    foreach ($daftarProduk as $produk) {

        $produkId = $produk["id"];
        $qty = $produk["qty"];

        $kembalikan->bind_param(
            "ii",
            $qty,
            $produkId
        );

        if (!$kembalikan->execute() || $kembalikan->affected_rows !== 1) {
            throw new Exception(
                "Gagal mengembalikan stok produk ID " . $produkId . "."
            );
        }
    }

    $kembalikan->close();

    /* =========================================
       UBAH STATUS PESANAN
    ========================================= */
    $ubah = $conn->prepare("
        UPDATE pesanan
        SET status = 'Dibatalkan'
        WHERE id = ?
          AND user_id = ?
          AND status = ?
    ");

    $ubah->bind_param(
        "iis",
        $id,
        $user_id,
        $statusLama
    );

    if (!$ubah->execute() || $ubah->affected_rows !== 1) {
        throw new Exception("Gagal memperbarui status pesanan.");
    }

    $ubah->close();

    /* =========================================
       NOTIFIKASI PELANGGAN
    ========================================= */
    $nomorPesanan = !empty($pesanan["nomor_pesanan"])
        ? $pesanan["nomor_pesanan"]
        : $id;

    $judul = "Pesanan Berhasil Dibatalkan";

    $pesan =
        "Pesanan #" . $nomorPesanan .
        " telah dibatalkan. Stok produk sudah dikembalikan. " .
        "Jika Anda sudah melakukan pembayaran, pengembalian dana " .
        "akan diproses secara terpisah.";

    $icon = "❌";

    $notif = $conn->prepare("
        INSERT INTO notifikasi
        (user_id, judul, pesan, icon)
        VALUES (?, ?, ?, ?)
    ");

    $notif->bind_param(
        "isss",
        $user_id,
        $judul,
        $pesan,
        $icon
    );

    if (!$notif->execute()) {
        throw new Exception("Gagal menyimpan notifikasi pembatalan.");
    }

    $notif->close();

    /* =========================================
       SIMPAN TRANSAKSI
    ========================================= */
    $conn->commit();

    $_SESSION["success"] =
        "Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.";

} catch (Throwable $e) {

    /* =========================================
       BATALKAN SEMUA PERUBAHAN JIKA GAGAL
    ========================================= */
    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Abaikan jika transaksi sudah tidak aktif.
    }

    error_log("Pembatalan pesanan error: " . $e->getMessage());

    $_SESSION["error"] = $e->getMessage();
}

header("Location: pesanan_saya.php");
exit;
?>
