<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];

/* Ambil riwayat pengembalian pelanggan */
$stmt = $conn->prepare("
    SELECT
        pg.*,
        p.nomor_pesanan,
        pr.nama AS nama_produk
    FROM pengembalian pg
    JOIN pesanan p ON pg.pesanan_id = p.id
    JOIN produk pr ON pg.produk_id = pr.id
    WHERE pg.user_id = ?
    ORDER BY pg.created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$title = "Riwayat Pengembalian";
require "header.php";
?>

<section class="return-history-page">

    <div class="return-history-header">
        <h1>🔄 Riwayat Pengembalian</h1>
        <p>Pantau status pengembalian atau penukaran produk Anda.</p>
    </div>

    <div class="return-history-back">
        <a href="pesanan_saya.php">← Kembali ke Pesanan Saya</a>
    </div>

    <?php if ($result->num_rows === 0): ?>

        <div class="empty-return">
            <div class="empty-return-icon">📦</div>
            <h2>Belum Ada Pengajuan</h2>
            <p>Anda belum pernah mengajukan pengembalian atau penukaran produk.</p>

            <a href="pesanan_saya.php" class="btn-review">
                Lihat Pesanan Saya
            </a>
        </div>

    <?php else: ?>

        <?php while ($r = $result->fetch_assoc()): ?>

            <?php
            $statusClass = "waiting";

            if ($r["status"] === "Diproses") {
                $statusClass = "processing";
            } elseif ($r["status"] === "Disetujui" || $r["status"] === "Selesai") {
                $statusClass = "approved";
            } elseif ($r["status"] === "Ditolak") {
                $statusClass = "rejected";
            }
            ?>

            <div class="return-history-card">

                <div class="return-history-top">
                    <div>
                        <small>Nomor Pesanan</small>
                        <h3>#<?= e($r["nomor_pesanan"]) ?></h3>
                    </div>

                    <span class="return-status <?= $statusClass ?>">
                        <?= e(strtoupper($r["status"])) ?>
                    </span>
                </div>

                <div class="return-history-content">

                    <div class="return-history-item">
                        <span>Produk</span>
                        <strong><?= e($r["nama_produk"]) ?></strong>
                    </div>

                    <div class="return-history-item">
                        <span>Jenis Pengajuan</span>
                        <strong><?= e($r["jenis"]) ?></strong>
                    </div>

                    <div class="return-history-item">
                        <span>Jumlah</span>
                        <strong><?= (int)$r["jumlah"] ?> pcs</strong>
                    </div>

                    <div class="return-history-item">
                        <span>Alasan</span>
                        <strong><?= e($r["alasan"]) ?></strong>
                    </div>

                    <div class="return-history-item">
                        <span>Tanggal Pengajuan</span>
                        <strong>
                            <?= date("d M Y, H:i", strtotime($r["created_at"])) ?>
                        </strong>
                    </div>

                    <?php if (!empty($r["deskripsi"])): ?>
                        <div class="return-history-description">
                            <span>Keterangan Anda</span>
                            <p><?= nl2br(e($r["deskripsi"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r["bukti_foto"])): ?>
                        <div class="return-history-photo">
                            <span>Foto Bukti</span>
                            <br>
                            <a href="uploads/retur/<?= rawurlencode(basename($r["bukti_foto"])) ?>" target="_blank">
                                Lihat Foto Bukti
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r["keputusan_admin"])): ?>
                        <div class="return-admin-note">
                            <strong>Catatan Admin</strong>
                            <p><?= nl2br(e($r["keputusan_admin"])) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($r["jenis"] === "Pengembalian" && $r["nominal_refund"] > 0): ?>
                        <div class="return-refund-info">
                            <span>Nominal Refund</span>
                            <strong>
                                Rp <?= number_format($r["nominal_refund"], 0, ",", ".") ?>
                            </strong>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</section>

<?php require "footer.php"; ?>
