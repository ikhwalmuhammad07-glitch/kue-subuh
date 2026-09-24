<?php
require "koneksi.php";
require "functions.php";

if(!isset($_SESSION["user"])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"]["id"];

$conn->query("
UPDATE notifikasi
SET dibaca=1
WHERE user_id=$user
");

$notif = $conn->query("
SELECT *
FROM notifikasi
WHERE user_id=$user
ORDER BY created_at DESC
");

$title="Notifikasi";
require "header.php";
?>

<section class="notif-page">

<div class="notif-header">
    <h1>🔔 Notifikasi</h1>
    <p>Informasi terbaru mengenai pesanan Anda</p>
</div>

<?php while($n=$notif->fetch_assoc()): ?>

<div class="notif-card">

    <div class="notif-icon">
        <?= $n["icon"] ?>
    </div>

    <div class="notif-content">

        <h3><?= htmlspecialchars($n["judul"]) ?></h3>

        <p><?= htmlspecialchars($n["pesan"]) ?></p>

        <small>
            <?= date("d M Y H:i",strtotime($n["created_at"])) ?>
        </small>

    </div>

</div>

<?php endwhile; ?>

</section>

<?php require "footer.php"; ?>