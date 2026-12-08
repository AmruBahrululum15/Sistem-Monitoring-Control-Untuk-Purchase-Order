<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pilih Barang untuk Invoice</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Pilih Barang untuk Invoice'); ?>
<div class="wrapper">

    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid"><h4>Pilih Barang untuk Invoice</h4></div>
        </section>

        <section class="content">
            <div class="container-fluid">

                <!-- Filter -->
<div class="card">
    <div class="card-body">
        <form action="invoice.php" method="POST" id="invoiceForm">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="bulan">Pilih Bulan:</label>
                    <select id="bulan" class="form-select" name="bulan">
                        <option value="">Semua Bulan</option>
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?= str_pad($i, 2, "0", STR_PAD_LEFT) ?>">
                                <?= date("F", mktime(0, 0, 0, $i, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="tahun">Pilih Tahun:</label>
                    <select id="tahun" class="form-select" name="tahun">
                        <option value="">Semua Tahun</option>
                        <?php
                        $tahun_sekarang = date("Y");
                        for ($i = $tahun_sekarang; $i >= $tahun_sekarang - 5; $i--): ?>
                            <option value="<?= $i ?>"><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-6 d-flex align-items-end justify-content-end">
                    <button id="filterBtn" type="button" class="btn btn-primary me-2">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-invoice"></i> Generate Invoice
                    </button>
                </div>
            </div>

            <!-- Tabel -->
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Pilih</th>
                            <th>PO Number</th>
                            <th>Customer</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Harga (Pcs)</th>
                        </tr>
                    </thead>
                    <tbody id="barang-list">
                        <!-- Data AJAX -->
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</div>

</div>

<script>
function loadBarangKeluar() {
    let bulan = $("#bulan").val();
    let tahun = $("#tahun").val();

    $.ajax({
        url: "get_barang_keluar.php",
        method: "GET",
        data: { bulan: bulan, tahun: tahun },
        dataType: "json",
        success: function (data) {
            let html = "";
            data.forEach((row) => {
                html += `
                    <tr>
                        <td>
                            <input type="checkbox" name="selected_items[]" value="${row.id}">
                        </td>
                        <td>${row.po_number ?? '-'}</td>
                        <td>${row.nama_supplier ?? 'Tidak Ada'}</td>
                        <td>${row.nama_barang ?? '-'}</td>
                        <td>${row.jumlah ?? 0}</td>
                        <td>Rp ${parseInt(row.harga ?? 0).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });
            $("#barang-list").html(html);
        },
        error: function (xhr, status, error) {
            console.error("Error fetching data:", error);
        },
    });
}

// Load awal
loadBarangKeluar();

// Filter
$("#filterBtn").click(function () {
    loadBarangKeluar();
});
</script>
<?php app_close(); ?>
</body>
</html>
