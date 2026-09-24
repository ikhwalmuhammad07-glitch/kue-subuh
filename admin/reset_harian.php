<?php
session_start();
require "../koneksi.php";

/* ==========================================
   RESET KEUANGAN HARIAN → BULANAN
========================================== */

$tgl = $_GET['tanggal'] ?? date("Y-m-d");

/* ==========================================
   HITUNG TOTAL HARIAN
========================================== */

$rowMasuk = $conn->query("
    SELECT COALESCE(SUM(nominal),0) AS total
    FROM pemasukan
    WHERE tanggal='$tgl'
")->fetch_assoc();

$rowKeluar = $conn->query("
    SELECT COALESCE(SUM(nominal),0) AS total
    FROM pengeluaran
    WHERE tanggal='$tgl'
")->fetch_assoc();

$pemasukan   = $rowMasuk['total'];
$pengeluaran = $rowKeluar['total'];
$laba        = $pemasukan - $pengeluaran;

/* ==========================================
   UPDATE / INSERT RINGKASAN RESET
========================================== */

$cek = $conn->prepare("SELECT id FROM reset_harian WHERE tanggal=?");
$cek->bind_param("s", $tgl);
$cek->execute();

if($cek->get_result()->num_rows > 0){

    $update = $conn->prepare("
        UPDATE reset_harian
        SET pemasukan=?, pengeluaran=?, laba=?
        WHERE tanggal=?
    ");
    $update->bind_param("iiis", $pemasukan, $pengeluaran, $laba, $tgl);
    $update->execute();

}else{

    $insert = $conn->prepare("
        INSERT INTO reset_harian
        (tanggal,pemasukan,pengeluaran,laba)
        VALUES (?,?,?,?)
    ");
    $insert->bind_param("siii", $tgl, $pemasukan, $pengeluaran, $laba);
    $insert->execute();
}

/* ==========================================
   PINDAHKAN PEMASUKAN KE BULANAN
   (AMBIL NAMA PELANGGAN DARI TABEL PESANAN)
========================================== */

$dataMasuk = $conn->query("
    SELECT
        p.id,
        p.nominal,
        p.keterangan,
        ps.nomor_pesanan,
        ps.nama_penerima
    FROM pemasukan p
    LEFT JOIN pesanan ps
        ON p.keterangan = CONCAT('Pesanan #', ps.nomor_pesanan)
    WHERE p.tanggal='$tgl'
");

while($m = $dataMasuk->fetch_assoc()){

    // Kalau ada pesanan gunakan nomor aslinya
    $nomor = !empty($m['nomor_pesanan'])
        ? $m['nomor_pesanan']
        : "MANUAL-".$m['id'];

    // Kalau tidak ada gunakan Manual
    $nama = !empty($m['nama_penerima'])
        ? $m['nama_penerima']
        : "Pelanggan Manual";

    $cekData = $conn->prepare("
        SELECT id
        FROM pemasukan_bulanan
        WHERE nomor_pesanan=?
    ");
    $cekData->bind_param("s", $nomor);
    $cekData->execute();

    if($cekData->get_result()->num_rows == 0){

        $ins = $conn->prepare("
            INSERT INTO pemasukan_bulanan
            (nomor_pesanan,nama_penerima,total,tanggal)
            VALUES (?,?,?,?)
        ");

        $ins->bind_param(
            "ssis",
            $nomor,
            $nama,
            $m['nominal'],
            $tgl
        );

        $ins->execute();
    }
}

/* ==========================================
   PINDAHKAN PENGELUARAN KE BULANAN
========================================== */

$dataKeluar = $conn->query("
    SELECT *
    FROM pengeluaran
    WHERE tanggal='$tgl'
");

while($k = $dataKeluar->fetch_assoc()){

    $cekData = $conn->prepare("
        SELECT id
        FROM pengeluaran_bulanan
        WHERE tanggal=? AND keterangan=? AND nominal=?
    ");
    $cekData->bind_param(
        "ssi",
        $tgl,
        $k['keterangan'],
        $k['nominal']
    );
    $cekData->execute();

    if($cekData->get_result()->num_rows == 0){

        $ins = $conn->prepare("
            INSERT INTO pengeluaran_bulanan
            (keterangan,nominal,tanggal)
            VALUES (?,?,?)
        ");

        $ins->bind_param(
            "sis",
            $k['keterangan'],
            $k['nominal'],
            $tgl
        );

        $ins->execute();
    }
}

/* ==========================================
   HAPUS DATA HARIAN
========================================== */

$conn->query("DELETE FROM pemasukan WHERE tanggal='$tgl'");
$conn->query("DELETE FROM pengeluaran WHERE tanggal='$tgl'");

/* ==========================================
   SELESAI
========================================== */

header("Location: keuangan_harian.php?tanggal=".$tgl."&reset=1");
exit;
?>