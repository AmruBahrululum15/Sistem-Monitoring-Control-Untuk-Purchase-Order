<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

// Pastikan user adalah purchasing
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

if (auth_post()) {
    if (!empty($_POST['po_number']) && !empty($_POST['supplier']) && !empty($_POST['nama_barang']) && 
        !empty($_POST['jumlah']) && !empty($_POST['tanggal']) && !empty($_POST['harga'])) {
        
        $po_number   = $_POST['po_number'];
        $supplier    = $_POST['supplier'];
        $nama_barang = $_POST['nama_barang']; // langsung dari input form, bukan master_barang
        $jumlah      = (int) $_POST['jumlah'];
        $tanggal     = $_POST['tanggal'];
        $harga       = (int) $_POST['harga'];

        // Insert ke tabel po_masuk
        $stmt = $mysqli->prepare("INSERT INTO po_masuk 
            (po_number, supplier, nama_barang, jumlah, tanggal, harga) 
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisi", $po_number, $supplier, $nama_barang, $jumlah, $tanggal, $harga);

        if ($stmt->execute()) {
            // Sinkron juga ke tabel po_masuk_gudang
            $stmt_gudang = $mysqli->prepare("INSERT INTO po_masuk_gudang 
                (po_number, supplier, nama_barang, jumlah, tanggal, harga) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_gudang->bind_param("sssisi", $po_number, $supplier, $nama_barang, $jumlah, $tanggal, $harga);
            $stmt_gudang->execute();
            $stmt_gudang->close();

            $_SESSION['success'] = "Data PO berhasil ditambahkan & tersinkron ke gudang!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan data PO: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "Semua kolom harus diisi!";
    }

    header("Location: datapomasuk.php");
    exit();
} else {
    header("Location: datapomasuk.php");
    exit();
}
?>
