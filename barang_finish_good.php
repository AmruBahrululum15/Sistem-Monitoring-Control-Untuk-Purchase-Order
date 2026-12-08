<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

/* ================= FILTER BULAN & TAHUN ================= */
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';

/* ================= AMBIL DATA PO (1 PO BANYAK BARANG) ================= */
$po_items = [];
$q_po = $mysqli->query("
    SELECT po_number, supplier, nama_barang
    FROM po_masuk
    ORDER BY po_number, nama_barang
");

while ($row = $q_po->fetch_assoc()) {
    $po_items[$row['po_number']]['supplier'] = $row['supplier'];
    $po_items[$row['po_number']]['items'][]  = $row['nama_barang'];
}

/* ================= TAMBAH DATA FG ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_po         = $_POST['no_po'];
    $nama_barang   = $_POST['nama_barang'];
    $nama_supplier = $_POST['nama_supplier'];
    $jumlah        = $_POST['jumlah'];
    $tanggal       = $_POST['tanggal'];

    $mysqli->query("
        INSERT INTO barang_finish_good
        (no_po, nama_barang, nama_supplier, jumlah, tanggal)
        VALUES
        ('$no_po','$nama_barang','$nama_supplier','$jumlah','$tanggal')
    ");

    echo "<script>alert('Data berhasil disimpan');location='barang_finish_good.php';</script>";
}

/* ================= DATA FG ================= */
$sql = "SELECT * FROM barang_finish_good WHERE 1=1";
if ($bulan) $sql .= " AND MONTH(tanggal)='$bulan'";
if ($tahun) $sql .= " AND YEAR(tanggal)='$tahun'";
$sql .= " ORDER BY tanggal DESC";
$result = $mysqli->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Barang Finish Good</title>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>

<body class="ws-app">
<?php app_open('Barang Finish Good'); ?>
<div class="wrapper">

<!-- ================= NAVBAR ================= -->


<!-- ================= SIDEBAR ================= -->

<!-- ================= CONTENT ================= -->
<div class="content-wrapper">
<section class="content pt-3">
<div class="container-fluid">

<h4>Barang Finish Good</h4>

<!-- FILTER -->
<form method="get" class="form-inline mb-3">
    <select name="bulan" class="form-control mr-2">
        <option value="">Semua Bulan</option>
        <?php for($m=1;$m<=12;$m++): ?>
        <option value="<?= $m ?>" <?= $bulan==$m?'selected':'' ?>>
            <?= date('F', mktime(0,0,0,$m,1)) ?>
        </option>
        <?php endfor; ?>
    </select>

    <select name="tahun" class="form-control mr-2">
        <option value="">Semua Tahun</option>
        <?php for($t=date('Y');$t>=2022;$t--): ?>
        <option value="<?= $t ?>" <?= $tahun==$t?'selected':'' ?>><?= $t ?></option>
        <?php endfor; ?>
    </select>

    <button class="btn btn-primary">Filter</button>
</form>

<button class="btn btn-primary mb-2" data-toggle="modal" data-target="#modalTambah">
    <i class="fa fa-plus"></i> Tambah Barang
</button>

<a href="export_excel_fg.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-success mb-2">
    <i class="fa fa-file-excel"></i> Export Excel
</a>
<a href="export_pdf_fg.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-danger mb-2">
    <i class="fa fa-file-pdf"></i> Export PDF
</a>

<div class="card">
<div class="card-body">
<table class="table table-bordered" id="dataTable">
<thead>
<tr>
    <th>No</th>
    <th>No PO</th>
    <th>Nama Barang</th>
    <th>Customer</th>
    <th>Jumlah</th>
    <th>Tanggal</th>
</tr>
</thead>
<tbody>
<?php $no=1; while($r=$result->fetch_assoc()): ?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= $r['no_po'] ?></td>
    <td><?= $r['nama_barang'] ?></td>
    <td><?= $r['nama_supplier'] ?></td>
    <td><?= $r['jumlah'] ?></td>
    <td><?= date('d-m-Y',strtotime($r['tanggal'])) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>

</div>
</section>
</div>

<!-- ================= MODAL TAMBAH ================= -->
<div class="modal fade" id="modalTambah">
<div class="modal-dialog">
<div class="modal-content">

<form method="post">
<div class="modal-header">
    <h5 class="modal-title">Tambah Barang Finish Good</h5>
    <button class="close" data-dismiss="modal">&times;</button>
</div>

<div class="modal-body">

<div class="form-group">
    <label>No PO</label>
    <select name="no_po" id="no_po" class="form-control" required>
        <option value="">-- Pilih PO --</option>
        <?php foreach($po_items as $po=>$d): ?>
            <option value="<?= $po ?>"><?= $po ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-group">
    <label>Nama Barang</label>
    <select name="nama_barang" id="nama_barang" class="form-control" required>
        <option value="">-- Pilih Barang --</option>
    </select>
</div>

<div class="form-group">
    <label>Nama Customer</label>
    <input type="text" name="nama_supplier" id="nama_supplier" class="form-control" readonly required>
</div>

<div class="form-group">
    <label>Jumlah</label>
    <input type="number" name="jumlah" class="form-control" required>
</div>

<div class="form-group">
    <label>Tanggal</label>
    <input type="date" name="tanggal" class="form-control" required>
</div>

</div>

<div class="modal-footer">
    <button class="btn btn-success">Simpan</button>
</div>
</form>

</div>
</div>
</div>

<!-- ================= SCRIPT ================= -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>

<script>
$('#dataTable').DataTable();

const poData = <?= json_encode($po_items); ?>;

$('#no_po').on('change', function(){
    let po = $(this).val();
    $('#nama_barang').html('<option value="">-- Pilih Barang --</option>');

    if(poData[po]){
        $('#nama_supplier').val(poData[po].supplier);
        poData[po].items.forEach(b=>{
            $('#nama_barang').append(`<option value="${b}">${b}</option>`);
        });
    }
});
</script>

<?php app_close(); ?>
</body>
</html>
