<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$id = $_POST['id'];
$no_pembelian = $_POST['no_pembelian'];
$tanggal = $_POST['tanggal'];
$supplier = $_POST['supplier'];
$ship_to = $_POST['ship_to'];
$requisition_no = $_POST['requisition_no'];
$delivery_date = $_POST['delivery_date'];
$payment_term = $_POST['payment_term'];
$currency = $_POST['currency'];

mysqli_query($controlpo, "UPDATE pembelian SET 
    no_pembelian='$no_pembelian',
    tanggal='$tanggal',
    supplier='$supplier',
    ship_to='$ship_to',
    requisition_no='$requisition_no',
    delivery_date='$delivery_date',
    payment_term='$payment_term',
    currency='$currency'
    WHERE id=$id");

// Proses detail barang
$detail_ids = $_POST['detail_id'];
$item_ids = $_POST['item_id'];
$deskripsis = $_POST['nama_barang'];
$units = $_POST['unit'];
$quantities = $_POST['jumlah'];
$prices = $_POST['harga'];

for ($i = 0; $i < count($item_ids); $i++) {
    $detail_id = $detail_ids[$i];
    $item_id = $item_ids[$i];
    $desc = $deskripsis[$i];
    $unit = $units[$i];
    $qty = (int) $quantities[$i];
    $price = (float) $prices[$i];
    $amount = $qty * $price;

    if ($detail_id) {
        mysqli_query($controlpo, "UPDATE pembelian_detail SET
            item_id='$item_id',
            description='$desc',
            unit='$unit',
            quantity=$qty,
            unit_price=$price,
            amount=$amount
            WHERE id=$detail_id");
    } else {
        mysqli_query($controlpo, "INSERT INTO pembelian_detail (id_pembelian, item_id, description, unit, quantity, unit_price, amount)
            VALUES ($id, '$item_id', '$desc', '$unit', $qty, $price, $amount)");
    }
}

header("Location: pembelian_list.php?update=1");
exit;
