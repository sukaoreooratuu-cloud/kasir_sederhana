<?php
// Memulai session PHP
session_start();
$koneksi = mysqli_connect("localhost", "root", "", "kasir_sederhana");

// Cek koneksi database
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = $_POST['password'];

    // Query cek user berdasarkan username terlebih dahulu
    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE username='$username'");

    if ($query && mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);

        // PENTING: Jika password di database menggunakan md5, ubah baris di bawah menjadi: if (md5($password) == $data['password'])
        // Jika menggunakan password_hash bawaan PHP, gunakan: if (password_verify($password, $data['password']))
        // Sementara jika masih plaintext (teks biasa): if ($password == $data['password'])

        if ($password == $data['password']) { // Sesuaikan metode pencocokan password Anda di sini
            $_SESSION['level'] = $data['level'];
            $_SESSION['status'] = "login";
            $_SESSION['username'] = $data['username'];
            $_SESSION['nama'] = $data['nama_lengkap'];

            // JIKA PEMBELI -> KE KATALOG, JIKA KASIR -> KE TRANSAKSI
            if ($data['level'] == 'pembeli') {
                echo "<script>alert('Login Berhasil! Selamat Datang Pelanggan.'); window.location='katalog.php';</script>";
            } else {
                echo "<script>alert('Login Berhasil! Selamat Datang " . $data['nama_lengkap'] . "'); window.location='transaksi.php';</script>";
            }
            exit;
        } else {
            echo "<script>alert('Password Salah!');</script>";
        }
    } else {
        echo "<script>alert('Username tidak ditemukan!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login Kasir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-secondary d-flex align-items-center" style="height: 100vh;">
    <div class="container bg-white p-4 rounded shadow-sm" style="max-width: 400px;">
        <h3 class="text-center mb-4">🔒Login Aplikasi Kasir</h3>

        <form action="" method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Masuk</button>
        </form>
    </div>
</body>
</html>