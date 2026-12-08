<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
include 'koneksi.php';

$id = $_GET['id'];
$query = "DELETE FROM barang_keluar WHERE id = $id";

if (mysqli_query($conn, $query)) {
    header("Location: barangkeluar.php");
    exit();
} else {
    echo "Error: " . mysqli_error($conn);
}
?>
