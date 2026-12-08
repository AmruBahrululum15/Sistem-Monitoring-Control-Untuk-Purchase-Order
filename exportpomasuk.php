<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Cek hak akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/layouts/po-filters.php';
$filters = po_filters();
$bulan = $filters['bulan'];
$tahun = $filters['tahun'];
[$where, $parameters] = po_where($filters);
if (auth_input('status_ppic', $_GET) === 'Diterima') {
    $where .= ' AND status_ppic = ?';
    $parameters[] = 'Diterima';
}
$po_masuk = $mysqli->execute_query("SELECT * FROM po_masuk WHERE $where ORDER BY tanggal ASC", $parameters);

// Judul laporan sesuai filter
$judul_laporan = "Laporan Data PO Masuk";
if (!empty($bulan) && !empty($tahun)) {
    $judul_laporan .= " - " . date('F', mktime(0, 0, 0, $bulan, 10)) . " " . $tahun;
}

// Export jika diminta
if (isset($_GET['type'])) {
    $type = $_GET['type'];

    if ($type == 'excel') {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Judul laporan di Excel
        $sheet->setCellValue('A1', $judul_laporan);
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getRowDimension('1')->setRowHeight(25);

        // Header tabel
        $headers = ['ID', 'PO Number', 'Nama Customer', 'Nama Barang', 'Jumlah', 'Tanggal', 'Harga'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '2', $header);
            $col++;
        }

        $row = 3;
        $no = 1;
        $result = $po_masuk;
        while ($data = $result->fetch_assoc()) {
            $sheet->setCellValue("A$row", $no++); // ID jadi nomor urut
            $sheet->setCellValueExplicit("B$row", $data['po_number'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C$row", $data['supplier'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D$row", $data['nama_barang'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("E$row", $data['jumlah']);
            $sheet->setCellValue("F$row", Date::PHPToExcel(strtotime($data['tanggal'])));
            $sheet->getStyle("F$row")->getNumberFormat()->setFormatCode('dd-mm-yyyy');
            $sheet->setCellValue("G$row", $data['harga']);
            $sheet->getStyle("G$row")->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="PO_Masuk.xlsx"');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit();

    } elseif ($type == 'pdf') {
        ob_start();
        require_once('vendor/tecnickcom/tcpdf/tcpdf.php');
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->AddPage();

        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, $judul_laporan, 0, 1, 'C');
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', '', 10);

        $tbl = '<table border="1" cellpadding="5">
            <thead>
                <tr>
                    <th>No</th>
                    <th>PO Number</th>
                    <th>Customer</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal</th>
                    <th>Harga</th>
                </tr>
            </thead>
            <tbody>';

        $no = 1;
        $result = $po_masuk;
        while ($data = $result->fetch_assoc()) {
            $tbl .= '<tr>
                <td>' . $no++ . '</td>
                <td>' . auth_e($data['po_number']) . '</td>
                <td>' . auth_e($data['supplier']) . '</td>
                <td>' . auth_e($data['nama_barang']) . '</td>
                <td>' . $data['jumlah'] . '</td>
                <td>' . date('d-m-Y', strtotime($data['tanggal'])) . '</td>
                <td>Rp ' . number_format($data['harga'], 0, ',', '.') . '</td>
            </tr>';
        }

        $tbl .= '</tbody></table><br><br>';
        $tbl .= '<table>
            <tr>
                <td width="60%"></td>
                <td align="center">Bogor, ' . date('d F Y') . '<br><br><br><br><strong>Purchasing Dept</strong></td>
            </tr>
        </table>';

        $pdf->writeHTML($tbl, true, false, false, false, '');
        ob_end_clean();
        $pdf->Output('PO_Masuk.pdf', 'D');
        exit();
    }

    // Redirect jika tipe salah
    header("Location: datapomasuk.php");
    exit();
}
auth_redirect('datapomasuk.php');
