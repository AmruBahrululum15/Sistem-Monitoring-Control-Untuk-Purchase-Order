<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']); // Pastikan ID adalah angka
    $status = 'Closed';

    // Update status di database
    $query = "UPDATE po_masuk SET status = ? WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("si", $status, $id);

    if ($stmt->execute()) {
        // Hitung ulang notifikasi PO baru
        $notifQuery = "SELECT COUNT(*) AS new_po FROM po_masuk 
                       WHERE DATE(tanggal) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                       AND status = 'Open'";
        $notifResult = $mysqli->query($notifQuery);
        $notifCount = $notifResult->fetch_assoc()['new_po'];

        // Simpan jumlah notifikasi ke sesi agar bisa langsung diperbarui di dashboard
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        $_SESSION['notifCount'] = $notifCount;

        // Redirect kembali ke dashboard
        header("Location: dashboard_produksi.php?status=updated");
        exit();
    } else {
        echo "<script>alert('Gagal memperbarui status!'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('Permintaan tidak valid!'); window.history.back();</script>";
}
?>
