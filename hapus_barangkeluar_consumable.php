<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
// hapus_barangkeluar_consumable.php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// --- coba include koneksi ---
$koneksi_paths = [
    __DIR__ . '/koneksi.php',
    __DIR__ . '/../koneksi.php',
    __DIR__ . '/includes/koneksi.php'
];
$included = false;
foreach ($koneksi_paths as $p) {
    if (file_exists($p)) {
        require_once $p;
        $included = true;
        break;
    }
}
// fallback koneksi
if (!isset($conn) || !($conn instanceof mysqli)) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $conn = $mysqli;
    } else {
        $conn = auth_db(false);
        if (!$conn) {
            die("Koneksi gagal: " . mysqli_connect_error());
        }
    }
}

if (!isset($_GET['id'])) {
    echo "<script>alert('ID tidak ditemukan'); window.location='barang_keluar_consumable.php';</script>";
    exit;
}

$id = intval($_GET['id']);

// ambil data barang keluar
$q = mysqli_query($conn, "SELECT * FROM barang_consumable_keluar WHERE id = $id LIMIT 1");
if (!$q) {
    die("Query error: " . mysqli_error($conn));
}
$data = mysqli_fetch_assoc($q);
if (!$data) {
    echo "<script>alert('Data tidak ditemukan'); window.location='barang_keluar_consumable.php';</script>";
    exit;
}

$nama_barang = $data['nama_barang'];
$jumlah      = intval($data['jumlah']);

// kembalikan stok ke tabel barang_consumable
mysqli_query($conn, "UPDATE barang_consumable 
                     SET jumlah = jumlah + $jumlah 
                     WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang) . "'");

// hapus data barang keluar
mysqli_query($conn, "DELETE FROM barang_consumable_keluar WHERE id = $id");

echo "<script>alert('Data berhasil dihapus & stok dikembalikan'); window.location='barang_keluar_consumable.php';</script>";
