<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';
require 'vendor/autoload.php'; // pastikan DomPDF & PhpSpreadsheet sudah terinstall via composer

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$bulan  = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$search = isset($_GET['search']) ? $_GET['search'] : '';
$type   = isset($_GET['type']) ? $_GET['type'] : 'excel';

// Query data
if (!empty($search)) {
    $query = "SELECT * FROM po_masuk 
              WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? 
              AND (po_number LIKE ? OR supplier LIKE ? OR nama_barang LIKE ?) 
              ORDER BY created_at DESC";
    $like = "%" . $search . "%";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("sssss", $bulan, $tahun, $like, $like, $like);
} else {
    $query = "SELECT * FROM po_masuk 
              WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? 
              ORDER BY created_at DESC";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ss", $bulan, $tahun);
}
$stmt->execute();
$result = $stmt->get_result();

// ============= EXPORT EXCEL =============
if ($type == 'excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle("PO Masuk");

    // Header
    $headers = ["No", "PO Number", "Nama Customer", "Nama Barang", "Jumlah", "Tanggal", "Harga", "Status", "Catatan Penolakan"];
    $col = "A";
    foreach ($headers as $header) {
        $sheet->setCellValue($col . "1", $header);
        $col++;
    }

    // Data
    $rowExcel = 2;
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $sheet->setCellValue("A$rowExcel", $no++);
        $sheet->setCellValue("B$rowExcel", $row['po_number']);
        $sheet->setCellValue("C$rowExcel", $row['supplier']);
        $sheet->setCellValue("D$rowExcel", $row['nama_barang']);
        $sheet->setCellValue("E$rowExcel", $row['jumlah']);
        $sheet->setCellValue("F$rowExcel", $row['tanggal']);
        $sheet->setCellValue("G$rowExcel", $row['harga']);
        $sheet->setCellValue("H$rowExcel", $row['status_ppic']);
        $sheet->setCellValue("I$rowExcel", $row['status_ppic'] == 'Tidak Diterima' ? $row['catatan_penolakan'] : "-");
        $rowExcel++;
    }

    // Output
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="PO_Masuk_'.$bulan.'_'.$tahun.'.xlsx"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

// ============= EXPORT PDF =============
elseif ($type == 'pdf') {
    $html = '<h2 style="text-align:center;">Laporan PO Masuk</h2>';
    $html .= '<p>Bulan: '.date("F", mktime(0, 0, 0, $bulan, 1)).' '.$tahun.'</p>';
    $html .= '<table border="1" cellspacing="0" cellpadding="5" width="100%">
                <thead>
                    <tr style="background:#f2f2f2;">
                        <th>No</th>
                        <th>PO Number</th>
                        <th>Nama Customer</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Tanggal</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Catatan Penolakan</th>
                    </tr>
                </thead>
                <tbody>';
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $html .= "<tr>
                    <td>".$no++."</td>
                    <td>{$row['po_number']}</td>
                    <td>{$row['supplier']}</td>
                    <td>{$row['nama_barang']}</td>
                    <td>{$row['jumlah']}</td>
                    <td>{$row['tanggal']}</td>
                    <td>Rp ".number_format($row['harga'],0,',','.')."</td>
                    <td>{$row['status_ppic']}</td>
                    <td>".($row['status_ppic']=='Tidak Diterima' ? $row['catatan_penolakan'] : "-")."</td>
                  </tr>";
    }
    $html .= '</tbody></table>';

    // Tambahkan tanda tangan di bawah tabel
    $html .= '<br><br><br>
              <div style="width:100%; text-align:right; font-size:12pt;">
                  Bogor, '.date("d M Y").'
              </div>
              <br><br><br>
              <div style="width:100%; text-align:right; font-size:12pt;">
                  _________________<br>
                  PPIC Dept
              </div>';

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("PO_Masuk_".$bulan."_".$tahun.".pdf", array("Attachment" => true));
    exit();
}

?>
