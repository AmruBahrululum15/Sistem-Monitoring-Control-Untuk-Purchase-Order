<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

// --- Filter Bulan & Tahun ---
$bulan = (int) (auth_input('bulan', $_GET) ?: date('n'));
$tahun = (int) (auth_input('tahun', $_GET) ?: date('Y'));

// --- Data Barang Gudang ---
$query = "SELECT nama_supplier, SUM(jumlah) AS total_stok 
          FROM barang_finish_good 
          WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
          GROUP BY nama_supplier";
$result = $mysqli->query($query);

$suppliers = [];
$totalStocks = [];
while ($row = $result->fetch_assoc()) {
    $suppliers[] = $row['nama_supplier'];
    $totalStocks[] = $row['total_stok'];
}

$query_donut = "SELECT nama_barang, SUM(jumlah) AS total_stok 
                FROM barang_finish_good 
                WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
                GROUP BY nama_barang";
$result_donut = $mysqli->query($query_donut);

$barang_labels = [];
$barang_data = [];
while ($row = $result_donut->fetch_assoc()) {
    $barang_labels[] = $row['nama_barang'];
    $barang_data[] = (int)$row['total_stok'];
}

// --- Data Barang Consumable ---
$query_consumable = "SELECT nama_barang, SUM(jumlah) AS total_stok 
                     FROM barang_consumable 
                     GROUP BY nama_barang";
$result_consumable = $mysqli->query($query_consumable);

$consumable_labels = [];
$consumable_data = [];
while ($row = $result_consumable->fetch_assoc()) {
    $consumable_labels[] = $row['nama_barang'];
    $consumable_data[] = (int)$row['total_stok'];
}

// --- Data PO Masuk ---
$query_po = "SELECT po_number, supplier, nama_barang, jumlah, tanggal
             FROM po_masuk 
             WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
             ORDER BY tanggal DESC";
$result_po = $mysqli->query($query_po);

$po_suppliers = [];
$po_totals = [];
$query_po_chart = "SELECT supplier, SUM(jumlah) AS total_po
                   FROM po_masuk 
                   WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
                   GROUP BY supplier";
$result_po_chart = $mysqli->query($query_po_chart);
while ($row = $result_po_chart->fetch_assoc()) {
    $po_suppliers[] = $row['supplier'];
    $po_totals[] = (int)$row['total_po'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Gudang</title>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap4.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Dashboard Gudang');
app_heading('Dashboard Gudang', 'Pantau barang jadi, consumable, dan order pelanggan.');
app_metrics(['Unit finish good periode ini'=>array_sum($barang_data), 'Unit consumable tercatat'=>array_sum($consumable_data), 'Unit PO periode ini'=>array_sum($po_totals)]);
?>
<div class="wrapper">

    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content pt-3">
            <div class="container-fluid">


                <!-- Filter Bulan dan Tahun -->
                <form method="GET" class="mb-3">
                    <div class="row">
                        <div class="col-md-3">
                            <label>Bulan</label>
                            <select name="bulan" class="form-control">
                                <?php 
                                for ($i=1; $i<=12; $i++) {
                                    $selected = ($i == $bulan) ? 'selected' : '';
                                    echo "<option value='$i' $selected>".date("F", mktime(0,0,0,$i,1))."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Tahun</label>
                            <select name="tahun" class="form-control">
                                <?php 
                                for ($t=2022; $t<=date('Y'); $t++) {
                                    $selected = ($t == $tahun) ? 'selected' : '';
                                    echo "<option value='$t' $selected>$t</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </div>
                </form>

                <!-- Tabel PO Masuk -->
                <div class="card mb-4">
                    <div class="card-header"><i class="fas fa-table me-1"></i> Data PO Masuk (<?= date("F Y", mktime(0,0,0,$bulan,1,$tahun)); ?>)</div>
                    <div class="card-body table-responsive">
                        <table id="poTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No PO</th>
                                    <th>Customer</th>
                                    <th>Nama Barang</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal PO</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result_po->num_rows > 0): ?>
                                    <?php while ($row = $result_po->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $row['po_number']; ?></td>
                                            <td><?= $row['supplier']; ?></td>
                                            <td><?= $row['nama_barang']; ?></td>
                                            <td><?= number_format($row['jumlah']); ?></td>
                                            <td><?= $row['tanggal']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td class="text-center" colspan="5">Tidak ada data</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Grafik 2 Kolom -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-chart-bar me-1"></i> Total Barang Finish Good Per Customer
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="card-body" style="height:300px"><canvas id="barChart"></canvas></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-chart-pie me-1"></i> Barang per Item
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="card-body" style="height:300px"><canvas id="donutChart"></canvas></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-file-alt me-1"></i> Total PO Masuk per Customer
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="card-body" style="height:300px"><canvas id="poChart"></canvas></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-balance-scale me-1"></i> Perbandingan PO vs Barang Finish Good
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="card-body" style="height:300px"><canvas id="compareChart"></canvas></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <i class="fas fa-chart-pie me-1"></i> Barang Consumable
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="maximize"><i class="fas fa-expand"></i></button>
                                </div>
                            </div>
                            <div class="card-body" style="height:300px"><canvas id="consumableChart"></canvas></div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>
</div>


<script>
// Aktifkan DataTables
$(document).ready(function() {
    $('#poTable').DataTable({
        "lengthMenu": [10, 25, 50, 100],
        "pageLength": 10,
        "ordering": true,
        "language": {
            "lengthMenu": "Tampilkan _MENU_ data per halaman",
            "zeroRecords": "Tidak ada data ditemukan",
            "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            "infoEmpty": "Tidak ada data tersedia",
            "infoFiltered": "(difilter dari _MAX_ total data)",
            "search": "Cari:"
        },
        "columnDefs": [
            { "defaultContent": "", "targets": "_all" }
        ]
    });
});

// Grafik Gudang
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: { labels: <?= json_encode($suppliers); ?>, datasets: [{label:'Total Barang',data: <?= json_encode($totalStocks); ?>,backgroundColor:'rgba(54,162,235,0.5)',borderColor:'rgba(54,162,235,1)',borderWidth:1}] }
});

// Grafik Donut
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: { labels: <?= json_encode($barang_labels); ?>, datasets: [{data: <?= json_encode($barang_data); ?>, backgroundColor:['rgba(255,99,132,0.5)','rgba(255,159,64,0.5)','rgba(255,205,86,0.5)','rgba(75,192,192,0.5)','rgba(54,162,235,0.5)','rgba(153,102,255,0.5)']}] }
});

// Grafik PO
new Chart(document.getElementById('poChart'), {
    type: 'bar',
    data: { labels: <?= json_encode($po_suppliers); ?>, datasets: [{label:'Total PO Masuk',data: <?= json_encode($po_totals); ?>,backgroundColor:'rgba(255,206,86,0.5)',borderColor:'rgba(255,206,86,1)',borderWidth:1}] }
});

// Grafik Perbandingan
new Chart(document.getElementById('compareChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($po_suppliers); ?>,
        datasets: [
            {label:'Total PO Masuk',data: <?= json_encode($po_totals); ?>,borderColor:'rgba(255,99,132,1)',backgroundColor:'rgba(255,99,132,0.2)',fill:true},
            {label:'Barang Masuk Gudang',data: <?= json_encode($totalStocks); ?>,borderColor:'rgba(54,162,235,1)',backgroundColor:'rgba(54,162,235,0.2)',fill:true}
        ]
    }
});

// Grafik Barang Consumable
new Chart(document.getElementById('consumableChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($consumable_labels); ?>,
        datasets: [{
            data: <?= json_encode($consumable_data); ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.5)',
                'rgba(54, 162, 235, 0.5)',
                'rgba(255, 206, 86, 0.5)',
                'rgba(75, 192, 192, 0.5)',
                'rgba(153, 102, 255, 0.5)',
                'rgba(255, 159, 64, 0.5)'
            ]
        }]
    }
});
</script>
<?php app_close(); ?>
</body>
</html>
