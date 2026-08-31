<?php
session_start();

// 1. Proteksi Halaman: Jika belum login atau keranjang kosong, kembalikan ke katalog
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login" || empty($_SESSION['keranjang'])) {
    header("location:katalog.php");
    exit();
}

// 2. Hubungkan ke Database
$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

if (mysqli_connect_errno()) {
    echo "Koneksi database gagal: " . mysqli_connect_error();
    exit();
}

$tanggal = date('Y-m-d');
$grand_total = 0;

// 3. Hitung total harga dari seluruh isi keranjang belanja
foreach ($_SESSION['keranjang'] as $id => $jumlah) {
    // Escape string untuk keamanan input
    $id = mysqli_real_escape_string($koneksi, $id);
    $jumlah = mysqli_real_escape_string($koneksi, $jumlah);

    $query_p = mysqli_query($koneksi, "SELECT harga FROM produk WHERE id_produk = '$id'");
    $p = mysqli_fetch_assoc($query_p);

    if ($p) {
        $grand_total += ($p['harga'] * $jumlah);
    }
}

// 4. SIMPAN KE TABEL INDUK (penjualan)
// Perhatikan bagian 'diproses', ini yang akan dibaca oleh halaman kasir
$query_penjualan = "INSERT INTO penjualan (tanggal_penjualan, total_harga, status_pesanan)
                    VALUES ('$tanggal', '$grand_total', 'diproses')";

if (mysqli_query($koneksi, $query_penjualan)) {
    // Ambil ID Transaksi yang baru saja terbuat
    $id_penjualan_baru = mysqli_insert_id($koneksi);

    // 5. SIMPAN KE TABEL ANAK (detail_penjualan) & POTONG STOK
    foreach ($_SESSION['keranjang'] as $id => $jumlah) {
        $id = mysqli_real_escape_string($koneksi, $id);
        $jumlah = mysqli_real_escape_string($koneksi, $jumlah);

        $query_p = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id'");
        $p = mysqli_fetch_assoc($query_p);

        if ($p) {
            $subtotal = $p['harga'] * $jumlah;

            // Insert ke detail_penjualan
            mysqli_query($koneksi, "INSERT INTO detail_penjualan (id_penjualan, id_produk, jumlah_produk, subtotal)
                                   VALUES ('$id_penjualan_baru', '$id', '$jumlah', '$subtotal')");

            // Update/Potong Stok Produk
            $stok_baru = $p['stok'] - $jumlah;
            mysqli_query($koneksi, "UPDATE produk SET stok = '$stok_baru' WHERE id_produk = '$id'");
        }
    }

    // 6. Bersihkan isi keranjang belanja setelah sukses checkout
    unset($_SESSION['keranjang']);

    echo "<script>alert('Pembelian Berhasil! Pesanan Anda telah terhubung ke Kasir.'); window.location='katalog.php';</script>";
} else {
    // Jika eror database, akan memunculkan pesan eror MySQL di sini
    echo "Gagal memproses transaksi: " . mysqli_error($koneksi);
}
?>