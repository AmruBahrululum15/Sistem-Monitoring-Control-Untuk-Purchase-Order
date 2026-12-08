<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function getTotalAmount($id_pembelian, $conn) {
    $result = mysqli_query($conn, "SELECT SUM(amount) AS total FROM pembelian_detail WHERE id_pembelian = $id_pembelian");
    $data = mysqli_fetch_assoc($result);
    return $data['total'] ?? 0;
}

$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM pembelian WHERE 1=1";
if (!empty($bulan)) $query .= " AND MONTH(tanggal) = '$bulan'";
if (!empty($tahun)) $query .= " AND YEAR(tanggal) = '$tahun'";
if (!empty($search)) $query .= " AND (no_pembelian LIKE '%$search%' OR supplier LIKE '%$search%')";
$query .= " ORDER BY id DESC";
$result = $controlpo->query($query);

// Ambil nama bulan
$namaBulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$periode = (!empty($bulan) && !empty($tahun)) ? "Periode: " . $namaBulan[(int)$bulan] . " $tahun" : "";

$html = '
<style>
    body { font-family: Arial, sans-serif; font-size: 12px; }
    .header { text-align: center; }
    .logo { float: left; width: 80px; }
    .title { text-align: center; margin-bottom: 10px; }
    .periode { text-align: center; margin-bottom: 20px; font-size: 12px; }
    table { border-collapse: collapse; width: 100%; font-size: 12px; }
    th, td { border: 1px solid #000; padding: 6px; }
    th { background-color: #f2f2f2; }
    .total-row td { font-weight: bold; background-color: #eee; }
    .ttd { margin-top: 40px; width: 100%; text-align: right; font-size: 12px; }
</style>

<div class="header">
    
    <h2 style="margin:0;">Rekap Laporan Pembelian</h2>
</div>

<div class="periode">' . $periode . '</div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>No Pembelian</th>
            <th>Tanggal</th>
            <th>Supplier</th>
            <th>Total Amount (Rp)</th>
        </tr>
    </thead>
    <tbody>';

$no = 1;
$grand_total = 0;

while ($row = $result->fetch_assoc()) {
    $total = getTotalAmount($row['id'], $controlpo);
    $grand_total += $total;

    $html .= '
    <tr>
        <td>' . $no++ . '</td>
        <td>' . htmlspecialchars($row['no_pembelian']) . '</td>
        <td>' . htmlspecialchars($row['tanggal']) . '</td>
        <td>' . htmlspecialchars($row['supplier']) . '</td>
        <td align="right">' . number_format($total, 0, ',', '.') . '</td>
    </tr>';
}

$html .= '
    <tr class="total-row">
        <td colspan="4" align="right">Total Keseluruhan</td>
        <td align="right">' . number_format($grand_total, 0, ',', '.') . '</td>
    </tr>
</tbody>
</table>

<div class="ttd">
    <p>Bogor, ' . date('d M Y') . '</p>
    <br><br><br>
    <p><strong>Purchasing Dept</strong></p>
</div>';

// Output PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("laporan_pembelian.pdf", array("Attachment" => false));
?>
