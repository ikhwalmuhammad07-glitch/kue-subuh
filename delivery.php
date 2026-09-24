<?php
$title="Delivery";
require "header.php";
?>

<section class="page-header">
<h1>Alamat Pengiriman</h1>
</section>

<div class="auth">
<form action="checkout.php" method="post">

<input type="hidden" name="metode"
value="<?= $_POST['metode'] ?>">

<label>Nama Penerima</label>
<input name="nama" required>

<label>No HP</label>
<input name="hp" required>

<label>Alamat</label>
<textarea name="alamat"></textarea>

<label>Jenis Pengiriman</label>

<select name="kurir">
<option>COD</option>
<option>Kurir Reguler</option>
</select>

<button class="btn-card">
Lanjut Checkout
</button>

</form>
</div>

<?php require "footer.php"; ?>