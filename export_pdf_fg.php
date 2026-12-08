<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require_once __DIR__ . '/vendor/autoload.php';
require 'koneksi.php';

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Data Barang Finish Good');

// Margin aman
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 15);

$pdf->AddPage();
$pdf->SetFont('helvetica', '', 9);

// --- Filter Bulan & Tahun ---
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';

// Judul
$html = '<h2 align="center">Data Barang Finish Good</h2>';

// Info filter
if ($bulan != '' || $tahun != '') {
    $namaBulan = $bulan ? date('F', mktime(0,0,0,$bulan,10)) : 'Semua Bulan';
    $namaTahun = $tahun ? $tahun : 'Semua Tahun';
    $html .= '<p><b>Periode:</b> ' . $namaBulan . ' - ' . $namaTahun . '</p>';
} else {
    $html .= '<p><b>Periode:</b> Semua Data</p>';
}

// ✅ TOTAL WIDTH = 100%
$html .= '
<table border="1" cellpadding="5">
    <tr style="background-color:#f2f2f2;">
        <th width="6%" align="center"><b>No</b></th>
        <th width="18%" align="center"><b>No PO</b></th>
        <th width="22%" align="center"><b>Nama Barang</b></th>
        <th width="22%" align="center"><b>Nama Customer</b></th>
        <th width="12%" align="center"><b>Jumlah</b></th>
        <th width="20%" align="center"><b>Tanggal</b></th>
    </tr>
';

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

$no = 1;
while ($row = $result->fetch_assoc()) {
    $html .= '
    <tr>
        <td width="6%" align="center">' . $no++ . '</td>
        <td width="18%">' . htmlspecialchars($row['no_po']) . '</td>
        <td width="22%">' . htmlspecialchars($row['nama_barang']) . '</td>
        <td width="22%">' . htmlspecialchars($row['nama_supplier']) . '</td>
        <td width="12%" align="center">' . htmlspecialchars($row['jumlah']) . '</td>
        <td width="20%" align="center">' . date('d-m-Y', strtotime($row['tanggal'])) . '</td>
    </tr>';
}

$html .= '</table>';

// Cetak tabel
$pdf->writeHTML($html, true, false, true, false, '');

// Spasi
$pdf->Ln(10);

// Tanda tangan
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 10, 'Bogor, ' . date("d M Y"), 0, 1, 'R');
$pdf->Ln(15);
$pdf->Cell(0, 10, '_________________________', 0, 1, 'R');
$pdf->Cell(0, 10, 'Gudang Dept', 0, 0, 'R');

// Bersihkan buffer
ob_clean();

// Output
$pdf->Output('barang_finish_good.pdf', 'D');
?>
