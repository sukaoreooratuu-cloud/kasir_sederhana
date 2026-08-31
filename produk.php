<?php
session_start();

// 1. Proteksi Halaman: Hanya level kasir yang boleh mengelola produk
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['level'] == 'pembeli') {
    header("location:login.php");
    exit();
}

$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

// ============== [ LOGIKA 1: TAMBAH PRODUK ] ==============
if (isset($_POST['tambah'])) {
    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);

    $query = "INSERT INTO produk (nama_produk, harga, stok) VALUES ('$nama_produk', '$harga', '$stok')";
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Menu baru berhasil ditambahkan!'); window.location='produk.php';</script>";
    }
}

// ============== [ LOGIKA 2: HAPUS PRODUK ] ==============
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id = $_GET['id'];

    // Opsional: Cek dulu apakah produk ini pernah ditransaksikan agar tidak error foreign key
    $cek_relasi = mysqli_query($koneksi, "SELECT id_produk FROM detail_penjualan WHERE id_produk = '$id'");
    if (mysqli_num_rows($cek_relasi) > 0) {
        echo "<script>alert('Menu tidak bisa dihapus karena sudah memiliki riwayat transaksi pembeli! (Gunakan opsi edit stok saja)'); window.location='produk.php';</script>";
    } else {
        mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk = '$id'");
        echo "<script>alert('Menu berhasil dihapus!'); window.location='produk.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Menu Makanan / Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container bg-white p-4 rounded shadow-sm">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>📦 Kelola Menu & Stok Barang</h3>
            <div>
                <a href="transaksi.php" class="btn btn-secondary btn-sm">← Kembali ke Kasir</a>
            </div>
        </div>

        <div class="row">
            <!-- KOLOM KIRI: FORM TAMBAH MENU -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white fw-bold">➕ Tambah Menu Baru</div>
                    <div class="card-body">
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Nama Menu / Produk</label>
                                <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: Es Teh Lemon" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Harga (Rp)</label>
                                <input type="number" name="harga" class="form-control" placeholder="Contoh: 10000" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Stok Awal</label>
                                <input type="number" name="stok" class="form-control" placeholder="Contoh: 50" min="0" required>
                            </div>
                            <button type="submit" name="tambah" class="btn btn-primary w-100">Simpan Menu</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: TABEL DAFTAR MENU -->
            <div class="col-md-8">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $ambil = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
                        $no = 1;
                        while ($data = mysqli_fetch_assoc($ambil)) {
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td class="fw-bold"><?= $data['nama_produk']; ?></td>
                            <td>Rp<?= number_format($data['harga']); ?></td>
                            <td>
                                <span class="badge <?= $data['stok'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?= $data['stok']; ?>
                                </span>
                            </td>
                            <td>
                                <!-- Tombol Hapus Menu -->
                                <a href="produk.php?aksi=hapus&id=<?= $data['id_produk']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin ingin menghapus menu ini?')">🗑️ Hapus</a>
                            </td>
                        </tr>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>