<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$id_barang     = $_POST['id_barang'];
$po_number     = $_POST['po_number'];
$nama_barang   = $_POST['nama_barang'];
$nama_supplier = $_POST['nama_supplier'];
$jumlah        = (int) $_POST['jumlah'];
$tanggal       = $_POST['tanggal'];
$pengirim      = $_POST['pengirim'];

/* ===============================
   CEK STOK BARANG
================================ */
$cek = $mysqli->prepare(
    "SELECT jumlah FROM barang_finish_good WHERE id = ?"
);
$cek->bind_param("i", $id_barang);
$cek->execute();
$result = $cek->get_result();
$data = $result->fetch_assoc();

if (!$data || $data['jumlah'] < $jumlah) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Stok tidak mencukupi'
    ]);
    exit;
}

/* ===============================
   CEK DUPLIKASI PO + BARANG
================================ */
$cekDuplikat = $mysqli->prepare(
    "SELECT id FROM barang_pengiriman 
     WHERE po_number = ? 
       AND nama_barang = ? 
       AND status = 'Pending'"
);
$cekDuplikat->bind_param("ss", $po_number, $nama_barang);
$cekDuplikat->execute();

if ($cekDuplikat->get_result()->num_rows > 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Barang dengan PO ini masih Pending'
    ]);
    exit;
}

/* ===============================
   INSERT BARANG PENGIRIMAN
================================ */
$insert = $mysqli->prepare("
    INSERT INTO barang_pengiriman
    (po_number, nama_barang, nama_supplier, jumlah, tanggal, pengirim, status, reason_rejected)
    VALUES (?, ?, ?, ?, ?, ?, 'Pending', NULL)
");
$insert->bind_param(
    "sssiss",
    $po_number,
    $nama_barang,
    $nama_supplier,
    $jumlah,
    $tanggal,
    $pengirim
);
$insert->execute();

/* ===============================
   UPDATE STOK
================================ */
$update = $mysqli->prepare(
    "UPDATE barang_finish_good 
     SET jumlah = jumlah - ? 
     WHERE id = ?"
);
$update->bind_param("ii", $jumlah, $id_barang);
$update->execute();

echo json_encode([
    'status' => 'success',
    'message' => 'Barang berhasil ditambahkan dan menunggu approval PPIC'
]);
