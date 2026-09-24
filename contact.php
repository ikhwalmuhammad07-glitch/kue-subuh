<?php
require "koneksi.php";
$title="Kontak";
require "header.php";

if(isset($_POST['kirim'])){
    $nama=$_POST['nama'];
    $email=$_POST['email'];
    $pesan=$_POST['pesan'];

    $conn->query("INSERT INTO kontak(nama,email,pesan)
    VALUES('$nama','$email','$pesan')");

    echo "<script>alert('Pesan berhasil dikirim');</script>";
}
?>

<section class="page-header">
    <h1>Hubungi Kami</h1>
    <p>Kami siap melayani Anda 24 Jam</p>
</section>

<div class="auth">
<form method="post">

<label>Nama</label>
<input name="nama" required>

<label>Email</label>
<input type="email" name="email" required>

<label>Pesan</label>
<textarea name="pesan" rows="5"></textarea>

<button class="btn-card" name="kirim">
Kirim Pesan
</button>

</form>
</div>

<?php require "footer.php"; ?>