<?php
require "koneksi.php";
require "functions.php";

if(!isset($_SESSION["user"])){
    header("Location: login.php");
    exit;
}

$user = $_SESSION["user"];
$user_id = $user["id"];

/* =========================
   HITUNG STATISTIK
========================= */

/* Item Keranjang */
$itemKeranjang = 0;

if(isset($_SESSION["cart"])){
    foreach($_SESSION["cart"] as $qty){
        $itemKeranjang += $qty;
    }
}

/* Total belanja & pesanan selesai */
$q = $conn->prepare("
SELECT
COUNT(*) AS total_pesanan,
COALESCE(SUM(total),0) AS total_belanja
FROM pesanan
WHERE user_id=? AND status='Selesai'
");
$q->bind_param("i",$user_id);
$q->execute();
$data = $q->get_result()->fetch_assoc();

$pesananSelesai = $data["total_pesanan"];
$poin = floor($data["total_belanja"]/1000);

/* Ambil data user terbaru */
$getUser = $conn->prepare("SELECT * FROM users WHERE id=?");
$getUser->bind_param("i",$user_id);
$getUser->execute();
$user = $getUser->get_result()->fetch_assoc();

$title="Akun Saya";
require "header.php";
?>

<section class="page-header">
    <small>PROFILE</small>
    <h1>Akun Saya</h1>
    <p>Kelola informasi akun Kue Subuh Anda</p>
</section>

<section class="akun-page">

<div class="akun-grid">

    <!-- ================= SIDEBAR ================= -->
    <aside class="akun-sidebar">

        <img src="assets/profile2.jpg" class="akun-photo" alt="Profile">

        <h3><?= htmlspecialchars($user["nama"]) ?></h3>

        <span class="member-badge">
            ⭐ Pelanggan Setia
        </span>

        <div class="akun-menu">
            <a class="active" href="akun.php">👤 Akun Saya</a>
            <a href="pesanan_saya.php">🛵 Pesanan Saya</a>
            <a href="reward.php">🎁 Reward</a>
            <a href="faq.php">❓ FAQ</a>
        </div>

        <a href="logout.php" class="logout-profile">
            🚪 Logout
        </a>

    </aside>

    <!-- ================= KONTEN ================= -->
    <div class="akun-content">

        <div class="profile-card">

            <div class="profile-head">

                <img src="assets/profile2.jpg" alt="Profile">

                <div>
                    <h2><?= htmlspecialchars($user["nama"]) ?></h2>
                    <p>Pelanggan Kue Subuh</p>
                </div>

            </div>

            <div class="info-list">

                <div class="info-item">
                    <span>📱 WhatsApp</span>
                    <strong>
                        <?= !empty($user["telepon"]) ? htmlspecialchars($user["telepon"]) : "Belum diisi" ?>
                    </strong>
                </div>

                <div class="info-item">
                    <span>✉ Email</span>
                    <strong><?= htmlspecialchars($user["email"]) ?></strong>
                </div>

                <div class="info-item">
                    <span>📅 Bergabung</span>
                    <strong>
                        <?= !empty($user["created_at"]) ? date("d M Y", strtotime($user["created_at"])) : date("d M Y") ?>
                    </strong>
                </div>

            </div>

        </div>

        <!-- ================= STATISTIK ================= -->

        <div class="stat-profile">

            <div>
                <h2><?= $itemKeranjang ?></h2>
                <p>Item Keranjang</p>
            </div>

            <div>
                <h2><?= $pesananSelesai ?></h2>
                <p>Pesanan Selesai</p>
            </div>

            <div>
                <h2><?= $poin ?></h2>
                <p>Poin Member</p>
            </div>

        </div>

        <!-- ================= REWARD ================= -->

        <div class="reward-box">

            <div>
                <h3>🎁 Reward Member</h3>
                <p>
                    Kamu memiliki <b><?= $poin ?> poin</b>.
                    Setiap pembelian Rp1.000 akan mendapatkan 1 poin dan dapat ditukar dengan hadiah menarik.
                </p>
            </div>

            <a href="reward.php" class="btn-dark">
                Lihat Reward
            </a>

        </div>

    </div>

</div>

</section>

<?php require "footer.php"; ?>