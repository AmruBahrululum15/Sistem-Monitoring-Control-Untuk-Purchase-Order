<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
require 'function.php';
require 'fpdf/fpdf.php';

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$query = "SELECT no_surat, tanggal, no_po, nama_customer, alamat_customer, pengirim, no_kendaraan
          FROM surat_jalan
          WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
          GROUP BY no_surat 
          ORDER BY tanggal ASC";

$result = mysqli_query($controlpo, $query);

class PDF_MC_Table extends FPDF {
    var $widths;
    var $aligns;

    function SetWidths($w) {
        $this->widths=$w;
    }

    function SetAligns($a) {
        $this->aligns=$a;
    }

    function Row($data) {
        $nb=0;
        for($i=0;$i<count($data);$i++)
            $nb=max($nb,$this->NbLines($this->widths[$i],$data[$i]));
        $h=5*$nb;
        $this->CheckPageBreak($h);
        for($i=0;$i<count($data);$i++) {
            $w=$this->widths[$i];
            $a=isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
            $x=$this->GetX();
            $y=$this->GetY();
            $this->Rect($x,$y,$w,$h);
            $this->MultiCell($w,5,$data[$i],0,$a);
            $this->SetXY($x+$w,$y);
        }
        $this->Ln($h);
    }

    function CheckPageBreak($h) {
        if($this->GetY()+$h>$this->PageBreakTrigger)
            $this->AddPage($this->CurOrientation);
    }

    function NbLines($w,$txt) {
        $cw=&$this->CurrentFont['cw'];
        if($w==0)
            $w=$this->w-$this->rMargin-$this->x;
        $wmax=($w-2*$this->cMargin)*1000/$this->FontSize;
        $s=str_replace("\r",'',$txt);
        $nb=strlen($s);
        if($nb>0 and $s[$nb-1]=="\n")
            $nb--;
        $sep=-1;
        $i=0;
        $j=0;
        $l=0;
        $nl=1;
        while($i<$nb) {
            $c=$s[$i];
            if($c=="\n") {
                $i++;
                $sep=-1;
                $j=$i;
                $l=0;
                $nl++;
                continue;
            }
            if($c==' ')
                $sep=$i;
            $l+=$cw[$c];
            if($l>$wmax) {
                if($sep==-1) {
                    if($i==$j)
                        $i++;
                }
                else
                    $i=$sep+1;
                $sep=-1;
                $j=$i;
                $l=0;
                $nl++;
            }
            else
                $i++;
        }
        return $nl;
    }
}

$pdf = new PDF_MC_Table('L','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',14);

$pdf->Cell(0,10,"Laporan Surat Jalan - Bulan ".date("F", mktime(0,0,0,$bulan,1))." $tahun",0,1,'C');
$pdf->Ln(5);

// Lebar kolom
$w = [10, 35, 30, 25, 45, 70, 35, 30]; 
$pdf->SetWidths($w);

// Header
$pdf->SetFont('Arial','B',10);
$header = ['No','No Surat','No PO','Tanggal','Customer','Alamat','Driver','No Kendaraan'];
$pdf->Row($header);

// Isi
$pdf->SetFont('Arial','',10);
$no = 1;
while ($row = mysqli_fetch_assoc($result)) {
    $dataRow = [
        $no++,
        $row['no_surat'],
        $row['no_po'],
        $row['tanggal'],
        $row['nama_customer'],
        $row['alamat_customer'],
        $row['pengirim'],
        $row['no_kendaraan']
    ];
    $pdf->Row($dataRow);
}

if ($no === 1) {
    $pdf->Cell(0,10,"Tidak ada data surat jalan pada periode ini.",1,1,'C');
}

$pdf->Output("I","Surat_Jalan_".$bulan."_".$tahun.".pdf");
