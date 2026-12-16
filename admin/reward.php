<?php
require "../koneksi.php";
require "../functions.php";

// CEK LOGIN ADMIN
if (
    !isset($_SESSION["user"]) ||
    $_SESSION["user"]["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "success";

// PROSES PERSETUJUAN REWARD
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = (int)($_POST["id"] ?? 0);
    $keputusan = $_POST["keputusan"] ?? "";

    if (
        $id > 0 &&
        in_array($keputusan, ["Disetujui", "Ditolak"], true)
    ) {

        $catatan = $keputusan === "Disetujui"
            ? "Permintaan reward disetujui admin."
            : "Permintaan reward ditolak admin.";

        $update = $conn->prepare("
            UPDATE reward_penukaran
            SET status = ?,
                tanggal_proses = NOW(),
                catatan_admin = ?
            WHERE id = ?
            AND status = 'Menunggu'
        ");

        $update->bind_param(
            "ssi",
            $keputusan,
            $catatan,
            $id
        );

        $update->execute();

        if ($update->affected_rows > 0) {
            $pesan = "Permintaan reward berhasil " .
                     strtolower($keputusan) . ".";
        } else {
            $pesan = "Permintaan tidak ditemukan atau sudah diproses.";
            $jenis_pesan = "error";
        }

        $update->close();

    } else {
        $pesan = "Data permintaan tidak valid.";
        $jenis_pesan = "error";
    }
}

// AMBIL DATA REWARD
$riwayat = $conn->query("
    SELECT *
    FROM reward_penukaran
    ORDER BY
        CASE
            WHEN status = 'Menunggu' THEN 0
            ELSE 1
        END,
        tanggal_pengajuan DESC
");

// HITUNG JUMLAH STATUS
$jumlah_menunggu = 0;
$jumlah_disetujui = 0;
$jumlah_ditolak = 0;

$statistik = $conn->query("
    SELECT status, COUNT(*) AS jumlah
    FROM reward_penukaran
    GROUP BY status
");

if ($statistik) {
    while ($s = $statistik->fetch_assoc()) {
        if ($s["status"] === "Menunggu") {
            $jumlah_menunggu = (int)$s["jumlah"];
        } elseif ($s["status"] === "Disetujui") {
            $jumlah_disetujui = (int)$s["jumlah"];
        } elseif ($s["status"] === "Ditolak") {
            $jumlah_ditolak = (int)$s["jumlah"];
        }
    }
}

$title = "Persetujuan Reward";
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($title) ?> - Kue Subuh</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="admin-reward-layout">

    <?php include "sidebar.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="admin-reward-main">

        <div class="admin-reward-header">

            <div>
                <span class="admin-reward-label">
                    KUE SUBUH ADMIN
                </span>

                <h1>Persetujuan Reward</h1>

                <p>
                    Kelola permintaan penukaran poin pelanggan.
                </p>
            </div>

            <a href="dashboard.php" class="admin-reward-back">
                <i class="fas fa-arrow-left"></i>
                Dashboard
            </a>

        </div>

        <!-- PESAN -->
        <?php if ($pesan): ?>

            <div class="admin-reward-alert <?= $jenis_pesan ?>">
                <i class="fas fa-circle-check"></i>
                <?= htmlspecialchars($pesan) ?>
            </div>

        <?php endif; ?>

        <!-- INFORMASI -->
        <div class="admin-reward-info">

            <div class="admin-reward-info-icon">
                <i class="fas fa-gift"></i>
            </div>

            <div>
                <h3>Permintaan Penukaran Reward</h3>

                <p>
                    Periksa permintaan pelanggan sebelum memberikan
                    persetujuan atau penolakan.
                </p>
            </div>

        </div>

        <!-- STATISTIK -->
        <div class="admin-reward-stats">

            <div class="admin-reward-stat">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>

                <div>
                    <p>Menunggu</p>
                    <h2><?= $jumlah_menunggu ?></h2>
                </div>
            </div>

            <div class="admin-reward-stat">
                <div class="stat-icon approved">
                    <i class="fas fa-check-circle"></i>
                </div>

                <div>
                    <p>Disetujui</p>
                    <h2><?= $jumlah_disetujui ?></h2>
                </div>
            </div>

            <div class="admin-reward-stat">
                <div class="stat-icon rejected">
                    <i class="fas fa-times-circle"></i>
                </div>

                <div>
                    <p>Ditolak</p>
                    <h2><?= $jumlah_ditolak ?></h2>
                </div>
            </div>

        </div>

        <!-- TABEL REWARD -->
        <div class="admin-reward-card">

            <div class="admin-reward-card-header">
                <div>
                    <h3>Riwayat Penukaran</h3>
                    <p>Daftar permintaan reward pelanggan</p>
                </div>

                <span class="admin-reward-total">
                    <?= $riwayat ? $riwayat->num_rows : 0 ?> Permintaan
                </span>
            </div>

            <div class="admin-reward-table-wrap">

                <table class="admin-reward-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Pelanggan</th>
                            <th>Hadiah</th>
                            <th>Poin</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($riwayat && $riwayat->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($r = $riwayat->fetch_assoc()): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <strong>
                                        Pelanggan #<?= (int)$r["user_id"] ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r["reward_nama"]) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= number_format((int)$r["reward_poin"], 0, ',', '.') ?>
                                        poin
                                    </strong>
                                </td>

                                <td>
                                    <?= date(
                                        "d/m/Y H:i",
                                        strtotime($r["tanggal_pengajuan"])
                                    ) ?>
                                </td>

                                <td>
                                    <span class="admin-reward-status <?= strtolower($r["status"]) ?>">
                                        <?= htmlspecialchars($r["status"]) ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if ($r["status"] === "Menunggu"): ?>

                                        <div class="admin-reward-actions">

                                            <form method="POST"
                                                onsubmit="return confirm('Setujui permintaan reward ini?')">

                                                <input type="hidden"
                                                    name="id"
                                                    value="<?= (int)$r["id"] ?>">

                                                <input type="hidden"
                                                    name="keputusan"
                                                    value="Disetujui">

                                                <button type="submit"
                                                    class="admin-reward-approve">

                                                    <i class="fas fa-check"></i>
                                                    Setujui

                                                </button>

                                            </form>

                                            <form method="POST"
                                                onsubmit="return confirm('Tolak permintaan reward ini?')">

                                                <input type="hidden"
                                                    name="id"
                                                    value="<?= (int)$r["id"] ?>">

                                                <input type="hidden"
                                                    name="keputusan"
                                                    value="Ditolak">

                                                <button type="submit"
                                                    class="admin-reward-reject">

                                                    <i class="fas fa-times"></i>
                                                    Tolak

                                                </button>

                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span class="admin-reward-done">
                                            Sudah diproses
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="admin-reward-empty">

                                <i class="fas fa-gift"></i>

                                <p>
                                    Belum ada permintaan penukaran reward.
                                </p>

                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>
