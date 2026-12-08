<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';
require 'vendor/autoload.php'; // Library PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Ambil parameter bulan & tahun
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';

// Query data berdasarkan filter
$query = "SELECT * FROM barang_keluar WHERE 1=1";
if ($bulan) {
    $query .= " AND MONTH(tanggal_keluar) = '$bulan'";
}
if ($tahun) {
    $query .= " AND YEAR(tanggal_keluar) = '$tahun'";
}

$result = $mysqli->query($query);

// Buat file Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue('A1', 'NO PO');
$sheet->setCellValue('B1', 'Nama Barang');
$sheet->setCellValue('C1', 'Supplier');
$sheet->setCellValue('D1', 'Jumlah');
$sheet->setCellValue('E1', 'Tanggal Keluar');
$sheet->setCellValue('F1', 'Harga');
$sheet->setCellValue('G1', 'Pengirim');

$row = 2;
while ($data = $result->fetch_assoc()) {
    $sheet->setCellValue('A' . $row, $data['po_number']);
    $sheet->setCellValue('B' . $row, $data['nama_barang']);
    $sheet->setCellValue('C' . $row, $data['nama_supplier']);
    $sheet->setCellValue('D' . $row, $data['jumlah']);
    $sheet->setCellValue('E' . $row, $data['tanggal_keluar']);
    $sheet->setCellValue('F' . $row, $data['harga']);
    $sheet->setCellValue('G' . $row, $data['pengirim']);
    $row++;
}

// Simpan file
$writer = new Xlsx($spreadsheet);
$filename = "barang_keluar_" . ($bulan ?: 'all') . "_" . ($tahun ?: 'all') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
$writer->save('php://output');
exit;
