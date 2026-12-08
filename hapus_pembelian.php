<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php 
require 'function.php';
$controlpo = auth_db(false);

if (isset($_GET['no'])) {
    $no_pembelian = $_GET['no'];

    // Ambil ID pembelian berdasarkan no_pembelian
    $result = mysqli_query($controlpo, "SELECT id FROM pembelian WHERE no_pembelian = '$no_pembelian'");
    $row = mysqli_fetch_assoc($result);

    if ($row) {
        $id = $row['id'];

        // Hapus detail dulu, baru header
        mysqli_query($controlpo, "DELETE FROM pembelian_detail WHERE id_pembelian = '$id'");
        $delete = mysqli_query($controlpo, "DELETE FROM pembelian WHERE id = '$id'");

        if ($delete) {
            header("Location: pembelian_list.php");
            exit;
        } else {
            echo "Gagal menghapus data pembelian: " . mysqli_error($controlpo);
        }
    } else {
        echo "Data pembelian tidak ditemukan.";
    }
} else {
    echo "Parameter 'no' tidak tersedia.";
}
?>
