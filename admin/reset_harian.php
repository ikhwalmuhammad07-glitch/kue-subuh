<?php
session_start();
require "../koneksi.php";

/* =========================================
   CEK ADMIN
========================================= */
if (
    !isset($_SESSION["user"]) ||
    $_SESSION["user"]["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* =========================================
   VALIDASI TANGGAL
========================================= */
$tanggal = $_GET["tanggal"] ?? date("Y-m-d");

$date = DateTime::createFromFormat("!Y-m-d", $tanggal);

if (!$date || $date->format("Y-m-d") !== $tanggal) {
    die("Tanggal tidak valid.");
}

$urlKembali = "laporan_keuangan.php?mode=harian&tanggal=" .
              urlencode($tanggal);

/* =========================================
   MULAI TRANSAKSI
========================================= */
$conn->begin_transaction();

try {

    /* =====================================
       CEK APAKAH SUDAH DIREKAP
    ===================================== */
    $stmt = $conn->prepare("
        SELECT id
        FROM reset_harian
        WHERE tanggal = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $sudahDirekap = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($sudahDirekap) {
        throw new Exception(
            "Tanggal tersebut sudah pernah direkap."
        );
    }

    /* =====================================
       HITUNG PEMASUKAN AKTUAL
    ===================================== */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pemasukan
        WHERE tanggal = ?
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pemasukan = (int)$hasil["total"];

    $stmt->close();

    /* =====================================
       HITUNG PENGELUARAN AKTUAL
    ===================================== */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(nominal), 0) AS total
        FROM pengeluaran
        WHERE tanggal = ?
    ");

    $stmt->bind_param("s", $tanggal);
    $stmt->execute();

    $hasil = $stmt->get_result()->fetch_assoc();
    $pengeluaran = (int)$hasil["total"];

    $stmt->close();

    /* =====================================
       CEK DATA KOSONG
    ===================================== */
    if ($pemasukan == 0 && $pengeluaran == 0) {
        throw new Exception(
            "Tidak ada data keuangan pada tanggal tersebut."
        );
    }

    /* =====================================
       HITUNG LABA
    ===================================== */
    $laba = $pemasukan - $pengeluaran;

    /* =====================================
       SIMPAN TANDA REKAP DAN RINGKASAN
       TIDAK MENYALIN KE TABEL BULANAN
    ===================================== */
    $stmt = $conn->prepare("
        INSERT INTO reset_harian
        (tanggal, pemasukan, pengeluaran, laba)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "siii",
        $tanggal,
        $pemasukan,
        $pengeluaran,
        $laba
    );

    $stmt->execute();
    $stmt->close();

    /* =====================================
       SIMPAN TRANSAKSI
    ===================================== */
    $conn->commit();

    $pesan =
        "Berhasil merekap laporan harian!\n\n" .
        "Tanggal: " . $tanggal . "\n" .
        "Pemasukan: Rp " .
        number_format($pemasukan, 0, ",", ".") . "\n" .
        "Pengeluaran: Rp " .
        number_format($pengeluaran, 0, ",", ".") . "\n" .
        "Laba: Rp " .
        number_format($laba, 0, ",", ".") . "\n\n" .
        "Data transaksi tetap tersimpan.\n" .
        "Laporan bulanan akan menghitung transaksi aktual.";

    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = " . json_encode($urlKembali) . ";
    </script>";

    exit;

} catch (Throwable $e) {

    $conn->rollback();

    $pesan = "Gagal merekap data: " . $e->getMessage();

    echo "<script>
        alert(" . json_encode($pesan) . ");
        window.location.href = " . json_encode($urlKembali) . ";
    </script>";

    exit;
}
?>
