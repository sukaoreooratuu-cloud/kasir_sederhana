<?php
$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

// Ambil ID dari URL
$id = $_GET['id'];

// Ambil data detail transaksi berdasarkan ID
$query = "SELECT penjualan.id_penjualan, penjualan.tanggal_penjualan, produk.nama_produk, produk.harga, detail_penjualan.jumlah_produk, penjualan.total_harga FROM detail_penjualan JOIN penjualan ON detail_penjualan.id_penjualan = penjualan.id_penjualan JOIN produk ON detail_penjualan.id_produk = produk.id_produk WHERE penjualan.id_penjualan = '$id'";

$Hasil = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($Hasil);

if (!$data) {
    die("Data transaksi tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Struk Pembayaran #<?= $data['id_penjualan']; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; width: 250px; font-size: 12px; }
        .text-center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    <div class="text-center">
        <strong>KASIR REKAYASA PERANGKAT LUNAK</strong><br>
        Jl. Pendidikan<br>

    </div>

    <div>
        No Transaksi : #TRX-<?= $data['id_penjualan']; ?><br>
        Tanggal      : <?= $data['tanggal_penjualan']; ?><br>
    </div>

    <div class="line"></div>

    <table>
        <tr>
            <td><?= $data['nama_produk']; ?> (<?= $data['jumlah_produk']; ?>x)</td>
            <td style="text-align: right;">Rp<?= number_format($data['harga'] * $data['jumlah_produk']); ?></td>
        </tr>
    </table>

    <div class="line"></div>

    <table>
        <tr style="font-weight: bold;">
            <td>TOTAL :</td>
            <td style="text-align: right;">Rp<?= number_format($data['total_harga']); ?></td>
        </tr>
    </table>

    <div class="line"></div>
    <div class="text-center">
        Terima Kasih<br>
        Selamat Belanja Kembali!
    </div>

    <!-- SCRIPT OTOMATIS PRINT SAAT HALAMAN DI-LOAD -->
    <script>
        window.print();
    </script>
</body>
</html>