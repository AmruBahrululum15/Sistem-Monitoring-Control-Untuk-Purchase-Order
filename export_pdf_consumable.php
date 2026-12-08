<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require('fpdf/fpdf.php');
include 'koneksi.php';

// Ambil filter dari URL
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : 0;
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : intval(date('Y'));
$search = isset($_GET['search']) ? mysqli_real_escape_string($mysqli, $_GET['search']) : '';

// Query dasar
$query = "SELECT * FROM barang_consumable WHERE YEAR(tanggal) = '$tahun'";

// Jika bulan dipilih selain 0, tambahkan filter bulan
if ($bulan > 0) {
    $query .= " AND MONTH(tanggal) = '$bulan'";
}

// Tambah filter pencarian jika ada
if (!empty($search)) {
    $query .= " AND nama_barang LIKE '%$search%'";
}

$query .= " ORDER BY tanggal DESC";
$result = mysqli_query($mysqli, $query);

$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();

// Judul laporan
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,'Laporan Barang Consumable',0,1,'C');
$pdf->Ln(3);

// Tampilkan periode filter
$pdf->SetFont('Arial','',11);
if ($bulan == 0) {
    $periode = "Periode: Semua Bulan $tahun";
} else {
    $nama_bulan = date('F', mktime(0, 0, 0, $bulan, 10));
    $periode = "Periode: $nama_bulan $tahun";
}
$pdf->Cell(0,8,$periode,0,1,'C');
$pdf->Ln(3);

// Header tabel
$pdf->SetFont('Arial','B',11);
$pdf->Cell(10,8,'No',1,0,'C');
$pdf->Cell(90,8,'Nama Barang',1,0,'C');
$pdf->Cell(30,8,'Jumlah',1,0,'C');
$pdf->Cell(60,8,'Tanggal',1,1,'C');

// Isi tabel
$pdf->SetFont('Arial','',10);
$no=1;
while($row = mysqli_fetch_assoc($result)){
    $pdf->Cell(10,8,$no++,1,0,'C');
    $pdf->Cell(90,8,$row['nama_barang'],1,0,'L');
    $pdf->Cell(30,8,$row['jumlah'],1,0,'C');
    $pdf->Cell(60,8,date('d-m-Y',strtotime($row['tanggal'])),1,1,'C');
}

// Spasi sebelum tanda tangan
$pdf->Ln(20);

// Tanda tangan kanan bawah
$pdf->SetFont('Arial','',11);
$pdf->Cell(120); 
$pdf->Cell(0,6,'Bogor, '.date('d M Y'),0,1,'L');
$pdf->Cell(120);
$pdf->Cell(0,6,'',0,1,'L');
$pdf->Cell(120);
$pdf->Cell(0,6,'(_____________________)',0,1,'L');
$pdf->Cell(120);
$pdf->Cell(0,8,'Gudang Dept',0,3,'L');

$pdf->Output('I','Laporan_Barang_Consumable.pdf');
?>
