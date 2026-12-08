<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
// edit_barang_consumable.php
require 'koneksi.php';

// pastikan ada $conn; fallback kalau koneksi.php memakai $mysqli atau tidak mendefinisikan $conn
if (isset($mysqli) && $mysqli instanceof mysqli) {
    $conn = $mysqli;
} elseif (isset($conn) && $conn instanceof mysqli) {
    // sudah ada $conn
} else {
    $conn = auth_db(false);
    if (!$conn) {
        die("Koneksi database gagal: " . mysqli_connect_error());
    }
}

// validasi id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = intval($_GET['id']);

// ambil data dengan prepared statement
$stmt = mysqli_prepare($conn, "SELECT id, nama_barang, jumlah, tanggal FROM barang_consumable WHERE id = ?");
if (!$stmt) { die("Prepare failed: " . mysqli_error($conn)); }
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) === 0) {
    mysqli_stmt_close($stmt);
    die("Data tidak ditemukan.");
}

mysqli_stmt_bind_result($stmt, $idDB, $namaDB, $jumlahDB, $tanggalDB);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// proses update
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $nama_barang = trim($_POST['nama_barang']);
    $jumlah = intval($_POST['jumlah']);
    $tanggal = $_POST['tanggal'];

    if ($nama_barang === '' || $tanggal === '') {
        $error = "Nama barang dan tanggal wajib diisi.";
    } else {
        $uStmt = mysqli_prepare($conn, "UPDATE barang_consumable SET nama_barang = ?, jumlah = ?, tanggal = ? WHERE id = ?");
        if (!$uStmt) {
            $error = "Prepare failed: " . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($uStmt, 'sisi', $nama_barang, $jumlah, $tanggal, $id);
            if (mysqli_stmt_execute($uStmt)) {
                mysqli_stmt_close($uStmt);
                header("Location: barang_consumable.php"); //
                exit;
            } else {
                $error = "Update gagal: " . mysqli_error($conn);
                mysqli_stmt_close($uStmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Edit Barang Consumable</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang Consumable'); ?>
    <h3>Edit Barang Consumable</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" name="nama_barang" value="<?= htmlspecialchars($namaDB) ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Jumlah</label>
            <input type="number" name="jumlah" value="<?= htmlspecialchars($jumlahDB) ?>" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggalDB) ?>" class="form-control" required>
        </div>
        <button type="submit" name="update" class="btn btn-primary">Update</button>
        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </form>
<?php app_close(); ?>
</body>
</html>
