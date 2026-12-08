<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
// edit_barangkeluar_consumable.php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

// --- coba include koneksi (cari beberapa kemungkinan path) ---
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
// jika koneksi belum ada, coba fallback create connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $conn = $mysqli;
    } else {
        // fallback langsung (pastikan credential ini cocok environmentmu)
        $conn = auth_db(false);
        if (!$conn) {
            die("Koneksi database gagal dan koneksi.php tidak ditemukan. Cek file koneksi. mysqli_error: " . mysqli_connect_error());
        }
    }
}

// pastikan id diberikan
if (!isset($_GET['id'])) {
    echo "<script>alert('ID tidak ditemukan.'); window.location='barang_keluar_consumable.php';</script>";
    exit;
}

$id = intval($_GET['id']);

// ambil data lama dari tabel barang_consumable_keluar
$q = mysqli_query($conn, "SELECT * FROM barang_consumable_keluar WHERE id = $id LIMIT 1");
if (!$q) {
    die("Query error: " . mysqli_error($conn));
}
$old = mysqli_fetch_assoc($q);
if (!$old) {
    echo "<script>alert('Data tidak ditemukan.'); window.location='barang_keluar_consumable.php';</script>";
    exit;
}

// jika form disubmit -> proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ambil input
    $nama_barang_baru = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $pic = mysqli_real_escape_string($conn, $_POST['pic']);
    $jumlah_baru = intval($_POST['jumlah']);
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);

    // data lama
    $nama_barang_lama = $old['nama_barang'];
    $jumlah_lama = intval($old['jumlah']);

    // jika nama barang tidak berubah
    if ($nama_barang_baru === $nama_barang_lama) {
        $selisih = $jumlah_baru - $jumlah_lama; // >0 => perlu kurangi stok, <0 => tambahkan stok

        if ($selisih > 0) {
            // cek stok saat ini
            $qstok = mysqli_query($conn, "SELECT jumlah FROM barang_consumable WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_baru) . "' LIMIT 1");
            if (!$qstok) { die("Query stok error: " . mysqli_error($conn)); }
            $stokrow = mysqli_fetch_assoc($qstok);
            if (!$stokrow) {
                echo "<script>alert('Barang tidak ditemukan di master stok.'); window.location='barang_keluar_consumable.php';</script>";
                exit;
            }
            $stok = intval($stokrow['jumlah']);
            if ($selisih > $stok) {
                echo "<script>alert('Jumlah melebihi stok tersedia (stok: $stok). Perbaiki jumlah.'); window.location='edit_barangkeluar_consumable.php?id=$id';</script>";
                exit;
            }
        }
        // update stok: bisa positif atau negatif selisih (selisih negatif -> menambah stok)
        // new_stok = stok - selisih
        // lakukan update stok jika ada perubahan
        if ($selisih != 0) {
            mysqli_query($conn, "UPDATE barang_consumable SET jumlah = jumlah - ($selisih) WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_baru) . "'");
        }

    } else {
        // nama barang berubah: harus kembalikan stok barang lama, lalu kurangi stok barang baru
        // 1) kembalikan stok barang lama
        mysqli_query($conn, "UPDATE barang_consumable SET jumlah = jumlah + $jumlah_lama WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_lama) . "'");
        // 2) cek stok barang baru
        $qstok2 = mysqli_query($conn, "SELECT jumlah FROM barang_consumable WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_baru) . "' LIMIT 1");
        if (!$qstok2) { die("Query stok error: " . mysqli_error($conn)); }
        $stokrow2 = mysqli_fetch_assoc($qstok2);
        if (!$stokrow2) {
            // batal dan rollback penambahan stok lama? kita beri tahu user
            echo "<script>alert('Barang tujuan tidak ditemukan di master stok. Perubahan dibatalkan.'); window.location='edit_barangkeluar_consumable.php?id=$id';</script>";
            exit;
        }
        $stok_baru = intval($stokrow2['jumlah']);
        if ($jumlah_baru > $stok_baru) {
            // kembalikan stok lama seperti semula (dibalik karena kita sudah + jumlah_lama sebelumnya)
            mysqli_query($conn, "UPDATE barang_consumable SET jumlah = jumlah - $jumlah_lama WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_lama) . "'");
            echo "<script>alert('Jumlah melebihi stok barang tujuan (stok: $stok_baru). Perubahan dibatalkan.'); window.location='edit_barangkeluar_consumable.php?id=$id';</script>";
            exit;
        }
        // kurangi stok barang baru
        mysqli_query($conn, "UPDATE barang_consumable SET jumlah = jumlah - $jumlah_baru WHERE nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_baru) . "'");
    }

    // update table barang_consumable_keluar
    $upd_sql = "UPDATE barang_consumable_keluar SET 
                    nama_barang = '" . mysqli_real_escape_string($conn, $nama_barang_baru) . "',
                    pic = '" . $pic . "',
                    jumlah = " . intval($jumlah_baru) . ",
                    tanggal = '" . $tanggal . "'
                WHERE id = $id";
    if (!mysqli_query($conn, $upd_sql)) {
        die("Gagal update data keluar: " . mysqli_error($conn));
    }

    // selesai -> redirect ke listing
    header("Location: barang_keluar_consumable.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit Barang Keluar Consumable</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit Barang Keluar Consumable'); ?>
<div class="container">
    <h3>Edit Barang Keluar Consumable</h3>

    <form method="post">
        <div class="form-group">
            <label>Nama Barang</label>
            <select name="nama_barang" class="form-control" required>
                <?php
                // ambil daftar barang dari master agar bisa diganti
                $list = mysqli_query($conn, "SELECT nama_barang, jumlah FROM barang_consumable ORDER BY nama_barang ASC");
                while ($r = mysqli_fetch_assoc($list)) {
                    $sel = ($r['nama_barang'] == $old['nama_barang']) ? 'selected' : '';
                    echo "<option value=\"" . htmlspecialchars($r['nama_barang']) . "\" $sel>" . htmlspecialchars($r['nama_barang']) . " (Stok: " . intval($r['jumlah']) . ")</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label>PIC</label>
            <input type="text" name="pic" class="form-control" value="<?= htmlspecialchars($old['pic']) ?>" required>
        </div>

        <div class="form-group">
            <label>Jumlah</label>
            <input type="number" name="jumlah" class="form-control" min="1" value="<?= intval($old['jumlah']) ?>" required>
        </div>

        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars($old['tanggal']) ?>" required>
        </div>

        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="barang_keluar_consumable.php" class="btn btn-secondary">Batal</a>
    </form>
</div>
<?php app_close(); ?>
</body>
</html>
