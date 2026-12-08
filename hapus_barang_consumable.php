<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
// hapus_barang_consumable.php
require 'koneksi.php';

// fallback koneksi seperti di edit file
if (isset($mysqli) && $mysqli instanceof mysqli) {
    $conn = $mysqli;
} elseif (isset($conn) && $conn instanceof mysqli) {
    // ok
} else {
    $conn = auth_db(false);
    if (!$conn) {
        die("Koneksi database gagal: " . mysqli_connect_error());
    }
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = intval($_GET['id']);

$stmt = mysqli_prepare($conn, "DELETE FROM barang_consumable WHERE id = ?");
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, 'i', $id);
if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: index.php"); // ganti kalau perlu
    exit;
} else {
    $err = "Hapus gagal: " . mysqli_error($conn);
    mysqli_stmt_close($stmt);
    die($err);
}
