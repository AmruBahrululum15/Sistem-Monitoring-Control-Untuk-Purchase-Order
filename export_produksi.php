<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

// Pastikan koneksi tersedia
if (!isset($mysqli) || $mysqli->connect_error) {
    die("Koneksi ke database gagal: " . $mysqli->connect_error);
}

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$type  = isset($_GET['type']) ? $_GET['type'] : 'excel';

// Query ambil data dari tabel po_masuk
$sql = $mysqli->prepare("SELECT id, po_number, supplier, nama_barang, jumlah, tanggal, status 
                         FROM po_masuk 
                         WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ?");
$sql->bind_param("ii", $bulan, $tahun);
$sql->execute();
$result = $sql->get_result();

if ($type == 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=data_produksi_$bulan-$tahun.xls");
    echo "No\tPO Number\tSupplier\tNama Barang\tJumlah\tTanggal\tStatus\n";

    $no = 1;
    while ($row = $result->fetch_assoc()) {
        echo $no++."\t".$row['po_number']."\t".$row['supplier']."\t".$row['nama_barang']."\t".$row['jumlah']."\t".$row['tanggal']."\t".$row['status']."\n";
    }

} elseif ($type == 'pdf') {
    require('fpdf/fpdf.php');

    class PDF_MC_Table extends FPDF {
        var $widths;
        var $aligns;

        function SetWidths($w) { $this->widths = $w; }
        function SetAligns($a) { $this->aligns = $a; }

        function Row($data) {
            $nb = 0;
            for ($i = 0; $i < count($data); $i++) {
                $nb = max($nb, $this->NbLines($this->widths[$i], $data[$i]));
            }
            $h = 6 * $nb;
            $this->CheckPageBreak($h);
            for ($i = 0; $i < count($data); $i++) {
                $w = $this->widths[$i];
                $a = isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
                $x = $this->GetX();
                $y = $this->GetY();
                $this->Rect($x, $y, $w, $h);
                $this->MultiCell($w, 6, $data[$i], 0, $a);
                $this->SetXY($x + $w, $y);
            }
            $this->Ln($h);
        }

        function CheckPageBreak($h) {
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage($this->CurOrientation);
            }
        }

        function NbLines($w, $txt) {
            $cw = &$this->CurrentFont['cw'];
            if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
            $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
            $s = str_replace("\r", '', $txt);
            $nb = strlen($s);
            if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
            $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
            while ($i < $nb) {
                $c = $s[$i];
                if ($c == "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; }
                if ($c == ' ') $sep = $i;
                $l += $cw[$c];
                if ($l > $wmax) {
                    if ($sep == -1) { if ($i == $j) $i++; }
                    else $i = $sep + 1;
                    $sep = -1; $j = $i; $l = 0; $nl++;
                } else $i++;
            }
            return $nl;
        }
    }

    $pdf = new PDF_MC_Table();
    $pdf->AddPage();

    // Judul
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(190, 10, "Laporan PO masuk yang diproduksi - $bulan/$tahun", 0, 1, 'C');
    $pdf->Ln(5);

    // Header tabel
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetWidths([10, 30, 45, 45, 20, 20, 20]);
    $pdf->SetAligns(['C', 'C', 'C', 'C', 'C', 'C', 'C']);
    $pdf->Row(["No", "PO Number", "Customer", "Nama Barang", "Jumlah", "Tanggal", "Status"]);

    // Isi tabel
    $pdf->SetFont('Arial', '', 9);
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $pdf->Row([
            $no++,
            $row['po_number'],
            $row['supplier'],
            $row['nama_barang'],
            $row['jumlah'],
            date('d-m-Y', strtotime($row['tanggal'])),
            $row['status']
        ]);
    }

    // Tanda tangan Produksi Dept
    $pdf->Ln(20);
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(130, 10, '', 0, 0); 
    $pdf->Cell(60, 10, "Bogor, " . date('d M Y'), 0, 1, 'C');
    $pdf->Ln(20);
    $pdf->Cell(130, 10, '', 0, 0);
    $pdf->Cell(60, 10, "__________________________", 0, 1, 'C');
    $pdf->Cell(130, 10, '', 0, 0);
    $pdf->Cell(60, 10, "Produksi Dept", 0, 1, 'C');

    $pdf->Output();
}

$mysqli->close();
?>
