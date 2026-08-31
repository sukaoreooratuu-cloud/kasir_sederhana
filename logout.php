<?php
session_start();

// Menghancurkan/menghapus semua sassion
session_destroy();

// Alihkan halaman kembali ke login
header("location:login.php?pesan=logout");
exit();
?>