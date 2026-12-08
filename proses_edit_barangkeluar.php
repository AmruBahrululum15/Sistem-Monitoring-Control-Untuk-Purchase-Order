<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt = $mysqli->prepare("UPDATE barang_keluar SET po_number = ?, nama_barang = ?, nama_supplier = ?, jumlah = ?, harga = ?, pengirim = ?, tanggal_keluar = ? WHERE id = ?");
    $stmt->bind_param("sssisssi", 
        $_POST['po_number'], 
        $_POST['nama_barang'], 
        $_POST['nama_supplier'], 
        $_POST['jumlah'], 
        $_POST['harga'], 
        $_POST['pengirim'], 
        $_POST['tanggal_keluar'], 
        $_POST['id']
    );

    if ($stmt->execute()) {
        echo "<script>alert('Data berhasil diperbarui!'); window.location='databarangkeluar.php';</script>";
    } else {
        echo "Gagal memperbarui data: " . $stmt->error;
    }
}
?>
