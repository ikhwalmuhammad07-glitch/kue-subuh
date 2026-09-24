<?php
require "../koneksi.php";

$id = (int)$_GET['id'];

$conn->query("DELETE FROM produk WHERE id=$id");

header("Location: produk.php");
exit;