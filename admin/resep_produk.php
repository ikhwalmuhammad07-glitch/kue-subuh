
<?php
session_start();
require "../koneksi.php";

/* CEK ADMIN */
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$jenisPesan = "";

/* TAMBAH BAHAN KE RESEP */
if (isset($_POST["tambah_resep"])) {
    $produk_id = (int)($_POST["produk_id"] ?? 0);
    $bahan_id = (int)($_POST["bahan_baku_id"] ?? 0);
    $jumlah = (float)($_POST["jumlah_kebutuhan"] ?? 0);

    if ($produk_id <= 0 || $bahan_id <= 0 || $jumlah <= 0) {
        $pesan = "Pilih produk, bahan baku, dan jumlah yang valid.";
        $jenisPesan = "error";
    } else {
        $cek = $conn->prepare("
            SELECT id FROM resep_produk
            WHERE produk_id = ? AND bahan_baku_id = ?
            LIMIT 1
        ");
        $cek->bind_param("ii", $produk_id, $bahan_id);
        $cek->execute();
        $sudahAda = $cek->get_result()->num_rows > 0;
        $cek->close();

        if ($sudahAda) {
            $pesan = "Bahan tersebut sudah ada dalam resep. Silakan edit jumlahnya.";
            $jenisPesan = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO resep_produk
                (produk_id, bahan_baku_id, jumlah_kebutuhan)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("iid", $produk_id, $bahan_id, $jumlah);

            if ($stmt->execute()) {
                $pesan = "Bahan berhasil ditambahkan ke resep.";
                $jenisPesan = "success";
            } else {
                $pesan = "Gagal menambahkan bahan.";
                $jenisPesan = "error";
            }
            $stmt->close();
        }
    }
}

/* EDIT RESEP */
if (isset($_POST["edit_resep"])) {
    $id = (int)($_POST["id"] ?? 0);
    $jumlah = (float)($_POST["jumlah_kebutuhan"] ?? 0);

    if ($id <= 0 || $jumlah <= 0) {
        $pesan = "Jumlah kebutuhan harus lebih dari nol.";
        $jenisPesan = "error";
    } else {
        $stmt = $conn->prepare("
            UPDATE resep_produk
            SET jumlah_kebutuhan = ?
            WHERE id = ?
        ");
        $stmt->bind_param("di", $jumlah, $id);

        if ($stmt->execute()) {
            $pesan = "Resep berhasil diperbarui.";
            $jenisPesan = "success";
        } else {
            $pesan = "Gagal memperbarui resep.";
            $jenisPesan = "error";
        }
        $stmt->close();
    }
}

/* HAPUS BAHAN DARI RESEP */
if (isset($_POST["hapus_bahan_resep"])) {
    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("
            DELETE FROM resep_produk
            WHERE id = ?
        ");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $pesan = "Bahan berhasil dihapus dari resep.";
            $jenisPesan = "success";
        } else {
            $pesan = "Gagal menghapus bahan.";
            $jenisPesan = "error";
        }
        $stmt->close();
    }
}

/* DATA PRODUK UNTUK FORM */
$produk = $conn->query("
    SELECT id, nama
    FROM produk
    ORDER BY nama ASC
");

/* DATA BAHAN BAKU */
$bahan = $conn->query("
    SELECT id, nama_bahan, satuan, stok
    FROM bahan_baku
    ORDER BY nama_bahan ASC
");

/* DATA RESEP + FOTO PRODUK */
$resultResep = $conn->query("
    SELECT
        rp.id,
        rp.produk_id,
        p.nama AS nama_produk,
        p.gambar AS gambar_produk,
        b.nama_bahan,
        b.satuan,
        rp.jumlah_kebutuhan
    FROM resep_produk rp
    JOIN produk p ON rp.produk_id = p.id
    JOIN bahan_baku b ON rp.bahan_baku_id = b.id
    ORDER BY p.nama ASC, b.nama_bahan ASC
");

$daftarResep = [];

if ($resultResep) {
    while ($row = $resultResep->fetch_assoc()) {
        $pid = (int)$row["produk_id"];

        if (!isset($daftarResep[$pid])) {
            $daftarResep[$pid] = [
                "nama_produk" => $row["nama_produk"],
                "gambar_produk" => $row["gambar_produk"],
                "bahan" => []
            ];
        }

        $daftarResep[$pid]["bahan"][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Resep Produk - Kue Subuh</title>

<link rel="stylesheet" href="../assets/style.css">

<style>
.resep-container {
    width: 100%;
    padding: 25px;
    box-sizing: border-box;
}

.resep-header {
    margin-bottom: 25px;
}

.resep-header h1 {
    color: #25254A;
    margin-bottom: 8px;
}

.resep-header p {
    color: #777;
}

.resep-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,.06);
    margin-bottom: 25px;
}

.resep-card h3 {
    color: #25254A;
    margin: 0 0 20px;
}

.resep-info {
    background: #f7f5f0;
    padding: 15px;
    border-radius: 9px;
    color: #555;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.6;
}

.resep-form {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.resep-field label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #25254A;
}

.resep-field select,
.resep-field input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
}

.resep-btn,
.resep-simpan {
    background: #25254A;
    color: white;
    border: none;
    border-radius: 8px;
    padding: 11px 17px;
    cursor: pointer;
    font-weight: 600;
}

.resep-btn:hover,
.resep-simpan:hover {
    background: #3b3b70;
}

.resep-alert {
    padding: 13px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.resep-alert.success {
    background: #e8f7ed;
    color: #24723b;
}

.resep-alert.error {
    background: #fdecec;
    color: #b52b2b;
}

.resep-list {
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.resep-item {
    border: 1px solid #eee8dc;
    border-radius: 12px;
    overflow: hidden;
    background: white;
}

.resep-item summary {
    list-style: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 15px 20px;
    background: #fbfaf7;
}

.resep-item summary::-webkit-details-marker {
    display: none;
}

.resep-item summary:hover {
    background: #f7f5f0;
}

.resep-produk-kiri {
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 0;
}

.resep-foto {
    width: 75px;
    height: 75px;
    border-radius: 12px;
    object-fit: cover;
    flex-shrink: 0;
    background: #f0e7d5;
    border: 1px solid #eee8dc;
}

.resep-foto-kosong {
    width: 75px;
    height: 75px;
    border-radius: 12px;
    background: #f0e7d5;
    display: grid;
    place-items: center;
    font-size: 30px;
    flex-shrink: 0;
}

.resep-nama {
    color: #25254A;
    font-weight: 700;
    font-size: 16px;
}

.resep-jumlah-bahan {
    color: #777;
    font-size: 13px;
    margin-top: 5px;
}

.resep-toggle {
    color: #25254A;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.resep-item[open] .resep-toggle .buka {
    display: none;
}

.resep-item:not([open]) .resep-toggle .tutup {
    display: none;
}

.resep-table-wrapper {
    overflow-x: auto;
}

.resep-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 580px;
}

.resep-table th,
.resep-table td {
    padding: 13px 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.resep-table th {
    background: #f7f5f0;
    color: #25254A;
    font-size: 13px;
}

.resep-table td {
    color: #444;
}

.resep-edit {
    width: 105px;
    padding: 9px;
    border: 1px solid #ddd;
    border-radius: 7px;
}

.resep-form-edit {
    display: flex;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;
}

.resep-hapus {
    color: #c0392b;
    background: none;
    border: none;
    cursor: pointer;
    font-weight: 600;
}

.resep-hapus:hover {
    text-decoration: underline;
}

.resep-kosong {
    padding: 25px;
    text-align: center;
    color: #888;
}

.resep-kembali {
    display: inline-block;
    margin-top: 5px;
    color: #25254A;
    text-decoration: none;
    font-weight: 600;
}

.resep-kembali:hover {
    text-decoration: underline;
}

@media(max-width: 900px) {
    .resep-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width: 700px) {
    .resep-container {
        padding: 15px;
    }

    .resep-card {
        padding: 18px;
    }

    .resep-form {
        grid-template-columns: 1fr;
    }

    .resep-item summary {
        padding: 12px;
    }

    .resep-foto,
    .resep-foto-kosong {
        width: 60px;
        height: 60px;
    }

    .resep-produk-kiri {
        gap: 10px;
    }

    .resep-nama {
        font-size: 14px;
    }

    .resep-toggle {
        font-size: 11px;
    }
}
</style>
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <main class="content">

        <div class="resep-container">

            <div class="resep-header">
                <h1>🧁 Resep Produk</h1>
                <p>Kelola resep dan kebutuhan bahan baku setiap produk Kue Subuh.</p>
            </div>

            <?php if ($pesan !== ""): ?>
                <div class="resep-alert <?= htmlspecialchars($jenisPesan) ?>">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php endif; ?>

            <section class="resep-card">

                <h3>Tambah Bahan ke Resep</h3>

                <div class="resep-info">
                    Pilih produk, lalu tambahkan bahan baku yang digunakan untuk membuat satu batch produk.
                    Ulangi untuk menambahkan bahan lainnya ke produk yang sama.
                    Pastikan satuan kebutuhan sama dengan satuan stok bahan baku.
                </div>

                <form method="POST" class="resep-form">

                    <div class="resep-field">
                        <label>Produk</label>

                        <select name="produk_id" required>
                            <option value="">-- Pilih Produk --</option>

                            <?php if ($produk): ?>
                                <?php while ($p = $produk->fetch_assoc()): ?>
                                    <option value="<?= (int)$p['id'] ?>">
                                        <?= htmlspecialchars($p['nama']) ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <div class="resep-field">
                        <label>Bahan Baku</label>

                        <select name="bahan_baku_id" required>
                            <option value="">-- Pilih Bahan --</option>

                            <?php if ($bahan): ?>
                                <?php while ($b = $bahan->fetch_assoc()): ?>
                                    <option value="<?= (int)$b['id'] ?>">
                                        <?= htmlspecialchars($b['nama_bahan']) ?>
                                        (<?= htmlspecialchars($b['satuan']) ?>)
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>

                        </select>
                    </div>

                    <div class="resep-field">
                        <label>Jumlah Kebutuhan per Batch</label>

                        <input
                            type="number"
                            name="jumlah_kebutuhan"
                            min="0.0001"
                            step="0.0001"
                            placeholder="Contoh: 0.05"
                            required
                        >
                    </div>

                    <div>
                        <button
                            type="submit"
                            name="tambah_resep"
                            class="resep-btn"
                        >
                            + Tambahkan ke Resep
                        </button>
                    </div>

                </form>

            </section>

            <section class="resep-card">

                <h3>Daftar Resep Produk</h3>

                <?php if (!empty($daftarResep)): ?>

                    <div class="resep-list">

                        <?php foreach ($daftarResep as $produkId => $data): ?>

                            <details class="resep-item">

                                <summary>

                                    <div class="resep-produk-kiri">

                                        <?php
                                        $namaGambar = trim((string)($data["gambar_produk"] ?? ""));
                                        $namaGambar = basename($namaGambar);
                                        $pathGambar = "../assets/" . rawurlencode($namaGambar);
                                        ?>

                                        <?php if ($namaGambar !== ""): ?>
                                            <img
                                                src="<?= htmlspecialchars($pathGambar) ?>"
                                                alt="<?= htmlspecialchars($data['nama_produk']) ?>"
                                                class="resep-foto"
                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';"
                                            >
                                            <div class="resep-foto-kosong" style="display:none;">
                                                🧁
                                            </div>
                                        <?php else: ?>
                                            <div class="resep-foto-kosong">
                                                🧁
                                            </div>
                                        <?php endif; ?>

                                        <div>
                                            <div class="resep-nama">
                                                <?= htmlspecialchars($data['nama_produk']) ?>
                                            </div>

                                            <div class="resep-jumlah-bahan">
                                                <?= count($data['bahan']) ?> bahan baku dalam resep
                                            </div>
                                        </div>

                                    </div>

                                    <div class="resep-toggle">
                                        <span class="buka">Lihat bahan ↓</span>
                                        <span class="tutup">Tutup ↑</span>
                                    </div>

                                </summary>

                                <div class="resep-table-wrapper">

                                    <table class="resep-table">

                                        <thead>
                                            <tr>
                                                <th>No.</th>
                                                <th>Bahan Baku</th>
                                                <th>Kebutuhan per Batch</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($data['bahan'] as $index => $r): ?>

                                                <tr>

                                                    <td><?= $index + 1 ?></td>

                                                    <td>
                                                        <?= htmlspecialchars($r['nama_bahan']) ?>
                                                    </td>

                                                    <td>

                                                        <form method="POST" class="resep-form-edit">

                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= (int)$r['id'] ?>"
                                                            >

                                                            <input
                                                                class="resep-edit"
                                                                type="number"
                                                                name="jumlah_kebutuhan"
                                                                min="0.0001"
                                                                step="0.0001"
                                                                value="<?= htmlspecialchars((string)$r['jumlah_kebutuhan']) ?>"
                                                                required
                                                            >

                                                            <span>
                                                                <?= htmlspecialchars($r['satuan']) ?>
                                                            </span>

                                                            <button
                                                                type="submit"
                                                                name="edit_resep"
                                                                class="resep-simpan"
                                                            >
                                                                Simpan
                                                            </button>

                                                        </form>

                                                    </td>

                                                    <td>

                                                        <form
                                                            method="POST"
                                                            onsubmit="return confirm('Yakin ingin menghapus bahan ini dari resep?')"
                                                        >

                                                            <input
                                                                type="hidden"
                                                                name="id"
                                                                value="<?= (int)$r['id'] ?>"
                                                            >

                                                            <button
                                                                type="submit"
                                                                name="hapus_bahan_resep"
                                                                class="resep-hapus"
                                                            >
                                                                Hapus
                                                            </button>

                                                        </form>

                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            </details>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="resep-kosong">
                        Belum ada resep produk. Tambahkan bahan baku melalui formulir di atas.
                    </div>

                <?php endif; ?>

            </section>

            <a href="dashboard.php" class="resep-kembali">
                ← Kembali ke Dashboard
            </a>

        </div>

    </main>

</div>

</body>
</html>
