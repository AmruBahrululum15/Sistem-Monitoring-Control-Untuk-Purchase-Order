<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

if ($_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'];
$stmt = $mysqli->prepare("DELETE FROM po_masuk WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['success'] = "PO berhasil dihapus!";
} else {
    $_SESSION['error'] = "Error: " . $stmt->error;
}

header("Location: datapomasuk.php");
exit();
?>