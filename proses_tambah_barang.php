<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
require 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Tangkap data dari form
    $po_number      = $_POST['po_number'] ?? null;
    $nama_barang    = $_POST['nama_barang'] ?? null;
    $nama_supplier  = $_POST['nama_supplier'] ?? null;
    $jumlah         = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : null;
    $harga          = isset($_POST['harga']) ? (float)$_POST['harga'] : null;
    $pengirim       = $_POST['pengirim'] ?? null;
    $tanggal_keluar = $_POST['tanggal_keluar'] ?? null;

    // Cek apakah ada data yang kosong
    if (!$po_number || !$nama_barang || !$nama_supplier || !$jumlah || !$harga || !$pengirim || !$tanggal_keluar) {
        die("<script>alert('Harap isi semua kolom!'); history.back();</script>");
    }

    // VALIDASI jumlah PO berdasarkan po_number + nama_barang
    $cekPO = $controlpo->prepare("SELECT jumlah, status FROM po_masuk WHERE po_number = ? AND nama_barang = ?");
    $cekPO->bind_param("ss", $po_number, $nama_barang);
    $cekPO->execute();
    $dataPO = $cekPO->get_result()->fetch_assoc();

    if (!$dataPO) {
        die("<script>alert('PO tidak ditemukan atau barang tidak sesuai!'); history.back();</script>");
    }

    $jumlahPO  = (int)$dataPO['jumlah'];
    $statusPO  = $dataPO['status'];

    // Hitung total barang keluar untuk PO ini (po_number + nama_barang)
    $cekKeluar = $controlpo->prepare("SELECT SUM(jumlah) as total_keluar FROM barang_keluar WHERE po_number = ? AND nama_barang = ?");
    $cekKeluar->bind_param("ss", $po_number, $nama_barang);
    $cekKeluar->execute();
    $dataKeluar = $cekKeluar->get_result()->fetch_assoc();
    $totalKeluar = (int)$dataKeluar['total_keluar'];

    if ($statusPO == 'Closed') {
        die("<script>alert('PO ini sudah CLOSED, tidak bisa dipakai lagi!'); history.back();</script>");
    }

    if (($totalKeluar + $jumlah) > $jumlahPO) {
        die("<script>alert('Jumlah barang keluar melebihi jumlah PO!'); history.back();</script>");
    }

    // Insert ke barang_keluar
    $stmt = $controlpo->prepare("INSERT INTO barang_keluar 
        (po_number, nama_barang, nama_supplier, jumlah, harga, pengirim, tanggal_keluar) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Error dalam prepare statement: " . $controlpo->error);
    }

    $stmt->bind_param("sssisss", 
        $po_number, 
        $nama_barang, 
        $nama_supplier, 
        $jumlah, 
        $harga, 
        $pengirim, 
        $tanggal_keluar
    );

    if ($stmt->execute()) {
        // Update status PO jika sudah terpenuhi (po_number + nama_barang)
        if (($totalKeluar + $jumlah) >= $jumlahPO) {
            $update = $controlpo->prepare("UPDATE po_masuk SET status = 'Closed' WHERE po_number = ? AND nama_barang = ?");
            $update->bind_param("ss", $po_number, $nama_barang);
            $update->execute();
        }

        echo "<script>alert('Data berhasil ditambahkan!'); window.location='databarangkeluar.php';</script>";
    } else {
        die("Error SQL: " . $stmt->error);
    }

    $stmt->close();
    $controlpo->close();
}
?>
