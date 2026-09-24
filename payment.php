<?php
$title="Payment";
require "header.php";
?>

<section class="page-header">
<h1>Metode Pembayaran</h1>
<p>Pilih metode pembayaran Anda</p>
</section>

<div class="auth">
<form action="delivery.php" method="post">

<label>
<input type="radio" name="metode" value="Transfer" required>
 Transfer Bank
</label>

<label>
<input type="radio" name="metode" value="COD">
 Bayar di Tempat (COD)
</label>

<hr>

<h3>Transfer Bank</h3>

<p><b>BCA</b> : 1234567890</p>
<p><b>BRI</b> : 9876543210</p>

<button class="btn-card">
Lanjut Delivery
</button>

</form>
</div>

<?php require "footer.php"; ?>