
<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user"]["id"];

/* DATA USER TERBARU */
$getUser = $conn->prepare("SELECT * FROM users WHERE id=?");
$getUser->bind_param("i", $user_id);
$getUser->execute();
$user = $getUser->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$_SESSION["user"] = array_merge($_SESSION["user"], $user);

/* STATISTIK KERANJANG */
$itemKeranjang = 0;

if (isset($_SESSION["cart"])) {
    foreach ($_SESSION["cart"] as $qty) {
        $itemKeranjang += (int)$qty;
    }
}

/* STATISTIK PESANAN */
$q = $conn->prepare("
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(total), 0) AS total_belanja
    FROM pesanan
    WHERE user_id=? AND status='Selesai'
");

$q->bind_param("i", $user_id);
$q->execute();
$data = $q->get_result()->fetch_assoc();

$pesananSelesai = (int)$data["total_pesanan"];
$poin = (int)floor((float)$data["total_belanja"] / 1000);

/* WISHLIST */
$wishQuery = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM wishlist
    WHERE user_id=?
");

$wishQuery->bind_param("i", $user_id);
$wishQuery->execute();
$totalWishlist = (int)$wishQuery->get_result()->fetch_assoc()["total"];

$title = "Akun Saya";
require "header.php";
?>

<section class="page-header">
    <small>PROFILE</small>
    <h1>Akun Saya</h1>
    <p>Kelola informasi akun Kue Subuh Anda</p>
</section>

<section class="akun-page">
<div class="akun-grid">

    <aside class="akun-sidebar">

        <img src="assets/profile2.jpg" class="akun-photo" alt="Profile">

        <h3><?= htmlspecialchars($user["nama"]) ?></h3>

        <span class="member-badge">
            ⭐ Pelanggan Setia
        </span>

        <div class="akun-menu">

            <a class="active" href="akun.php">
                <span class="menu-icon">👤</span>
                <span class="menu-text">Akun Saya</span>
            </a>

            <a href="pesanan_saya.php">
                <span class="menu-icon">🛵</span>
                <span class="menu-text">Pesanan Saya</span>
            </a>

            <a href="wishlist.php">
                <span class="menu-icon">♡</span>
                <span class="menu-text">Wishlist</span>
                <span class="wishlist-count">
                    <?= $totalWishlist ?>
                </span>
            </a>

            <a href="reward.php">
                <span class="menu-icon">🎁</span>
                <span class="menu-text">Reward</span>
            </a>

            <a href="pengembalian_saya.php">
                <span class="menu-icon">🔄</span>
                <span class="menu-text">Riwayat Pengembalian</span>
            </a>

            <a href="pengaturan_pengguna.php">
                <span class="menu-icon">⚙️</span>
                <span class="menu-text">Pengaturan Pengguna</span>
            </a>

            <a href="faq.php">
                <span class="menu-icon">❓</span>
                <span class="menu-text">FAQ</span>
            </a>

        </div>

        <a href="logout.php" class="logout-profile">
            🚪 Logout
        </a>

    </aside>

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
                        <?= !empty($user["telepon"])
                            ? htmlspecialchars($user["telepon"])
                            : (!empty($user["no_hp"])
                                ? htmlspecialchars($user["no_hp"])
                                : "Belum diisi") ?>
                    </strong>
                </div>

                <div class="info-item">
                    <span>✉ Email</span>
                    <strong><?= htmlspecialchars($user["email"]) ?></strong>
                </div>

                <div class="info-item">
                    <span>📅 Bergabung</span>
                    <strong>
                        <?= !empty($user["created_at"])
                            ? date("d M Y", strtotime($user["created_at"]))
                            : date("d M Y") ?>
                    </strong>
                </div>

            </div>

        </div>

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

        <div class="reward-box">

            <div>
                <h3>🎁 Reward Member</h3>
                <p>
                    Kamu memiliki <b><?= $poin ?> poin</b>.
                    Setiap pembelian Rp1.000 akan mendapatkan
                    1 poin dan dapat ditukar dengan hadiah menarik.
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
