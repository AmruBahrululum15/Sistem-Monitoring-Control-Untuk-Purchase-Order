<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
ob_start(); // Menangani output agar tidak mengganggu PDF

require 'koneksi.php';
require_once __DIR__ . '/vendor/autoload.php'; // Pastikan path sesuai

date_default_timezone_set('Asia/Jakarta'); // agar tanggal sesuai WIB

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

// Buat PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('System');
$pdf->SetTitle('Data Barang Keluar');
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 10);

// Header laporan dengan keterangan filter
$judul = 'Data Barang Keluar';
if ($bulan || $tahun) {
    $namaBulan = $bulan ? date('F', mktime(0, 0, 0, $bulan, 1)) : '';
    $judul .= ' - ' . trim($namaBulan . ' ' . $tahun);
}

$html = '<h2 style="text-align:center;">' . $judul . '</h2>';
$html .= '<table border="1" cellpadding="5">
            <tr style="background-color:#f2f2f2; font-weight:bold;">
                <th>NO PO</th>
                <th>Nama Barang</th>
                <th>Supplier</th>
                <th>Jumlah</th>
                <th>Tanggal Keluar</th>
                <th>Harga</th>
                <th>Pengirim</th>
            </tr>';

// Isi tabel
while ($data = $result->fetch_assoc()) {
    $harga = 'Rp ' . number_format($data['harga'], 0, ',', '.'); // Format Rp dan ribuan
    $html .= "<tr>
                <td>{$data['po_number']}</td>
                <td>{$data['nama_barang']}</td>
                <td>{$data['nama_supplier']}</td>
                <td>{$data['jumlah']}</td>
                <td>{$data['tanggal_keluar']}</td>
                <td>{$harga}</td>
                <td>{$data['pengirim']}</td>
              </tr>";
}

$html .= '</table>';

// ===== Tambahan: Tanggal & TTD PPIC Dept (rata kanan) =====
$kota = 'Bogor';
$tanggalCetak = date('d M Y'); // contoh: 26 Aug 2025
$html .= '
    <table border="0" cellpadding="5" cellspacing="0" style="width:100%; margin-top:25px;">
        <tr>
            <td style="width:60%;"></td>
            <td style="width:40%; text-align:center;">
                ' . $kota . ', ' . $tanggalCetak . '<br><br><br><br>
                _________________________<br>
                PPIC Dept
            </td>
        </tr>
    </table>
';
// ===== Akhir tambahan =====

// Tambahkan ke PDF
$pdf->writeHTML($html, true, false, true, false, '');

ob_end_clean(); // Pastikan tidak ada output lain sebelum file dikirim
$pdf->Output('barang_keluar_' . ($bulan ?: 'all') . "_" . ($tahun ?: 'all') . '.pdf', 'D');
exit;
?>
