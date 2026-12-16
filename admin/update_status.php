
<?php
session_start();
require "../koneksi.php";

/* =========================================
   CEK ADMIN
========================================= */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* =========================================
   VALIDASI INPUT
========================================= */
if (!isset($_POST["id"], $_POST["status"])) {
    header("Location: pesanan.php");
    exit;
}

$id = (int) $_POST["id"];
$status = trim($_POST["status"]);

$listStatus = [
    "Menunggu Pembayaran",
    "Menunggu Verifikasi",
    "Diproses",
    "Diantar",
    "Selesai",
    "Dibatalkan"
];

if ($id <= 0 || !in_array($status, $listStatus, true)) {
    die("Data pesanan atau status tidak valid.");
}

try {

    $conn->begin_transaction();

    /* =========================================
       AMBIL PESANAN DAN KUNCI BARIS
    ========================================= */
    $q = $conn->prepare("
        SELECT
            id,
            user_id,
            status,
            total,
            nomor_pesanan,
            metode_bayar,
            status_pembayaran,
            midtrans_transaction_status
        FROM pesanan
        WHERE id = ?
        FOR UPDATE
    ");

    $q->bind_param("i", $id);
    $q->execute();

    $pesanan = $q->get_result()->fetch_assoc();
    $q->close();

    if (!$pesanan) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    $statusLama = $pesanan["status"];
    $metodeBayar = $pesanan["metode_bayar"];
    $statusPembayaranLama = $pesanan["status_pembayaran"];
    $statusMidtrans = $pesanan["midtrans_transaction_status"];

    $nomorPesanan = !empty($pesanan["nomor_pesanan"])
        ? $pesanan["nomor_pesanan"]
        : $id;

    /* =========================================
       CEGAH PERUBAHAN STATUS YANG TIDAK DIIZINKAN
    ========================================= */
    if ($statusLama === "Selesai" && $status !== "Selesai") {
        throw new Exception(
            "Pesanan yang sudah selesai tidak dapat diubah statusnya lagi."
        );
    }

    if ($statusLama === "Dibatalkan" && $status !== "Dibatalkan") {
        throw new Exception(
            "Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali."
        );
    }

    /* =========================================
       TENTUKAN APAKAH PEMBAYARAN SUDAH BERHASIL
    ========================================= */
    $pembayaranSudahBerhasil = (
        $statusPembayaranLama === "Berhasil" ||
        $statusMidtrans === "settlement" ||
        $statusMidtrans === "capture"
    );

    /*
       Pembayaran non-COD yang sudah masuk tahap
       Diproses atau Diantar dianggap sudah diverifikasi.
       COD tidak dianggap sudah dibayar.
    */
    if (
        strtoupper(trim($metodeBayar)) !== "COD" &&
        in_array($statusLama, ["Diproses", "Diantar"], true)
    ) {
        $pembayaranSudahBerhasil = true;
    }

    /* =========================================
       TENTUKAN STATUS PEMBAYARAN BARU
    ========================================= */
    $statusPembayaranBaru = $statusPembayaranLama;

    if (
        $status === "Dibatalkan" &&
        $statusLama !== "Dibatalkan"
    ) {
        if ($pembayaranSudahBerhasil) {
            $statusPembayaranBaru = "Menunggu Refund";
        } else {
            $statusPembayaranBaru = "Belum Dibayar";
        }
    }

    /*
       Pembayaran non-COD yang disetujui admin
       dan masuk tahap Diproses/Diantar/Selesai
       dicatat sebagai Berhasil.
    */
    if (
        strtoupper(trim($metodeBayar)) !== "COD" &&
        in_array($status, ["Diproses", "Diantar", "Selesai"], true) &&
        $statusLama !== "Dibatalkan"
    ) {
        if (
            !in_array(
                $statusPembayaranLama,
                ["Menunggu Refund", "Refund Diproses", "Refund Berhasil"],
                true
            )
        ) {
            $statusPembayaranBaru = "Berhasil";
        }
    }

    /* =========================================
       JIKA PESANAN SELESAI
       POTONG STOK BAHAN BAKU DENGAN FEFO
    ========================================= */
    if ($status === "Selesai" && $statusLama !== "Selesai") {

        /* Cek pemakaian sebelumnya */
        $cekPemakaian = $conn->prepare("
            SELECT id
            FROM pemakaian_stok
            WHERE pesanan_id = ?
            LIMIT 1
            FOR UPDATE
        ");

        $cekPemakaian->bind_param("i", $id);
        $cekPemakaian->execute();

        $sudahDipakai =
            $cekPemakaian->get_result()->num_rows > 0;

        $cekPemakaian->close();

        if (!$sudahDipakai) {

            /* AMBIL DETAIL PESANAN */
            $detail = $conn->prepare("
                SELECT produk_id, qty
                FROM detail_pesanan
                WHERE pesanan_id = ?
            ");

            $detail->bind_param("i", $id);
            $detail->execute();

            $hasilDetail = $detail->get_result();

            if ($hasilDetail->num_rows === 0) {
                throw new Exception(
                    "Detail pesanan tidak ditemukan."
                );
            }

            $kebutuhan = [];
            $jumlahTerjual = [];

            while ($d = $hasilDetail->fetch_assoc()) {

                $produkId = (int) $d["produk_id"];
                $qty = (int) $d["qty"];

                if ($produkId <= 0 || $qty <= 0) {
                    throw new Exception(
                        "Data produk atau jumlah pesanan tidak valid."
                    );
                }

                if (!isset($jumlahTerjual[$produkId])) {
                    $jumlahTerjual[$produkId] = 0;
                }

                $jumlahTerjual[$produkId] += $qty;

                /* AMBIL RESEP PRODUK */
                $resep = $conn->prepare("
                    SELECT bahan_baku_id, jumlah_kebutuhan
                    FROM resep_produk
                    WHERE produk_id = ?
                ");

                $resep->bind_param("i", $produkId);
                $resep->execute();

                $hasilResep = $resep->get_result();

                if ($hasilResep->num_rows === 0) {
                    throw new Exception(
                        "Produk ID " . $produkId .
                        " belum memiliki resep."
                    );
                }

                while ($r = $hasilResep->fetch_assoc()) {

                    $bahanId = (int) $r["bahan_baku_id"];

                    $jumlah =
                        (float) $r["jumlah_kebutuhan"] * $qty;

                    if ($bahanId <= 0 || $jumlah <= 0) {
                        throw new Exception(
                            "Data resep produk tidak valid."
                        );
                    }

                    if (!isset($kebutuhan[$bahanId])) {
                        $kebutuhan[$bahanId] = 0;
                    }

                    $kebutuhan[$bahanId] += $jumlah;
                }

                $resep->close();
            }

            $detail->close();

            /* URUTKAN ID BAHAN */
            ksort($kebutuhan);

            /* PERIKSA DAN KUNCI STOK BAHAN */
            foreach ($kebutuhan as $bahanId => $jumlah) {

                $cekBahan = $conn->prepare("
                    SELECT id, nama_bahan
                    FROM bahan_baku
                    WHERE id = ?
                    FOR UPDATE
                ");

                $cekBahan->bind_param("i", $bahanId);
                $cekBahan->execute();

                $bahan = $cekBahan->get_result()->fetch_assoc();
                $cekBahan->close();

                if (!$bahan) {
                    throw new Exception(
                        "Bahan baku ID " . $bahanId .
                        " tidak ditemukan."
                    );
                }

                /* AMBIL BATCH DENGAN FEFO */
                $batch = $conn->prepare("
                    SELECT
                        id,
                        sisa_stok,
                        tanggal_kedaluwarsa
                    FROM stok_bahan_batch
                    WHERE bahan_baku_id = ?
                      AND sisa_stok > 0
                      AND (
                          tanggal_kedaluwarsa IS NULL
                          OR tanggal_kedaluwarsa >= CURDATE()
                      )
                    ORDER BY
                        tanggal_kedaluwarsa IS NULL ASC,
                        tanggal_kedaluwarsa ASC,
                        tanggal_masuk ASC,
                        id ASC
                    FOR UPDATE
                ");

                $batch->bind_param("i", $bahanId);
                $batch->execute();

                $hasilBatch = $batch->get_result();

                $daftarBatch = [];
                $stokTersedia = 0;

                while ($b = $hasilBatch->fetch_assoc()) {

                    $sisa = (float) $b["sisa_stok"];

                    if ($sisa <= 0) {
                        continue;
                    }

                    $daftarBatch[] = [
                        "id" => (int) $b["id"],
                        "sisa_stok" => $sisa
                    ];

                    $stokTersedia += $sisa;
                }

                $batch->close();

                if ($stokTersedia + 0.000001 < $jumlah) {
                    throw new Exception(
                        "Stok batch bahan " . $bahan["nama_bahan"] .
                        " tidak mencukupi. Kebutuhan: " .
                        rtrim(rtrim(number_format($jumlah, 4, ".", ""), "0"), ".") .
                        ". Stok batch yang dapat digunakan: " .
                        rtrim(rtrim(number_format($stokTersedia, 4, ".", ""), "0"), ".")
                    );
                }

                $kebutuhan[$bahanId] = [
                    "jumlah" => $jumlah,
                    "nama_bahan" => $bahan["nama_bahan"],
                    "batch" => $daftarBatch
                ];
            }

            /* POTONG STOK BATCH DENGAN FEFO */
            foreach ($kebutuhan as $bahanId => $data) {

                $sisaKebutuhan = (float) $data["jumlah"];

                foreach ($data["batch"] as $b) {

                    if ($sisaKebutuhan <= 0.000001) {
                        break;
                    }

                    $stokBatch = (float) $b["sisa_stok"];

                    $dipakai = min(
                        $stokBatch,
                        $sisaKebutuhan
                    );

                    if ($dipakai <= 0) {
                        continue;
                    }

                    /* KURANGI STOK BATCH */
                    $kurangiBatch = $conn->prepare("
                        UPDATE stok_bahan_batch
                        SET sisa_stok = sisa_stok - ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                          AND sisa_stok >= ?
                    ");

                    $kurangiBatch->bind_param(
                        "did",
                        $dipakai,
                        $b["id"],
                        $dipakai
                    );

                    $kurangiBatch->execute();

                    if ($kurangiBatch->affected_rows !== 1) {
                        throw new Exception(
                            "Gagal mengurangi stok batch ID " .
                            $b["id"]
                        );
                    }

                    $kurangiBatch->close();

                    /* CATAT RIWAYAT PEMAKAIAN */
                    $keterangan =
                        "Pemakaian bahan untuk pesanan #" .
                        $nomorPesanan .
                        " (FEFO)";

                    $riwayat = $conn->prepare("
                        INSERT INTO riwayat_stok_bahan
                        (
                            bahan_baku_id,
                            batch_id,
                            jenis,
                            jumlah,
                            keterangan
                        )
                        VALUES (?, ?, 'keluar', ?, ?)
                    ");

                    $riwayat->bind_param(
                        "iids",
                        $bahanId,
                        $b["id"],
                        $dipakai,
                        $keterangan
                    );

                    $riwayat->execute();
                    $riwayat->close();

                    $sisaKebutuhan -= $dipakai;
                }

                if ($sisaKebutuhan > 0.000001) {
                    throw new Exception(
                        "Stok batch bahan " .
                        $data["nama_bahan"] .
                        " masih kurang."
                    );
                }

                /* SINKRONKAN STOK TOTAL BAHAN BAKU */
                $sinkron = $conn->prepare("
                    UPDATE bahan_baku
                    SET stok = (
                        SELECT COALESCE(SUM(sisa_stok), 0)
                        FROM stok_bahan_batch
                        WHERE bahan_baku_id = ?
                    ),
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");

                $sinkron->bind_param(
                    "ii",
                    $bahanId,
                    $bahanId
                );

                $sinkron->execute();
                $sinkron->close();
            }

            /* SIMPAN PENANDA PEMAKAIAN */
            $simpanPemakaian = $conn->prepare("
                INSERT INTO pemakaian_stok (pesanan_id)
                VALUES (?)
            ");

            $simpanPemakaian->bind_param("i", $id);
            $simpanPemakaian->execute();
            $simpanPemakaian->close();

            /* TAMBAHKAN JUMLAH PRODUK TERJUAL */
            foreach ($jumlahTerjual as $produkId => $qty) {

                $jual = $conn->prepare("
                    UPDATE produk
                    SET terjual = COALESCE(terjual, 0) + ?
                    WHERE id = ?
                ");

                $jual->bind_param(
                    "ii",
                    $qty,
                    $produkId
                );

                $jual->execute();

                if ($jual->affected_rows !== 1) {
                    throw new Exception(
                        "Gagal memperbarui jumlah produk terjual."
                    );
                }

                $jual->close();
            }
        }

        /* CATAT PEMASUKAN PESANAN SATU KALI */
        $ket = "Pesanan #" . $nomorPesanan;

        $cekPemasukan = $conn->prepare("
            SELECT id
            FROM pemasukan
            WHERE keterangan = ?
            LIMIT 1
        ");

        $cekPemasukan->bind_param("s", $ket);
        $cekPemasukan->execute();

        $sudahDicatat =
            $cekPemasukan->get_result()->num_rows > 0;

        $cekPemasukan->close();

        if (!$sudahDicatat) {

            $tanggal = date("Y-m-d");
            $nominal = (int) $pesanan["total"];

            $ins = $conn->prepare("
                INSERT INTO pemasukan
                (tanggal, keterangan, nominal)
                VALUES (?, ?, ?)
            ");

            $ins->bind_param(
                "ssi",
                $tanggal,
                $ket,
                $nominal
            );

            $ins->execute();
            $ins->close();
        }
    }

    /* =========================================
       JIKA PESANAN DIBATALKAN
       KEMBALIKAN STOK PRODUK
    ========================================= */
    if (
        $status === "Dibatalkan" &&
        $statusLama !== "Dibatalkan"
    ) {

        $detailBatal = $conn->prepare("
            SELECT produk_id, SUM(qty) AS total_qty
            FROM detail_pesanan
            WHERE pesanan_id = ?
            GROUP BY produk_id
        ");

        $detailBatal->bind_param("i", $id);
        $detailBatal->execute();

        $hasilBatal = $detailBatal->get_result();

        if ($hasilBatal->num_rows === 0) {
            throw new Exception(
                "Detail pesanan tidak ditemukan. " .
                "Stok produk tidak dapat dikembalikan."
            );
        }

        while ($d = $hasilBatal->fetch_assoc()) {

            $produkId = (int) $d["produk_id"];
            $qty = (int) $d["total_qty"];

            $kembalikan = $conn->prepare("
                UPDATE produk
                SET stok = stok + ?
                WHERE id = ?
            ");

            $kembalikan->bind_param(
                "ii",
                $qty,
                $produkId
            );

            $kembalikan->execute();

            if ($kembalikan->affected_rows !== 1) {
                throw new Exception(
                    "Gagal mengembalikan stok produk ID " .
                    $produkId
                );
            }

            $kembalikan->close();
        }

        $detailBatal->close();
    }

    /* =========================================
       UPDATE STATUS PESANAN DAN PEMBAYARAN
    ========================================= */
    $update = $conn->prepare("
        UPDATE pesanan
        SET status = ?,
            status_pembayaran = ?
        WHERE id = ?
    ");

    $update->bind_param(
        "ssi",
        $status,
        $statusPembayaranBaru,
        $id
    );

    if (!$update->execute()) {
        throw new Exception(
            "Gagal memperbarui status pesanan dan pembayaran."
        );
    }

    $update->close();

    /* SIMPAN SEMUA PERUBAHAN */
    $conn->commit();

} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Abaikan jika transaksi sudah tidak aktif.
    }

    die(
        "<h3>Pesanan belum dapat diperbarui</h3>" .
        "<p>" .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8") .
        "</p>" .
        '<a href="pesanan.php">Kembali ke halaman pesanan</a>'
    );
}

/* =========================================
   KIRIM NOTIFIKASI CUSTOMER
========================================= */
if ($status !== $statusLama) {

    $judul = "";
    $pesan = "";
    $icon = "🔔";

    switch ($status) {

        case "Menunggu Verifikasi":

            $judul = "Pembayaran diterima";
            $pesan =
                "Bukti pembayaran pesanan #" .
                $nomorPesanan .
                " sedang diverifikasi admin.";

            $icon = "📄";
            break;

        case "Diproses":

            $judul = "Pesanan diproses";
            $pesan =
                "Pembayaran telah dikonfirmasi dan pesanan Anda sedang disiapkan oleh tim Kue Subuh.";

            $icon = "🥐";
            break;

        case "Diantar":

            $judul = "Pesanan diantar";
            $pesan =
                "Kurir sedang menuju alamat Anda.";

            $icon = "🚚";
            break;

        case "Selesai":

            $judul = "Pesanan selesai";
            $pesan =
                "Terima kasih telah berbelanja di Kue Subuh ❤️";

            $icon = "✅";
            break;

        case "Dibatalkan":

            $judul = "Pesanan dibatalkan";

            if ($statusPembayaranBaru === "Menunggu Refund") {
                $pesan =
                    "Pesanan #" . $nomorPesanan .
                    " dibatalkan. Pembayaran Anda sedang menunggu proses pengembalian dana.";
            } else {
                $pesan =
                    "Pesanan #" . $nomorPesanan .
                    " dibatalkan. Stok produk telah dikembalikan.";
            }

            $icon = "❌";
            break;
    }

    if ($judul !== "") {

        $notif = $conn->prepare("
            INSERT INTO notifikasi
            (user_id, judul, pesan, icon)
            VALUES (?, ?, ?, ?)
        ");

        $userId = (int) $pesanan["user_id"];

        $notif->bind_param(
            "isss",
            $userId,
            $judul,
            $pesan,
            $icon
        );

        $notif->execute();
        $notif->close();
    }
}

header("Location: pesanan.php");
exit;
?>
