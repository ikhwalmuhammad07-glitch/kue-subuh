<?php
require "koneksi.php";
require "functions.php";

if(!isset($_SESSION["user"])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user"]["id"];

/* Hitung poin */
$q = $conn->prepare("
SELECT COALESCE(SUM(total),0) AS belanja
FROM pesanan
WHERE user_id=? AND status='Selesai'
");
$q->bind_param("i",$user_id);
$q->execute();
$data = $q->get_result()->fetch_assoc();

$poin = floor($data["belanja"]/1000);

$title = "Reward Member";
require "header.php";
?>

<section class="page-header">
    <small>MEMBER REWARD</small>
    <h1>🎁 Kue Subuh Rewards</h1>
    <p>Kumpulkan poin dari setiap pembelian dan tukarkan hadiah menarik.</p>
</section>

<section class="reward-page">

    <div class="reward-top">

        <div>
            <h2>Total Poin Kamu</h2>
            <p>Setiap belanja Rp1.000 = 1 poin</p>
        </div>

        <div class="point-card">
            <?= $poin ?> Poin
        </div>

    </div>

    <div class="progress-card">

        <div class="progress-bar">
            <div class="progress-fill"
                 style="width: <?= min(($poin%1000)/10,100) ?>%;">
            </div>
        </div>

        <p>
            <b><?= 1000-($poin%1000) ?> poin lagi</b>
            menuju hadiah berikutnya.
        </p>

    </div>

    <h3 class="reward-title">Daftar Hadiah</h3>

    <div class="reward-grid">

    <!-- 1.000 Poin -->
    <div class="reward-item <?= $poin>=1000 ? 'done' : '' ?>">
        <div class="reward-img">
            <img src="assets/reward1.jpeg" alt="Getuk Lindri">
        </div>
        <h4>1.000 Poin</h4>
        <p>Gratis 1 Getuk Lindri</p>
        <span><?= $poin>=1000 ? "✔ Sudah Tercapai" : "Belum Tercapai" ?></span>
    </div>

    <!-- 2.500 Poin -->
    <div class="reward-item <?= $poin>=2500 ? 'done' : '' ?>">
        <div class="reward-img">
            <img src="assets/reward2.jpeg" alt="Voucher">
        </div>
        <h4>2.500 Poin</h4>
        <p>Voucher Diskon Rp15.000</p>
        <span><?= $poin>=2500 ? "✔ Sudah Tercapai" : "Belum Tercapai" ?></span>
    </div>

    <!-- 5.000 Poin -->
    <div class="reward-item <?= $poin>=5000 ? 'done' : '' ?>">
        <div class="reward-img">
            <img src="assets/reward3.png" alt="Paket Kue">
        </div>
        <h4>5.000 Poin</h4>
        <p>Paket Kue Subuh Gratis</p>
        <span><?= $poin>=5000 ? "✔ Sudah Tercapai" : "Belum Tercapai" ?></span>
    </div>

    <!-- 10.000 Poin -->
    <div class="reward-item <?= $poin>=10000 ? 'done' : '' ?>">
        <div class="reward-img">
            <img src="assets/reward4.png" alt="Member Gold">
        </div>
        <h4>10.000 Poin</h4>
        <p>Member Gold + Diskon 20%</p>
        <span><?= $poin>=10000 ? "✔ Sudah Tercapai" : "Belum Tercapai" ?></span>
    </div>

</div>

</section>

<?php require "footer.php"; ?>