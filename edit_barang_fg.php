<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id = $_GET['id'];
$query = "SELECT * FROM barang_finish_good WHERE id='$id'";
$result = $mysqli->query($query);
$row = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_barang = $_POST['nama_barang'];
    $nama_supplier = $_POST['nama_supplier'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];

    $query = "UPDATE barang_finish_good SET 
                nama_barang='$nama_barang', 
                nama_supplier='$nama_supplier', 
                jumlah='$jumlah', 
                tanggal='$tanggal' 
              WHERE id='$id'";

    if ($mysqli->query($query)) {
        echo "<script>alert('Data berhasil diubah!'); window.location='barang_finish_good.php';</script>";
    } else {
        echo "<script>alert('Gagal mengubah data!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/css/bootstrap.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang'); ?>
<div class="container mt-5">
    <h2>Edit Barang Finish Good</h2>
    <form method="post">
        <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" class="form-control" name="nama_barang" value="<?= $row['nama_barang'] ?>" required>
        </div>
        <div class="form-group">
            <label>Nama Customer</label>
            <input type="text" class="form-control" name="nama_supplier" value="<?= $row['nama_supplier'] ?>" required>
        </div>
        <div class="form-group">
            <label>Jumlah</label>
            <input type="number" class="form-control" name="jumlah" value="<?= $row['jumlah'] ?>" required>
        </div>
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" class="form-control" name="tanggal" value="<?= $row['tanggal'] ?>" required>
        </div>
        <button type="submit" class="btn btn-success">Update</button>
        <a href="barang_finish_good.php" class="btn btn-secondary">Batal</a>
    </form>
</div>
<?php app_close(); ?>
</body>
</html>
