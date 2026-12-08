<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Ambil data barang pengiriman sebelum dihapus
    $query = "SELECT * FROM barang_pengiriman WHERE id = $id";
    $result = $mysqli->query($query);
    $data = $result->fetch_assoc();

    if ($data) {
        $nama_barang = $data['nama_barang'];
        $jumlah_pengiriman = $data['jumlah'];

        // Ambil stok barang finish good
        $query_fg = "SELECT jumlah FROM barang_finish_good WHERE nama_barang = '$nama_barang'";
        $result_fg = $mysqli->query($query_fg);
        $data_fg = $result_fg->fetch_assoc();

        if ($data_fg) {
            $stok_awal = $data_fg['jumlah'];
            $stok_baru = $stok_awal + $jumlah_pengiriman; // Tambahkan kembali jumlah yang dikirim

            // Update stok barang finish good
            $query_update_fg = "UPDATE barang_finish_good SET jumlah = $stok_baru WHERE nama_barang = '$nama_barang'";
            $mysqli->query($query_update_fg);
        }

        // Hapus data barang pengiriman
        $query_delete = "DELETE FROM barang_pengiriman WHERE id = $id";
        if ($mysqli->query($query_delete)) {
            echo "<script>
                    alert('Data berhasil dihapus dan stok barang finish good telah dikembalikan!');
                    window.location.href = 'barang_pengiriman.php';
                  </script>";
        } else {
            echo "<script>
                    alert('Terjadi kesalahan saat menghapus data!');
                    window.history.back();
                  </script>";
        }
    } else {
        echo "<script>
                alert('Data tidak ditemukan!');
                window.history.back();
              </script>";
    }
} else {
    echo "<script>
            alert('ID tidak valid!');
            window.history.back();
          </script>";
}
?>
