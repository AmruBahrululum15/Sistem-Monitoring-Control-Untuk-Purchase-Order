<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// koneksi
if (isset($mysqli) && $mysqli instanceof mysqli) {
    $conn = $mysqli;
} else {
    $conn = auth_db(false);
    if (!$conn) die("Koneksi gagal: ".mysqli_connect_error());
}

// ambil filter dari URL
$bulan  = isset($_GET['bulan']) ? intval($_GET['bulan']) : intval(date('m'));
$tahun  = isset($_GET['tahun']) ? intval($_GET['tahun']) : intval(date('Y'));
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// query data
$sql = "SELECT * FROM barang_consumable 
        WHERE MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun";
if (!empty($search)) {
    $sql .= " AND nama_barang LIKE '%$search%'";
}
$sql .= " ORDER BY tanggal DESC";
$result = mysqli_query($conn, $sql);

// buat excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$judul = "Laporan Barang Consumable - " . date('F', mktime(0,0,0,$bulan,10)) . " $tahun";

// judul besar
$sheet->setCellValue('A1', $judul);
$sheet->mergeCells('A1:D1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

// header tabel
$sheet->setCellValue('A3', 'No');
$sheet->setCellValue('B3', 'Nama Barang');
$sheet->setCellValue('C3', 'Jumlah');
$sheet->setCellValue('D3', 'Tanggal');

// style header
$sheet->getStyle('A3:D3')->getFont()->setBold(true);
$sheet->getStyle('A3:D3')->getAlignment()->setHorizontal('center');
$sheet->getStyle('A3:D3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

// isi data
$rowNum = 4;
$no = 1;
while ($row = mysqli_fetch_assoc($result)) {
    $sheet->setCellValue('A'.$rowNum, $no++);
    $sheet->setCellValue('B'.$rowNum, $row['nama_barang']);
    $sheet->setCellValue('C'.$rowNum, $row['jumlah']);
    $sheet->setCellValue('D'.$rowNum, $row['tanggal']);

    // border tiap cell
    $sheet->getStyle("A$rowNum:D$rowNum")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
    $rowNum++;
}

// auto width
foreach (range('A','D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// signature
$sheet->setCellValue("C".($rowNum+2), "Mengetahui,");
$sheet->setCellValue("C".($rowNum+3), "Kepala Gudang");
$sheet->setCellValue("C".($rowNum+7), "(___________________)");

// output excel
$filename = "Laporan_Barang_Consumable_{$bulan}_{$tahun}.xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment;filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
