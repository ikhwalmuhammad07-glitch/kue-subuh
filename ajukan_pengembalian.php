<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user"]["id"];
$pesanan_id = (int) ($_GET["id"] ?? 0);

/* Ambil pesanan milik user */
$stmt = $conn->prepare("
    SELECT *
    FROM pesanan
    WHERE id = ? AND user_id = ? AND status = 'Selesai'
    LIMIT 1
");
$stmt->bind_param("ii", $pesanan_id, $user_id);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit;
}

/* Ambil detail produk pesanan */
$stmtDetail = $conn->prepare("
    SELECT
        d.id AS detail_id,
        d.produk_id,
        d.qty,
        d.harga,
        d.subtotal,
        p.nama
    FROM detail_pesanan d
    JOIN produk p ON p.id = d.produk_id
    WHERE d.pesanan_id = ?
");
$stmtDetail->bind_param("i", $pesanan_id);
$stmtDetail->execute();
$detailProduk = $stmtDetail->get_result();

$title = "Ajukan Pengembalian";
require "header.php";
?>

<section class="return-page">

    <div class="return-header">
        <h1>🔄 Pengembalian / Penukaran</h1>
        <p>Ajukan pengembalian atau penukaran produk dari pesanan Anda.</p>
    </div>

    <div class="return-order-info">
        <strong>Nomor Pesanan:</strong>
        <?= e($pesanan["nomor_pesanan"]) ?>
        <br>
        <strong>Tanggal Pesanan:</strong>
        <?= date("d M Y", strtotime($pesanan["created_at"])) ?>
    </div>

    <form action="proses_pengembalian.php"
          method="POST"
          enctype="multipart/form-data"
          class="return-form">

        <input type="hidden" name="pesanan_id"
               value="<?= $pesanan_id ?>">

        <div class="return-form-group">
            <label>Produk yang ingin diajukan</label>

            <select name="detail_pesanan_id" required>
                <option value="">-- Pilih Produk --</option>

                <?php while($d = $detailProduk->fetch_assoc()): ?>
                    <option value="<?= (int)$d["detail_id"] ?>">
                        <?= e($d["nama"]) ?>
                        (<?= (int)$d["qty"] ?> pcs)
                    </option>
                <?php endwhile; ?>

            </select>
        </div>

        <div class="return-form-group">
            <label>Jenis Pengajuan</label>

            <select name="jenis" required>
                <option value="Pengembalian">Pengembalian</option>
                <option value="Penukaran">Penukaran</option>
            </select>
        </div>

        <div class="return-form-group">
            <label>Jumlah Produk</label>

            <input type="number"
                   name="jumlah"
                   min="1"
                   value="1"
                   required>
        </div>

        <div class="return-form-group">
            <label>Alasan Pengajuan</label>

            <select name="alasan" required>
                <option value="">-- Pilih Alasan --</option>
                <option value="Produk rusak">Produk rusak</option>
                <option value="Produk basi">Produk basi</option>
                <option value="Pesanan tidak sesuai">Pesanan tidak sesuai</option>
                <option value="Produk kurang">Produk kurang</option>
                <option value="Lainnya">Lainnya</option>
            </select>
        </div>

        <div class="return-form-group">
            <label>Keterangan Tambahan</label>

            <textarea name="deskripsi"
                      rows="4"
                      placeholder="Jelaskan kendala yang Anda alami..."></textarea>
        </div>

        <div class="return-form-group">
            <label>Foto Bukti (Opsional)</label>

            <input type="file"
                   name="bukti_foto"
                   accept="image/jpeg,image/png,image/webp">

            <small>Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small>
        </div>

        <div class="return-notice">
            <strong>Perhatian:</strong>
            Pengajuan akan diperiksa oleh admin terlebih dahulu.
            Status pengajuan dapat dipantau setelah dikirim.
        </div>

        <div class="return-buttons">
            <a href="pesanan_saya.php" class="btn-outline">
                Kembali
            </a>

            <button type="submit" class="btn-review">
                Kirim Pengajuan
            </button>
        </div>

    </form>

</section>

<?php require "footer.php"; ?>
