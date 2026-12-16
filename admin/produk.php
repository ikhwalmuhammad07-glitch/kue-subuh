
<?php
session_start();
require "../koneksi.php";

/* CEK HAK AKSES ADMIN */
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$tipePesan = "";

/* AMBIL DATA KATEGORI */
$kategoriData = [];

$queryKategori = $conn->query("
    SELECT id, nama_kategori
    FROM kategori_produk
    ORDER BY nama_kategori ASC
");

if ($queryKategori) {
    while ($row = $queryKategori->fetch_assoc()) {
        $kategoriData[] = $row;
    }
}

/* SIMPAN PRODUK */
if (isset($_POST['simpan'])) {

    $nama = trim($_POST['nama'] ?? '');
    $harga = (int) ($_POST['harga'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);

    if ($nama === '' || $harga < 0 || $stok < 0) {

        $pesan = "Nama, harga, atau stok produk tidak valid.";
        $tipePesan = "error";

    } else {

        /* VALIDASI KATEGORI */
        $stmtKategori = $conn->prepare("
            SELECT nama_kategori
            FROM kategori_produk
            WHERE id = ?
        ");

        $stmtKategori->bind_param("i", $kategoriId);
        $stmtKategori->execute();

        $hasilKategori = $stmtKategori->get_result();
        $kategori = $hasilKategori->fetch_assoc();

        $stmtKategori->close();

        if (!$kategori) {

            $pesan = "Silakan pilih kategori produk yang tersedia.";
            $tipePesan = "error";

        } elseif (
            !isset($_FILES['gambar']) ||
            $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
        ) {

            $pesan = "Gambar produk wajib dipilih.";
            $tipePesan = "error";

        } else {

            $namaFile = $_FILES['gambar']['name'];
            $tmpFile = $_FILES['gambar']['tmp_name'];
            $ukuranFile = $_FILES['gambar']['size'];

            $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));

            $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {

                $pesan = "Format gambar harus JPG, JPEG, PNG, atau WEBP.";
                $tipePesan = "error";

            } elseif ($ukuranFile > 5 * 1024 * 1024) {

                $pesan = "Ukuran gambar maksimal 5 MB.";
                $tipePesan = "error";

            } else {

                $folderGambar = "../assets/";

                if (!is_dir($folderGambar)) {
                    mkdir($folderGambar, 0755, true);
                }

                $gambar = uniqid('produk_', true) . '.' . $ekstensi;
                $lokasiGambar = $folderGambar . $gambar;

                if (move_uploaded_file($tmpFile, $lokasiGambar)) {

                    $namaKategori = $kategori['nama_kategori'];

                    $stmt = $conn->prepare("
                        INSERT INTO produk
                        (nama, harga, stok, deskripsi, gambar, kategori)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "siisss",
                        $nama,
                        $harga,
                        $stok,
                        $deskripsi,
                        $gambar,
                        $namaKategori
                    );

                    if ($stmt->execute()) {

                        $stmt->close();

                        $_SESSION['pesan_produk'] = "Produk berhasil ditambahkan!";
                        $_SESSION['tipe_pesan_produk'] = "success";

                        header("Location: produk.php");
                        exit;

                    } else {

                        if (file_exists($lokasiGambar)) {
                            unlink($lokasiGambar);
                        }

                        $pesan = "Produk gagal disimpan. Silakan coba lagi.";
                        $tipePesan = "error";

                        $stmt->close();
                    }

                } else {

                    $pesan = "Gambar gagal diunggah.";
                    $tipePesan = "error";
                }
            }
        }
    }
}

/* PESAN SETELAH REDIRECT */
if (isset($_SESSION['pesan_produk'])) {

    $pesan = $_SESSION['pesan_produk'];
    $tipePesan = $_SESSION['tipe_pesan_produk'] ?? "success";

    unset($_SESSION['pesan_produk']);
    unset($_SESSION['tipe_pesan_produk']);
}

/* AMBIL DATA PRODUK */
$queryProduk = $conn->query("
    SELECT *
    FROM produk
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Produk - Kue Subuh</title>

    <link rel="stylesheet" href="../assets/style.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        .produk-admin-page {
            min-width: 0;
            flex: 1;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        .produk-admin-page * {
            box-sizing: border-box;
        }

        .produk-admin-page .page-header-admin {
            margin-bottom: 25px;
        }

        .produk-admin-page .produk-card {
            width: 100%;
            background: #fff;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .produk-admin-page .produk-card h2 {
            font-size: 18px;
            color: #25254A;
            margin-bottom: 20px;
        }

        .produk-admin-page .produk-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .produk-admin-page .produk-form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 0;
        }

        .produk-admin-page .produk-form-group.full {
            grid-column: 1 / -1;
        }

        .produk-admin-page .produk-form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #25254A;
        }

        .produk-admin-page .produk-form-group input,
        .produk-admin-page .produk-form-group select,
        .produk-admin-page .produk-form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            background: #fff;
            color: #25254A;
        }

        .produk-admin-page .produk-form-group input:focus,
        .produk-admin-page .produk-form-group select:focus,
        .produk-admin-page .produk-form-group textarea:focus {
            border-color: #B58B45;
        }

        .produk-admin-page .produk-form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .produk-admin-page .produk-help {
            color: #888;
            font-size: 11px;
        }

        .produk-admin-page .produk-btn {
            border: none;
            padding: 11px 18px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .produk-admin-page .produk-btn-tambah {
            background: #25254A;
            color: #fff;
            margin-top: 20px;
        }

        .produk-admin-page .produk-btn-tambah:hover {
            background: #393967;
        }

        .produk-admin-page .produk-btn-tambah:disabled {
            background: #aaa;
            cursor: not-allowed;
        }

        .produk-admin-page .produk-btn-edit {
            background: #e8edf9;
            color: #25254A;
        }

        .produk-admin-page .produk-btn-hapus {
            background: #fde8e8;
            color: #c0392b;
        }

        .produk-admin-page .produk-alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .produk-admin-page .produk-alert.success {
            background: #e6f6ec;
            color: #217a42;
        }

        .produk-admin-page .produk-alert.error {
            background: #fdeaea;
            color: #b52d2d;
        }

        .produk-admin-page .produk-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .produk-admin-page .produk-table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
            background: #fff;
        }

        .produk-admin-page .produk-table th,
        .produk-admin-page .produk-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 12px;
            vertical-align: middle;
        }

        .produk-admin-page .produk-table th {
            background: #f8f6f2;
            color: #25254A;
            font-weight: 600;
        }

        .produk-admin-page .produk-table td img {
            width: 58px;
            height: 58px;
            object-fit: cover;
            border-radius: 8px;
        }

        .produk-admin-page .kategori-label {
            display: inline-block;
            background: #f5efe3;
            color: #8b672e;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .produk-admin-page .produk-aksi {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .produk-admin-page .produk-aksi .produk-btn {
            padding: 7px 10px;
            font-size: 11px;
        }

        .produk-admin-page .produk-kosong {
            text-align: center;
            color: #888;
            padding: 25px;
        }

        @media (max-width: 768px) {
            .admin {
                flex-direction: column;
            }

            .produk-admin-page {
                width: 100%;
                padding: 20px;
            }
        }

        @media (max-width: 600px) {
            .produk-admin-page .produk-form-grid {
                grid-template-columns: 1fr;
            }

            .produk-admin-page .produk-form-group.full {
                grid-column: auto;
            }

            .produk-admin-page .produk-card {
                padding: 17px;
            }

            .produk-admin-page .page-header-admin h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="admin">

    <?php include "sidebar.php"; ?>

    <main class="content produk-admin-page">

        <div class="page-header-admin">
            <div>
                <h1>Manajemen Produk</h1>
                <p>Kelola produk dan kategori produk Kue Subuh.</p>
            </div>
        </div>

        <?php if ($pesan !== ""): ?>
            <div class="produk-alert <?= htmlspecialchars($tipePesan) ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- FORM TAMBAH PRODUK -->
        <div class="produk-card">

            <h2>Tambah Produk Baru</h2>

            <?php if (count($kategoriData) === 0): ?>
                <div class="produk-alert error">
                    Belum ada kategori produk. Tambahkan kategori terlebih dahulu melalui menu Manajemen Kategori.
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="produk-form-grid">

                    <div class="produk-form-group">
                        <label>Nama Produk</label>

                        <input
                            type="text"
                            name="nama"
                            placeholder="Masukkan nama produk"
                            required
                        >
                    </div>

                    <div class="produk-form-group">
                        <label>Kategori Produk</label>

                        <select name="kategori_id" required>
                            <option value="">-- Pilih Kategori --</option>

                            <?php foreach ($kategoriData as $kat): ?>
                                <option value="<?= (int)$kat['id'] ?>">
                                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="produk-form-group">
                        <label>Harga Produk (Rp)</label>

                        <input
                            type="number"
                            name="harga"
                            min="0"
                            placeholder="Contoh: 5000"
                            required
                        >
                    </div>

                    <div class="produk-form-group">
                        <label>Stok Produk</label>

                        <input
                            type="number"
                            name="stok"
                            min="0"
                            placeholder="Masukkan jumlah stok"
                            required
                        >
                    </div>

                    <div class="produk-form-group full">
                        <label>Gambar Produk</label>

                        <input
                            type="file"
                            name="gambar"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                        >

                        <small class="produk-help">
                            Format JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB.
                        </small>
                    </div>

                    <div class="produk-form-group full">
                        <label>Deskripsi Produk</label>

                        <textarea
                            name="deskripsi"
                            placeholder="Masukkan deskripsi produk..."
                        ></textarea>
                    </div>

                </div>

                <button
                    type="submit"
                    name="simpan"
                    class="produk-btn produk-btn-tambah"
                    <?= count($kategoriData) === 0 ? 'disabled' : '' ?>
                >
                    + Simpan Produk
                </button>

            </form>
        </div>

        <!-- DAFTAR PRODUK -->
        <div class="produk-card">

            <h2>Daftar Produk</h2>

            <div class="produk-table-wrapper">

                <table class="produk-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Gambar</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($queryProduk && $queryProduk->num_rows > 0): ?>

                            <?php while ($produk = $queryProduk->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= (int)$produk['id'] ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($produk['gambar'])): ?>

                                            <img
                                                src="../assets/<?= htmlspecialchars($produk['gambar']) ?>"
                                                alt="Gambar produk"
                                            >

                                        <?php else: ?>

                                            <span>-</span>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($produk['nama']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php if (!empty($produk['kategori'])): ?>

                                            <span class="kategori-label">
                                                <?= htmlspecialchars($produk['kategori']) ?>
                                            </span>

                                        <?php else: ?>

                                            <span style="color:#999;">
                                                Belum ada kategori
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        Rp<?= number_format((int)$produk['harga'], 0, ',', '.') ?>
                                    </td>

                                    <td>
                                        <?= (int)$produk['stok'] ?>
                                    </td>

                                    <td>
                                        <div class="produk-aksi">

                                            <a
                                                href="edit_produk.php?id=<?= (int)$produk['id'] ?>"
                                                class="produk-btn produk-btn-edit"
                                            >
                                                Edit
                                            </a>

                                            <a
                                                href="hapus_produk.php?id=<?= (int)$produk['id'] ?>"
                                                class="produk-btn produk-btn-hapus"
                                                onclick="return confirm('Yakin ingin menghapus produk ini?')"
                                            >
                                                Hapus
                                            </a>

                                        </div>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="produk-kosong">
                                    Belum ada produk.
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
