<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id = $_GET['id'];

// Ambil data barang pengiriman sebelum diubah
$query = "SELECT * FROM barang_pengiriman WHERE id = $id";
$result = $mysqli->query($query);
$data = $result->fetch_assoc();
$jumlah_sebelumnya = $data['jumlah'];
$nama_barang = $data['nama_barang'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_barang = $_POST['nama_barang'];
    $nama_supplier = $_POST['nama_supplier'];
    $jumlah_baru = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $pengirim = $_POST['pengirim'];

    // Hitung selisih jumlah barang
    $selisih = $jumlah_baru - $jumlah_sebelumnya;

    // Ambil stok barang finish good
    $query_fg = "SELECT jumlah FROM barang_finish_good WHERE nama_barang = '$nama_barang'";
    $result_fg = $mysqli->query($query_fg);
    $data_fg = $result_fg->fetch_assoc();

    if ($data_fg) {
        $stok_finish_good = $data_fg['jumlah'];

        // Jika selisih positif (barang bertambah di pengiriman), maka stok finish good berkurang
        // Jika selisih negatif (barang dikurangi di pengiriman), maka stok finish good bertambah
        $stok_baru = $stok_finish_good - $selisih;

        // Cek apakah stok cukup
        if ($stok_baru < 0) {
            echo "<script>
                    alert('Stok barang finish good tidak mencukupi!');
                    window.history.back();
                  </script>";
            exit;
        }

        // Update stok barang finish good
        $query_update_fg = "UPDATE barang_finish_good SET jumlah = $stok_baru WHERE nama_barang = '$nama_barang'";
        $mysqli->query($query_update_fg);
    }

    // Update data barang pengiriman
    $query_update = "UPDATE barang_pengiriman 
                     SET nama_barang = '$nama_barang', nama_supplier = '$nama_supplier', 
                         jumlah = '$jumlah_baru', tanggal = '$tanggal', pengirim = '$pengirim' 
                     WHERE id = $id";

    if ($mysqli->query($query_update)) {
        echo "<script>
                alert('Data berhasil diperbarui!');
                window.location.href = 'barang_pengiriman.php';
              </script>";
    } else {
        echo "<script>alert('Terjadi kesalahan saat menyimpan data!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang Pengiriman</title>

    <!-- Bootstrap & AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang Pengiriman'); ?>
<div class="wrapper">

    <!-- Navbar -->


    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">

            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6 mx-auto">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h3 class="card-title"><i class="fas fa-edit"></i> Form Edit Barang</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="editForm">
                                    <div class="form-group">
                                        <label>Nama Barang</label>
                                        <input type="text" name="nama_barang" class="form-control" value="<?= $data['nama_barang'] ?>" required readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>Nama Customer</label>
                                        <input type="text" name="nama_supplier" class="form-control" value="<?= $data['nama_supplier'] ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Jumlah</label>
                                        <input type="number" name="jumlah" class="form-control" value="<?= $data['jumlah'] ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Tanggal</label>
                                        <input type="date" name="tanggal" class="form-control" value="<?= $data['tanggal'] ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Pengirim</label>
                                        <input type="text" name="pengirim" class="form-control" value="<?= $data['pengirim'] ?>" required>
                                    </div>
                                    <div class="form-group text-right">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-save"></i> Simpan Perubahan
                                        </button>
                                        <a href="barang_pengiriman.php" class="btn btn-secondary">
                                            <i class="fas fa-times"></i> Batal
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- jQuery & Bootstrap -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Tambahkan alert konfirmasi sebelum menyimpan
    $("#editForm").submit(function (e) {
        if (!confirm("Apakah Anda yakin ingin menyimpan perubahan ini?")) {
            e.preventDefault();
        }
    });
</script>

<?php app_close(); ?>
</body>
</html>
