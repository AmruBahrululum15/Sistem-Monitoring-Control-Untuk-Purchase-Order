<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = $_POST['id'];
    $status = $_POST['status'];
    $alasan = $_POST['alasan'] ?? null;

    if ($status === "Ditolak" && !$alasan) {
        die("Alasan harus diisi untuk status Ditolak.");
    }

    $query = "UPDATE po_masuk SET status = ?, catatan_penolakan = ? WHERE id = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ssi", $status, $alasan, $id);
    $stmt->execute();

    header("Location: dashboard_ppic.php");
    exit();
}
?>
