<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
require('fpdf/fpdf.php');
require('function.php');

// Koneksi ke database
$conn = auth_db(false);

if (!isset($_GET['no']) || empty($_GET['no'])) {
    die("No pembelian tidak ditemukan.");
}

$no_pembelian = $_GET['no'];

// Ambil data header pembelian berdasarkan no_pembelian
$stmt = $conn->prepare("SELECT * FROM pembelian WHERE no_pembelian = ?");
$stmt->bind_param("s", $no_pembelian);
$stmt->execute();
$result = $stmt->get_result();
$header = $result->fetch_assoc();

if (!$header) {
    die("Data pembelian dengan nomor '$no_pembelian' tidak ditemukan.");
}

// Ambil id pembelian untuk digunakan pada tabel pembelian_detail
$id_pembelian = $header['id'];

// Ambil data detail pembelian berdasarkan id_pembelian
$stmt_detail = $conn->prepare("SELECT * FROM pembelian_detail WHERE id_pembelian = ?");
$stmt_detail->bind_param("i", $id_pembelian);
$stmt_detail->execute();
$detail_result = $stmt_detail->get_result();

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// Logo dan Judul
$pdf->Image('logonamura.png', 160, 2, 40); // Logo lebih atas (Y=0)
$pdf->SetY(12); // Geser ke bawah sedikit agar teks tidak menabrak logo

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'PURCHASE ORDER', 0, 1, 'L');


// Header PO
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(100, 5, 'SUPPLIER', 0, 0);
$pdf->Cell(90, 5, 'SHIP TO', 0, 1);

// Nama Supplier dan Ship To
$pdf->Cell(100, 5, $header['supplier'], 0, 0);
$pdf->Cell(90, 5, $header['ship_to'], 0, 1);

// Alamat Supplier
$pdf->SetFont('Arial', '', 9);
$pdf->MultiCell(100, 5, $header['alamat_supplier'], 0);

// Posisi alamat Ship To agar sejajar dengan alamat Supplier
$y_after_supplier = $pdf->GetY();
$pdf->SetXY(110, $y_after_supplier - (count(explode("\n", $header['alamat_supplier'])) * 5)); 
$pdf->MultiCell(90, 5, $header['alamat_shipto'], 0);

// Info PO
$pdf->Ln(10);
$pdf->Cell(40, 5, 'P.O. NO.', 0, 0);
$pdf->Cell(60, 5, $header['no_pembelian'], 0, 0);
$pdf->Cell(40, 5, 'PAYMENT TERM', 0, 0);
$pdf->Cell(50, 5, $header['payment_term'], 0, 1);

$pdf->Cell(40, 5, 'DATE', 0, 0);
$pdf->Cell(60, 5, $header['tanggal'], 0, 0);
$pdf->Cell(40, 5, 'DELIVERY DATE', 0, 0);
$pdf->Cell(50, 5, $header['delivery_date'], 0, 1);

$pdf->Cell(40, 5, 'REQUISITION NO', 0, 0);
$pdf->Cell(60, 5, $header['requisition_no'], 0, 0);
$pdf->Cell(40, 5, 'CURRENCY', 0, 0);
$pdf->Cell(50, 5, $header['currency'], 0, 1);

// Table Header
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(10, 7, 'NO', 1);
$pdf->Cell(30, 7, 'ITEM ID', 1);
$pdf->Cell(60, 7, 'DESCRIPTION', 1);
$pdf->Cell(15, 7, 'UNIT', 1);
$pdf->Cell(20, 7, 'QTY', 1);
$pdf->Cell(25, 7, 'UNIT PRICE', 1);
$pdf->Cell(30, 7, 'AMOUNT', 1);
$pdf->Ln();

$pdf->SetFont('Arial', '', 10);
$no = 1;
$subtotal = 0;
while ($row = $detail_result->fetch_assoc()) {
    $amount = $row['amount'];
    $subtotal += $amount;

    $pdf->Cell(10, 6, $no++, 1);
    $pdf->Cell(30, 6, $row['item_id'], 1);
    $pdf->Cell(60, 6, $row['description'], 1);
    $pdf->Cell(15, 6, $row['unit'], 1);
    $pdf->Cell(20, 6, $row['quantity'], 1, 0, 'R');
    $pdf->Cell(25, 6, number_format($row['unit_price'], 0, ',', '.'), 1, 0, 'R');
    $pdf->Cell(30, 6, number_format($amount, 0, ',', '.'), 1, 0, 'R');
    $pdf->Ln();
}

// Total
$vat = $subtotal * 0.11;
$total = $subtotal + $vat;
$pdf->Cell(160, 7, 'SUBTOTAL', 1);
$pdf->Cell(30, 7, number_format($subtotal, 0, ',', '.'), 1, 1, 'R');
$pdf->Cell(160, 7, 'VAT 11%', 1);
$pdf->Cell(30, 7, number_format($vat, 0, ',', '.'), 1, 1, 'R');
$pdf->Cell(160, 7, 'TOTAL', 1);
$pdf->Cell(30, 7, number_format($total, 0, ',', '.'), 1, 1, 'R');

// Footer
$pdf->Ln(15);
$pdf->Cell(95, 7, 'PURCHASING DEPT.', 0, 0, 'C');
$pdf->Cell(95, 7, 'ACC. & ADM. DEPT', 0, 1, 'C');

$pdf->Output();
?>
