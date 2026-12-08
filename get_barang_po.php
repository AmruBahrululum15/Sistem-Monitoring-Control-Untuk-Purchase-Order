<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$po = $_GET['po'] ?? '';

$stmt = $mysqli->prepare("
    SELECT DISTINCT nama_barang 
    FROM barang_keluar 
    WHERE po_number = ?
    ORDER BY nama_barang ASC
");

$stmt->bind_param("s", $po);
$stmt->execute();
$result = $stmt->get_result();

$barang = [];
while ($row = $result->fetch_assoc()) {
    $barang[] = $row['nama_barang'];
}

echo json_encode($barang);
