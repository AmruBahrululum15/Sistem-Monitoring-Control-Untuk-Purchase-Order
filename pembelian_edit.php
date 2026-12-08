<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
$controlpo = auth_db(false);

if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_GET['no'])) {
    echo "No pembelian tidak ditemukan.";
    exit;
}

$no_pembelian = $_GET['no'];
$pembelian = mysqli_fetch_assoc(mysqli_query($controlpo, "SELECT * FROM pembelian WHERE no_pembelian = '$no_pembelian'"));

if (!$pembelian) {
    echo "Data pembelian tidak ditemukan.";
    exit;
}

$id = $pembelian['id'];
$detail_result = mysqli_query($controlpo, "SELECT * FROM pembelian_detail WHERE id_pembelian = $id");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Pembelian</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Pembelian'); ?>
<div class="wrapper">

    <!-- Navbar -->




    <!-- Content -->
    <div class="content-wrapper p-4">
        <div class="container-fluid">
            <h4>Edit Pembelian</h4>
            <form action="pembelian_update.php" method="post">
                <input type="hidden" name="id" value="<?= $pembelian['id'] ?>">
                <div class="row mb-3">
                    <div class="col">
                        <label>No Pembelian</label>
                        <input type="text" name="no_pembelian" class="form-control" value="<?= $pembelian['no_pembelian'] ?>" required>
                    </div>
                    <div class="col">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= $pembelian['tanggal'] ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label>Supplier</label>
                    <input type="text" name="supplier" class="form-control" value="<?= $pembelian['supplier'] ?>" required>
                </div>
                <div class="mb-3">
                    <label>Ship To</label>
                    <input type="text" name="ship_to" class="form-control" value="<?= $pembelian['ship_to'] ?>">
                </div>
                <div class="mb-3">
                    <label>Requisition No</label>
                    <input type="text" name="requisition_no" class="form-control" value="<?= $pembelian['requisition_no'] ?>">
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <label>Delivery Date</label>
                        <input type="date" name="delivery_date" class="form-control" value="<?= $pembelian['delivery_date'] ?>">
                    </div>
                    <div class="col">
                        <label>Payment Term</label>
                        <input type="text" name="payment_term" class="form-control" value="<?= $pembelian['payment_term'] ?>">
                    </div>
                    <div class="col">
                        <label>Currency</label>
                        <input type="text" name="currency" class="form-control" value="<?= $pembelian['currency'] ?>">
                    </div>
                </div>

                <hr>
                <h5>Daftar Barang</h5>
                <div id="barang-container">
                    <?php while ($row = mysqli_fetch_assoc($detail_result)) : ?>
                        <div class="row mb-2">
                            <input type="hidden" name="detail_id[]" value="<?= $row['id'] ?>">
                            <div class="col"><input type="text" name="item_id[]" class="form-control" value="<?= $row['item_id'] ?>" placeholder="Item ID"></div>
                            <div class="col"><input type="text" name="nama_barang[]" class="form-control" value="<?= $row['description'] ?>" placeholder="Deskripsi Barang"></div>
                            <div class="col"><input type="text" name="unit[]" class="form-control" value="<?= $row['unit'] ?>" placeholder="Unit"></div>
                            <div class="col"><input type="number" name="jumlah[]" class="form-control" value="<?= $row['quantity'] ?>" placeholder="Qty"></div>
                            <div class="col"><input type="number" name="harga[]" class="form-control" value="<?= $row['unit_price'] ?>" placeholder="Harga"></div>
                        </div>
                    <?php endwhile; ?>
                </div>
                <button type="button" class="btn btn-secondary mb-3" onclick="tambahBarang()">+ Tambah Barang</button>
                <button type="submit" class="btn btn-success mb-3">Update</button>
            </form>
        </div>
    </div>


</div>

<script>
function tambahBarang() {
    const container = document.getElementById('barang-container');
    const row = document.createElement('div');
    row.className = 'row mb-2';
    row.innerHTML = `
        <input type="hidden" name="detail_id[]" value="">
        <div class="col"><input type="text" name="item_id[]" class="form-control" placeholder="Item ID"></div>
        <div class="col"><input type="text" name="nama_barang[]" class="form-control" placeholder="Deskripsi Barang"></div>
        <div class="col"><input type="text" name="unit[]" class="form-control" placeholder="Unit"></div>
        <div class="col"><input type="number" name="jumlah[]" class="form-control" placeholder="Qty"></div>
        <div class="col"><input type="number" name="harga[]" class="form-control" placeholder="Harga"></div>
    `;
    container.appendChild(row);
}
</script>

<!-- Scripts AdminLTE -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>


<?php app_close(); ?>
</body>
</html>
