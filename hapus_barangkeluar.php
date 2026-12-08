<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id = $_GET['id'];
$mysqli->query("DELETE FROM barang_keluar WHERE id = $id");
echo "<script>alert('Data berhasil dihapus!'); window.location='databarangkeluar.php';</script>";
?>
