<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require "../koneksi.php";

/* CEK ADMIN */
if (
    !isset($_SESSION["user"]) ||
    ($_SESSION["user"]["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* CEK REQUEST */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pengembalian.php");
    exit;
}

$id = (int)($_POST["id"] ?? 0);
$status = $_POST["status"] ?? "";
$nominal = (int)($_POST["nominal_refund"] ?? 0);
$keputusan = trim($_POST["keputusan_admin"] ?? "");

/* STATUS YANG DIIZINKAN */
$listStatus = [
    "Menunggu",
    "Diproses",
    "Disetujui",
    "Ditolak",
    "Selesai"
];

if (
    $id <= 0 ||
    !in_array($status, $listStatus, true) ||
    $nominal < 0
) {
    echo "<script>
        alert('Data pengembalian tidak valid!');
        window.location='pengembalian.php';
    </script>";
    exit;
}

/* AMBIL DATA PENGEMBALIAN DAN PEMESANAN */
$cek = $conn->prepare("
    SELECT
        pg.status AS status_lama,
        pg.pesanan_id,
        p.user_id,
        p.total
    FROM pengembalian pg
    JOIN pesanan p ON pg.pesanan_id = p.id
    WHERE pg.id = ?
    LIMIT 1
");

$cek->bind_param("i", $id);
$cek->execute();

$data = $cek->get_result()->fetch_assoc();
$cek->close();

if (!$data || $nominal > (int)$data["total"]) {
    echo "<script>
        alert('Data atau nominal refund tidak valid!');
        window.location='pengembalian.php';
    </script>";
    exit;
}

/* CEK PERUBAHAN STATUS */
$statusLama = $data["status_lama"];
$userId = (int)$data["user_id"];
$statusBerubah = ($statusLama !== $status);

/* SIMPAN PERUBAHAN */
$stmt = $conn->prepare("
    UPDATE pengembalian
    SET
        status = ?,
        nominal_refund = ?,
        keputusan_admin = ?
    WHERE id = ?
");

$stmt->bind_param(
    "sisi",
    $status,
    $nominal,
    $keputusan,
    $id
);

if (!$stmt->execute()) {
    $stmt->close();
    echo "Gagal memperbarui data pengembalian.";
    exit;
}

$stmt->close();

/* KIRIM NOTIFIKASI JIKA STATUS BERUBAH */
if ($statusBerubah && in_array($status, ["Disetujui", "Ditolak"], true)) {

    if ($status === "Disetujui") {
        $judul = "Pengembalian Disetujui";
        $pesan = "Permintaan pengembalian untuk pesanan #" .
                 $data["pesanan_id"] .
                 " telah disetujui.";

        if ($nominal > 0) {
            $pesan .= " Nominal refund: Rp" .
                      number_format($nominal, 0, ",", ".");
        }

        if ($keputusan !== "") {
            $pesan .= " Catatan admin: " . $keputusan;
        }

        $icon = "check-circle";

    } else {
        $judul = "Pengembalian Ditolak";
        $pesan = "Permintaan pengembalian untuk pesanan #" .
                 $data["pesanan_id"] .
                 " telah ditolak.";

        if ($keputusan !== "") {
            $pesan .= " Alasan: " . $keputusan;
        }

        $icon = "x-circle";
    }

    $notif = $conn->prepare("
        INSERT INTO notifikasi
            (user_id, judul, pesan, icon, dibaca)
        VALUES (?, ?, ?, ?, 0)
    ");

    if ($notif) {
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

header("Location: pengembalian.php");
exit;
