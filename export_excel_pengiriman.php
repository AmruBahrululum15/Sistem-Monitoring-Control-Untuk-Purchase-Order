<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';
require 'vendor/autoload.php'; // Pastikan PHPSpreadsheet sudah diinstal

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$query = "SELECT * FROM barang_pengiriman 
          WHERE MONTH(tanggal) = '$bulan' 
          AND YEAR(tanggal) = '$tahun'
          ORDER BY tanggal DESC";
$result = $mysqli->query($query);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Barang Pengiriman");

// Header kolom
$sheet->setCellValue('A1', 'ID');
$sheet->setCellValue('B1', 'Nama Barang');
$sheet->setCellValue('C1', 'Nama Customer');
$sheet->setCellValue('D1', 'Jumlah');
$sheet->setCellValue('E1', 'Tanggal');
$sheet->setCellValue('F1', 'Pengirim');

// Isi data
$row = 2;
while ($data = $result->fetch_assoc()) {
    $sheet->setCellValue('A' . $row, $data['id']);
    $sheet->setCellValue('B' . $row, $data['nama_barang']);
    $sheet->setCellValue('C' . $row, $data['nama_supplier']);
    $sheet->setCellValue('D' . $row, $data['jumlah']);
    $sheet->setCellValue('E' . $row, $data['tanggal']);
    $sheet->setCellValue('F' . $row, $data['pengirim']);
    $row++;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Barang_Pengiriman.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
?>
