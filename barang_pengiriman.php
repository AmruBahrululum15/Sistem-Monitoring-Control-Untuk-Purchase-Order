<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
require 'koneksi.php';

// Ambil data barang finish good + no_po dari po_masuk_gudang
$barang_finish_good = $mysqli->query("
    SELECT bfg.id, bfg.nama_barang, bfg.nama_supplier, bfg.jumlah, 
           COALESCE(pg.po_number, '-') AS po_number
    FROM barang_finish_good bfg
    LEFT JOIN po_masuk_gudang pg 
           ON bfg.nama_barang = pg.nama_barang 
          AND bfg.nama_supplier = pg.supplier
    WHERE bfg.jumlah > 0
");

// Filter bulan & tahun
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$query = "SELECT bp.*, 
                 COALESCE(bp.po_number, '-') AS po_number
          FROM barang_pengiriman bp
          WHERE 1=1";

// Filter jika bukan "semua"
if ($bulan != 'all' && $bulan != '') {
    $query .= " AND MONTH(bp.tanggal) = '$bulan'";
}
if ($tahun != 'all' && $tahun != '') {
    $query .= " AND YEAR(bp.tanggal) = '$tahun'";
}

$query .= " ORDER BY bp.tanggal DESC";
$result = $mysqli->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Barang Pengiriman</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Barang Pengiriman'); ?>
<div class="wrapper">

  <!-- Navbar -->


  <!-- Sidebar -->


  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Barang Pengiriman</h1>
      </div>
    </section>

    <div class="container-fluid">
      <!-- Filter -->
      <div class="card">
        <div class="card-header">
          <form method="GET" class="form-inline mb-3">
            <label class="mr-2">Bulan:</label>
            <select name="bulan" class="form-control mr-2">
              <option value="all" <?= ($bulan=='all')?'selected':'' ?>>Semua</option>
              <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?= str_pad($i,2,'0',STR_PAD_LEFT) ?>" 
                  <?= ($bulan == str_pad($i,2,'0',STR_PAD_LEFT)) ? 'selected' : '' ?>>
                  <?= date('F', mktime(0,0,0,$i,10)) ?>
                </option>
              <?php endfor; ?>
            </select>
            <label class="mr-2">Tahun:</label>
            <select name="tahun" class="form-control mr-2">
              <option value="all" <?= ($tahun=='all')?'selected':'' ?>>Semua</option>
              <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                <option value="<?= $i ?>" <?= ($tahun==$i)?'selected':'' ?>><?= $i ?></option>
              <?php endfor; ?>
            </select>
            <button type="submit" class="btn btn-info">Filter</button>
          </form>
        </div>
      </div>

      <!-- Tabel Pengiriman -->
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Daftar Barang Pengiriman</h3>
          <div class="card-tools">
            <button class="btn btn-primary" data-toggle="modal" data-target="#modalTambah">
              <i class="fas fa-plus"></i> Tambah Barang
            </button>
          </div>
        </div>
        <div class="card-body">
          <table id="tabelBarangPengiriman" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>No</th>
                <th>No PO</th>
                <th>Nama Barang</th>
                <th>Nama Customer</th>
                <th>Jumlah</th>
                <th>Tanggal</th>
                <th>Pengirim</th>
                <th>Status</th>
                <th>Alasan Penolakan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php $no=1; while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= $row['po_number'] ?? '-' ?></td>
                <td><?= $row['nama_barang'] ?></td>
                <td><?= $row['nama_supplier'] ?></td>
                <td><?= $row['jumlah'] ?></td>
                <td><?= $row['tanggal'] ?></td>
                <td><?= $row['pengirim'] ?></td>
                <td>
                  <?php if ($row['status']=='Diterima'): ?>
                    <span class="badge badge-success">Diterima</span>
                  <?php elseif ($row['status']=='Ditolak'): ?>
                    <span class="badge badge-danger">Ditolak</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Pending</span>
                  <?php endif; ?>
                </td>
                <td><?= !empty($row['reason_rejected']) ? $row['reason_rejected'] : '-' ?></td>
                <td class="text-center">
                <a href="edit_pengiriman.php?id=<?= $row['id'] ?>" 
                  class="btn btn-sm btn-warning mr-1" title="Edit">
              <i class="fas fa-edit"></i>
              </a>
             <a href="hapus_pengiriman.php?id=<?= $row['id'] ?>" 
            class="btn btn-sm btn-danger" title="Hapus"
               onclick="return confirm('Yakin ingin menghapus?')">
    <i class="fas fa-trash-alt"></i>
  </a>
</td>

              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Tambah -->
  <div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <form id="formTambahBarang">
          <div class="modal-header">
            <h5 class="modal-title">Tambah Barang Pengiriman</h5>
            <button type="button" class="close" data-dismiss="modal">&times;</button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label>Pilih Barang </label>
              <select name="id_barang" id="id_barang" class="form-control" required>
                <option value="">-- Pilih Barang --</option>
                <?php while ($barang = $barang_finish_good->fetch_assoc()): ?>
                 <option value="<?= $barang['id'] ?>"
                 data-nama="<?= $barang['nama_barang'] ?>"
                      data-supplier="<?= $barang['nama_supplier'] ?>"
                data-po="<?= $barang['po_number'] ?>">
                      <?= $barang['nama_barang'] ?>
              | PO: <?= $barang['po_number'] ?>
                | Stok: <?= $barang['jumlah'] ?> pcs
</option>

                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>No PO</label>
              <input type="text" id="po_number" name="po_number" class="form-control" readonly>
            </div>
            <div class="form-group">
              <label>Nama Barang</label>
              <input type="text" id="nama_barang" name="nama_barang" class="form-control" readonly>
            </div>
            <div class="form-group">
              <label>Nama Customer</label>
              <input type="text" id="nama_supplier" name="nama_supplier" class="form-control" readonly>
            </div>
            <div class="form-group">
              <label>Jumlah</label>
              <input type="number" name="jumlah" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Tanggal</label>
              <input type="date" name="tanggal" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Pengirim</label>
              <input type="text" name="pengirim" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
  <script>
  $(document).ready(function(){
    $('#tabelBarangPengiriman').DataTable();

    $('#id_barang').change(function(){
      const selected = $(this).find('option:selected');
      $('#nama_barang').val(selected.data('nama'));
      $('#nama_supplier').val(selected.data('supplier'));
      $('#po_number').val(selected.data('po'));
    });

    $('#formTambahBarang').submit(function(e){
      e.preventDefault();
      $.ajax({
        type: 'POST',
        url: 'tambah_barang_pengiriman.php',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response){
          if(response.status==='success'){
            alert(response.message);
            location.reload();
          } else {
            alert('Error: '+response.message);
          }
        },
        error: function(){
          alert('Terjadi kesalahan saat menambah barang.');
        }
      });
    });
  });
  </script>


</div>
<?php app_close(); ?>
</body>
</html>
