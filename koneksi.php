<?php
$conn=new mysqli("localhost","root","","kue_subuh");
if($conn->connect_error) die("Koneksi gagal: ".$conn->connect_error);
$conn->set_charset("utf8mb4");
?>