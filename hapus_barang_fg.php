<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id = $_GET['id'];
$query = "DELETE FROM barang_finish_good WHERE id='$id'";

if ($mysqli->query($query)) {
    echo "<script>alert('Data berhasil dihapus!'); window.location='barang_finish_good.php';</script>";
} else {
    echo "<script>alert('Gagal menghapus data!');</script>";
}
?>
