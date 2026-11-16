<?php

$conn = mysqli_connect("localhost", "root", "", "kedai_kopi_senja");

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>