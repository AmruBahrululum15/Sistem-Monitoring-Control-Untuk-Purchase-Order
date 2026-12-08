<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require('fpdf/fpdf.php');
include 'koneksi.php';

// ambil filter
$bulan  = isset($_GET['bulan']) ? intval($_GET['bulan']) : 0;
$tahun  = isset($_GET['tahun']) ? intval($_GET['tahun']) : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($mysqli, $_GET['search']) : '';

$sql = "SELECT * FROM barang_consumable_keluar WHERE 1=1";
if ($bulan > 0) {
    $sql .= " AND MONTH(tanggal)=$bulan";
}
if ($tahun > 0) {
    $sql .= " AND YEAR(tanggal)=$tahun";
}
if (!empty($search)) {
    $sql .= " AND nama_barang LIKE '%$search%'";
}
$sql .= " ORDER BY tanggal DESC";
$result = mysqli_query($mysqli, $sql);

// buat pdf
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();

// judul
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,'Laporan Barang Keluar Consumable',0,1,'C');
$pdf->Ln(5);

// periode tampil
$pdf->SetFont('Arial','',11);
$periode = "Periode: ";
if ($bulan > 0 && $tahun > 0) {
    $periode .= date('F', mktime(0,0,0,$bulan,10))." $tahun";
} elseif ($tahun > 0) {
    $periode .= "Tahun $tahun";
} else {
    $periode .= "Semua";
}
$pdf->Cell(0,8,$periode,0,1,'C');
$pdf->Ln(5);

// header tabel
$pdf->SetFont('Arial','B',10);
$pdf->Cell(10,8,'No',1,0,'C');
$pdf->Cell(60,8,'Nama Barang',1,0,'C');
$pdf->Cell(35,8,'PIC',1,0,'C');
$pdf->Cell(25,8,'Jumlah',1,0,'C');
$pdf->Cell(40,8,'Tanggal',1,1,'C');

// isi tabel
$pdf->SetFont('Arial','',10);
$no=1;
while($row=mysqli_fetch_assoc($result)){
    $pdf->Cell(10,8,$no++,1,0,'C');
    $pdf->Cell(60,8,$row['nama_barang'],1,0,'L');
    $pdf->Cell(35,8,$row['pic'],1,0,'L');
    $pdf->Cell(25,8,$row['jumlah'],1,0,'C');
    $pdf->Cell(40,8,date('d-m-Y',strtotime($row['tanggal'])),1,1,'C');
}

// tanda tangan
$pdf->Ln(15);
$pdf->Cell(120);
$pdf->Cell(0,6,'Bogor, '.date('d M Y'),0,1,'L');
$pdf->Cell(120);

$pdf->Ln(20); // jarak sebelum garis tanda tangan
$pdf->Cell(120);
$pdf->Cell(0,6,'(_____________________)',0,1,'L');
$pdf->Cell(120);
$pdf->Cell(8,6,'Gudang Dept',0,1,'L'); // <== teks ini muncul tepat di bawah garis

$pdf->Output('I','Laporan_Barang_Keluar_Consumable.pdf');
?>
