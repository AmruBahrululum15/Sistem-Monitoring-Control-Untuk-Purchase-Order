<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php'; // Pastikan file ini menghubungkan ke database

// Koneksi ke database
$controlpo = auth_db(false);

if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Pastikan pengguna memiliki hak akses ke halaman ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}
$data = $controlpo->query('SELECT no_pembelian, tanggal, supplier FROM pembelian ORDER BY id DESC');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daftar Pembelian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Daftar Pembelian'); ?>
<div class="container mt-5">
    <h3>Daftar Pembelian</h3>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>No</th>
                <th>No Pembelian</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; while ($row = $data->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= auth_e($row['no_pembelian']) ?></td>
                <td><?= auth_e($row['tanggal']) ?></td>
                <td><?= auth_e($row['supplier']) ?></td>
                <td>
                    <a href="detail_pembelian.php?no=<?= rawurlencode($row['no_pembelian']) ?>" class="btn btn-info btn-sm">Detail</a>
                    <a href="pembelian_edit.php?no=<?= rawurlencode($row['no_pembelian']) ?>" class="btn btn-warning btn-sm">Edit</a>
                    <a href="hapus_pembelian.php?no=<?= rawurlencode($row['no_pembelian']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data?')">Hapus</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <a href="input_pembelian.php" class="btn btn-success">+ Tambah Pembelian</a>
</div>
<?php app_close(); ?>
</body>
</html>
