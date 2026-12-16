
<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

/* =========================
   FUNGSI REDIRECT ERROR
========================= */
$transaksiAktif = false;

$gagal = function ($pesan) use ($conn, &$transaksiAktif) {
    if ($transaksiAktif) {
        $conn->rollback();
        $transaksiAktif = false;
    }

    $_SESSION["error"] = $pesan;
    header("Location: checkout.php");
    exit;
};

/* =========================
   DATA KERANJANG
========================= */
$items = cartItems($conn);

if (empty($items)) {
    header("Location: keranjang.php");
    exit;
}

/* =========================
   DATA PEMBELI
========================= */
$user_id = (int) $_SESSION["user"]["id"];
$nama = trim($_POST["nama"] ?? "");
$telepon = trim($_POST["telepon"] ?? "");
$email = trim($_POST["email"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$pembayaran = $_POST["pembayaran"] ?? "";
$metode = $_POST["kurir"] ?? "";
$jarak = (int) ($_POST["jarak"] ?? 0);
$promo = strtoupper(trim($_POST["promo"] ?? ""));

/* =========================
   VALIDASI PEMBELI
========================= */
if (
    $nama === "" ||
    $telepon === "" ||
    $email === "" ||
    $alamat === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    $gagal("Lengkapi data pembeli dengan benar.");
}

$metodePembayaranValid = [
    "COD",
    "Transfer Bank",
    "QRIS",
    "Virtual Account BCA"
];

if (!in_array($pembayaran, $metodePembayaranValid, true)) {
    $gagal("Metode pembayaran tidak valid.");
}

if (!in_array($metode, [
    "Ambil di Tempat",
    "Delivery",
    "SPX"
], true)) {
    $gagal("Metode pengiriman tidak valid.");
}

/* =========================
   NORMALISASI JARAK
========================= */
if ($metode === "Ambil di Tempat") {
    $jarak = 0;
} elseif ($jarak <= 0) {
    $gagal("Masukkan jarak pengiriman dengan benar.");
}

/* =========================
   NORMALISASI ITEM
========================= */
$cartLines = [];

foreach ($items as $item) {
    $produkId = (int) ($item["id"] ?? 0);
    $qty = (int) ($item["qty"] ?? 0);

    if ($produkId <= 0 || $qty <= 0) {
        $gagal("Data keranjang tidak valid. Silakan periksa keranjang.");
    }

    $cartLines[] = [
        "id" => $produkId,
        "qty" => $qty
    ];
}

/*
   Kunci produk berdasarkan ID terkecil dahulu
   untuk mengurangi risiko deadlock.
*/
usort($cartLines, function ($a, $b) {
    return $a["id"] <=> $b["id"];
});

/* =========================
   MULAI TRANSAKSI DATABASE
========================= */
try {

    $conn->begin_transaction();
    $transaksiAktif = true;

    /* =========================
       AMBIL PENGATURAN PENGIRIMAN
    ========================= */
    $pengaturan = $conn->prepare("
        SELECT
            nama_metode,
            biaya,
            minimal_belanja,
            gratis_min_belanja,
            estimasi_pengiriman
        FROM pengaturan_pengiriman
        WHERE kode_metode = ?
          AND aktif = 1
          AND jarak_min <= ?
          AND jarak_max >= ?
        ORDER BY id ASC
        LIMIT 1
        FOR UPDATE
    ");

    $pengaturan->bind_param(
        "sii",
        $metode,
        $jarak,
        $jarak
    );

    $pengaturan->execute();

    $pengaturan->bind_result(
        $namaMetodeDB,
        $biayaDB,
        $minimalBelanjaDB,
        $gratisMinBelanjaDB,
        $estimasiDB
    );

    if (!$pengaturan->fetch()) {
        throw new Exception(
            "Metode pengiriman tidak tersedia untuk jarak tersebut. Silakan pilih metode lain."
        );
    }

    $pengaturan->free_result();

    $kurir = $namaMetodeDB;
    $ongkir = (int) $biayaDB;
    $minimalBelanja = (int) $minimalBelanjaDB;
    $gratisMinBelanja = (int) $gratisMinBelanjaDB;
    $estimasiPengiriman = $estimasiDB ?? "";

    /* =========================
       KUNCI DAN PERIKSA STOK
    ========================= */
    $cekProduk = $conn->prepare("
        SELECT stok, harga
        FROM produk
        WHERE id = ?
        FOR UPDATE
    ");

    $subtotal = 0;
    $itemsFinal = [];

    foreach ($cartLines as $item) {

        $produkId = $item["id"];
        $qty = $item["qty"];

        $cekProduk->bind_param("i", $produkId);
        $cekProduk->execute();

        $cekProduk->bind_result($stokTersedia, $hargaDatabase);

        if (!$cekProduk->fetch()) {
            throw new Exception("Produk tidak ditemukan.");
        }

        $cekProduk->free_result();

        if ((int) $stokTersedia < $qty) {
            throw new Exception(
                "Stok produk tidak mencukupi. Silakan periksa kembali keranjang."
            );
        }

        $harga = (int) $hargaDatabase;

        if ($harga <= 0) {
            throw new Exception("Harga produk tidak valid.");
        }

        $subtotalItem = $qty * $harga;
        $subtotal += $subtotalItem;

        $itemsFinal[] = [
            "id" => $produkId,
            "qty" => $qty,
            "harga" => $harga,
            "subtotal" => $subtotalItem
        ];
    }

    /* =========================
       VALIDASI MINIMAL BELANJA
    ========================= */
    if ($subtotal < $minimalBelanja) {
        throw new Exception(
            "Minimal pembelian Rp" .
            number_format($minimalBelanja, 0, ",", ".") .
            " untuk metode pengiriman ini."
        );
    }

    /* =========================
       GRATIS ONGKIR
    ========================= */
    if (
        $gratisMinBelanja > 0 &&
        $subtotal >= $gratisMinBelanja
    ) {
        $ongkir = 0;
    }

    /* =========================
       PROMO
    ========================= */
    $diskon = 0;

    if ($promo == "HEMAT5K" && $subtotal >= 30000) {
        $diskon = 5000;
    }

    /* =========================
       TOTAL DAN STATUS
    ========================= */
    $total = $subtotal + $ongkir - $diskon;

    if ($total <= 0) {
        throw new Exception("Total pesanan tidak valid.");
    }

    $status = ($pembayaran == "COD")
        ? "Diproses"
        : "Menunggu Pembayaran";

    /* =========================
       SIMPAN PESANAN
    ========================= */
    $stmt = $conn->prepare("
        INSERT INTO pesanan
        (
            user_id,
            nama_penerima,
            no_hp,
            alamat,
            metode_bayar,
            kurir,
            jarak,
            total,
            status,
            ongkir,
            diskon,
            estimasi_pengiriman
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "isssssiisiis",
        $user_id,
        $nama,
        $telepon,
        $alamat,
        $pembayaran,
        $kurir,
        $jarak,
        $total,
        $status,
        $ongkir,
        $diskon,
        $estimasiPengiriman
    );

    if (!$stmt->execute()) {
        throw new Exception("Gagal menyimpan pesanan.");
    }

    $idPesanan = $conn->insert_id;

    /* =========================
       NOMOR PESANAN
    ========================= */
    $nomor = str_pad($idPesanan, 3, "0", STR_PAD_LEFT);

    $updateNomor = $conn->prepare("
        UPDATE pesanan
        SET nomor_pesanan = ?
        WHERE id = ?
    ");

    $updateNomor->bind_param("si", $nomor, $idPesanan);

    if (!$updateNomor->execute()) {
        throw new Exception("Gagal membuat nomor pesanan.");
    }

    /* =========================
       SIMPAN DETAIL PESANAN
    ========================= */
    $detail = $conn->prepare("
        INSERT INTO detail_pesanan
        (pesanan_id, produk_id, qty, harga, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($itemsFinal as $item) {

        $produkId = $item["id"];
        $qty = $item["qty"];
        $harga = $item["harga"];
        $subtotalItem = $item["subtotal"];

        $detail->bind_param(
            "iiiii",
            $idPesanan,
            $produkId,
            $qty,
            $harga,
            $subtotalItem
        );

        if (!$detail->execute()) {
            throw new Exception("Gagal menyimpan detail pesanan.");
        }
    }

    /* =========================
       KURANGI STOK PRODUK
    ========================= */
    $kurangiStok = $conn->prepare("
        UPDATE produk
        SET stok = stok - ?
        WHERE id = ? AND stok >= ?
    ");

    foreach ($itemsFinal as $item) {

        $produkId = $item["id"];
        $qty = $item["qty"];

        $kurangiStok->bind_param(
            "iii",
            $qty,
            $produkId,
            $qty
        );

        if (!$kurangiStok->execute() || $kurangiStok->affected_rows !== 1) {
            throw new Exception(
                "Stok produk tidak mencukupi. Silakan periksa kembali keranjang."
            );
        }
    }

    /* =========================
       VIRTUAL ACCOUNT BCA
    ========================= */
    if ($pembayaran == "Virtual Account BCA") {

        require_once "midtrans_config.php";

        $orderId = "KS-VA-" . $idPesanan . "-" . time();

        $params = [
            "payment_type" => "bank_transfer",

            "transaction_details" => [
                "order_id" => $orderId,
                "gross_amount" => (int) $total
            ],

            "bank_transfer" => [
                "bank" => "bca"
            ],

            "customer_details" => [
                "first_name" => $nama,
                "email" => $email,
                "phone" => $telepon
            ]
        ];

        try {

            $response = \Midtrans\CoreApi::charge($params);

            $transactionId = $response->transaction_id ?? "";
            $transactionStatus = $response->transaction_status ?? "pending";

            $vaNumber = "";
            $vaBank = "bca";

            if (!empty($response->va_numbers)) {
                foreach ($response->va_numbers as $va) {
                    if (($va->bank ?? "") == "bca") {
                        $vaNumber = $va->va_number ?? "";
                        break;
                    }
                }
            }

            if ($vaNumber === "" || $transactionId === "") {
                throw new Exception(
                    "Nomor Virtual Account tidak diterima dari Midtrans."
                );
            }

            $expiryTime = null;

            if (!empty($response->expiry_time)) {
                $timestamp = strtotime($response->expiry_time);

                if ($timestamp !== false) {
                    $expiryTime = date("Y-m-d H:i:s", $timestamp);
                }
            }

            $updateVA = $conn->prepare("
                UPDATE pesanan
                SET midtrans_order_id = ?,
                    midtrans_transaction_id = ?,
                    midtrans_va_number = ?,
                    midtrans_va_bank = ?,
                    midtrans_transaction_status = ?,
                    midtrans_expiry_time = ?
                WHERE id = ?
            ");

            $updateVA->bind_param(
                "ssssssi",
                $orderId,
                $transactionId,
                $vaNumber,
                $vaBank,
                $transactionStatus,
                $expiryTime,
                $idPesanan
            );

            if (!$updateVA->execute()) {
                throw new Exception(
                    "Gagal menyimpan data Virtual Account."
                );
            }

        } catch (Throwable $e) {

            error_log("Midtrans VA error: " . $e->getMessage());

            throw new Exception(
                "Gagal membuat Virtual Account. Silakan coba lagi."
            );
        }
    }

    /* =========================
       SELESAIKAN TRANSAKSI
    ========================= */
    if (!$conn->commit()) {
        throw new Exception("Gagal menyimpan transaksi checkout.");
    }

    $transaksiAktif = false;

    /* =========================
       KOSONGKAN KERANJANG
    ========================= */
    unset($_SESSION["cart"]);

    /* =========================
       REDIRECT
    ========================= */
    if ($pembayaran == "Transfer Bank") {

        header("Location: pembayaran.php?id=" . $idPesanan);

    } elseif ($pembayaran == "QRIS") {

        header("Location: pembayaran_qris.php?id=" . $idPesanan);

    } elseif ($pembayaran == "Virtual Account BCA") {

        header("Location: pembayaran_va.php?id=" . $idPesanan);

    } else {

        header("Location: sukses.php?id=" . $idPesanan);
    }

    exit;

} catch (Throwable $e) {

    if ($transaksiAktif) {
        $conn->rollback();
        $transaksiAktif = false;
    }

    error_log("Checkout error: " . $e->getMessage());

    $pesan = $e->getMessage();

    $pesanDikenal = [
        "Stok produk tidak mencukupi. Silakan periksa kembali keranjang.",
        "Produk tidak ditemukan.",
        "Harga produk tidak valid.",
        "Total pesanan tidak valid."
    ];

    if (
        in_array($pesan, $pesanDikenal, true) ||
        strpos($pesan, "Minimal pembelian Rp") === 0 ||
        strpos($pesan, "Metode pengiriman tidak tersedia") === 0
    ) {
        $_SESSION["error"] = $pesan;
    } else {
        $_SESSION["error"] =
            "Checkout gagal diproses. Silakan coba lagi.";
    }

    header("Location: checkout.php");
    exit;
}
?>
