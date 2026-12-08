<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// Koneksi ke database
$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Ambil data utama dari form
$no_pembelian     = $_POST['no_pembelian'];
$tanggal          = $_POST['tanggal'];
$supplier         = $_POST['supplier'];
$ship_to          = $_POST['ship_to'];
$requisition_no   = $_POST['requisition_no'];
$delivery_date    = $_POST['delivery_date'];
$payment_term     = $_POST['payment_term'];
$currency         = $_POST['currency'];
$alamat_supplier  = auth_input('alamat_supplier');
$alamat_shipto    = auth_input('alamat_shipto');

// Simpan ke tabel pembelian
$query = "INSERT INTO pembelian 
(no_pembelian, tanggal, supplier, ship_to, requisition_no, delivery_date, payment_term, currency, alamat_supplier, alamat_shipto)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $controlpo->prepare($query);

if (!$stmt) {
    die("Prepare statement gagal: " . $controlpo->error);
}

$stmt->bind_param(
    "ssssssssss",
    $no_pembelian,
    $tanggal,
    $supplier,
    $ship_to,
    $requisition_no,
    $delivery_date,
    $payment_term,
    $currency,
    $alamat_supplier,
    $alamat_shipto
);

$success = $stmt->execute();

if (!$success) {
    die("Gagal menyimpan pembelian: " . $stmt->error);
}

// Ambil ID pembelian terakhir
$id_pembelian = $controlpo->insert_id;

if (!$id_pembelian) {
    die("ID pembelian tidak ditemukan.");
}

// Simpan detail barang
$item_ids   = $_POST['item_id'];
$deskripsis = $_POST['nama_barang'];
$units      = $_POST['unit'];
$quantities = $_POST['jumlah'];
$prices     = $_POST['harga'];

// Validasi data detail
if (empty($item_ids) || !is_array($item_ids)) {
    die("Data barang tidak boleh kosong.");
}

$query_detail = "INSERT INTO pembelian_detail 
(id_pembelian, item_id, description, unit, quantity, unit_price, amount)
VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt_detail = $controlpo->prepare($query_detail);

if (!$stmt_detail) {
    die("Prepare detail gagal: " . $controlpo->error);
}

for ($i = 0; $i < count($item_ids); $i++) {
    $item_id = $item_ids[$i];
    $desc    = $deskripsis[$i];
    $unit    = $units[$i];
    $qty     = (int) $quantities[$i];
    $price   = (float) $prices[$i];
    $amount  = $qty * $price;

    $stmt_detail->bind_param("isssiid", $id_pembelian, $item_id, $desc, $unit, $qty, $price, $amount);

    if (!$stmt_detail->execute()) {
        die("Gagal menyimpan detail barang ke-$i: " . $stmt_detail->error);
    }
}

// Redirect jika sukses
header("Location: pembelian.php?success=1");
exit;
?>
