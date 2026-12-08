<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';
require 'vendor/autoload.php';

// Hindari output sebelum TCPDF memproses PDF
ob_start();

// Pastikan ada item yang dipilih
if (!isset($_POST['selected_items'])) {
    die("Tidak ada barang yang dipilih!");
}

// Load TCPDF
require_once('vendor/tecnickcom/tcpdf/tcpdf.php');

// Ambil ID barang yang dipilih
$item_ids = implode(",", $_POST['selected_items']);
$query = "SELECT * FROM barang_keluar WHERE id IN ($item_ids)";
$result = $mysqli->query($query);

if ($result->num_rows == 0) {
    die("Data tidak ditemukan!");
}

// Buat PDF dengan TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Sistem PPIC');
$pdf->SetTitle('Invoice');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);
$pdf->AddPage();

// Header Perusahaan
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'PT. NAMURA TEHNIK SEJAHTERA', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'BUBUT, LAS, TOOLS, STAMPING, DIES, FABRIKASI, EDP', 0, 1, 'L');
$pdf->Cell(0, 6, 'NPWP: 92.373.927.0-403.000', 0, 1, 'L');
$pdf->Ln(5);

// Tanggal dan Invoice No
$tanggalInvoice = date("d F Y");
$invoiceNo = "INV-" . date("Ymd") . "-" . rand(100, 999);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Cicadas, ' . $tanggalInvoice, 0, 1, 'R');
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'Invoice No: ' . $invoiceNo, 0, 1, 'R');
$pdf->Ln(5);

// Header Tabel
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(35, 6, 'PO Number', 1, 0, 'C');
$pdf->Cell(45, 6, 'Customer', 1, 0, 'C');
$pdf->Cell(50, 6, 'Nama Barang', 1, 0, 'C');
$pdf->Cell(20, 6, 'Jumlah', 1, 0, 'C');
$pdf->Cell(40, 6, 'Harga', 1, 1, 'C');

$pdf->SetFont('helvetica', '', 10);
$totalHarga = 0;

// Loop Data Barang
while ($row = $result->fetch_assoc()) {
    $harga = $row['harga'] * $row['jumlah'];
    $totalHarga += $harga;

    $lineHeight = 6;
    $maxHeight = max(
        $pdf->getStringHeight(45, $row['nama_supplier']),
        $pdf->getStringHeight(50, $row['nama_barang']),
        $lineHeight
    );

    $pdf->MultiCell(35, $maxHeight, $row['po_number'], 1, 'L', 0, 0);
    $pdf->MultiCell(45, $maxHeight, $row['nama_supplier'], 1, 'L', 0, 0);
    $pdf->MultiCell(50, $maxHeight, $row['nama_barang'], 1, 'L', 0, 0);
    $pdf->MultiCell(20, $maxHeight, $row['jumlah'], 1, 'C', 0, 0);
    $pdf->MultiCell(40, $maxHeight, 'Rp ' . number_format($harga, 0, ',', '.'), 1, 'R', 0, 1);
}

// Hitung total + PPN 11%
$ppn = $totalHarga * 0.11;
$totalBayar = $totalHarga + $ppn;
$pdf->Ln(5);

// Total Harga
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(100, 6, 'DASAR PENGENAAN PAJAK', 1, 0, 'L');
$pdf->Cell(40, 6, 'Rp ' . number_format($totalHarga, 0, ',', '.'), 1, 1, 'R');

$pdf->Cell(100, 6, 'PPN 11%', 1, 0, 'L');
$pdf->Cell(40, 6, 'Rp ' . number_format($ppn, 0, ',', '.'), 1, 1, 'R');

$pdf->Cell(100, 6, 'TOTAL', 1, 0, 'L');
$pdf->Cell(40, 6, 'Rp ' . number_format($totalBayar, 0, ',', '.'), 1, 1, 'R');
$pdf->Ln(10);

// Alamat Transfer
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(50, 6, 'ALAMAT TRANSFER', 0, 1, 'L');
$pdf->Cell(50, 6, 'ATAS NAMA', 0, 0, 'L');
$pdf->Cell(5, 6, ':', 0, 0, 'L');
$pdf->Cell(120, 6, 'PT. NAMURA TEHNIK SEJAHTERA', 0, 1, 'L');

$pdf->Cell(50, 6, 'BANK', 0, 0, 'L');
$pdf->Cell(5, 6, ':', 0, 0, 'L');
$pdf->Cell(120, 6, 'BCA KCP CILEUNGSI', 0, 1, 'L');

$pdf->Cell(50, 6, 'NO. REKENING', 0, 0, 'L');
$pdf->Cell(5, 6, ':', 0, 0, 'L');
$pdf->Cell(120, 6, '406 3020 233', 0, 1, 'L');

// Tanda Tangan
$pdf->Ln(15);
$pdf->Cell(0, 6, 'JOKO WIDODO', 0, 1, 'R');

ob_end_clean();
$pdf->Output('Invoice_' . $invoiceNo . '.pdf', 'D');
exit();
?>
