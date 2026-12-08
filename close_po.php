<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Update status PO menjadi Closed
    $query = "UPDATE po_masuk SET status = 'Closed' WHERE id = '$id'";
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('PO berhasil ditutup!'); window.location.href='dashboard_produksi.php';</script>";
    } else {
        echo "<script>alert('Gagal menutup PO!'); window.history.back();</script>";
    }
}
?>
