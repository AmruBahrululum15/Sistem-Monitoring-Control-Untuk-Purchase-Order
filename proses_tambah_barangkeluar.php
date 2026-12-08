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
    if (empty($po_number) || empty($nama_barang) || empty($nama_supplier) || $jumlah <= 0 || $harga <= 0 || empty($pengirim) || empty($tanggal_keluar)) {
        die("<script>alert('Harap isi semua kolom!'); history.back();</script>");
    }

    // ✅ Ambil jumlah PO BERDASARKAN PO + NAMA BARANG (PAKAI SUM, BUKAN LIMIT 1)
    $cekPO = $mysqli->prepare("
        SELECT SUM(jumlah) AS jumlah_po, MAX(status) AS status 
        FROM po_masuk 
        WHERE po_number = ? 
        AND nama_barang = ?
    ");
    $cekPO->bind_param("ss", $po_number, $nama_barang);
    $cekPO->execute();
    $dataPO = $cekPO->get_result()->fetch_assoc();

    if (!$dataPO || (int)$dataPO['jumlah_po'] <= 0) {
        die("<script>alert('Barang tidak ditemukan di PO ini!'); history.back();</script>");
    }

    $jumlahPO  = (int)$dataPO['jumlah_po'];
    $statusPO  = $dataPO['status'];

    // ✅ Hitung total barang keluar BERDASARKAN PO + NAMA BARANG
    $cekKeluar = $mysqli->prepare("
        SELECT IFNULL(SUM(jumlah),0) as total_keluar 
        FROM barang_keluar 
        WHERE po_number = ? 
        AND nama_barang = ?
    ");
    $cekKeluar->bind_param("ss", $po_number, $nama_barang);
    $cekKeluar->execute();
    $dataKeluar = $cekKeluar->get_result()->fetch_assoc();
    $totalKeluar = (int)$dataKeluar['total_keluar'];

    if ($statusPO == 'Closed') {
        die("<script>alert('Barang di PO ini sudah CLOSED, tidak bisa dipakai lagi!'); history.back();</script>");
    }

    // ✅ VALIDASI UTAMA:
    // PO 2000 + keluar 2000 => boleh
    // PO 2000 + keluar 2001 => tolak
    if (($totalKeluar + $jumlah) > $jumlahPO) {
        $sisa = $jumlahPO - $totalKeluar;
        die("<script>alert('Jumlah barang keluar melebihi jumlah PO! Sisa kuota PO untuk barang ini: {$sisa}'); history.back();</script>");
    }

    // Insert ke barang_keluar
    $stmt = $mysqli->prepare("INSERT INTO barang_keluar 
        (po_number, nama_barang, nama_supplier, jumlah, harga, pengirim, tanggal_keluar) 
        VALUES (?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Error dalam prepare statement: " . $mysqli->error);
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

        // hitung ulang setelah insert
        $totalKeluarBaru = $totalKeluar + $jumlah;

        // ✅ Update status PO BARANG jika sudah terpenuhi PAS (=)
        if ($totalKeluarBaru == $jumlahPO) {
            $updateStatus = $mysqli->prepare("
                UPDATE po_masuk 
                SET status = 'Closed' 
                WHERE po_number = ? 
                AND nama_barang = ?
            ");
            $updateStatus->bind_param("ss", $po_number, $nama_barang);
            $updateStatus->execute();
        }

        echo "<script>alert('Data berhasil ditambahkan!'); window.location='databarangkeluar.php';</script>";
    } else {
        die("Error SQL: " . $stmt->error);
    }

    $stmt->close();
    $mysqli->close();
}
?>
