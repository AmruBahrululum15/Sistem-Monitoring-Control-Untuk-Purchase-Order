<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$no_po = $_GET['no_po'] ?? '';

$response = ["customer" => "", "barang" => []];

if($no_po != ""){
    // Ambil customer berdasarkan No PO
    $custQuery = $mysqli->query("SELECT nama_customer FROM barang_keluar WHERE po_number='". $mysqli->real_escape_string($no_po) ."' LIMIT 1");
    if($custQuery && $custQuery->num_rows > 0){
        $cust = $custQuery->fetch_assoc();
        $response['customer'] = $cust['nama_customer'];
    }

    // Ambil daftar barang
    $barangQuery = $mysqli->query("SELECT DISTINCT nama_barang FROM barang_keluar WHERE po_number='". $mysqli->real_escape_string($no_po) ."'");
    while($row = $barangQuery->fetch_assoc()){
        $response['barang'][] = $row['nama_barang'];
    }
}

header('Content-Type: application/json');
echo json_encode($response);
