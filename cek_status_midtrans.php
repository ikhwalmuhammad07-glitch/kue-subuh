<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "koneksi.php";
require_once "functions.php";
require_once "midtrans_config.php";

header("Content-Type: application/json");

$transaksiAktif = false;

function kirimRespons($data, $kode = 200)
{
    global $transaksiAktif, $conn;

    if ($transaksiAktif) {
        $conn->rollback();
        $transaksiAktif = false;
    }

    http_response_code($kode);

    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode($data);
    exit;
}

/* CEK LOGIN */
if (!isset($_SESSION["user"]["id"])) {
    kirimRespons([
        "success" => false,
        "message" => "Silakan login."
    ], 403);
}

$user_id = (int) $_SESSION["user"]["id"];
$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    kirimRespons([
        "success" => false,
        "message" => "ID pesanan tidak valid."
    ], 400);
}

try {

    /* AMBIL DATA PESANAN */
    $stmt = $conn->prepare("
        SELECT id, midtrans_order_id
        FROM pesanan
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    $pesanan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$pesanan || empty($pesanan["midtrans_order_id"])) {
        kirimRespons([
            "success" => false,
            "message" => "Pesanan atau transaksi tidak ditemukan."
        ]);
    }

    /* CEK STATUS MIDTRANS */
    $status = \Midtrans\Transaction::status(
        $pesanan["midtrans_order_id"]
    );

    $transactionStatus = $status->transaction_status ?? "pending";
    $fraudStatus = $status->fraud_status ?? "";

    $paid = (
        $transactionStatus === "settlement" ||
        (
            $transactionStatus === "capture" &&
            $fraudStatus === "accept"
        )
    );

    $gagalBayar = in_array(
        $transactionStatus,
        ["expire", "cancel", "deny"],
        true
    );

    /* MULAI TRANSAKSI DATABASE */
    $conn->begin_transaction();
    $transaksiAktif = true;

    /* KUNCI PESANAN */
    $kunci = $conn->prepare("
        SELECT
            status,
            status_pembayaran
        FROM pesanan
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");

    $kunci->bind_param("ii", $id, $user_id);
    $kunci->execute();

    $dataPesanan = $kunci->get_result()->fetch_assoc();
    $kunci->close();

    if (!$dataPesanan) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    $statusPesananSekarang = $dataPesanan["status"];
    $statusPembayaranSekarang = $dataPesanan["status_pembayaran"];

    /* STATUS PEMBAYARAN REFUND JANGAN DITIMPA */
    $statusRefund = [
        "Menunggu Refund",
        "Refund Diproses",
        "Refund Berhasil"
    ];

    /* =====================================
       PEMBAYARAN BERHASIL
    ===================================== */
    if ($paid) {

        /*
         * Jika pesanan sudah dibatalkan,
         * jangan aktifkan kembali pesanan.
         * Pembayaran yang masuk harus direfund.
         */
        if ($statusPesananSekarang === "Dibatalkan") {

            if (!in_array($statusPembayaranSekarang, $statusRefund, true)) {
                $statusPembayaranBaru = "Menunggu Refund";
            } else {
                $statusPembayaranBaru = $statusPembayaranSekarang;
            }

            $update = $conn->prepare("
                UPDATE pesanan
                SET midtrans_transaction_status = ?,
                    status_pembayaran = ?
                WHERE id = ? AND user_id = ?
            ");

            $update->bind_param(
                "ssii",
                $transactionStatus,
                $statusPembayaranBaru,
                $id,
                $user_id
            );

        } else {

            /*
             * Pesanan yang masih menunggu pembayaran
             * otomatis berubah menjadi Diproses.
             */
            $statusBaru = $statusPesananSekarang;

            if ($statusPesananSekarang === "Menunggu Pembayaran") {
                $statusBaru = "Diproses";
            }

            if (in_array($statusPembayaranSekarang, $statusRefund, true)) {
                $statusPembayaranBaru = $statusPembayaranSekarang;
            } else {
                $statusPembayaranBaru = "Berhasil";
            }

            $update = $conn->prepare("
                UPDATE pesanan
                SET midtrans_transaction_status = ?,
                    status_pembayaran = ?,
                    status = ?
                WHERE id = ? AND user_id = ?
            ");

            $update->bind_param(
                "sssii",
                $transactionStatus,
                $statusPembayaranBaru,
                $statusBaru,
                $id,
                $user_id
            );
        }

        if (!$update->execute()) {
            throw new Exception("Gagal memperbarui status pembayaran.");
        }

        $update->close();

    /* =====================================
       PEMBAYARAN GAGAL / KEDALUWARSA
    ===================================== */
    } elseif ($gagalBayar) {

        if ($statusPesananSekarang === "Menunggu Pembayaran") {

            /* AMBIL DETAIL PRODUK */
            $detail = $conn->prepare("
                SELECT produk_id, SUM(qty) AS jumlah
                FROM detail_pesanan
                WHERE pesanan_id = ?
                GROUP BY produk_id
            ");

            $detail->bind_param("i", $id);
            $detail->execute();

            $hasilDetail = $detail->get_result();

            if ($hasilDetail->num_rows === 0) {
                throw new Exception("Detail pesanan tidak ditemukan.");
            }

            /* KEMBALIKAN STOK PRODUK */
            $kembalikan = $conn->prepare("
                UPDATE produk
                SET stok = stok + ?
                WHERE id = ?
            ");

            while ($item = $hasilDetail->fetch_assoc()) {

                $produkId = (int) $item["produk_id"];
                $jumlah = (int) $item["jumlah"];

                $kembalikan->bind_param(
                    "ii",
                    $jumlah,
                    $produkId
                );

                if (
                    !$kembalikan->execute() ||
                    $kembalikan->affected_rows !== 1
                ) {
                    throw new Exception(
                        "Gagal mengembalikan stok produk."
                    );
                }
            }

            $kembalikan->close();
            $detail->close();

            /* BATALKAN PESANAN */
            $statusBaru = "Dibatalkan";

            $statusPembayaranBaru = "Belum Dibayar";

            $update = $conn->prepare("
                UPDATE pesanan
                SET midtrans_transaction_status = ?,
                    status = ?,
                    status_pembayaran = ?
                WHERE id = ? AND user_id = ?
            ");

            $update->bind_param(
                "sssii",
                $transactionStatus,
                $statusBaru,
                $statusPembayaranBaru,
                $id,
                $user_id
            );

        } else {

            /*
             * Jika sudah dibatalkan atau diproses,
             * jangan mengembalikan stok untuk kedua kalinya.
             */
            $update = $conn->prepare("
                UPDATE pesanan
                SET midtrans_transaction_status = ?
                WHERE id = ? AND user_id = ?
            ");

            $update->bind_param(
                "sii",
                $transactionStatus,
                $id,
                $user_id
            );
        }

        if (!$update->execute()) {
            throw new Exception("Gagal memperbarui status pesanan.");
        }

        $update->close();

    /* =====================================
       STATUS TRANSAKSI LAINNYA
    ===================================== */
    } else {

        $update = $conn->prepare("
            UPDATE pesanan
            SET midtrans_transaction_status = ?
            WHERE id = ? AND user_id = ?
        ");

        $update->bind_param(
            "sii",
            $transactionStatus,
            $id,
            $user_id
        );

        if (!$update->execute()) {
            throw new Exception("Gagal menyimpan status transaksi.");
        }

        $update->close();
    }

    /* SIMPAN TRANSAKSI */
    if (!$conn->commit()) {
        throw new Exception("Gagal menyimpan perubahan database.");
    }

    $transaksiAktif = false;

    /* STATUS PESANAN UNTUK RESPONS */
    $orderStatusResponse = $statusPesananSekarang;

    if (
        $gagalBayar &&
        $statusPesananSekarang === "Menunggu Pembayaran"
    ) {
        $orderStatusResponse = "Dibatalkan";

    } elseif (
        $paid &&
        $statusPesananSekarang === "Menunggu Pembayaran"
    ) {
        $orderStatusResponse = "Diproses";
    }

    $paymentStatusResponse = $statusPembayaranSekarang;

    if ($paid) {
        if ($statusPesananSekarang === "Dibatalkan") {
            if (!in_array($statusPembayaranSekarang, $statusRefund, true)) {
                $paymentStatusResponse = "Menunggu Refund";
            }
        } else {
            if (!in_array($statusPembayaranSekarang, $statusRefund, true)) {
                $paymentStatusResponse = "Berhasil";
            }
        }
    } elseif (
        $gagalBayar &&
        $statusPesananSekarang === "Menunggu Pembayaran"
    ) {
        $paymentStatusResponse = "Belum Dibayar";
    }

    kirimRespons([
        "success" => true,
        "transaction_status" => $transactionStatus,
        "paid" => $paid,
        "order_status" => $orderStatusResponse,
        "payment_status" => $paymentStatusResponse
    ]);

} catch (Throwable $e) {

    error_log(
        "Cek status Midtrans error: " . $e->getMessage()
    );

    kirimRespons([
        "success" => false,
        "message" => "Gagal mengecek status pembayaran."
    ], 500);
}
?>