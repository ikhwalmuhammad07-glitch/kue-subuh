<?php
session_start();
require "../koneksi.php";

/* =========================
   CEK ADMIN
========================= */
if (
    !isset($_SESSION['user']) ||
    ($_SESSION['user']['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

/* =========================
   AMBIL DATA PRODUK
========================= */
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: produk.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM produk WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$data = $stmt->get_result();
$produk = $data->fetch_assoc();

if (!$produk) {
    header("Location: produk.php");
    exit;
}

/* =========================
   UPDATE PRODUK
========================= */
if (isset($_POST['update'])) {

    $nama = trim($_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $deskripsi = trim($_POST['deskripsi']);

    $gambar = $produk['gambar'];

    if (
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] === UPLOAD_ERR_OK
    ) {

        $namaFile = basename($_FILES['gambar']['name']);
        $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));

        $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
            echo "<script>
                alert('Format gambar harus JPG, JPEG, PNG, atau WEBP!');
                window.history.back();
            </script>";
            exit;
        }

        $gambarBaru = uniqid('produk_', true) . '.' . $ekstensi;
        $tujuan = "../assets/" . $gambarBaru;

        if (move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            $tujuan
        )) {
            $gambar = $gambarBaru;
        } else {
            echo "<script>
                alert('Gagal mengunggah gambar!');
                window.history.back();
            </script>";
            exit;
        }
    }

    $stmt = $conn->prepare("
        UPDATE produk
        SET nama = ?, harga = ?, stok = ?, deskripsi = ?, gambar = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "siissi",
        $nama,
        $harga,
        $stok,
        $deskripsi,
        $gambar,
        $id
    );

    if ($stmt->execute()) {
        header("Location: produk.php");
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui produk!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Produk - Kue Subuh</title>

<link rel="stylesheet" href="../assets/style.css">

<style>
.edit-produk-card {
    background: #fff;
    padding: 28px;
    border-radius: 15px;
    box-shadow: 0 5px 18px rgba(0,0,0,.06);
    max-width: 850px;
}

.edit-produk-card h2 {
    color: #25254A;
    margin-top: 0;
    margin-bottom: 25px;
}

.edit-produk-card .admin-form label {
    display: block;
    margin: 15px 0 7px;
    color: #25254A;
    font-weight: 600;
}

.edit-produk-card .admin-form input,
.edit-produk-card .admin-form textarea {
    width: 100%;
    box-sizing: border-box;
}

.foto-produk-sekarang {
    margin: 10px 0 15px;
}

.foto-produk-sekarang img {
    width: 140px;
    height: 140px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid #eee;
}

.edit-produk-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 22px;
}

@media(max-width: 600px) {
    .edit-produk-card {
        padding: 18px;
    }
}
</style>
</head>

<body>

<div class="admin">

    <!-- SIDEBAR BERSAMA -->
    <?php include "sidebar.php"; ?>

    <!-- CONTENT -->
    <main class="content">

        <div class="page-header-admin">
            <div>
                <h1>Edit Produk</h1>
                <p>Perbarui informasi produk Kue Subuh</p>
            </div>
        </div>

        <div class="edit-produk-card">

            <h2>📝 Form Edit Produk</h2>

            <form
                method="POST"
                enctype="multipart/form-data"
                class="admin-form"
            >

                <label>Nama Produk</label>
                <input
                    type="text"
                    name="nama"
                    value="<?= htmlspecialchars($produk['nama']) ?>"
                    required
                >

                <label>Harga</label>
                <input
                    type="number"
                    name="harga"
                    value="<?= (int)$produk['harga'] ?>"
                    min="0"
                    required
                >

                <label>Stok</label>
                <input
                    type="number"
                    name="stok"
                    value="<?= (int)$produk['stok'] ?>"
                    min="0"
                    required
                >

                <label>Deskripsi</label>
                <textarea
                    name="deskripsi"
                    rows="4"
                ><?= htmlspecialchars($produk['deskripsi'] ?? '') ?></textarea>

                <label>Foto Saat Ini</label>

                <div class="foto-produk-sekarang">
                    <?php if (!empty($produk['gambar'])): ?>
                        <img
                            src="../assets/<?= htmlspecialchars($produk['gambar']) ?>"
                            alt="Foto <?= htmlspecialchars($produk['nama']) ?>"
                        >
                    <?php else: ?>
                        <p>Belum ada foto produk.</p>
                    <?php endif; ?>
                </div>

                <label>Ganti Foto (Opsional)</label>
                <input
                    type="file"
                    name="gambar"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <div class="edit-produk-actions">
                    <button
                        type="submit"
                        class="btn-save"
                        name="update"
                    >
                        Update Produk
                    </button>

                    <a href="produk.php" class="btn-outline">
                        Batal
                    </a>
                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>
