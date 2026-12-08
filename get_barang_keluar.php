<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
header('Content-Type: application/json');

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// Query dasar
$query = "SELECT id, po_number, nama_barang, jumlah, nama_supplier, harga, tanggal_keluar FROM barang_keluar";

// Tambahkan filter jika bulan atau tahun dipilih
$where = [];
if ($bulan) {
    $where[] = "MONTH(tanggal_keluar) = '$bulan'";
}
if ($tahun) {
    $where[] = "YEAR(tanggal_keluar) = '$tahun'";
}

if (!empty($where)) {
    $query .= " WHERE " . implode(" AND ", $where);
}

$query .= " ORDER BY tanggal_keluar DESC";
$result = $mysqli->query($query);

$barang_keluar = [];
while ($row = $result->fetch_assoc()) {
    $barang_keluar[] = $row;
}

echo json_encode($barang_keluar);
?>
