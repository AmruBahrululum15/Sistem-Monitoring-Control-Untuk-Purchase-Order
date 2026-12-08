<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id = $_GET['id'];

// Ambil data berdasarkan ID
$stmt = $mysqli->prepare("SELECT * FROM barang_keluar WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "Data tidak ditemukan!";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang Keluar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang Keluar'); ?>
    <div class="container mt-5">
        <div class="modal fade show" style="display: block;" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Barang Keluar</h5>
                        <a href="databarangkeluar.php" class="btn-close"></a>
                    </div>
                    <div class="modal-body">
                        <form action="proses_edit_barangkeluar.php" method="post">
                            <input type="hidden" name="id" value="<?= $data['id']; ?>">

                            <div class="mb-3">
                                <label class="form-label fw-bold">NO PO</label>
                                <input type="text" name="po_number" class="form-control" value="<?= $data['po_number']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Nama Barang</label>
                                <input type="text" name="nama_barang" class="form-control" value="<?= $data['nama_barang']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Customer</label>
                                <input type="text" name="nama_supplier" class="form-control" value="<?= $data['nama_supplier']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Jumlah</label>
                                <input type="number" name="jumlah" class="form-control" value="<?= $data['jumlah']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Tanggal Keluar</label>
                                <input type="date" name="tanggal_keluar" class="form-control" value="<?= $data['tanggal_keluar']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Harga</label>
                                <input type="number" name="harga" class="form-control" value="<?= $data['harga']; ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Nama Pengirim</label>
                                <input type="text" name="pengirim" class="form-control" value="<?= $data['pengirim']; ?>" required>
                            </div>

                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                <a href="databarangkeluar.php" class="btn btn-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php app_close(); ?>
</body>
</html>
