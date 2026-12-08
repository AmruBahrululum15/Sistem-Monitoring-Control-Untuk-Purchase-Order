<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

// Hanya role purchasing yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $kode_barang = $_GET['id'];

    // Hapus data barang
    $stmt = $mysqli->prepare("DELETE FROM master_barang WHERE kode_barang = ?");
    $stmt->bind_param("s", $kode_barang);

    if ($stmt->execute()) {
        echo "<script>alert('Barang berhasil dihapus!');window.location='master_barang.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus barang: " . $stmt->error . "');window.location='master_barang.php';</script>";
    }

    $stmt->close();
} else {
    echo "<script>alert('ID Barang tidak ditemukan!');window.location='master_barang.php';</script>";
}
?>
