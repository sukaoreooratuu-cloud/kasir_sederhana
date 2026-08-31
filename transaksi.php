<?php
// 1. Paling atas: Jalankan session dan proteksi keamanan
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit();
}

// Cek jika yang masuk adalah pembeli, tendang ke katalog
if ($_SESSION['level'] == 'pembeli') {
    header("location:katalog.php?pesan=tidak_ada_akses");
    exit();
}

// 2. Hubungkan ke Database
$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

if (mysqli_connect_errno()) {
    echo "Koneksi database gagal: " . mysqli_connect_error();
    exit();
}

// 3. Logika Proses Simpan Transaksi (Ketika tombol diklik)
if (isset($_POST['bayar'])) {
    $id_produk = $_POST['id_produk'];
    $jumlah = $_POST['jumlah'];
    $tanggal = date('Y-m-d');

    // Ambil data produk untuk cek harga & stok
    $query_produk = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
    $data_produk = mysqli_fetch_assoc($query_produk);

    if (!$data_produk) {
        echo "<script>alert('Produk tidak ditemukan!');</script>";
    } else if ($data_produk['stok'] < $jumlah) {
        echo "<script>alert('Stok tidak mencukupi! Stok saat ini: " . $data_produk['stok'] . "');</script>";
    } else {
        $total_harga = $data_produk['harga'] * $jumlah;

        // Simpan ke tabel penjualan
        mysqli_query($koneksi, "INSERT INTO penjualan (tanggal_penjualan, total_harga, status_pesanan) VALUES ('$tanggal', '$total_harga', 'selesai')");
        $id_penjualan_baru = mysqli_insert_id($koneksi);

        // Simpan ke tabel detail_penjualan
        mysqli_query($koneksi, "INSERT INTO detail_penjualan (id_penjualan, id_produk, jumlah_produk, subtotal) VALUES ('$id_penjualan_baru', '$id_produk', '$jumlah', '$total_harga')");

        // POTONG STOK OTOMATIS
        $stok_baru = $data_produk['stok'] - $jumlah;
        mysqli_query($koneksi, "UPDATE produk SET stok = '$stok_baru' WHERE id_produk = '$id_produk'");

        echo "<script>alert('Transaksi Berhasil!'); window.location='riwayat.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Website Kasir Sederhana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container bg-white p-4 rounded shadow-sm" style="max-width: 600px;">

        <!-- Info User Logged In -->
        <div class="alert alert-info py-2 text-center" style="font-size: 14px;">
            Login Sebagai: <strong><?= $_SESSION['nama']; ?> (<?= strtoupper($_SESSION['level']); ?>)</strong>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="m-0">🛒 Form Kasir</h3>
            <div>
                <!-- Navigasi Pintas Lengkap -->
                <a href="produk.php" class="btn btn-warning btn-sm fw-bold text-dark">📦 Kelola Menu</a>
                <a href="riwayat.php" class="btn btn-outline-secondary btn-sm">Riwayat 🧾</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout 🚪</a>
            </div>
        </div>

        <!-- Form input transaksi -->
        <form action="" method="POST">

            <!-- Pilihan Produk -->
            <div class="mb-3">
                <label class="form-label">Pilih Produk</label>
                <select name="id_produk" class="form-select" required>
                    <option value="">-- Pilih Barang --</option>
                    <?php
                    $ambil_produk = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY nama_produk ASC");
                    while($p = mysqli_fetch_assoc($ambil_produk)) {
                        echo "<option value='".$p['id_produk']."'>".$p['nama_produk']." - Rp".number_format($p['harga'])." (Stok: ".$p['stok'].")</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- Jumlah Beli -->
            <div class="mb-3">
                <label class="form-label">Jumlah Beli</label>
                <input type="number" name="jumlah" class="form-control" min="1" required>
            </div>

            <button type="submit" name="bayar" class="btn btn-primary w-100">Proses Transaksi</button>

        </form>
    </div>
</body>
</html>