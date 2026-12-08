<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
ob_start();
require 'koneksi.php';
require_once __DIR__ . '/vendor/autoload.php';

date_default_timezone_set('Asia/Jakarta');

// Ambil filter bulan & tahun dari URL
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';

$namaBulan = $bulan ? date('F', mktime(0, 0, 0, $bulan, 1)) : 'Semua Bulan';

// Query sama seperti dashboard_ppic2.php
$query = "
    SELECT 
        pm.po_number,
        pm.supplier AS customer,
        pm.nama_barang,
        SUM(pm.jumlah) AS jumlah_po,
        IFNULL(SUM(bk.jumlah), 0) AS jumlah_keluar,
        (SUM(pm.jumlah) - IFNULL(SUM(bk.jumlah),0)) AS selisih,
        CASE 
            WHEN SUM(pm.jumlah) <= IFNULL(SUM(bk.jumlah),0) THEN 'Selesai'
            ELSE 'Belum Selesai'
        END AS status_po
    FROM po_masuk pm
    LEFT JOIN barang_keluar bk 
        ON pm.po_number = bk.po_number 
        AND pm.nama_barang = bk.nama_barang
        AND MONTH(bk.tanggal_keluar) = '$bulan'
        AND YEAR(bk.tanggal_keluar) = '$tahun'
    WHERE MONTH(pm.tanggal) = '$bulan' AND YEAR(pm.tanggal) = '$tahun'
    GROUP BY pm.po_number, pm.nama_barang, pm.supplier
    ORDER BY pm.po_number DESC
";

$result = $mysqli->query($query);

// Inisialisasi TCPDF
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('PPIC Dept');
$pdf->SetTitle('Laporan Status PO');
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 10);

// ===== Header Laporan =====
$html = '
<h2 style="text-align:center; margin-bottom:5px;">LAPORAN STATUS PURCHASE ORDER (PO)</h2>
<p style="text-align:center; font-size:11px; margin-top:-5px;">
Periode: <b>' . $namaBulan . ' ' . $tahun . '</b>
</p>
<br>
';

// ===== Styling agar kolom sejajar =====
$html .= '
<style>
    table {
        border-collapse: collapse;
        width: 100%;
    }
    th {
        background-color: #f2f2f2;
        font-weight: bold;
        text-align: center;
        vertical-align: middle;
        border: 1px solid #000;
        padding: 6px;
    }
    td {
        border: 1px solid #000;
        vertical-align: middle;
        padding: 5px;
    }
</style>
';

// ===== Header Tabel =====
$html .= '
<table cellspacing="0" cellpadding="5">
    <thead>
        <tr>
            <th width="15%">No PO</th>
            <th width="23%">Customer</th>
            <th width="22%">Nama Barang</th>
            <th width="10%">Jumlah PO</th>
            <th width="10%">Jumlah Keluar</th>
            <th width="10%">Selisih</th>
            <th width="10%">Status</th>
        </tr>
    </thead>
    <tbody>
';

// ===== Isi Data =====
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $statusColor = ($row['status_po'] == 'Selesai') ? 'green' : 'red';
        $selisihText = ($row['selisih'] > 0)
            ? '<span style="color:red;">' . $row['selisih'] . '</span>'
            : '<span style="color:green;">0</span>';

        $html .= '
        <tr>
            <td style="text-align:center;">' . htmlspecialchars($row['po_number']) . '</td>
            <td>' . htmlspecialchars($row['customer']) . '</td>
            <td>' . htmlspecialchars($row['nama_barang']) . '</td>
            <td style="text-align:center;">' . $row['jumlah_po'] . '</td>
            <td style="text-align:center;">' . $row['jumlah_keluar'] . '</td>
            <td style="text-align:center;">' . $selisihText . '</td>
            <td style="text-align:center; color:' . $statusColor . '; font-weight:bold;">' . $row['status_po'] . '</td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="7" style="text-align:center;">Tidak ada data untuk periode ini.</td></tr>';
}

$html .= '
    </tbody>
</table>
';

// ===== Footer TTD (tanpa kolom) =====
$kota = 'Bogor';
$tanggalCetak = date('d M Y');
$html .= '
<br><br><br>
<p style="text-align:right; margin-right:60px;">
' . $kota . ', ' . $tanggalCetak . '<br><br><br><br>
<u>PPIC Dept</u>
</p>
';

// Tulis ke PDF
$pdf->writeHTML($html, true, false, true, false, '');
ob_end_clean();

// Output PDF
$pdf->Output('status_po_' . ($bulan ?: 'all') . "_" . ($tahun ?: 'all') . '.pdf', 'D');
exit;
?>
