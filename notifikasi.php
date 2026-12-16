<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user = (int) $_SESSION["user"]["id"];

/* TANDAI NOTIFIKASI SUDAH DIBACA */
$stmtBaca = $conn->prepare("
    UPDATE notifikasi
    SET dibaca = 1
    WHERE user_id = ?
");
$stmtBaca->bind_param("i", $user);
$stmtBaca->execute();
$stmtBaca->close();

/* AMBIL NOTIFIKASI */
$stmt = $conn->prepare("
    SELECT *
    FROM notifikasi
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $user);
$stmt->execute();
$notif = $stmt->get_result();

$title = "Notifikasi";
require "header.php";
?>

<section class="notif-page">

    <div class="notif-header">
        <h1>
            <i class="fa-solid fa-bell"></i>
            Notifikasi
        </h1>
        <p>Informasi terbaru mengenai pesanan dan pengajuan pengembalian Anda</p>
    </div>

    <?php if ($notif->num_rows > 0): ?>

        <?php while ($n = $notif->fetch_assoc()): ?>

            <?php
            $judulNotif = strtolower($n["judul"] ?? "");
            $pesanNotif = strtolower($n["pesan"] ?? "");
            $isiNotif = $judulNotif . " " . $pesanNotif;
            $icon = strtolower($n["icon"] ?? "");

            /* IKON DEFAULT */
            $ikonClass = "fa-bell";
            $warnaIkon = "default";

            /* PENGEMBALIAN DISETUJUI */
            if (
                strpos($isiNotif, "pengembalian disetujui") !== false
            ) {
                $ikonClass = "fa-circle-check";
                $warnaIkon = "success";

            /* PENGEMBALIAN DITOLAK */
            } elseif (
                strpos($isiNotif, "pengembalian ditolak") !== false
            ) {
                $ikonClass = "fa-ban";
                $warnaIkon = "danger";

            /* DIBATALKAN */
            } elseif (
                strpos($isiNotif, "dibatalkan") !== false
            ) {
                $ikonClass = "fa-circle-xmark";
                $warnaIkon = "danger";

            /* DITOLAK */
            } elseif (
                strpos($isiNotif, "ditolak") !== false
            ) {
                $ikonClass = "fa-ban";
                $warnaIkon = "danger";

            /* MENUNGGU PEMBAYARAN */
            } elseif (
                strpos($isiNotif, "menunggu pembayaran") !== false
            ) {
                $ikonClass = "fa-clock";
                $warnaIkon = "waiting";

            /* MENUNGGU VERIFIKASI */
            } elseif (
                strpos($isiNotif, "menunggu verifikasi") !== false
            ) {
                $ikonClass = "fa-hourglass-half";
                $warnaIkon = "waiting";

            /* DIPROSES */
            } elseif (
                strpos($isiNotif, "diproses") !== false
            ) {
                $ikonClass = "fa-kitchen-set";
                $warnaIkon = "process";

            /* DIANTAR */
            } elseif (
                strpos($isiNotif, "diantar") !== false ||
                strpos($isiNotif, "dalam perjalanan") !== false
            ) {
                $ikonClass = "fa-truck-fast";
                $warnaIkon = "delivery";

            /* SELESAI */
            } elseif (
                strpos($isiNotif, "selesai") !== false
            ) {
                $ikonClass = "fa-circle-check";
                $warnaIkon = "success";

            /* MENUNGGU */
            } elseif (
                strpos($isiNotif, "menunggu") !== false
            ) {
                $ikonClass = "fa-clock";
                $warnaIkon = "waiting";

            /* IKON DARI DATA LAMA */
            } elseif (strpos($icon, "check") !== false) {
                $ikonClass = "fa-circle-check";
                $warnaIkon = "success";

            } elseif (
                strpos($icon, "x-circle") !== false ||
                strpos($icon, "xmark") !== false ||
                strpos($icon, "times") !== false
            ) {
                $ikonClass = "fa-circle-xmark";
                $warnaIkon = "danger";

            } elseif (strpos($icon, "truck") !== false) {
                $ikonClass = "fa-truck-fast";
                $warnaIkon = "delivery";

            } elseif (strpos($icon, "box") !== false) {
                $ikonClass = "fa-box";
                $warnaIkon = "default";
            }
            ?>

            <div class="notif-card">

                <div class="notif-icon <?= htmlspecialchars($warnaIkon) ?>">
                    <i class="fa-solid <?= htmlspecialchars($ikonClass) ?>"></i>
                </div>

                <div class="notif-content">

                    <h3><?= htmlspecialchars($n["judul"]) ?></h3>

                    <p><?= htmlspecialchars($n["pesan"]) ?></p>

                    <small>
                        <?= date("d M Y H:i", strtotime($n["created_at"])) ?>
                    </small>

                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="notif-empty">
            <i class="fa-regular fa-bell-slash"></i>
            <h3>Belum Ada Notifikasi</h3>
            <p>Informasi terbaru akan muncul di sini.</p>
        </div>

    <?php endif; ?>

</section>

<?php
$stmt->close();
require "footer.php";
?>
