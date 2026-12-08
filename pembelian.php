<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php'; // Pastikan file ini menghubungkan ke database

// Koneksi ke database
$controlpo = auth_db(false);

if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Hak akses hanya untuk purchasing
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Purchasing</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
</head>
<body class="ws-app">
<?php app_open('Dashboard Purchasing'); ?>
<div class="wrapper">

    <!-- Navbar -->




    <!-- Content -->
    <div class="content-wrapper p-4">
        <div class="container-fluid">

            <!-- Form Input Pembelian -->
            <h4>Form Input Pembelian</h4>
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
                    <label>Alamat Supplier</label>
                    <textarea name="alamat_supplier" class="form-control" rows="2" required></textarea>
                </div>

                <div class="mb-3">
                    <label>Ship To</label>
                    <input type="text" name="ship_to" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Alamat Ship To</label>
                    <textarea name="alamat_shipto" class="form-control" rows="2"></textarea>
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
    </div>
</div>

<!-- JavaScript -->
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
