<?php
session_start();
require "../koneksi.php";

if(isset($_POST['simpan'])){

    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];

    $gambar = $_FILES['gambar']['name'];
    $tmp = $_FILES['gambar']['tmp_name'];

    move_uploaded_file($tmp,"../assets/img/".$gambar);

    $stmt = $conn->prepare("INSERT INTO produk(nama,harga,stok,deskripsi,gambar)
    VALUES(?,?,?,?,?)");

    $stmt->bind_param("siiss",$nama,$harga,$stok,$deskripsi,$gambar);

    $stmt->execute();

    header("Location: produk.php");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Tambah Produk</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin">

<aside class="sidebar">
    <h2>Kue Subuh</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="produk.php">Produk</a>
</aside>

<main class="content">

<h1>Tambah Produk</h1>

<form class="admin-form" method="post" enctype="multipart/form-data">

<label>Nama Produk</label>
<input type="text" name="nama" required>

<label>Harga</label>
<input type="number" name="harga" required>

<label>Stok</label>
<input type="number" name="stok" required>

<label>Deskripsi</label>
<textarea name="deskripsi" rows="4"></textarea>

<label>Gambar</label>
<input type="file" name="gambar" accept="image/*" required>

<br>

<button class="btn-dark" name="simpan">
Simpan Produk
</button>

</form>

</main>
</div>

</body>
</html>