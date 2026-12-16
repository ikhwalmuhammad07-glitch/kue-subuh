<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: reward.php");
    exit;
}

$user_id = (int)$_SESSION["user"]["id"];

$daftarReward = [
    100 => "Gratis 1 Kue Pilihan",
    250 => "Gratis 2 Kue Pilihan",
    500 => "Voucher Diskon Rp10.000",
    1000 => "Paket Kue Spesial",
    2500 => "Voucher Diskon Rp50.000"
];

$reward_poin = (int)($_POST["reward_poin"] ?? 0);

if (!isset($daftarReward[$reward_poin])) {
    $_SESSION["reward_message"] = "Reward tidak valid.";
    header("Location: reward.php");
    exit;
}

try {
    $conn->begin_transaction();

    // Kunci data user selama proses penukaran
    $lock = $conn->prepare("
        SELECT id FROM users WHERE id = ? FOR UPDATE
    ");
    $lock->bind_param("i", $user_id);
    $lock->execute();

    if (!$lock->get_result()->fetch_assoc()) {
        throw new Exception("Akun pelanggan tidak ditemukan.");
    }

    // Hitung poin dari pesanan yang sudah selesai
    $q = $conn->prepare("
        SELECT COALESCE(SUM(total), 0) AS belanja
        FROM pesanan
        WHERE user_id = ? AND status = 'Selesai'
    ");
    $q->bind_param("i", $user_id);
    $q->execute();

    $data = $q->get_result()->fetch_assoc();
    $totalPoin = (int)floor($data["belanja"] / 1000);

    // Poin yang sudah ditahan atau dipakai
    $q2 = $conn->prepare("
        SELECT COALESCE(SUM(reward_poin), 0) AS terpakai
        FROM reward_penukaran
        WHERE user_id = ?
        AND status IN ('Menunggu', 'Disetujui')
    ");
    $q2->bind_param("i", $user_id);
    $q2->execute();

    $terpakai = (int)$q2->get_result()->fetch_assoc()["terpakai"];

    $saldoPoin = $totalPoin - $terpakai;

    if ($saldoPoin < $reward_poin) {
        throw new Exception("Poin kamu tidak mencukupi untuk reward ini.");
    }

    // Simpan permintaan penukaran
    $namaReward = $daftarReward[$reward_poin];

    $insert = $conn->prepare("
        INSERT INTO reward_penukaran
        (user_id, reward_poin, reward_nama, status)
        VALUES (?, ?, ?, 'Menunggu')
    ");

    $insert->bind_param(
        "iis",
        $user_id,
        $reward_poin,
        $namaReward
    );

    if (!$insert->execute()) {
        throw new Exception("Gagal menyimpan permintaan reward.");
    }

    $conn->commit();

    $_SESSION["reward_message"] =
        "Permintaan penukaran berhasil dikirim. Silakan tunggu persetujuan admin.";

} catch (Throwable $e) {
    if ($conn->errno === 0) {
        // Tidak perlu melakukan apa-apa
    }

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Abaikan jika transaksi sudah tidak aktif
    }

    $_SESSION["reward_message"] = $e->getMessage();
}
header("Location: reward.php");
exit;
