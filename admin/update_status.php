<?php
session_start();
require "../koneksi.php";

$id     = (int) $_POST["id"];
$status = $_POST["status"];

/* =========================
   AMBIL DATA PESANAN
========================= */
$q = $conn->prepare("
    SELECT id, user_id, status, total, nomor_pesanan
    FROM pesanan
    WHERE id = ?
");
$q->bind_param("i", $id);
$q->execute();

$pesanan = $q->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

/* =========================
   UPDATE STATUS
========================= */
$update = $conn->prepare("
    UPDATE pesanan
    SET status = ?
    WHERE id = ?
");
$update->bind_param("si", $status, $id);
$update->execute();

/* =========================
   JIKA DIBATALKAN
   Kembalikan stok
========================= */
if ($status == "Dibatalkan" && $pesanan["status"] != "Dibatalkan") {

    $detail = $conn->prepare("
        SELECT produk_id, qty
        FROM detail_pesanan
        WHERE pesanan_id = ?
    ");
    $detail->bind_param("i", $id);
    $detail->execute();

    $hasil = $detail->get_result();

    while ($d = $hasil->fetch_assoc()) {

        $stok = $conn->prepare("
            UPDATE produk
            SET stok = stok + ?
            WHERE id = ?
        ");
        $stok->bind_param("ii", $d["qty"], $d["produk_id"]);
        $stok->execute();
    }
}

/* =========================
   JIKA SELESAI
========================= */
if ($status == "Selesai" && $pesanan["status"] != "Selesai") {

    /* Tambah produk terjual */
    $detail = $conn->prepare("
        SELECT produk_id, qty
        FROM detail_pesanan
        WHERE pesanan_id = ?
    ");
    $detail->bind_param("i", $id);
    $detail->execute();

    $hasil = $detail->get_result();

    while ($d = $hasil->fetch_assoc()) {

        $jual = $conn->prepare("
            UPDATE produk
            SET terjual = terjual + ?
            WHERE id = ?
        ");
        $jual->bind_param("ii", $d["qty"], $d["produk_id"]);
        $jual->execute();
    }

    /* Simpan ke pemasukan harian */
    $ket = "Pesanan #" . $pesanan["nomor_pesanan"];

    $cek = $conn->prepare("
        SELECT id
        FROM pemasukan
        WHERE keterangan = ?
    ");
    $cek->bind_param("s", $ket);
    $cek->execute();

    if ($cek->get_result()->num_rows == 0) {

        $tanggal = date("Y-m-d");
        $nominal = $pesanan["total"];

        $ins = $conn->prepare("
            INSERT INTO pemasukan
            (tanggal, keterangan, nominal)
            VALUES (?,?,?)
        ");
        $ins->bind_param("ssi", $tanggal, $ket, $nominal);
        $ins->execute();
    }
}

/* =========================
   NOTIFIKASI
========================= */
$judul = "";
$pesan = "";
$icon  = "🔔";

switch ($status) {

    case "Diproses":
        $judul = "Pesanan dikonfirmasi";
        $pesan = "Kue Subuh Anda sedang dipanggang oleh tim kami.";
        $icon  = "🥐";
        break;

    case "Diantar":
        $judul = "Pesanan dalam perjalanan";
        $pesan = "Kurir sedang menuju alamat Anda.";
        $icon  = "🚚";
        break;

    case "Siap Diambil":
        $judul = "Pesanan siap diambil";
        $pesan = "Silakan datang ke toko untuk mengambil pesanan Anda.";
        $icon  = "🏪";
        break;

    case "Selesai":
        $judul = "Pesanan selesai";
        $pesan = "Terima kasih telah berbelanja di Kue Subuh ❤️";
        $icon  = "✅";
        break;

    case "Dibatalkan":
        $judul = "Pesanan dibatalkan";
        $pesan = "Pesanan #" . $pesanan["nomor_pesanan"] . " telah dibatalkan.";
        $icon  = "❌";
        break;
}

if ($judul != "") {

    $notif = $conn->prepare("
        INSERT INTO notifikasi
        (user_id, judul, pesan, icon)
        VALUES (?,?,?,?)
    ");

    $notif->bind_param(
        "isss",
        $pesanan["user_id"],
        $judul,
        $pesan,
        $icon
    );

    $notif->execute();
}

/* ========================= */

header("Location: pesanan.php");
exit;
?>