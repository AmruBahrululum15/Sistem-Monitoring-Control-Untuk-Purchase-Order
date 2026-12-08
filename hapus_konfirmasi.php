<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Hapus data dari database
    $query = $mysqli->query("DELETE FROM konfirmasi_pengiriman WHERE id = $id");

    if ($query) {
        header("Location: upload_konfirmasi_pengiriman.php?pesan=sukses_hapus");
    } else {
        echo "Gagal menghapus data.";
    }
} else {
    header("Location: upload_konfirmasi_pengiriman.php");
}
?>
