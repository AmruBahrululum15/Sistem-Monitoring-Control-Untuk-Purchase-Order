<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php  
require 'koneksi.php';

// Pastikan koneksi tersedia
if (!isset($mysqli) || $mysqli->connect_error) {
    die("Koneksi ke database gagal: " . $mysqli->connect_error);
}

// Ambil filter bulan & tahun dari GET atau gunakan nilai default
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query data PO masuk
$query = "SELECT * FROM po_masuk WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? ORDER BY created_at DESC";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $bulan, $tahun);
$stmt->execute();
$result = $stmt->get_result();
$total_rows = $result->num_rows;

// Hitung status produksi
$countOpen = 0;
$countClosed = 0;

$cekStatus = $mysqli->prepare("SELECT status FROM po_masuk WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?");
$cekStatus->bind_param("ss", $bulan, $tahun);
$cekStatus->execute();
$resStatus = $cekStatus->get_result();

while ($r = $resStatus->fetch_assoc()) {
    if ($r['status'] == 'Open') {
        $countOpen++;
    } else {
        $countClosed++;
    }
}

$totalAll = $countOpen + $countClosed;
$persenOpen = $totalAll > 0 ? round(($countOpen / $totalAll) * 100, 1) : 0;
$persenClosed = $totalAll > 0 ? round(($countClosed / $totalAll) * 100, 1) : 0;

// Ambil data lagi untuk ditampilkan di tabel
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Produksi</title>

  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Dashboard Produksi');
app_heading('Dashboard Produksi', 'Pantau status order produksi pada periode terpilih.');
app_metrics(['Total PO'=>$totalAll, 'PO terbuka'=>$countOpen, 'PO ditutup'=>$countClosed]);
?>
<div class="wrapper">

  <!-- Sidebar -->


  <!-- Content -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <a href="logout.php" class="btn btn-danger">Logout</a>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">


        <!-- 🔔 Notifikasi ringkasan -->
        <div class="alert alert-info mt-3" role="alert">
          <i class="fas fa-info-circle"></i> 
          Bulan <strong><?= date("F", mktime(0,0,0,$bulan,1)) ?></strong> <?= $tahun ?>: 

          <span class="badge badge-secondary">Total <?= $totalAll ?> PO Masuk</span>
        </div>

        <!-- Filter Data -->
        <div class="card mt-3">
          <div class="card-header">
              <h3 class="card-title">Filter Data</h3>
          </div>
          <div class="card-body">
              <form method="GET" action="dashboard_produksi.php" class="form-inline">
                  <label class="mr-2">Bulan:</label>
                  <select name="bulan" class="form-control mr-2">
                      <?php for ($i = 1; $i <= 12; $i++): ?>
                          <option value="<?= sprintf("%02d", $i) ?>" <?= ($bulan == sprintf("%02d", $i)) ? 'selected' : '' ?>>
                              <?= date("F", mktime(0, 0, 0, $i, 1)) ?>
                          </option>
                      <?php endfor; ?>
                  </select>

                  <label class="mr-2">Tahun:</label>
                  <select name="tahun" class="form-control mr-2">
                      <?php for ($i = date('Y') - 5; $i <= date('Y'); $i++): ?>
                          <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                      <?php endfor; ?>
                  </select>

                  <button type="submit" class="btn btn-primary">Filter</button>
              </form>
          </div>
        </div>

       <!-- Diagram Produksi -->
<div class="card mt-3" style="max-width:1000px; margin:auto;">
  <div class="card-header">
    <h3 class="card-title">Diagram Status Produksi</h3>
  </div>
  <div class="card-body text-center">
    <canvas id="produksiChart" width="400" height="400" class="mx-auto d-block"></canvas>
    <div class="mt-3">
      <span class="badge badge-success p-2">Open: <?= $countOpen ?> (<?= $persenOpen ?>%)</span>
      <span class="badge badge-danger p-2">Closed: <?= $countClosed ?> (<?= $persenClosed ?>%)</span>
      <span class="badge badge-secondary p-2">Total: <?= $totalAll ?></span>
    </div>
  </div>
</div>



        <!-- Data PO Masuk -->
        <div class="card mt-3">
          <div class="card-header d-flex justify-content-between">
              <h3 class="card-title">Data PO Masuk</h3>
              <div> 
                  <a href="export_produksi.php?type=excel&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-success">
                      <i class="fas fa-file-excel"></i> Export Excel
                  </a>
                  <a href="export_produksi.php?type=pdf&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-danger">
                      <i class="fas fa-file-pdf"></i> Export PDF
                  </a>
              </div>
          </div>
          <div class="card-body">
              <?php if ($total_rows > 0): ?>
                  <table id="table_po_masuk" class="table table-bordered">
                    <thead>
                      <tr>
                          <th>ID</th>
                          <th>PO Number</th>
                          <th>Nama Customer</th>
                          <th>Nama Barang</th>
                          <th>Jumlah</th>
                          <th>Tanggal</th>
                          <th>Status</th>
                          <th>Aksi</th>
                      </tr>
                    </thead>
                  <tbody>
  <?php 
  $no = 1; 
  while ($row = $result->fetch_assoc()): ?>
      <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($row['po_number']) ?></td>
          <td><?= htmlspecialchars($row['supplier']) ?></td>
          <td><?= htmlspecialchars($row['nama_barang']) ?></td>
          <td><?= htmlspecialchars($row['jumlah']) ?></td>
          <td><?= htmlspecialchars($row['tanggal']) ?></td>
          <td>
              <?php if ($row['status'] == 'Closed'): ?>
                  <span class="badge badge-danger">Closed</span>
              <?php else: ?>
                  <span class="badge badge-success">Open</span>
              <?php endif; ?>
          </td>
          <td>
              <?php if ($row['status'] == 'Open'): ?>
                  <a href="update_status.php?id=<?= $row['id'] ?>&status=Closed" class="btn btn-sm btn-warning"
                    onclick="return confirm('Apakah Anda yakin ingin menutup PO ini?')">
                      <i class="fas fa-check"></i> Tutup PO
                  </a>
              <?php else: ?>
                  <button class="btn btn-sm btn-secondary" disabled><i class="fas fa-lock"></i> Selesai Produksi</button>
              <?php endif; ?>
          </td>
      </tr>
  <?php endwhile; ?>
</tbody>

                  </table>
              <?php else: ?>
                  <div class="alert alert-warning text-center">
                      <i class="fas fa-exclamation-triangle"></i> Tidak ada data PO untuk bulan 
                      <strong><?= date("F", mktime(0, 0, 0, $bulan, 1)) ?></strong> tahun <strong><?= $tahun ?></strong>.
                  </div>
              <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>



<script>
const ctx = document.getElementById('produksiChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Open (Belum Selesai)', 'Closed (Selesai Produksi)'],
        datasets: [{
            data: [<?= $countOpen ?>, <?= $countClosed ?>],
            backgroundColor: ['#28a745', '#dc3545'], // hijau & merah
            borderWidth: 1
        }]
    },
    options: {
        responsive: false,
        cutout: '65%',
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php app_close(); ?>
</body>
</html>
