<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

// Ambil bulan dan tahun dari filter
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query dengan filter bulan dan tahun
$query = "SELECT * FROM barang_keluar 
          WHERE MONTH(tanggal_keluar) = '$bulan' 
          AND YEAR(tanggal_keluar) = '$tahun' 
          ORDER BY tanggal_keluar DESC";
$result = $controlpo->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Barang Keluar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @media (min-width: 768px) {
            .content-wrapper {
                margin-left: 250px;
                padding: 20px;
            }
        }
        @media (max-width: 767px) {
            .content-wrapper {
                margin-left: 0;
                padding: 10px;
            }
        }
    </style>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Data Barang Keluar'); ?>
<div class="wrapper">

    <!-- Sidebar -->


    <!-- Navbar -->


    <!-- Konten Utama -->
    <div class="content-wrapper">
        <div class="container mt-4">
            <div class="d-flex justify-content-between">
                <h2>Data Barang Keluar</h2>
            </div>

            <!-- Form Filter -->
            <form method="GET" class="form-inline mb-3">
                <label class="mr-2">Bulan:</label>
                <select name="bulan" class="form-control mr-2">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" <?= ($bulan == str_pad($i, 2, '0', STR_PAD_LEFT)) ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $i, 10)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <label class="mr-2">Tahun:</label>
                <select name="tahun" class="form-control mr-2">
                    <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                        <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="btn btn-info">Filter</button>
            </form>

            <!-- Tombol -->
            <div class="mb-3">
                <button class="btn btn-primary" data-toggle="modal" data-target="#modalTambah">Tambah Barang Keluar</button>
                <a href="export_excel_barangkeluar.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&type=excel" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</a>
                <a href="export_pdf_barangkeluar.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&type=pdf" class="btn btn-danger"><i class="fas fa-file-pdf"></i> Export PDF</a>
            </div>

            <!-- Tabel -->
            <table id="tabelBarangKeluar" class="table table-bordered">
                <thead class="thead-white">
                    <tr>
                        <th>ID</th>
                        <th>NO PO</th>
                        <th>Nama Barang</th>
                        <th>Nama Customer</th>
                        <th>Jumlah</th>
                        <th>Total Harga</th>
                        <th>Nama Pengirim</th>
                        <th>Tanggal Keluar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $result->fetch_assoc()): 
                        $harga_total = $row['jumlah'] * $row['harga']; // l
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= $row['po_number'] ?></td>
                        <td><?= $row['nama_barang'] ?></td>
                        <td><?= $row['nama_supplier'] ?></td>
                        <td><?= $row['jumlah'] ?></td>
                        <td>Rp <?= number_format($harga_total, 2, ',', '.') ?></td>
                        <td><?= $row['pengirim'] ?></td>
                        <td><?= $row['tanggal_keluar'] ?></td>
<td class="text-center">
    <div class="btn-group btn-group-sm" role="group">
        <a href="edit_barangkeluar.php?id=<?= $row['id'] ?>" 
           class="btn btn-warning" 
           title="Edit Data">
            <i class="fas fa-edit"></i>
        </a>
        <a href="hapus_barangkeluar.php?id=<?= $row['id'] ?>" 
           class="btn btn-danger" 
           onclick="return confirm('Yakin ingin menghapus?')" 
           title="Hapus Data">
            <i class="fas fa-trash-alt"></i>
        </a>
    </div>
</td>

                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Tambah Barang Keluar</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
            <form action="proses_tambah_barangkeluar.php" method="post">
                <div class="form-group">
                    <label>No PO</label>
                    <select name="po_number" id="po_number" class="form-control" required>
                        <option value="">-- Pilih No PO --</option>
                        <?php
                        $poList = $controlpo->query("SELECT DISTINCT po_number FROM po_masuk WHERE status='Open' ORDER BY created_at DESC");
                        while ($po = $poList->fetch_assoc()) {
                            echo "<option value='{$po['po_number']}'>{$po['po_number']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nama Barang</label>
                    <select name="nama_barang" id="nama_barang" class="form-control" required>
                        <option value="">-- Pilih Barang --</option>
                    </select>
                </div>

                <div class="form-group"><label>Nama Customer</label><input type="text" class="form-control" name="nama_supplier" id="nama_supplier" readonly></div>
                <div class="form-group"><label>Jumlah</label><input type="number" class="form-control" name="jumlah" id="jumlah" required></div>
                <div class="form-group"><label>Harga Satuan (Rp)</label><input type="text" class="form-control" name="harga" id="harga" readonly></div>
                <div class="form-group"><label>Total Harga (Rp)</label><input type="text" class="form-control" name="total_harga" id="total_harga" readonly></div>
                <div class="form-group"><label>Nama Pengirim</label><input type="text" class="form-control" name="pengirim" required></div>
                <div class="form-group"><label>Tanggal Keluar</label><input type="date" class="form-control" name="tanggal_keluar" required></div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div></div>
</div>

<script>
var poData = [];

<?php
$poQuery = $controlpo->query("SELECT po_number, supplier, nama_barang, harga, jumlah FROM po_masuk WHERE status='Open' ORDER BY created_at DESC");
while ($po = $poQuery->fetch_assoc()) {
    echo "poData.push({
        po_number: '{$po['po_number']}',
        supplier: '{$po['supplier']}',
        nama_barang: '{$po['nama_barang']}',
        harga: '{$po['harga']}',
        jumlah: '{$po['jumlah']}'
    });";
}
?>

document.getElementById('po_number').addEventListener('change', function() {
    var po = this.value;
    var barangSelect = document.getElementById('nama_barang');
    barangSelect.innerHTML = '<option value=\"\">-- Pilih Barang --</option>';

    document.getElementById('nama_supplier').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('jumlah').value = '';
    document.getElementById('total_harga').value = '';

    poData.forEach(function(item) {
        if (item.po_number === po) {
            var opt = document.createElement('option');
            opt.value = item.nama_barang;
            opt.setAttribute('data-supplier', item.supplier);
            opt.setAttribute('data-harga', item.harga);
            opt.setAttribute('data-jumlah', item.jumlah);
            opt.text = item.nama_barang + " (" + item.jumlah + " pcs)";
            barangSelect.appendChild(opt);
        }
    });
});

document.getElementById('nama_barang').addEventListener('change', function() {
    var selected = this.options[this.selectedIndex];
    document.getElementById('nama_supplier').value = selected.getAttribute('data-supplier') || '';
    document.getElementById('harga').value = selected.getAttribute('data-harga') || '';
    hitungTotal();
});

document.getElementById('jumlah').addEventListener('input', hitungTotal);

function hitungTotal() {
    var jumlah = parseFloat(document.getElementById('jumlah').value) || 0;
    var harga  = parseFloat(document.getElementById('harga').value) || 0;
    var total  = jumlah * harga;
    document.getElementById('total_harga').value = total.toLocaleString('id-ID');
}
</script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<script>
$(document).ready(function () {
    $('#tabelBarangKeluar').DataTable();
});
</script>


<?php app_close(); ?>
</body>
</html>
