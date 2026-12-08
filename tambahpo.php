<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

// Pastikan user adalah PPIC
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

// Periksa apakah data dikirim melalui POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $po_number = $mysqli->real_escape_string($_POST['po_number']);
    $supplier = $mysqli->real_escape_string($_POST['supplier']);
    $nama_barang = $mysqli->real_escape_string($_POST['nama_barang']);
    $jumlah = (int) $_POST['jumlah'];
    $tanggal = $mysqli->real_escape_string($_POST['tanggal']);
    $harga = (int) $_POST['harga'];

    // Query untuk menambahkan data ke database
    $query = "INSERT INTO po_masuk (po_number, supplier, nama_barang, jumlah, tanggal, harga) 
              VALUES ('$po_number', '$supplier', '$nama_barang', '$jumlah', '$tanggal', '$harga')";

    if ($mysqli->query($query)) {
        $_SESSION['success'] = "Data PO berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan data PO: " . $mysqli->error;
    }

    header("Location: datapomasuk.php");
    exit();
} else {
    header("Location: datapomasuk.php");
    exit();
}
?>
