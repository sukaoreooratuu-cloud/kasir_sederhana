<?php
session_start();

// 1. Proteksi Halaman
if (!isset($_SESSION['status']) || $_SESSION['status'] != "login") {
    header("location:login.php");
    exit();
}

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

// 3. LOGIKA KASIR: Ketika kasir klik tombol "Selesaikan"
if (isset($_GET['aksi']) && $_GET['aksi'] == 'selesaikan') {
    $id_trx = mysqli_real_escape_string($koneksi, $_GET['id']);
    mysqli_query($koneksi, "UPDATE penjualan SET status_pesanan = 'selesai' WHERE id_penjualan = '$id_trx'");
    echo "<script>alert('Pesanan berhasil diselesaikan!'); window.location='riwayat.php';</script>";
}

// ================== [ BARU: LOGIKA HAPUS TRANSAKSI ] ==================
if (isset($_GET['aksi']) && $_GET['aksi'] == 'hapus') {
    $id_trx = mysqli_real_escape_string($koneksi, $_GET['id']);

    // a. Hapus data di tabel anak (detail_penjualan) terlebih dahulu
    mysqli_query($koneksi, "DELETE FROM detail_penjualan WHERE id_penjualan = '$id_trx'");

    // b. Hapus data di tabel induk (penjualan)
    mysqli_query($koneksi, "DELETE FROM penjualan WHERE id_penjualan = '$id_trx'");

    echo "<script>alert('Data transaksi berhasil dihapus!'); window.location='riwayat.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat & Pesanan Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <script>
        setInterval(function(){
            window.location.reload();
        }, 5000);
    </script>
</head>
<body class="bg-light p-4">
    <div class="container bg-white p-4 rounded shadow-sm">

        <!-- Info Akun Kasir -->
        <div class="alert alert-dark py-2 text-center text-white" style="font-size: 14px;">
            Petugas Aktif: <strong><?= $_SESSION['nama']; ?></strong>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="m-0">📋 Daftar Pesanan & Riwayat Transaksi</h3>
            <div>
                <a href="transaksi.php" class="btn btn-secondary btn-sm">← Ke Form Kasir</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout 🚪</a>
            </div>
        </div>

        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>ID Transaksi</th>
                    <th>Tanggal</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Total Bayar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Query mengambil data dari 3 tabel
                $query = "SELECT penjualan.id_penjualan, penjualan.tanggal_penjualan,
                                 produk.nama_produk, detail_penjualan.jumlah_produk,
                                 penjualan.total_harga, penjualan.status_pesanan
                          FROM detail_penjualan
                          JOIN penjualan ON detail_penjualan.id_penjualan = penjualan.id_penjualan
                          JOIN produk ON detail_penjualan.id_produk = produk.id_produk
                          ORDER BY penjualan.id_penjualan DESC";

                $tampil = mysqli_query($koneksi, $query);
                $no = 1;

                while ($data = mysqli_fetch_assoc($tampil)) {

                    $status = strtolower($data['status_pesanan']);
                    $is_diproses = $status == 'diproses';
                    $bg_row = $is_diproses ? 'table-warning' : '';
                ?>

                <tr class="<?= $bg_row; ?>">
                    <td><?= $no++; ?></td>
                    <td>#TRX-<?= $data['id_penjualan']; ?></td>
                    <td><?= $data['tanggal_penjualan']; ?></td>
                    <td><?= $data['nama_produk']; ?></td>
                    <td><?= $data['jumlah_produk']; ?></td>
                    <td>Rp<?= number_format($data['total_harga']); ?></td>
                    <td>
                        <span class="badge <?= $is_diproses ? 'bg-warning text-dark' : 'bg-success'; ?>">
                            <?= strtoupper($data['status_pesanan']); ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if ($is_diproses) { ?>
                                <!-- Tombol konfirmasi Kasir -->
                                <a href="riwayat.php?aksi=selesaikan&id=<?= $data['id_penjualan']; ?>" class="btn btn-primary btn-sm fw-bold">✔ Selesaikan</a>
                            <?php } else { ?>
                                <!-- Tombol cetak biasa -->
                                <a href="cetak.php?id=<?= $data['id_penjualan']; ?>" target="_blank" class="btn btn-success btn-sm">🖨 Cetak</a>
                            <?php } ?>

                            <!-- BARU: Tombol Hapus dengan Konfirmasi JavaScript onclick -->
                            <a href="riwayat.php?aksi=hapus&id=<?= $data['id_penjualan']; ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Apakah Anda yakin ingin menghapus data transaksi ini?')">🗑 Hapus</a>
                        </div>
                    </td>
                </tr>

                
                <?php
                }
                ?>
            </tbody>
        </table>
    </div>
</body>
</html>