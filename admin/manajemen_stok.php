<?php
session_start();
require "../koneksi.php";

/* =====================================================
   CEK ADMIN
===================================================== */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Format stok tanpa angka nol desimal yang tidak diperlukan. */
function format_stok($angka): string
{
    $hasil = number_format((float)$angka, 4, ",", ".");
    $hasil = rtrim($hasil, "0");
    $hasil = rtrim($hasil, ",");
    return $hasil === "" ? "0" : $hasil;
}

function kembali($status)
{
    header("Location: manajemen_stok.php?status=" . urlencode($status));
    exit;
}

function validTanggal($tanggal)
{
    if ($tanggal === "") {
        return true;
    }

    $d = DateTime::createFromFormat("Y-m-d", $tanggal);
    return $d && $d->format("Y-m-d") === $tanggal;
}

/* =====================================================
   TAMBAH BAHAN BAKU
   Stok awal selalu 0.
   Stok ditambahkan melalui pembelian batch.
===================================================== */
if (isset($_POST["tambah_bahan"])) {

    $nama = trim($_POST["nama_bahan"] ?? "");
    $satuan = trim($_POST["satuan"] ?? "");
    $minimum = (float)($_POST["stok_minimum"] ?? 0);

    if ($nama === "" || $satuan === "" || $minimum < 0) {
        kembali("gagal");
    }

    $stmt = $conn->prepare("
        INSERT INTO bahan_baku
        (nama_bahan, satuan, stok, stok_minimum)
        VALUES (?, ?, 0, ?)
    ");

    $stmt->bind_param("ssd", $nama, $satuan, $minimum);
    $stmt->execute();
    $stmt->close();

    kembali("tambah");
}

/* =====================================================
   EDIT DATA BAHAN BAKU
   Tidak mengubah jumlah stok.
===================================================== */
if (isset($_POST["edit_bahan"])) {

    $id = (int)($_POST["id"] ?? 0);
    $nama = trim($_POST["nama_bahan"] ?? "");
    $satuan = trim($_POST["satuan"] ?? "");
    $minimum = (float)($_POST["stok_minimum"] ?? 0);

    if ($id <= 0 || $nama === "" || $satuan === "" || $minimum < 0) {
        kembali("gagal");
    }

    $stmt = $conn->prepare("
        UPDATE bahan_baku
        SET nama_bahan = ?,
            satuan = ?,
            stok_minimum = ?
        WHERE id = ?
    ");

    $stmt->bind_param("ssdi", $nama, $satuan, $minimum, $id);
    $stmt->execute();
    $stmt->close();

    kembali("edit");
}

/* =====================================================
   PEMBELIAN / STOK MASUK PER BATCH
===================================================== */
if (isset($_POST["tambah_batch"])) {

    $bahanId = (int)($_POST["bahan_baku_id"] ?? 0);
    $jumlah = (float)($_POST["jumlah"] ?? 0);
    $tanggalMasuk = $_POST["tanggal_masuk"] ?? "";
    $tanggalExp = $_POST["tanggal_kedaluwarsa"] ?? "";
    $harga = (float)($_POST["harga_beli"] ?? 0);
    $supplier = trim($_POST["supplier"] ?? "");
    $keterangan = trim($_POST["keterangan"] ?? "");

    if (
        $bahanId <= 0 ||
        $jumlah <= 0 ||
        $harga < 0 ||
        !validTanggal($tanggalMasuk) ||
        !validTanggal($tanggalExp) ||
        $tanggalMasuk === "" ||
        ($tanggalExp !== "" && $tanggalExp < $tanggalMasuk)
    ) {
        kembali("gagal");
    }

    try {
        $conn->begin_transaction();

        // Pastikan bahan tersedia dan kunci barisnya.
        $stmt = $conn->prepare("
            SELECT id, nama_bahan
            FROM bahan_baku
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->bind_param("i", $bahanId);
        $stmt->execute();
        $bahanAda = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$bahanAda) {
            throw new Exception("Bahan tidak ditemukan");
        }

        $expValue = $tanggalExp !== "" ? $tanggalExp : null;

        $stmt = $conn->prepare("
            INSERT INTO stok_bahan_batch
            (
                bahan_baku_id,
                jumlah_awal,
                sisa_stok,
                tanggal_masuk,
                tanggal_kedaluwarsa,
                harga_beli,
                supplier,
                keterangan
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iddssdss",
            $bahanId,
            $jumlah,
            $jumlah,
            $tanggalMasuk,
            $expValue,
            $harga,
            $supplier,
            $keterangan
        );

        $stmt->execute();
        $batchId = $conn->insert_id;
        $stmt->close();

        // Sinkronkan stok total.
        $stmt = $conn->prepare("
            UPDATE bahan_baku
            SET stok = stok + ?
            WHERE id = ?
        ");
        $stmt->bind_param("di", $jumlah, $bahanId);
        $stmt->execute();
        $stmt->close();

        // Catat riwayat.
        $jenis = "masuk";
        $catatan = "Pembelian stok baru. " . $keterangan;

        $stmt = $conn->prepare("
            INSERT INTO riwayat_stok_bahan
            (bahan_baku_id, batch_id, jenis, jumlah, keterangan)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iisds",
            $bahanId,
            $batchId,
            $jenis,
            $jumlah,
            $catatan
        );
        $stmt->execute();
        $stmt->close();

        /*
         * CATAT OTOMATIS SEBAGAI PENGELUARAN KEUANGAN.
         * Harga beli adalah total uang untuk satu transaksi pembelian.
         * Hanya dicatat jika nominal lebih dari nol.
         * Karena berada dalam transaksi database yang sama,
         * data stok dan pengeluaran akan sama-sama tersimpan atau dibatalkan.
         */
        if ($harga > 0) {
            $keteranganKeuangan = "Pembelian bahan baku: " . $bahanAda["nama_bahan"];

            if ($supplier !== "") {
                $keteranganKeuangan .= " - " . $supplier;
            }

            if ($keterangan !== "") {
                $keteranganKeuangan .= " (" . $keterangan . ")";
            }

            $stmt = $conn->prepare("
                INSERT INTO pengeluaran
                (tanggal, keterangan, nominal)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param(
                "ssd",
                $tanggalMasuk,
                $keteranganKeuangan,
                $harga
            );
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();

        kembali("batch_tambah");

    } catch (Throwable $e) {
        $conn->rollback();
        kembali("gagal");
    }
}

/* =====================================================
   PENGURANGAN STOK DENGAN FEFO
   Batch dengan kedaluwarsa terdekat digunakan dahulu.
===================================================== */
if (isset($_POST["kurangi_stok"])) {

    $bahanId = (int)($_POST["bahan_baku_id"] ?? 0);
    $jumlah = round((float)($_POST["jumlah"] ?? 0), 4);
    $keterangan = trim($_POST["keterangan"] ?? "");

    if ($bahanId <= 0 || $jumlah <= 0) {
        kembali("gagal");
    }

    try {
        $conn->begin_transaction();

        // Kunci data bahan.
        $stmt = $conn->prepare("
            SELECT stok
            FROM bahan_baku
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->bind_param("i", $bahanId);
        $stmt->execute();
        $bahan = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$bahan || (float)$bahan["stok"] < $jumlah) {
            throw new Exception("Stok total tidak mencukupi");
        }

        // Ambil batch yang belum kedaluwarsa.
        // Batch tanpa tanggal kedaluwarsa digunakan terakhir.
        $stmt = $conn->prepare("
            SELECT id, sisa_stok
            FROM stok_bahan_batch
            WHERE bahan_baku_id = ?
              AND sisa_stok > 0
              AND (
                    tanggal_kedaluwarsa IS NULL
                    OR tanggal_kedaluwarsa >= CURDATE()
              )
            ORDER BY
                (tanggal_kedaluwarsa IS NULL) ASC,
                tanggal_kedaluwarsa ASC,
                tanggal_masuk ASC,
                id ASC
            FOR UPDATE
        ");
        $stmt->bind_param("i", $bahanId);
        $stmt->execute();
        $hasilBatch = $stmt->get_result();

        $batchList = [];
        $totalTersedia = 0;

        while ($row = $hasilBatch->fetch_assoc()) {
            $batchList[] = $row;
            $totalTersedia += (float)$row["sisa_stok"];
        }

        $stmt->close();

        if ($totalTersedia + 0.00001 < $jumlah) {
            throw new Exception("Batch yang masih layak tidak mencukupi");
        }

        $sisaPengurangan = $jumlah;

        foreach ($batchList as $batch) {

            if ($sisaPengurangan <= 0.00001) {
                break;
            }

            $stokBatch = (float)$batch["sisa_stok"];
            $ambil = min($stokBatch, $sisaPengurangan);
            $ambil = round($ambil, 4);

            $stmt = $conn->prepare("
                UPDATE stok_bahan_batch
                SET sisa_stok = sisa_stok - ?
                WHERE id = ?
                  AND sisa_stok >= ?
            ");
            $stmt->bind_param("did", $ambil, $batch["id"], $ambil);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                $stmt->close();
                throw new Exception("Gagal memperbarui batch");
            }
            $stmt->close();

            $jenis = "keluar";
            $catatan = $keterangan !== ""
                ? $keterangan
                : "Pengurangan stok manual dengan sistem FEFO";

            $stmt = $conn->prepare("
                INSERT INTO riwayat_stok_bahan
                (bahan_baku_id, batch_id, jenis, jumlah, keterangan)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iisds",
                $bahanId,
                $batch["id"],
                $jenis,
                $ambil,
                $catatan
            );
            $stmt->execute();
            $stmt->close();

            $sisaPengurangan = round($sisaPengurangan - $ambil, 4);
        }

        // Sinkronkan stok total.
        $stmt = $conn->prepare("
            UPDATE bahan_baku
            SET stok = stok - ?
            WHERE id = ?
              AND stok >= ?
        ");
        $stmt->bind_param("did", $jumlah, $bahanId, $jumlah);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            $stmt->close();
            throw new Exception("Gagal memperbarui stok total");
        }
        $stmt->close();

        $conn->commit();

        kembali("stok_kurang");

    } catch (Throwable $e) {
        $conn->rollback();
        kembali("stok_gagal");
    }
}

/* =====================================================
   BUANG STOK KEDALUWARSA
===================================================== */
if (isset($_POST["buang_kedaluwarsa"])) {

    $batchId = (int)($_POST["batch_id"] ?? 0);

    if ($batchId <= 0) {
        kembali("gagal");
    }

    try {
        $conn->begin_transaction();

        // Cari batch.
        $stmt = $conn->prepare("
            SELECT id, bahan_baku_id, sisa_stok
            FROM stok_bahan_batch
            WHERE id = ?
              AND tanggal_kedaluwarsa < CURDATE()
              AND sisa_stok > 0
            FOR UPDATE
        ");
        $stmt->bind_param("i", $batchId);
        $stmt->execute();
        $batch = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$batch) {
            throw new Exception("Batch tidak tersedia");
        }

        $bahanId = (int)$batch["bahan_baku_id"];
        $jumlah = (float)$batch["sisa_stok"];

        // Kunci bahan.
        $stmt = $conn->prepare("
            SELECT id
            FROM bahan_baku
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->bind_param("i", $bahanId);
        $stmt->execute();
        $ada = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$ada) {
            throw new Exception("Bahan tidak ditemukan");
        }

        // Kosongkan batch kedaluwarsa.
        $stmt = $conn->prepare("
            UPDATE stok_bahan_batch
            SET sisa_stok = 0
            WHERE id = ?
        ");
        $stmt->bind_param("i", $batchId);
        $stmt->execute();
        $stmt->close();

        // Kurangi stok total.
        $stmt = $conn->prepare("
            UPDATE bahan_baku
            SET stok = stok - ?
            WHERE id = ?
              AND stok >= ?
        ");
        $stmt->bind_param("did", $jumlah, $bahanId, $jumlah);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            $stmt->close();
            throw new Exception("Stok total tidak cocok");
        }
        $stmt->close();

        // Catat pembuangan.
        $jenis = "kedaluwarsa";
        $catatan = "Stok dibuang karena telah kedaluwarsa";

        $stmt = $conn->prepare("
            INSERT INTO riwayat_stok_bahan
            (bahan_baku_id, batch_id, jenis, jumlah, keterangan)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iisds",
            $bahanId,
            $batchId,
            $jenis,
            $jumlah,
            $catatan
        );
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        kembali("kedaluwarsa");

    } catch (Throwable $e) {
        $conn->rollback();
        kembali("gagal");
    }
}

/* =====================================================
   AMBIL DATA
===================================================== */
$bahanBaku = $conn->query("
    SELECT *
    FROM bahan_baku
    ORDER BY
        CASE
            WHEN stok = 0 THEN 1
            WHEN stok <= stok_minimum THEN 2
            ELSE 3
        END,
        nama_bahan ASC
");

$daftarBahan = [];
while ($row = $bahanBaku->fetch_assoc()) {
    $daftarBahan[] = $row;
}

$totalBahan = count($daftarBahan);
$totalHabis = 0;
$totalMenipis = 0;
$totalAman = 0;

foreach ($daftarBahan as $b) {
    if ((float)$b["stok"] <= 0) {
        $totalHabis++;
    } elseif ((float)$b["stok"] <= (float)$b["stok_minimum"]) {
        $totalMenipis++;
    } else {
        $totalAman++;
    }
}

/* =====================================================
   DATA BATCH DAN PERINGATAN
===================================================== */
$batchResult = $conn->query("
    SELECT
        sb.*,
        b.nama_bahan,
        b.satuan,
        DATEDIFF(sb.tanggal_kedaluwarsa, CURDATE()) AS sisa_hari
    FROM stok_bahan_batch sb
    JOIN bahan_baku b ON b.id = sb.bahan_baku_id
    WHERE sb.sisa_stok > 0
    ORDER BY
        (sb.tanggal_kedaluwarsa IS NULL) ASC,
        sb.tanggal_kedaluwarsa ASC,
        sb.tanggal_masuk ASC
");

$batchList = [];
$jumlahHampirExp = 0;
$jumlahExp = 0;

while ($row = $batchResult->fetch_assoc()) {
    $batchList[] = $row;

    if ($row["tanggal_kedaluwarsa"] !== null) {
        if ((int)$row["sisa_hari"] < 0) {
            $jumlahExp++;
        } elseif ((int)$row["sisa_hari"] <= 30) {
            $jumlahHampirExp++;
        }
    }
}

/* =====================================================
   RIWAYAT
===================================================== */
$riwayat = $conn->query("
    SELECT
        r.*,
        b.nama_bahan,
        b.satuan
    FROM riwayat_stok_bahan r
    JOIN bahan_baku b ON b.id = r.bahan_baku_id
    ORDER BY r.tanggal DESC, r.id DESC
    LIMIT 50
");

$pesan = [
    "tambah" => ["success", "Bahan baku berhasil ditambahkan."],
    "edit" => ["success", "Data bahan baku berhasil diperbarui."],
    "batch_tambah" => ["success", "Pembelian stok berhasil dicatat."],
    "stok_kurang" => ["success", "Stok berhasil dikurangi menggunakan FEFO."],
    "kedaluwarsa" => ["success", "Stok kedaluwarsa berhasil dibuang."],
    "stok_gagal" => ["error", "Pengurangan gagal. Stok layak pakai tidak mencukupi atau data batch tidak cocok."],
    "gagal" => ["error", "Data gagal diproses. Periksa kembali isian atau hubungan data."]
];

$status = $_GET["status"] ?? "";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Stok - Kue Subuh</title>
<link rel="stylesheet" href="../assets/style.css">

<style>
.stock-new {
    color:#25254A;
}
.stock-new .stock-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:24px;
}
.stock-new h1,
.stock-new h2 {
    color:#25254A;
}
.stock-new .muted {
    color:#777;
    font-size:13px;
}
.stock-new .panel {
    background:#fff;
    border-radius:16px;
    padding:22px;
    margin-bottom:22px;
    box-shadow:0 4px 18px rgba(0,0,0,.045);
}
.stock-new .stats {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:15px;
    margin-bottom:22px;
}
.stock-new .stat {
    background:#fff;
    border-radius:14px;
    padding:19px;
    box-shadow:0 4px 18px rgba(0,0,0,.04);
}
.stock-new .stat span {
    color:#777;
    font-size:13px;
}
.stock-new .stat strong {
    display:block;
    font-size:27px;
    margin-top:7px;
}
.stock-new .form-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:15px;
}
.stock-new .field {
    margin-bottom:14px;
}
.stock-new label {
    display:block;
    font-weight:600;
    font-size:13px;
    margin-bottom:7px;
}
.stock-new input,
.stock-new select,
.stock-new textarea {
    width:100%;
    box-sizing:border-box;
    padding:11px 13px;
    border:1px solid #dedee6;
    border-radius:9px;
    background:#fff;
    color:#25254A;
    font:inherit;
}
.stock-new textarea {
    min-height:75px;
    resize:vertical;
}
.stock-new button,
.stock-new .btn {
    border:0;
    border-radius:9px;
    padding:10px 15px;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
    font-size:13px;
}
.stock-new .primary {
    background:#25254A;
    color:#fff;
}
.stock-new .gold {
    background:#b58b45;
    color:#fff;
}
.stock-new .danger {
    background:#a83232;
    color:#fff;
}
.stock-new .light {
    background:#f0eff5;
    color:#25254A;
}
.stock-new .table-wrap {
    overflow-x:auto;
}
.stock-new table {
    width:100%;
    border-collapse:collapse;
    min-width:700px;
}
.stock-new th,
.stock-new td {
    padding:12px 11px;
    text-align:left;
    border-bottom:1px solid #eee;
    font-size:13px;
}
.stock-new th {
    color:#777;
    background:#faf9fc;
}
.stock-new .pill {
    display:inline-block;
    padding:5px 9px;
    border-radius:20px;
    font-size:11px;
    font-weight:700;
}
.stock-new .aman {
    background:#e5f4e9;
    color:#26743b;
}
.stock-new .menipis {
    background:#fff1d8;
    color:#96620a;
}
.stock-new .habis,
.stock-new .expired {
    background:#fde5e5;
    color:#a83232;
}
.stock-new .soon {
    background:#fff1d8;
    color:#96620a;
}
.stock-new .neutral {
    background:#eeeef3;
    color:#555;
}
.stock-new .alert {
    padding:13px 16px;
    border-radius:10px;
    margin-bottom:18px;
    font-size:14px;
}
.stock-new .alert.success {
    background:#e7f5e9;
    color:#26743b;
}
.stock-new .alert.error {
    background:#fdeaea;
    color:#a83232;
}
.stock-new .section-title {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
    margin-bottom:15px;
}
.stock-new .section-title h2 {
    margin:0 0 5px;
    font-size:19px;
}
.stock-new .inline-form {
    display:inline;
}
.stock-new .small-btn {
    padding:7px 10px;
    font-size:11px;
}
.stock-new .empty {
    text-align:center;
    color:#888;
    padding:25px;
}
.stock-new .warning-text {
    color:#a83232;
    font-weight:600;
}
.stock-new .subtext {
    font-size:12px;
    color:#777;
    margin-top:5px;
}
@media(max-width:850px) {
    .stock-new .stats {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}
@media(max-width:560px) {
    .stock-new .stats,
    .stock-new .form-grid {
        grid-template-columns:1fr;
    }
    .stock-new .panel {
        padding:15px;
    }
    .stock-new .stat strong {
        font-size:23px;
    }
}

/* MODAL EDIT DAN PENGURANGAN STOK */
.stock-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    padding: 24px;
    background: rgba(25, 25, 45, .58);
    backdrop-filter: blur(4px);
    overflow-y: auto;
    align-items: center;
    justify-content: center;
}
.stock-modal.show {
    display: flex;
}
.stock-modal .modal-card {
    width: 100%;
    max-width: 480px;
    margin: auto;
    padding: 28px;
    background: #fff;
    border: 1px solid rgba(37, 37, 74, .08);
    border-radius: 20px;
    box-shadow: 0 22px 70px rgba(20, 20, 40, .22);
    animation: stockModalIn .18s ease-out;
}
@keyframes stockModalIn {
    from { opacity: 0; transform: translateY(10px) scale(.985); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.stock-modal .modal-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 22px;
}
.stock-modal .modal-heading h2 {
    margin: 0 0 6px;
    color: #25254A;
    font-size: 23px;
    line-height: 1.25;
}
.stock-modal .modal-heading p {
    margin: 0;
    color: #777;
    font-size: 13px;
    line-height: 1.5;
}
.stock-modal .modal-symbol {
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    color: #25254A;
    background: #f5f1e9;
    font-size: 21px;
}
.stock-modal .modal-close {
    flex: 0 0 34px;
    width: 34px;
    height: 34px;
    padding: 0;
    border-radius: 50%;
    background: #f2f2f5;
    color: #555;
    font-size: 20px;
    line-height: 1;
}
.stock-modal .field {
    margin-bottom: 17px;
}
.stock-modal label {
    display: block;
    margin-bottom: 8px;
    color: #353550;
    font-size: 13px;
    font-weight: 700;
}
.stock-modal input,
.stock-modal select,
.stock-modal textarea {
    display: block;
    width: 100%;
    min-height: 46px;
    box-sizing: border-box;
    padding: 11px 14px;
    border: 1px solid #dedee8;
    border-radius: 11px;
    outline: none;
    background: #fff;
    color: #25254A;
    font: inherit;
    font-size: 14px;
    transition: border-color .18s, box-shadow .18s;
}
.stock-modal input:focus,
.stock-modal select:focus,
.stock-modal textarea:focus {
    border-color: #b58b45;
    box-shadow: 0 0 0 3px rgba(181, 139, 69, .14);
}
.stock-modal .modal-note {
    display: flex;
    gap: 9px;
    align-items: flex-start;
    margin: 5px 0 21px;
    padding: 12px 13px;
    border-radius: 11px;
    background: #f8f6f1;
    color: #6f654f;
    font-size: 12px;
    line-height: 1.55;
}
.stock-modal .modal-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 22px;
}
.stock-modal .modal-actions button {
    min-width: 108px;
    min-height: 42px;
    padding: 10px 17px;
    border-radius: 10px;
    font-size: 13px;
}
.stock-modal .modal-actions .primary {
    background: #25254A;
    color: #fff;
}
.stock-modal .modal-actions .light {
    background: #f0eff5;
    color: #25254A;
}
.stock-modal .modal-info {
    margin: -8px 0 19px;
    padding: 11px 13px;
    border-radius: 10px;
    background: #f5f3f9;
    color: #45445f;
    font-size: 13px;
    font-weight: 600;
}
body.stock-modal-open {
    overflow: hidden;
}
@media (max-width: 560px) {
    .stock-modal {
        padding: 14px;
        align-items: flex-end;
    }
    .stock-modal .modal-card {
        max-width: none;
        padding: 22px 18px;
        border-radius: 20px 20px 14px 14px;
    }
    .stock-modal .modal-heading h2 {
        font-size: 20px;
    }
    .stock-modal .modal-actions {
        flex-direction: column-reverse;
    }
    .stock-modal .modal-actions button {
        width: 100%;
    }
}

</style>
</head>

<body>
<div class="admin">

<?php include "sidebar.php"; ?>

<main class="content stock-new">

    <div class="stock-head">
        <div>
            <h1>Manajemen Stok</h1>
            <p class="muted">Kelola persediaan, pembelian, dan kedaluwarsa bahan baku.</p>
        </div>
    </div>

    <?php if (isset($pesan[$status])): ?>
        <div class="alert <?= e($pesan[$status][0]) ?>">
            <?= e($pesan[$status][1]) ?>
        </div>
    <?php endif; ?>

    <!-- STATISTIK -->
    <div class="stats">
        <div class="stat">
            <span>Total Bahan Baku</span>
            <strong><?= $totalBahan ?></strong>
        </div>
        <div class="stat">
            <span>Stok Aman</span>
            <strong><?= $totalAman ?></strong>
        </div>
        <div class="stat">
            <span>Stok Menipis / Habis</span>
            <strong><?= $totalMenipis + $totalHabis ?></strong>
        </div>
        <div class="stat">
            <span>Batch Perlu Perhatian</span>
            <strong><?= $jumlahHampirExp + $jumlahExp ?></strong>
            <div class="subtext">
                <?= $jumlahExp ?> kedaluwarsa ·
                <?= $jumlahHampirExp ?> segera kedaluwarsa
            </div>
        </div>
    </div>

    <!-- TAMBAH BAHAN -->
    <section class="panel">
        <div class="section-title">
            <div>
                <h2>Tambah Bahan Baku</h2>
                <div class="muted">Daftarkan jenis bahan baru sebelum mencatat pembelian.</div>
            </div>
        </div>

        <form method="POST">
            <div class="form-grid">
                <div class="field">
                    <label>Nama Bahan</label>
                    <input type="text" name="nama_bahan"
                           placeholder="Contoh: Tepung Terigu" required>
                </div>

                <div class="field">
                    <label>Satuan</label>
                    <select name="satuan" required>
                        <option value="">Pilih satuan</option>
                        <option value="Kg">Kg</option>
                        <option value="Gram">Gram</option>
                        <option value="Liter">Liter</option>
                        <option value="Ml">Ml</option>
                        <option value="Butir">Butir</option>
                        <option value="Bungkus">Bungkus</option>
                        <option value="Botol">Botol</option>
                        <option value="Pcs">Pcs</option>
                        <option value="Lembar">Lembar</option>
                        <option value="Sachet">Sachet</option>
                    </select>
                </div>

                <div class="field">
                    <label>Stok Minimum</label>
                    <input type="number" name="stok_minimum"
                           min="0" step="0.0001" value="5" required>
                </div>
            </div>

            <button type="submit" name="tambah_bahan" class="primary">
                + Simpan Bahan
            </button>
        </form>
    </section>

    <!-- PEMBELIAN BATCH -->
    <section class="panel">
        <div class="section-title">
            <div>
                <h2>Catat Pembelian / Stok Masuk</h2>
                <div class="muted">Setiap pembelian disimpan sebagai batch terpisah.</div>
            </div>
        </div>

        <form method="POST">
            <div class="form-grid">

                <div class="field">
                    <label>Pilih Bahan Baku</label>
                    <select name="bahan_baku_id" required>
                        <option value="">Pilih bahan</option>
                        <?php foreach ($daftarBahan as $b): ?>
                            <option value="<?= (int)$b["id"] ?>">
                                <?= e($b["nama_bahan"]) ?>
                                (<?= e($b["satuan"]) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Jumlah Dibeli</label>
                    <input type="number" name="jumlah"
                           min="0.0001" step="0.0001" required
                           placeholder="Contoh: 5.5000">
                </div>

                <div class="field">
                    <label>Tanggal Masuk</label>
                    <input type="date" name="tanggal_masuk"
                           value="<?= date("Y-m-d") ?>" required>
                </div>

                <div class="field">
                    <label>Tanggal Kedaluwarsa</label>
                    <input type="date" name="tanggal_kedaluwarsa"
                           min="<?= date("Y-m-d") ?>">
                    <div class="subtext">Kosongkan jika bahan tidak memiliki tanggal kedaluwarsa.</div>
                </div>

                <div class="field">
                    <label>Harga Beli Total (Rp)</label>
                    <input type="number" name="harga_beli"
                           min="0" step="0.01" value="0" required>
                </div>

                <div class="field">
                    <label>Supplier / Toko</label>
                    <input type="text" name="supplier"
                           placeholder="Nama toko atau pemasok">
                </div>

            </div>

            <div class="field">
                <label>Keterangan</label>
                <textarea name="keterangan"
                          placeholder="Catatan pembelian (opsional)"></textarea>
            </div>

            <button type="submit" name="tambah_batch" class="primary">
                + Simpan Pembelian
            </button>
        </form>
    </section>

    <!-- DAFTAR BAHAN -->
    <section class="panel">
        <div class="section-title">
            <div>
                <h2>Daftar Bahan Baku</h2>
                <div class="muted">Total stok diperbarui otomatis dari transaksi batch.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th>Satuan</th>
                        <th>Total Stok</th>
                        <th>Stok Minimum</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($daftarBahan) > 0): ?>
                    <?php foreach ($daftarBahan as $b): ?>
                        <?php
                        $stok = (float)$b["stok"];
                        $minimum = (float)$b["stok_minimum"];

                        if ($stok <= 0) {
                            $kelas = "habis";
                            $teks = "Habis";
                        } elseif ($stok <= $minimum) {
                            $kelas = "menipis";
                            $teks = "Menipis";
                        } else {
                            $kelas = "aman";
                            $teks = "Aman";
                        }
                        ?>
                        <tr>
                            <td><strong><?= e($b["nama_bahan"]) ?></strong></td>
                            <td><?= e($b["satuan"]) ?></td>
                            <td><?= format_stok($stok) ?></td>
                            <td><?= format_stok($minimum) ?></td>
                            <td><span class="pill <?= $kelas ?>"><?= $teks ?></span></td>
                            <td>
                                <button type="button" class="light small-btn"
                                    onclick='editBahan(
                                        <?= (int)$b["id"] ?>,
                                        <?= json_encode($b["nama_bahan"]) ?>,
                                        <?= json_encode($b["satuan"]) ?>,
                                        <?= json_encode($b["stok_minimum"]) ?>
                                    )'>
                                    Edit
                                </button>

                                <button type="button" class="gold small-btn"
                                    onclick="pilihPengurangan(
                                        <?= (int)$b["id"] ?>,
                                        <?= json_encode($b["nama_bahan"]) ?>,
                                        <?= json_encode($b["satuan"]) ?>
                                    )">
                                    − Stok
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="empty">Belum ada bahan baku.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- BATCH DAN KEDALUWARSA -->
    <section class="panel">
        <div class="section-title">
            <div>
                <h2>Daftar Batch dan Kedaluwarsa</h2>
                <div class="muted">Pantau stok dari masing-masing pembelian.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Sisa Stok</th>
                        <th>Tanggal Masuk</th>
                        <th>Kedaluwarsa</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($batchList) > 0): ?>
                    <?php foreach ($batchList as $batch): ?>
                        <?php
                        $exp = $batch["tanggal_kedaluwarsa"];
                        $hari = $batch["sisa_hari"];

                        if ($exp === null) {
                            $statusBatch = "Tidak ditentukan";
                            $kelasBatch = "neutral";
                        } elseif ((int)$hari < 0) {
                            $statusBatch = "Kedaluwarsa";
                            $kelasBatch = "expired";
                        } elseif ((int)$hari <= 30) {
                            $statusBatch = "Segera kedaluwarsa";
                            $kelasBatch = "soon";
                        } else {
                            $statusBatch = "Aman";
                            $kelasBatch = "aman";
                        }
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($batch["nama_bahan"]) ?></strong>
                                <div class="subtext">
                                    Batch #<?= (int)$batch["id"] ?>
                                </div>
                            </td>
                            <td>
                                <?= format_stok($batch["sisa_stok"]) ?>
                                <?= e($batch["satuan"]) ?>
                            </td>
                            <td><?= e($batch["tanggal_masuk"]) ?></td>
                            <td><?= $exp ? e($exp) : "Tidak ditentukan" ?></td>
                            <td>
                                <span class="pill <?= $kelasBatch ?>">
                                    <?= e($statusBatch) ?>
                                </span>
                                <?php if ($exp !== null && (int)$hari >= 0 && (int)$hari <= 30): ?>
                                    <div class="subtext"><?= (int)$hari ?> hari lagi</div>
                                <?php elseif ($exp !== null && (int)$hari < 0): ?>
                                    <div class="subtext warning-text">
                                        Lewat <?= abs((int)$hari) ?> hari
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($exp !== null && (int)$hari < 0): ?>
                                    <form method="POST" class="inline-form"
                                        onsubmit="return confirm('Buang seluruh sisa stok batch ini?')">
                                        <input type="hidden" name="batch_id"
                                               value="<?= (int)$batch["id"] ?>">
                                        <button type="submit" name="buang_kedaluwarsa"
                                                class="danger small-btn">
                                            Buang Stok
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="empty">Belum ada batch stok.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- RIWAYAT -->
    <section class="panel">
        <div class="section-title">
            <div>
                <h2>Riwayat Pergerakan Stok</h2>
                <div class="muted">Menampilkan maksimal 50 transaksi terbaru.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Bahan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Batch</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($riwayat && $riwayat->num_rows > 0): ?>
                    <?php while ($r = $riwayat->fetch_assoc()): ?>
                        <?php
                        $jenisLabel = [
                            "masuk" => "Stok Masuk",
                            "keluar" => "Stok Keluar",
                            "kedaluwarsa" => "Dibuang",
                            "koreksi" => "Koreksi"
                        ];
                        ?>
                        <tr>
                            <td><?= e($r["tanggal"]) ?></td>
                            <td><?= e($r["nama_bahan"]) ?></td>
                            <td><?= e($jenisLabel[$r["jenis"]] ?? $r["jenis"]) ?></td>
                            <td>
                                <?= format_stok($r["jumlah"]) ?>
                                <?= e($r["satuan"]) ?>
                            </td>
                            <td><?= $r["batch_id"] ? "#" . (int)$r["batch_id"] : "-" ?></td>
                            <td><?= e($r["keterangan"]) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="empty">Belum ada riwayat transaksi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>
</div>

<!-- MODAL EDIT BAHAN -->
<div id="modalEdit" class="stock-modal" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulEdit">
        <div class="modal-heading">
            <div style="display:flex;gap:13px;align-items:center;">
                <div class="modal-symbol">✎</div>
                <div>
                    <h2 id="judulEdit">Edit Bahan Baku</h2>
                    <p>Perbarui informasi bahan baku.</p>
                </div>
            </div>
            <button type="button" class="modal-close" aria-label="Tutup" onclick="tutupEdit()">×</button>
        </div>

        <form method="POST">
            <input type="hidden" name="id" id="editId">

            <div class="field">
                <label for="editNama">Nama Bahan</label>
                <input type="text" name="nama_bahan" id="editNama"
                       placeholder="Contoh: Daun Pandan" required>
            </div>

            <div class="field">
                <label for="editSatuan">Satuan</label>
                <select name="satuan" id="editSatuan" required>
                    <option value="Kg">Kg</option>
                    <option value="Gram">Gram</option>
                    <option value="Liter">Liter</option>
                    <option value="Ml">Ml</option>
                    <option value="Butir">Butir</option>
                    <option value="Bungkus">Bungkus</option>
                    <option value="Botol">Botol</option>
                    <option value="Pcs">Pcs</option>
                    <option value="Lembar">Lembar</option>
                    <option value="Sachet">Sachet</option>
                </select>
            </div>

            <div class="field">
                <label for="editMinimum">Stok Minimum</label>
                <input type="number" name="stok_minimum" id="editMinimum"
                       min="0" step="0.0001" required>
            </div>

            <div class="modal-note">
                <span>ⓘ</span>
                <span>Jumlah stok tidak diedit di sini. Gunakan transaksi pembelian atau pengurangan stok agar catatan batch tetap akurat.</span>
            </div>

            <div class="modal-actions">
                <button type="button" class="light" onclick="tutupEdit()">Batal</button>
                <button type="submit" name="edit_bahan" class="primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PENGURANGAN -->
<div id="modalKurang" class="stock-modal" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judulKurang">
        <div class="modal-heading">
            <div style="display:flex;gap:13px;align-items:center;">
                <div class="modal-symbol">−</div>
                <div>
                    <h2 id="judulKurang">Kurangi Stok</h2>
                    <p>Catat penggunaan bahan baku.</p>
                </div>
            </div>
            <button type="button" class="modal-close" aria-label="Tutup" onclick="tutupKurang()">×</button>
        </div>

        <form method="POST">
            <input type="hidden" name="bahan_baku_id" id="kurangId">
            <div id="infoKurang" class="modal-info"></div>

            <div class="field">
                <label for="jumlahKurang">Jumlah yang Digunakan</label>
                <input type="number" name="jumlah" id="jumlahKurang"
                       min="0.0001" step="0.0001" placeholder="Masukkan jumlah" required>
            </div>

            <div class="field">
                <label for="keteranganKurang">Keterangan</label>
                <textarea name="keterangan" id="keteranganKurang"
                          placeholder="Contoh: Penggunaan produksi harian"></textarea>
            </div>

            <div class="modal-note">
                <span>↗</span>
                <span>Sistem mengambil stok dari batch dengan tanggal kedaluwarsa terdekat terlebih dahulu. Batch yang sudah kedaluwarsa tidak digunakan.</span>
            </div>

            <div class="modal-actions">
                <button type="button" class="light" onclick="tutupKurang()">Batal</button>
                <button type="submit" name="kurangi_stok" class="primary">Simpan Pengurangan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalStock(id) {
    const modal = document.getElementById(id);
    modal.classList.add("show");
    modal.setAttribute("aria-hidden", "false");
    document.body.classList.add("stock-modal-open");
}

function tutupModalStock(id) {
    const modal = document.getElementById(id);
    modal.classList.remove("show");
    modal.setAttribute("aria-hidden", "true");

    if (!document.querySelector(".stock-modal.show")) {
        document.body.classList.remove("stock-modal-open");
    }
}

function editBahan(id, nama, satuan, minimum) {
    document.getElementById("editId").value = id;
    document.getElementById("editNama").value = nama;
    document.getElementById("editSatuan").value = satuan;
    document.getElementById("editMinimum").value = minimum;
    bukaModalStock("modalEdit");
    setTimeout(() => document.getElementById("editNama").focus(), 100);
}

function tutupEdit() {
    tutupModalStock("modalEdit");
}

function pilihPengurangan(id, nama, satuan) {
    document.getElementById("kurangId").value = id;
    document.getElementById("infoKurang").textContent =
        "Bahan: " + nama + " (" + satuan + ")";
    bukaModalStock("modalKurang");
    setTimeout(() => document.getElementById("jumlahKurang").focus(), 100);
}

function tutupKurang() {
    tutupModalStock("modalKurang");
}

window.addEventListener("click", function(event) {
    if (event.target.id === "modalEdit") tutupEdit();
    if (event.target.id === "modalKurang") tutupKurang();
});

window.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        tutupEdit();
        tutupKurang();
    }
});
</script>

</body>
</html>
