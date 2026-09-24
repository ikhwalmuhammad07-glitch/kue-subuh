<?php
session_start();
require "../koneksi.php";

/* SIMPAN PRODUK */
if(isset($_POST['simpan'])){

    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];

    $gambar = $_FILES['gambar']['name'];
    move_uploaded_file($_FILES['gambar']['tmp_name'], "../assets/".$gambar);

    $stmt = $conn->prepare("INSERT INTO produk(nama,harga,stok,deskripsi,gambar) VALUES(?,?,?,?,?)");
    $stmt->bind_param("siiss",$nama,$harga,$stok,$deskripsi,$gambar);
    $stmt->execute();

    header("Location: produk.php");
    exit;
}

$data = $conn->query("SELECT * FROM produk ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Manajemen Produk</title>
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

<div class="page-header-admin">
    <div>
        <h1>Manajemen Produk</h1>
        <p>Kelola seluruh produk</p>
    </div>

    <button class="btn-dark" onclick="toggleForm()">+ Tambah Produk</button>
</div>

<div id="formProduk" class="admin-card" style="display:none;">
<h3>Tambah Produk</h3>

<form method="post" enctype="multipart/form-data" class="admin-form">

<div class="row-2">
<input type="text" name="nama" placeholder="Nama Produk" required>
<input type="number" name="harga" placeholder="Harga" required>
</div>

<div class="row-2">
<input type="number" name="stok" placeholder="Stok" required>
<input type="file" name="gambar" required>
</div>

<textarea name="deskripsi" rows="4" placeholder="Deskripsi"></textarea>

<button class="btn-save" name="simpan">Simpan</button>

</form>
</div>

<div class="admin-card">

<h3>Daftar Produk</h3>

<table class="table">
<tr>
<th>ID</th>
<th>Gambar</th>
<th>Nama</th>
<th>Harga</th>
<th>Stok</th>
<th>Aksi</th>
</tr>

<?php while($p=$data->fetch_assoc()): ?>

<tr>

<td><?= $p['id'] ?></td>

<td>
<img src="../assets/<?= $p['gambar'] ?>"
width="55" height="55"
style="object-fit:cover;border-radius:8px;">
</td>

<td><?= $p['nama'] ?></td>

<td>Rp <?= number_format($p['harga'],0,',','.') ?></td>

<td><?= $p['stok'] ?></td>

<td>
    <a class="btn-edit" href="edit_produk.php?id=<?= $p['id'] ?>">✏ Edit</a>

    <a class="btn-hapus"
       href="hapus_produk.php?id=<?= $p['id'] ?>"
       onclick="return confirm('Yakin ingin menghapus produk ini?')">
       🗑 Hapus
    </a>
</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</main>
</div>

<script>
function toggleForm(){
    const f=document.getElementById('formProduk');
    f.style.display=f.style.display==='none'?'block':'none';
}
</script>

</body>
</html>