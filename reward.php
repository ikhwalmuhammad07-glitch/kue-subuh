<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];

/* ================= DAFTAR REWARD ================= */
$rewards = [
    [
        "kode" => "kue_1",
        "poin" => 100,
        "gambar" => "assets/reward1.jpeg",
        "nama" => "Gratis 1 Kue Pilihan",
        "deskripsi" => "Pilih satu kue favorit dari Kue Subuh."
    ],
    [
        "kode" => "kue_2",
        "poin" => 250,
        "gambar" => "assets/reward2.jpeg",
        "nama" => "Gratis 2 Kue Pilihan",
        "deskripsi" => "Nikmati dua kue pilihan secara gratis."
    ],
    [
        "kode" => "voucher_10",
        "poin" => 500,
        "gambar" => "assets/reward3.png",
        "nama" => "Voucher Diskon Rp10.000",
        "deskripsi" => "Voucher potongan Rp10.000 untuk pesanan berikutnya."
    ],
    [
        "kode" => "paket_spesial",
        "poin" => 1000,
        "gambar" => "assets/reward4.png",
        "nama" => "Paket Kue Spesial",
        "deskripsi" => "Dapatkan satu paket kue spesial Kue Subuh."
    ],
    [
        "kode" => "voucher_50",
        "poin" => 2500,
        "gambar" => "assets/reward5.png",
        "nama" => "Voucher Diskon Rp50.000",
        "deskripsi" => "Voucher potongan Rp50.000 untuk pesanan berikutnya."
    ]
];

/* ================= HITUNG POIN DARI PESANAN ================= */
$q = $conn->prepare("
    SELECT COALESCE(SUM(total), 0) AS belanja
    FROM pesanan
    WHERE user_id = ?
    AND status = 'Selesai'
");

$q->bind_param("i", $user_id);
$q->execute();

$data = $q->get_result()->fetch_assoc();

$totalBelanja = (float) $data["belanja"];
$totalPoin = (int) floor($totalBelanja / 1000);


/* ================= HITUNG POIN YANG SUDAH DIPAKAI ================= */
/* Status Ditolak dan Dibatalkan tidak mengurangi saldo poin. */
$q2 = $conn->prepare("
    SELECT COALESCE(SUM(reward_poin), 0) AS terpakai
    FROM reward_penukaran
    WHERE user_id = ?
    AND status NOT IN ('Ditolak', 'Dibatalkan')
");

$q2->bind_param("i", $user_id);
$q2->execute();

$terpakai = (int) $q2->get_result()->fetch_assoc()["terpakai"];

$saldoPoin = max(0, $totalPoin - $terpakai);


/* ================= PESAN NOTIFIKASI ================= */
$pesanReward = $_SESSION["reward_message"] ?? "";
$tipePesan = $_SESSION["reward_type"] ?? "success";

unset($_SESSION["reward_message"], $_SESSION["reward_type"]);


/* ================= TOKEN FORM ================= */
if (empty($_SESSION["csrf_reward"])) {
    $_SESSION["csrf_reward"] = bin2hex(random_bytes(32));
}


/* ================= RIWAYAT PENUKARAN ================= */
$riwayat = $conn->prepare("
    SELECT *
    FROM reward_penukaran
    WHERE user_id = ?
    ORDER BY tanggal_pengajuan DESC, id DESC
");

$riwayat->bind_param("i", $user_id);
$riwayat->execute();

$daftarRiwayat = $riwayat->get_result();


/* ================= REWARD BERIKUTNYA ================= */
$hadiahBerikutnya = null;

foreach ($rewards as $reward) {
    if ($saldoPoin < $reward["poin"]) {
        $hadiahBerikutnya = $reward;
        break;
    }
}

$title = "Reward Member";
require "header.php";
?>

<section class="page-header">
    <small>MEMBER REWARD</small>
    <h1>🎁 Kue Subuh Rewards</h1>
    <p>
        Kumpulkan poin dari setiap pembelian dan nikmati
        berbagai hadiah spesial dari Kue Subuh.
    </p>
</section>

<section class="reward-page">

    <?php if ($pesanReward): ?>
        <div class="reward-alert <?= htmlspecialchars($tipePesan) ?>">
            <?= htmlspecialchars($pesanReward) ?>
        </div>
    <?php endif; ?>


    <!-- ================= RINGKASAN POIN ================= -->
    <div class="reward-top">

        <div class="reward-top-info">
            <span class="reward-label">MEMBER POINTS</span>
            <h2>Total Poin Kamu</h2>
            <p>Setiap belanja Rp1.000 = 1 poin</p>
        </div>

        <div class="point-card">
            <span>Saldo tersedia</span>
            <strong><?= number_format($saldoPoin, 0, ',', '.') ?></strong>
            <small>POIN</small>
        </div>

    </div>


    <!-- ================= PROGRESS ================= -->
    <div class="progress-card">

        <?php if ($hadiahBerikutnya): ?>

            <?php
            $target = $hadiahBerikutnya["poin"];
            $progress = min(($saldoPoin / $target) * 100, 100);
            $sisa = $target - $saldoPoin;
            ?>

            <div class="progress-heading">
                <div>
                    <span>PERJALANAN REWARD</span>
                    <h3>Hadiah Berikutnya</h3>
                </div>

                <strong>
                    <?= number_format($progress, 0) ?>%
                </strong>
            </div>

            <div class="progress-bar">
                <div class="progress-fill"
                     style="width: <?= $progress ?>%;">
                </div>
            </div>

            <p>
                Kurang
                <b><?= number_format($sisa, 0, ',', '.') ?> poin</b>
                lagi untuk mendapatkan
                <b><?= htmlspecialchars($hadiahBerikutnya["nama"]) ?></b>.
            </p>

        <?php else: ?>

            <div class="progress-heading">
                <div>
                    <span>SELAMAT MEMBER!</span>
                    <h3>Semua target reward sudah tercapai 🎉</h3>
                </div>
            </div>

            <div class="progress-bar">
                <div class="progress-fill" style="width:100%;"></div>
            </div>

            <p>
                Kamu sudah memiliki cukup poin untuk seluruh hadiah Kue Subuh.
            </p>

        <?php endif; ?>

    </div>


    <!-- ================= DAFTAR HADIAH ================= -->
    <div class="reward-section-heading">
        <div>
            <span>PILIH HADIAHMU</span>
            <h2>Daftar Hadiah</h2>
            <p>Tukarkan poinmu dengan hadiah favorit.</p>
        </div>
    </div>

    <div class="reward-grid">

        <?php foreach ($rewards as $reward): ?>

            <?php
            $tercapai = $saldoPoin >= $reward["poin"];
            ?>

            <article class="reward-item <?= $tercapai ? 'done' : '' ?>">

                <div class="reward-img">
                    <img
                        src="<?= htmlspecialchars($reward["gambar"]) ?>"
                        alt="<?= htmlspecialchars($reward["nama"]) ?>"
                        onerror="this.src='assets/default.png'"
                    >
                </div>

                <div class="reward-content">

                    <span class="reward-cost">
                        <?= number_format($reward["poin"], 0, ',', '.') ?> POIN
                    </span>

                    <h4><?= htmlspecialchars($reward["nama"]) ?></h4>

                    <p><?= htmlspecialchars($reward["deskripsi"]) ?></p>

                    <?php if ($tercapai): ?>

                        <form action="reward_tukar.php" method="POST">

    <input type="hidden"
           name="reward_poin"
           value="<?= (int)$reward['poin'] ?>">

    <button type="submit" class="btn-reward">
        <i class="fas fa-gift"></i>
        Tukar Reward
    </button>

</form>

                    <?php else: ?>

                        <button type="button" class="btn-reward-disabled" disabled>
                            <i class="fa-solid fa-lock"></i>
                            Poin Belum Cukup
                        </button>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </div>


    <!-- ================= RIWAYAT PENUKARAN ================= -->
    <div class="reward-history">

        <div class="reward-section-heading">
            <div>
                <span>AKTIVITAS MEMBER</span>
                <h2>Riwayat Penukaran</h2>
                <p>Lihat perkembangan permintaan reward kamu.</p>
            </div>
        </div>

        <div class="history-table-wrap">

            <table class="reward-history-table">

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hadiah</th>
                        <th>Poin</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($daftarRiwayat->num_rows > 0): ?>

                        <?php while ($r = $daftarRiwayat->fetch_assoc()): ?>

                            <?php
                            $statusClass = strtolower($r["status"]);
                            ?>

                            <tr>
                                <td>
                                    <?= date("d/m/Y H:i", strtotime($r["tanggal_pengajuan"])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r["reward_nama"]) ?>
                                </td>

                                <td>
                                    <?= number_format($r["reward_poin"], 0, ',', '.') ?> poin
                                </td>

                                <td>
                                    <span class="status-reward status-<?= htmlspecialchars($statusClass) ?>">
                                        <?= htmlspecialchars($r["status"]) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty-history">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>Belum ada riwayat penukaran reward.</p>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <p class="reward-note">
        <i class="fa-solid fa-circle-info"></i>
        Poin dihitung dari pesanan berstatus Selesai.
        Poin penukaran yang ditolak atau dibatalkan akan dikembalikan.
    </p>

</section>

<?php require "footer.php"; ?>

