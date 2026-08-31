<?php
session_start();

// Proteksi halaman
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login" || $_SESSION['level'] != "pembeli") {
    header("location:login.php");
    exit();
}

$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

// ============== [ LOGIKA KERANJANG ] ==============

// 1. Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = array();
}

// 2. Fungsi Tambah ke Keranjang
if (isset($_GET['aksi']) && $_GET['aksi'] == 'tambah') {
    $id_produk = $_GET['id'];

    // Cek stok produk dulu
    $query_stok = mysqli_query($koneksi, "SELECT stok FROM produk WHERE id_produk = '$id_produk'");
    $data_stok = mysqli_fetch_assoc($query_stok);

    // Jika produk sudah ada di keranjang, tambah jumlahnya. Jika belum, set = 1
    if (isset($_SESSION['keranjang'][$id_produk])) {
        if ($_SESSION['keranjang'][$id_produk] < $data_stok['stok']) {
            $_SESSION['keranjang'][$id_produk]++;
        } else {
            echo "<script>alert('Stok tidak mencukupi untuk menambah jumlah!');</script>";
        }
    } else {
        if ($data_stok['stok'] > 0) {
            $_SESSION['keranjang'][$id_produk] = 1;
        } else {
            echo "<script>alert('Stok produk habis!');</script>";
        }
    }
    echo "<script>window.location='katalog.php';</script>";
}

// 3. Fungsi Hapus Item dari Keranjang
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id_produk = $_GET['id'];
    unset($_SESSION['keranjang'][$id_produk]);
    echo "<script>window.location='katalog.php';</script>";
}

// 4. Fungsi Kosongkan Keranjang
if (isset($_GET['aksi']) && $_GET['aksi'] == 'kosongkan') {
    unset($_SESSION['keranjang']);
    echo "<script>window.location='katalog.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Katalog & Keranjang Pembeli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
    <div class="container bg-white p-4 rounded shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3>🛒 Menu Belanja</h3>
                <p class="text-muted m-0">Halo, <strong><?= $_SESSION['nama']; ?></strong>!</p>
            </div>
            <a href="logout.php" class="btn btn-danger btn-sm">Keluar 🚪</a>
        </div>

        <div class="row">
            <!-- KOLOM KIRI: DAFTAR PRODUK -->
            <div class="col-md-7">
                <h4 class="mb-3 text-secondary">📦 Pilihan Menu</h4>
                <div class="row">
                    <?php
                    $ambil_produk = mysqli_query($koneksi, "SELECT * FROM produk");
                    while ($p = mysqli_fetch_assoc($ambil_produk)) {
                        $tersedia = $p['stok'] > 0;
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div>
                                    <h5 class="card-title fw-bold m-0"><?= $p['nama_produk']; ?></h5>
                                    <span class="badge <?= $tersedia ? 'bg-success':'bg-danger'; ?> mb-2">
                                        <?= $tersedia ? "Stok: ".$p['stok'] : "Habis"; ?>
                                    </span>
                                    <p class="text-primary fw-semibold">Rp<?= number_format($p['harga']); ?></p>
                                </div>
                                <?php if ($tersedia) { ?>
                                    <a href="katalog.php?aksi=tambah&id=<?= $p['id_produk']; ?>" class="btn btn-sm btn-primary w-100">🛒 Tambah</a>
                                <?php } else { ?>
                                    <button class="btn btn-sm btn-secondary w-100" disabled>Kosong</button>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                    <?php
                    }
                    ?>
                </div>
            </div>

            <!-- KOLOM KAN: KERANJANG BELANJA -->
            <div class="col-md-5">
                <div class="card shadow-sm border-primary">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="m-0">🧺 Keranjangku</h5>
                        <?php if(!empty($_SESSION['keranjang'])) { ?>
                            <a href="katalog.php?aksi=kosongkan" class="btn btn-light btn-sm text-danger fw-bold">Kosongkan</a>
                        <?php } ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($_SESSION['keranjang'])) { ?>
                            <p class="text-center text-muted py-4">Keranjang masih kosong.</p>
                        <?php } else { ?>
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Menu</th>
                                        <th>Qty</th>
                                        <th>Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $grand_total = 0;
                                    foreach ($_SESSION['keranjang'] as $id => $jumlah) {
                                        $query = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id'");
                                        $detail = mysqli_fetch_assoc($query);
                                        $subtotal = $detail['harga'] * $jumlah;
                                        $grand_total += $subtotal;
                                    ?>
                                    <tr>
                                        <td><?= $detail['nama_produk']; ?></td>
                                        <td><?= $jumlah; ?>x</td>
                                        <td>Rp<?= number_format($subtotal); ?></td>
                                        <td>
                                            <a href="katalog.php?aksi=hapus&id=<?= $id; ?>" class="text-danger fw-bold text-decoration-none">X</a>
                                        </td>
                                    </tr>
                                    <?php } ?>
                                    <tr class="table-secondary fw-bold">
                                        <td colspan="2">GRAND TOTAL:</td>
                                        <td colspan="2">Rp<?= number_format($grand_total); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                            <!-- Tombol Checkout -->
                            <a href="checkout.php" class="btn btn-success w-100 mt-2">Check Out / Beli Sekarang 🧾</a>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>