<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'koneksi.php';
require 'vendor/autoload.php';

// koneksi fallback
if (isset($mysqli) && $mysqli instanceof mysqli) {
    $conn = $mysqli;
} else {
    $conn = auth_db(false);
    if (!$conn) die("Koneksi gagal");
}

/* ================= FILTER ================= */


$bulan  = isset($_GET['bulan']) ? $_GET['bulan'] : 0;
$tahun  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$search = isset($_GET['search']) ? $_GET['search'] : '';

$sql = "SELECT * FROM barang_consumable_keluar WHERE 1=1";
if ($bulan > 0)  $sql .= " AND MONTH(tanggal)=$bulan";
if ($tahun > 0)  $sql .= " AND YEAR(tanggal)=$tahun";
if ($search!='') $sql .= " AND nama_barang LIKE '%$search%'";
$sql .= " ORDER BY tanggal DESC";
$result = mysqli_query($conn, $sql);

/* ================= TAMBAH BARANG KELUAR ================= */
if (isset($_POST['tambah'])) {

    $nama_barang = $_POST['nama_barang'];
    $pic         = $_POST['pic'];
    $jumlah      = intval($_POST['jumlah']);
    $tanggal     = $_POST['tanggal'];

    mysqli_begin_transaction($conn);

    // hitung total stok
    $qStok = mysqli_query($conn,"
        SELECT SUM(jumlah) AS total 
        FROM barang_consumable 
        WHERE nama_barang='$nama_barang'
        FOR UPDATE
    ");
    $stok = mysqli_fetch_assoc($qStok);
    $total = intval($stok['total']);

    if ($jumlah > $total) {
        mysqli_rollback($conn);
        echo "<script>alert('Stok tidak cukup! Sisa: $total');location.href='barang_keluar_consumable.php';</script>";
        exit;
    }

    // simpan barang keluar
    mysqli_query($conn,"
        INSERT INTO barang_consumable_keluar
        (nama_barang,pic,jumlah,tanggal)
        VALUES ('$nama_barang','$pic',$jumlah,'$tanggal')
    ");

    // kurangi stok FIFO
    $sisa = $jumlah;
    $qMasuk = mysqli_query($conn,"
        SELECT id,jumlah FROM barang_consumable
        WHERE nama_barang='$nama_barang' AND jumlah>0
        ORDER BY tanggal ASC
    ");

    while($r=mysqli_fetch_assoc($qMasuk)){
        if ($sisa<=0) break;

        if ($r['jumlah'] <= $sisa){
            mysqli_query($conn,"UPDATE barang_consumable SET jumlah=0 WHERE id=".$r['id']);
            $sisa -= $r['jumlah'];
        } else {
            mysqli_query($conn,"UPDATE barang_consumable SET jumlah=jumlah-$sisa WHERE id=".$r['id']);
            $sisa = 0;
        }
    }

    mysqli_commit($conn);
    header("Location: barang_keluar_consumable.php");
    exit;
}

/* ================= HAPUS (STOK BALIK) ================= */
if (isset($_GET['hapus'])) {

    $id = intval($_GET['hapus']);
    mysqli_begin_transaction($conn);

    $q = mysqli_query($conn,"SELECT * FROM barang_consumable_keluar WHERE id=$id");
    $d = mysqli_fetch_assoc($q);

    if ($d){
        mysqli_query($conn,"
            INSERT INTO barang_consumable (nama_barang,jumlah,tanggal)
            VALUES ('{$d['nama_barang']}',{$d['jumlah']},CURDATE())
        ");
        mysqli_query($conn,"DELETE FROM barang_consumable_keluar WHERE id=$id");
        mysqli_commit($conn);
    } else {
        mysqli_rollback($conn);
    }

    header("Location: barang_keluar_consumable.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Barang Keluar Consumable</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>

<body class="ws-app">
<?php app_open('Barang Keluar Consumable'); ?>
<div class="wrapper">

<!-- ================= SIDEBAR ================= -->


<!-- ================= CONTENT ================= -->
<div class="content-wrapper p-4">
<h3>Barang Keluar Consumable</h3>

<!-- FILTER + SEARCH + EXPORT -->
<div class="card mb-3">
  <div class="card-body">
    <form method="get" class="form-inline">

      <!-- BULAN -->
      <label class="mr-2">Bulan</label>
      <select name="bulan" class="form-control mr-3">
        <option value="0">Semua</option>
        <?php for ($m = 1; $m <= 12; $m++) { ?>
          <option value="<?= $m ?>" <?= ($bulan == $m ? 'selected' : '') ?>>
            <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
          </option>
        <?php } ?>
      </select>


      <label class="mr-2">Tahun</label>
      <select name="tahun" class="form-control mr-3">
        <?php
        $tahun_sekarang = date('Y');
        for ($t = $tahun_sekarang; $t >= $tahun_sekarang - 5; $t--) {
        ?>
          <option value="<?= $t ?>" <?= ($tahun == $t ? 'selected' : '') ?>>
            <?= $t ?>
          </option>
        <?php } ?>
      </select>

      <!-- SEARCH -->
      <input type="text" name="search" value="<?= $search ?>"
             class="form-control mr-3" placeholder="Cari nama barang">

      <button class="btn btn-primary mr-2">
        <i class="fas fa-search"></i> Filter
      </button>

      <a href="barang_keluar_consumable.php" class="btn btn-secondary mr-3">
        Reset
      </a>

      <!-- EXPORT PDF -->
      <a href="export_pdf_barangkeluar_consumable.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&search=<?= urlencode($search) ?>"
         class="btn btn-danger">

        <i class="fas fa-file-pdf"></i> Export PDF
      </a>

    </form>
  </div>
</div>

<!-- FORM TAMBAH -->
<div class="card mb-4">
<div class="card-header bg-success text-white">Tambah Barang Keluar</div>
<div class="card-body">
<form method="post" class="form-row">

<div class="col-md-4">
<select name="nama_barang" class="form-control" required>
<option value="">-- Pilih Barang --</option>
<?php
$qBarang = mysqli_query($conn,"
SELECT nama_barang,SUM(jumlah) stok 
FROM barang_consumable GROUP BY nama_barang HAVING stok>0
");
while($b=mysqli_fetch_assoc($qBarang)){
echo "<option value='{$b['nama_barang']}'>
{$b['nama_barang']} (Stok: {$b['stok']})
</option>";
}
?>
</select>
</div>

<div class="col-md-3">
<input type="text" name="pic" class="form-control" placeholder="PIC" required>
</div>

<div class="col-md-2">
<input type="number" name="jumlah" class="form-control" placeholder="Jumlah" required>
</div>

<div class="col-md-2">
<input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="form-control" required>
</div>

<div class="col-md-1">
<button name="tambah" class="btn btn-success btn-block">+</button>
</div>

</form>
</div>
</div>

<!-- TABEL -->
<div class="card">
<div class="card-body">
<table id="tabelData" class="table table-bordered table-striped">
<thead>
<tr>
<th>No</th><th>Barang</th><th>PIC</th><th>Jumlah</th><th>Tanggal</th><th>Aksi</th>
</tr>
</thead>
<tbody>
<?php $no=1; while($r=mysqli_fetch_assoc($result)){ ?>
<tr>
<td><?= $no++ ?></td>
<td><?= $r['nama_barang'] ?></td>
<td><?= $r['pic'] ?></td>
<td><?= $r['jumlah'] ?></td>
<td><?= $r['tanggal'] ?></td>
<td>
<a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm"
onclick="return confirm('Yakin hapus?')">
<i class="fas fa-trash"></i>
</a>
</td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
</div>

</div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<script>
$('#tabelData').DataTable();
</script>

<?php app_close(); ?>
</body>
</html>
