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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Input Pembelian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Input Pembelian'); ?>
<div class="container mt-5">
    <h3>Form Input Pembelian</h3>
    <form action="proses_simpan_pb.php" method="post">
        <div class="row mb-3">
            <div class="col">
                <label>No Pembelian</label>
                <input type="text" name="no_pembelian" class="form-control" required>
            </div>
            <div class="col">
                <label>Tanggal</label>
                <input type="date" name="tanggal" class="form-control" required>
            </div>
        </div>
        <div class="mb-3">
            <label>Supplier</label>
            <input type="text" name="supplier" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Ship To</label>
            <input type="text" name="ship_to" class="form-control">
        </div>
        <div class="mb-3">
            <label>Requisition No</label>
            <input type="text" name="requisition_no" class="form-control">
        </div>
        <div class="row mb-3">
            <div class="col">
                <label>Delivery Date</label>
                <input type="date" name="delivery_date" class="form-control">
            </div>
            <div class="col">
                <label>Payment Term</label>
                <input type="text" name="payment_term" class="form-control">
            </div>
            <div class="col">
                <label>Currency</label>
                <input type="text" name="currency" class="form-control" value="IDR">
            </div>
        </div>
        <hr>
        <h5>Daftar Barang</h5>
        <div id="barang-container">
            <div class="row mb-2">
                <div class="col"><input type="text" name="item_id[]" class="form-control" placeholder="Item ID"></div>
                <div class="col"><input type="text" name="nama_barang[]" class="form-control" placeholder="Deskripsi Barang"></div>
                <div class="col"><input type="text" name="unit[]" class="form-control" placeholder="Unit"></div>
                <div class="col"><input type="number" name="jumlah[]" class="form-control" placeholder="Qty"></div>
                <div class="col"><input type="number" name="harga[]" class="form-control" placeholder="Harga"></div>
            </div>
        </div>
        <button type="button" class="btn btn-secondary mb-3" onclick="tambahBarang()">+ Tambah Barang</button>
        <button type="submit" class="btn btn-primary mb-3">Simpan</button>
    </form>
</div>
<script>
function tambahBarang() {
    const container = document.getElementById('barang-container');
    const row = document.createElement('div');
    row.className = 'row mb-2';
    row.innerHTML = `
        <div class="col"><input type="text" name="item_id[]" class="form-control" placeholder="Item ID"></div>
        <div class="col"><input type="text" name="nama_barang[]" class="form-control" placeholder="Deskripsi Barang"></div>
        <div class="col"><input type="text" name="unit[]" class="form-control" placeholder="Unit"></div>
        <div class="col"><input type="number" name="jumlah[]" class="form-control" placeholder="Qty"></div>
        <div class="col"><input type="number" name="harga[]" class="form-control" placeholder="Harga"></div>
    `;
    container.appendChild(row);
}
</script>
<?php app_close(); ?>
</body>
</html>
