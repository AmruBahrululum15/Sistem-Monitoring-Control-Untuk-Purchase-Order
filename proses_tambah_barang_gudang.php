<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_barang = $_POST['nama_barang'];
    $kategori = $_POST['kategori'];
    $jumlah = $_POST['jumlah'];

    $query = "INSERT INTO barang (nama_barang, kategori, jumlah) VALUES ('$nama_barang', '$kategori', '$jumlah')";
    if ($mysqli->query($query)) {
        header("Location: dashboard_warehouse.php");
    } else {
        echo "Error: " . $mysqli->error;
    }
}
?>
