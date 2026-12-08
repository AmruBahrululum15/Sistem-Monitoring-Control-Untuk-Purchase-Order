<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
include 'koneksi.php'; // koneksi database

// Atur header agar browser langsung download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Barang_Keluar_Consumable.xls");
header("Pragma: no-cache");
header("Expires: 0");

// Judul Laporan
echo "<h3 style='text-align:center;'>LAPORAN BARANG KELUAR CONSUMABLE</h3>";

// Header Tabel
echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse:collapse; width:100%; text-align:center;'>
        <tr style='font-weight:bold; background:#ddd;'>
            <td>No</td>
            <td>Nama Barang</td>
            <td>Qty</td>
            <td>Satuan</td>
            <td>Tanggal Keluar</td>
        </tr>";

$query = "SELECT * FROM barang_keluar_consumable ORDER BY tanggal_keluar DESC";
$result = mysqli_query($conn, $query);
$no = 1;

while($row = mysqli_fetch_assoc($result)) {
    echo "<tr>
            <td>".$no++."</td>
            <td>".$row['nama_barang']."</td>
            <td>".$row['qty']."</td>
            <td>".$row['satuan']."</td>
            <td>".$row['tanggal_keluar']."</td>
          </tr>";
}

echo "</table>";
?>
