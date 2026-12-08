<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

// Hanya role purchasing yg bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

// Ambil semua data barang
$barang = $mysqli->query("SELECT * FROM master_barang ORDER BY kode_barang DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Master Barang</title>

  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Master Barang'); ?>
<div class="wrapper">

  <!-- Navbar -->


  <!-- Sidebar -->


  <!-- Content -->
  <div class="content-wrapper">
      <div class="content-header">
          <div class="container-fluid">
              <h1 class="m-0">Master Barang</h1>
          </div>
      </div>

      <div class="content">
          <div class="container-fluid">
              <div class="card">
                  <div class="card-header d-flex justify-content-between">
                      <button class="btn btn-primary" data-toggle="modal" data-target="#modalTambah">
                          <i class="fas fa-plus"></i> Tambah Barang
                      </button>
                  </div>
                  <div class="card-body">
                      <table id="table_barang" class="table table-bordered">
                          <thead>
                              <tr>
                                  <th>kode Barang</th>
                                  <th>Nama Barang</th>
                                  <th>Aksi</th>
                              </tr>
                          </thead>
                          <tbody>
                              <?php while ($row = $barang->fetch_assoc()): ?>
                              <tr>
                                  <td><?= $row['kode_barang'] ?></td>
                                  <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                  <td>
                                      <button class="btn btn-warning btn-sm editBtn"
                                          data-id="<?= $row['kode_barang'] ?>"
                                          data-nama="<?= htmlspecialchars($row['nama_barang']) ?>"
                                          data-toggle="modal" data-target="#modalEdit">
                                          <i class="fas fa-edit"></i> Edit
                                      </button>
                                      <a href="proses_hapus_barang.php?id=<?= $row['kode_barang'] ?>" 
                                     class="btn btn-danger btn-sm"
                          onclick="return confirm('Yakin ingin menghapus?')">
                             <i class="fas fa-trash"></i> Hapus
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
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="proses_tambah_barang.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Tambah Barang</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>kode Barang</label>
            <input type="text" class="form-control" name="kode_barang" required>
          </div>
          <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" class="form-control" name="nama_barang" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="proses_edit_barang.php" method="POST">
                <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
        <div class="modal-header">
          <h5 class="modal-title">Edit Barang</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit_id">
          <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" class="form-control" name="nama_barang" id="edit_nama" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-warning">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    $('#table_barang').DataTable();

    $(".editBtn").click(function() {
        $("#edit_id").val($(this).attr('data-id'));
        $("#edit_nama").val($(this).data('nama'));
    });
});
</script>

<?php app_close(); ?>
</body>
</html>
