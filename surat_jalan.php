<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

// ================= AUTO GENERATE NO SURAT JALAN =================
$tanggalHariIni = date('Ymd');

// Ambil nomor terakhir hari ini
$query = mysqli_query($controlpo, "
    SELECT no_surat 
    FROM surat_jalan 
    WHERE no_surat LIKE 'SJ-NTS-$tanggalHariIni-%'
    ORDER BY no_surat DESC 
    LIMIT 1
");

$urutan = 1;
if ($data = mysqli_fetch_assoc($query)) {
    $lastNo = $data['no_surat'];
    $lastUrut = intval(substr($lastNo, -4));
    $urutan = $lastUrut + 1;
}

// Format 4 digit
$noSuratOtomatis = "SJ-NTS-$tanggalHariIni-" . str_pad($urutan, 4, '0', STR_PAD_LEFT);
// ===============================================================


//Ambil daftar PO
$poList = mysqli_query($controlpo, "
    SELECT DISTINCT po_number, supplier 
    FROM po_masuk 
    ORDER BY po_number DESC
");

// ================= SIMPAN DATA =================
if (isset($_POST['simpan'])) {
    $no_surat = $_POST['no_surat'];
    $no_po = $_POST['no_po'];
    $nama_customer = $_POST['nama_customer'];
    $alamat_customer = $_POST['alamat_customer'];
    $tanggal = $_POST['tanggal'];
    $no_kendaraan = $_POST['no_kendaraan'];
    $driver = $_POST['driver'];
    $qty = $_POST['qty'];
    $barang = $_POST['barang'];
    $keterangan = $_POST['keterangan'];

    // Cek no_surat sudah ada
    $cek = mysqli_query($controlpo, "SELECT 1 FROM surat_jalan WHERE no_surat = '$no_surat'");
    if (mysqli_num_rows($cek) > 0) {
        header("Location: surat_jalan.php?error=No Surat sudah terpakai");
        exit();
    }

    // Insert header
    $insert_header = "INSERT INTO surat_jalan 
        (no_surat, no_po, tanggal, nama_customer, alamat_customer, no_kendaraan, pengirim) 
        VALUES 
        ('$no_surat', '$no_po', '$tanggal', '$nama_customer', '$alamat_customer', '$no_kendaraan', '$driver')";
    mysqli_query($controlpo, $insert_header);

    // Insert detail
    for ($i = 0; $i < count($barang); $i++) {
        $nama_barang = mysqli_real_escape_string($controlpo, $barang[$i]);
        $jumlah = intval($qty[$i]);
        $ket = mysqli_real_escape_string($controlpo, $keterangan[$i]);

        $insert_detail = "INSERT INTO surat_jalan_detail 
            (no_surat, barang, jumlah, keterangan) 
            VALUES 
            ('$no_surat', '$nama_barang', $jumlah, '$ket')";
        mysqli_query($controlpo, $insert_detail);
    }

    header("Location: surat_jalan.php?success=Data berhasil disimpan");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard PPIC</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .barang-group {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        .barang-group input, 
        .barang-group select {
            flex: 1;
        }
        .container {
            margin-left: 250px;
            padding: 30px;
        }
        .content-wrapper {
            padding: 20px;
        }
        .form-control {
            margin-bottom: 10px;
        }
    </style>

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Dashboard PPIC'); ?>
<div class="wrapper">

    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Form Surat Jalan</h3>
                    </div>

                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
                    <?php endif; ?>
                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
                    <?php endif; ?>

                    <form action="surat_jalan.php" method="POST" class="p-3">

                        <div class="form-group">
                            <label>No Surat Jalan</label>
                           <input type="text" name="no_surat" class="form-control" value="<?= $noSuratOtomatis ?>" readonly>

                        </div>

                        <div class="form-group">
                            <label>No PO</label>
                            <select name="no_po" id="no_po" class="form-control" required>
                                <option value="">-- Pilih No PO --</option>
                                <?php while($po = mysqli_fetch_assoc($poList)): ?>
                                    <option 
                                        value="<?= $po['po_number'] ?>" 
                                        data-customer="<?= htmlspecialchars($po['supplier']) ?>">
                                        <?= $po['po_number'] ?> - <?= $po['supplier'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Nama Customer</label>
                            <input type="text" name="nama_customer" id="nama_customer" class="form-control" readonly required>
                        </div>

                        <div class="form-group">
                            <label>Alamat Customer</label>
                            <input type="text" name="alamat_customer" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>No Kendaraan</label>
                            <input type="text" name="no_kendaraan" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Driver</label>
                            <input type="text" name="driver" class="form-control" required>
                        </div>

                        <h4 class="mt-4">Daftar Barang</h4>

                        <div class="barang-container" id="barangContainer"></div>

                        <button type="button" class="btn btn-secondary mt-2" onclick="tambahBarang()">
                            + Tambah Barang
                        </button>

                        <button type="submit" name="simpan" class="btn btn-success mt-3">
                            Simpan
                        </button>
                    </form>

                </div>
            </div>
        </section>
    </div>
</div>

<script>
let daftarBarang = [];

// Auto isi customer + load barang PO
document.getElementById('no_po').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    const customer = selected.getAttribute('data-customer') || '';
    document.getElementById('nama_customer').value = customer;

    const po = this.value;
    const container = document.getElementById('barangContainer');
    container.innerHTML = '<small class="text-muted">Memuat barang...</small>';

    if (!po) {
        container.innerHTML = '';
        return;
    }

    fetch('get_barang_po.php?po=' + po)
        .then(res => res.json())
        .then(data => {
            daftarBarang = data;
            container.innerHTML = '';
            tambahBarang(); // munculkan 1 baris pertama otomatis
        })
        .catch(() => {
            container.innerHTML = '<small class="text-danger">Gagal memuat barang</small>';
        });
});

// Tambah baris barang
function tambahBarang() {
    const container = document.getElementById('barangContainer');

    if (daftarBarang.length === 0) {
        container.innerHTML = '<small class="text-danger">Pilih No PO terlebih dahulu</small>';
        return;
    }

    const div = document.createElement('div');
    div.classList.add('barang-group');

    let options = '<option value="">-- Pilih Barang --</option>';
    daftarBarang.forEach(item => {
        options += `<option value="${item}">${item}</option>`;
    });

    div.innerHTML = `
        <input type="number" name="qty[]" placeholder="Qty" class="form-control" required>
        <select name="barang[]" class="form-control" required>
            ${options}
        </select>
        <input type="text" name="keterangan[]" placeholder="Keterangan" class="form-control">
        <button type="button" onclick="hapusBarang(this)" class="btn btn-danger ml-2">
            Hapus
        </button>
    `;

    container.appendChild(div);
}

// Hapus baris barang
function hapusBarang(btn) {
    btn.parentElement.remove();
}
</script>


<?php app_close(); ?>
</body>
</html>
