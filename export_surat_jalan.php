<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$no_surat = $_GET['no_surat'];

// Koneksi ke database
$koneksi = auth_db(false);
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Ambil data header surat jalan
$stmt = $koneksi->prepare("SELECT * FROM surat_jalan WHERE no_surat = ?");
$stmt->bind_param("s", $no_surat);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Data surat jalan tidak ditemukan.");
}
$data = $result->fetch_assoc();
$no_po = $data['no_po']; 
$nama_customer = $data['nama_customer'];
$alamat_customer = $data['alamat_customer'];
$tanggal = date("d-m-Y", strtotime($data['tanggal']));
$no_kendaraan = $data['no_kendaraan'];
$driver = $data['pengirim'];

// Ambil data detail barang
$detail = $koneksi->prepare("SELECT * FROM surat_jalan_detail WHERE no_surat = ?");
$detail->bind_param("s", $no_surat);
$detail->execute();
$detailResult = $detail->get_result();

// Generate isi tabel barang
$tableRows = '';
while ($row = $detailResult->fetch_assoc()) {
    $qty = htmlspecialchars($row['jumlah']);
    $barang = htmlspecialchars($row['barang']);
    $keterangan = htmlspecialchars($row['keterangan'] ?? '-');
    $tableRows .= "
        <tr>
            <td style='text-align: center;'>$qty</td>
            <td>$barang</td>
            <td>$keterangan</td>
        </tr>
    ";
}

// HTML untuk PDF
$html = "
<style>
  body { font-family: Arial, sans-serif; font-size: 12px; }
  .header-table, .main-table, .footer-table { width: 100%; border-collapse: collapse; }
  .main-table th, .main-table td { border: 1px solid black; padding: 6px; }
  .main-table th { background-color: #e6f0ff; text-align: center; }
  .header-company { font-weight: bold; font-size: 16px; color: #003399; }
  .signature-table td { padding-top: 40px; text-align: center; }
</style>

<table class='header-table'>
  <tr>
    <td width='65%'>
      <span class='header-company'>PT. NAMURA TEHNIK SEJAHTERA</span><br>
      <strong>DIES, STAMPING, BUBUT, LAS, FABRIKASI</strong><br>
      Jl. Mercedes Benz RT. 02. RW. 10. No. 49, Cicadas Gunung Putri, Kab Bogor<br>
      Telp. (021) 8686 0906 &nbsp; Fax. (021) 8686 2700<br>
      Email: namuratehniksejahtera@gmail.com
    </td>
    <td style='border: 1px solid black; padding: 6px;'>
      <strong>Kepada Yth, </strong><br>
      $nama_customer<br>
      $alamat_customer
    </td>
  </tr>
</table>
<br>
<strong>SURAT JALAN No:</strong> $no_surat<br>
<strong>No PO:</strong> $no_po<br>
Harap diterima / diberikan barang seperti tersebut di bawah ini:


<table class='main-table' style='margin-top: 10px;'>
  <thead>
    <tr>
      <th width='15%'>Banyaknya</th>
      <th>Nama Barang</th>
      <th width='25%'>Keterangan</th>
    </tr>
  </thead>
  <tbody>
    $tableRows
  </tbody>
</table>

<br><br>

<table width='100%' style='margin-top: 20px;'>
  <tr>
    <td>
      <strong>Bogor, $tanggal</strong><br><br>
      <i>No. Kendaraan:</i> $no_kendaraan<br>
      <i>Driver:</i> $driver
    </td>
  </tr>
</table>

<br><br>

<table class='signature-table' width='100%'>
  <tr>
    <td width='50%'>
      Hormat Kami,<br><br><br><br><br>
      (..........................................)
    </td>
    <td width='50%'>
      Penerima,<br><br><br><br><br>
      (..........................................)
    </td>
  </tr>
</table>
";

// Konfigurasi DomPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("Surat_Jalan_$no_surat.pdf", array("Attachment" => false));
?>
