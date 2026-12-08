<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
include 'function.php';

$id = $_GET['id'];
$query = "SELECT * FROM barang_keluar WHERE id = $id";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama_barang = $_POST['nama_barang'];
    $jumlah = $_POST['jumlah'];
    $harga = $_POST['harga'];
    $supplier = $_POST['nama_supplier'];
    $tanggal_keluar = $_POST['tanggal_keluar'];
    $pengirim = $_POST['pengirim'];

    $updateQuery = "UPDATE barang_keluar SET 
                    nama_barang='$nama_barang', jumlah='$jumlah', harga='$harga', 
                    nama_supplier='$supplier', tanggal_keluar='$tanggal_keluar', pengirim='$pengirim'
                    WHERE id = $id";

    if (mysqli_query($conn, $updateQuery)) {
        header("Location: databarangkeluar.php");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang Keluar</title>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang Keluar'); ?>
    <h2>Edit Barang Keluar</h2>
    <form method="POST">
        <label>Nama Barang:</label>
        <input type="text" name="nama_barang" value="<?= $row['nama_barang']; ?>" required><br>
        <label>Jumlah:</label>
        <input type="number" name="jumlah" value="<?= $row['jumlah']; ?>" required><br>
        <label>Harga:</label>
        <input type="number" name="harga" value="<?= $row['harga']; ?>" required><br>
        <label>Supplier:</label>
        <input type="text" name="nama_supplier" value="<?= $row['nama_supplier']; ?>" required><br>
        <label>Tanggal Keluar:</label>
        <input type="date" name="tanggal_keluar" value="<?= $row['tanggal_keluar']; ?>" required><br>
        <label>Pengirim:</label>
        <input type="text" name="pengirim" value="<?= $row['pengirim']; ?>" required><br>
        <button type="submit">Update</button>
    </form>
<?php app_close(); ?>
</body>
</html>
