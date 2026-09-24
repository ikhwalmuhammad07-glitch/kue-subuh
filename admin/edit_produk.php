<?php
session_start();
require "../koneksi.php";

$id = (int)$_GET['id'];

$data = $conn->query("SELECT * FROM produk WHERE id=$id");
$produk = $data->fetch_assoc();

if(!$produk){
    header("Location: produk.php");
    exit;
}

if(isset($_POST['update'])){

    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];

    $gambar = $produk['gambar'];

    if(!empty($_FILES['gambar']['name'])){
        $gambar = $_FILES['gambar']['name'];
        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../assets/".$gambar
        );
    }

    $stmt = $conn->prepare("UPDATE produk SET nama=?, harga=?, stok=?, deskripsi=?, gambar=? WHERE id=?");
    $stmt->bind_param("siissi",$nama,$harga,$stok,$deskripsi,$gambar,$id);
    $stmt->execute();

    header("Location: produk.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Edit Produk</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin">

<aside class="sidebar">
    <h2>Kue Subuh</h2>

    <a href="dashboard.php">📊 Dashboard</a>
    <a href="produk.php">📦 Produk</a>
    <a href="pesanan.php">🚚 Pesanan</a>

    <p class="menu-title">KEUANGAN</p>

    <a href="keuangan_harian.php">💰 Keuangan Harian</a>
    <a href="keuangan_bulanan.php">📅 Keuangan Bulanan</a>

    <a href="../index.php" target="_blank">🌐 Lihat Website</a>
    <a href="review.php">⭐ Review Pelanggan</a>
    <a href="../logout.php">🚪 Logout</a>
</aside>

<main class="content">

<div class="admin-card">
<h2>Edit Produk</h2>

<form method="post" enctype="multipart/form-data" class="admin-form">

<label>Nama Produk</label>
<input type="text" name="nama" value="<?= $produk['nama'] ?>" required>

<label>Harga</label>
<input type="number" name="harga" value="<?= $produk['harga'] ?>" required>

<label>Stok</label>
<input type="number" name="stok" value="<?= $produk['stok'] ?>" required>

<label>Deskripsi</label>
<textarea name="deskripsi" rows="4"><?= $produk['deskripsi'] ?></textarea>

<label>Foto Saat Ini</label><br>
<img src="../assets/<?= $produk['gambar'] ?>" width="120" style="border-radius:10px;"><br><br>

<label>Ganti Foto (opsional)</label>
<input type="file" name="gambar">

<br>

<button class="btn-save" name="update">Update Produk</button>
<a href="produk.php" class="btn-outline">Batal</a>

</form>

</div>

</main>
</div>

</body>
</html>