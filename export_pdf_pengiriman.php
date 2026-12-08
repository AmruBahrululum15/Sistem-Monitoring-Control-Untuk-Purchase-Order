<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php  
require 'koneksi.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$query = "SELECT * FROM barang_pengiriman 
          WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
          ORDER BY tanggal DESC";
$result = $mysqli->query($query);

// Nama bulan
$namaBulan = date('F', mktime(0, 0, 0, $bulan, 10));
$bulanIndonesia = [
    'January'=>'Januari','February'=>'Februari','March'=>'Maret','April'=>'April',
    'May'=>'Mei','June'=>'Juni','July'=>'Juli','August'=>'Agustus',
    'September'=>'September','October'=>'Oktober','November'=>'November','December'=>'Desember'
];
$namaBulan = $bulanIndonesia[$namaBulan];

// HTML untuk PDF
$html = '<h3 style="text-align:center;">Laporan Barang Pengiriman - Bulan ' . $namaBulan . ' ' . $tahun . '</h3>';
$html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">
<thead><tr>
<th>No</th><th>Nama Barang</th><th>Nama Customer</th><th>Jumlah</th><th>Tanggal</th><th>Pengirim</th>
</tr></thead><tbody>';

$no = 1;
while ($row = $result->fetch_assoc()) {
    $html .= '<tr>
        <td>' . $no++ . '</td>
        <td>' . $row['nama_barang'] . '</td>
        <td>' . $row['nama_supplier'] . '</td>
        <td>' . $row['jumlah'] . '</td>
        <td>' . $row['tanggal'] . '</td>
        <td>' . $row['pengirim'] . '</td>
    </tr>';
}
$html .= '</tbody></table>';

// Tambahkan tanda tangan
$html .= '<br><br>
<div style="width:100%; text-align:right; margin-top:50px;">
    Bogor, ' . date("d") . ' ' . $namaBulan . ' ' . $tahun . '<br><br><br><br>
    <strong><u>(_________________)</u></strong><br>
Kepala Gudang Dept
</div>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("Laporan_Pengiriman_{$namaBulan}_{$tahun}.pdf");
exit;
?>
