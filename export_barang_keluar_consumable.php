<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require('fpdf/fpdf.php');
include 'koneksi.php'; // sesuaikan dengan file koneksi database kamu

// Query data barang keluar consumable
$query = "SELECT * FROM barang_keluar_consumable ORDER BY tanggal_keluar DESC";
$result = mysqli_query($conn, $query);

// Buat class untuk custom header & footer
class PDF extends FPDF {
    function Header() {
        // Judul Laporan
        $this->SetFont('Arial','B',14);
        $this->Cell(0,7,'LAPORAN BARANG KELUAR CONSUMABLE',0,1,'C');
        $this->Ln(5);

        // Header tabel
        $this->SetFont('Arial','B',10);
        $this->Cell(10,10,'No',1,0,'C');
        $this->Cell(60,10,'Nama Barang',1,0,'C');
        $this->Cell(20,10,'Qty',1,0,'C');
        $this->Cell(25,10,'Satuan',1,0,'C');
        $this->Cell(35,10,'Tanggal Keluar',1,1,'C');
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Halaman '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

// Inisialisasi PDF
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','',10);

// Isi data
$no = 1;
while($row = mysqli_fetch_assoc($result)) {
    $pdf->Cell(10,10,$no++,1,0,'C'); // No
    $pdf->Cell(60,10,$row['nama_barang'],1,0,'L'); // Nama Barang
    $pdf->Cell(20,10,$row['qty'],1,0,'C'); // Qty
    $pdf->Cell(25,10,$row['satuan'],1,0,'C'); // Satuan
    $pdf->Cell(35,10,$row['tanggal_keluar'],1,1,'C'); // Tanggal Keluar
}

// Output PDF
$pdf->Output('D', 'Laporan_Barang_Keluar_Consumable.pdf');
?>
