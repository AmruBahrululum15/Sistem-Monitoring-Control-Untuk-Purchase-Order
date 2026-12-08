<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=barang_finish_good.xls");

require 'koneksi.php';

// --- Filter Bulan & Tahun ---
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// Query dengan filter
$query = "SELECT * FROM barang_finish_good WHERE 1=1";
if ($bulan != '') {
    $query .= " AND MONTH(tanggal) = '$bulan'";
}
if ($tahun != '') {
    $query .= " AND YEAR(tanggal) = '$tahun'";
}
$query .= " ORDER BY tanggal DESC";

$result = $mysqli->query($query);

// Header kolom
echo "No\tNo PO \tNama Barang\tNama Customer\tJumlah\tTanggal\n";

// Data dengan nomor urut
$no = 1;
while ($row = $result->fetch_assoc()) {
    echo $no++ . "\t" 
        . $row['no_po'] . "\t" 
        . $row['nama_barang'] . "\t" 
        . $row['nama_supplier'] . "\t" 
        . $row['jumlah'] . "\t" 
        . $row['tanggal'] . "\n";
}
?>
