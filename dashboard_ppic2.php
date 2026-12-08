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

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Ambil data PO masuk + total jumlah keluar
// Ambil data PO masuk + total jumlah keluar
$query = "
    SELECT 
        pm.po_number,
        pm.supplier AS customer,
        pm.nama_barang,
        pm.jumlah AS jumlah_po,
        IFNULL(bk.total_keluar, 0) AS jumlah_keluar,
        (pm.jumlah - IFNULL(bk.total_keluar,0)) AS selisih,
        CASE 
            WHEN IFNULL(bk.total_keluar,0) >= pm.jumlah THEN 'Selesai'
            ELSE 'Belum Selesai'
        END AS status_po
    FROM po_masuk pm
    LEFT JOIN (
        SELECT po_number, nama_barang, SUM(jumlah) AS total_keluar
        FROM barang_keluar
        WHERE MONTH(tanggal_keluar) = ?
        AND YEAR(tanggal_keluar) = ?
        GROUP BY po_number, nama_barang
    ) bk 
        ON pm.po_number = bk.po_number 
        AND pm.nama_barang = bk.nama_barang
    WHERE MONTH(pm.tanggal) = ? 
    AND YEAR(pm.tanggal) = ?
    ORDER BY pm.po_number DESC
";

$stmt = $mysqli->prepare($query);
$stmt->bind_param("ssss", $bulan, $tahun, $bulan, $tahun);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>PO Selesai & Outstanding</title>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <style>
        .btn-excel {
            background-color: #28a745 !important;
            color: white !important;
            font-weight: 500;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
        }
        .btn-excel i { margin-right: 6px; }

        .btn-pdf {
            background-color: #dc3545 !important;
            color: white !important;
            font-weight: 500;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
        }
        .btn-pdf i { margin-right: 6px; }

        /* Tambahan supaya sidebar full ke atas */
        .main-sidebar {
            margin-top: 0 !important;
        }
        .brand-link {
            margin-top: 0 !important;
            padding-top: 10px;
        }
    </style>

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('PO Selesai & Outstanding'); ?>
<div class="wrapper">

    <!-- Navbar Atas -->

        <ul class="navbar-nav ml-auto">
            <li class="nav-item">

            </li>
        </ul>

    <!-- Sidebar -->


    <!-- Konten -->
    <div class="content-wrapper">
        <div class="container mt-4">
            <h2>Data PO Selesai & Outstanding</h2>
                <br>
            <!-- Filter -->
            <form method="GET" class="form-inline mb-3">
                <label class="mr-2">Bulan:</label>
                <select name="bulan" class="form-control mr-2">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= sprintf('%02d', $i) ?>" <?= ($bulan == sprintf('%02d', $i)) ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>

                <label class="mr-2">Tahun:</label>
                <select name="tahun" class="form-control mr-2">
                    <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                        <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                    <?php endfor; ?>
                </select>

                <button type="submit" class="btn btn-primary">Filter</button>
            </form>


            <!-- Tabel -->
            <table id="tabelPO" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>No PO</th>
                        <th>Customer</th>
                        <th>Nama Barang</th>
                        <th>Jumlah PO</th>
                        <th>Jumlah Keluar</th>
                        <th>Selisih (Outstanding)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['po_number']) ?></td>
                        <td><?= htmlspecialchars($row['customer']) ?></td>
                        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                        <td><?= $row['jumlah_po'] ?></td>
                        <td><?= $row['jumlah_keluar'] ?></td>
                        <td>
                            <?php if ($row['selisih'] > 0): ?>
                                <span class="text-danger font-weight-bold"><?= $row['selisih'] ?></span>
                            <?php else: ?>
                                <span class="text-success">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status_po'] == 'Selesai'): ?>
                                <span class="badge badge-success"><?= $row['status_po'] ?></span>
                            <?php else: ?>
                                <span class="badge badge-danger"><?= $row['status_po'] ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script>
    $(document).ready(function () {
        let table = $('#tabelPO').DataTable({
            dom: '<"d-flex justify-content-between align-items-center mb-3"fB>rtip',
            language: {
                search: "",
                searchPlaceholder: "Cari PO / Customer / Barang ..."
            },
            buttons: [
                {
                    extend: 'excelHtml5',
                    text: '<i class="fas fa-file-excel"></i> Export Excel',
                    className: 'btn-excel mr-2',
                    title: 'Laporan PO Selesai & Outstanding'
                },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fas fa-file-pdf"></i> Export PDF',
                    className: 'btn-pdf',
                    title: 'Laporan PO Selesai & Outstanding',
                    orientation: 'landscape',
                    pageSize: 'A4',
                    customize: function (doc) {
                        doc.content[1].margin = [0, 0, 0, 30];

                        let today = new Date();
                        let options = { day: '2-digit', month: 'long', year: 'numeric' };
                        let tanggalCetak = today.toLocaleDateString('id-ID', options);

                        const urlParams = new URLSearchParams(window.location.search);
                        const bulan = urlParams.get('bulan') || '';
                        const tahun = urlParams.get('tahun') || '';
                        const namaBulan = bulan
                            ? new Date(0, bulan - 1).toLocaleString('id-ID', { month: 'long' })
                            : 'Semua Bulan';
                        const periode = `${namaBulan} ${tahun || ''}`;

                        // Header di atas tabel
                        doc.content.splice(0, 0, {
                            alignment: 'center',
                            margin: [0, 0, 0, 10],
                            stack: [

                                { text: 'Periode: ' + periode, fontSize: 10, italics: true }
                            ]
                        });

                        // Footer tanda tangan
                        doc.content.push({
                            margin: [0, 40, 0, 0],
                            alignment: 'right',
                            table: {
                                widths: ['*', 200],
                                body: [
                                    [
                                        '',
                                        {
                                            stack: [
                                                { text: 'Bogor, ' + tanggalCetak, alignment: 'center', margin: [0, 0, 0, 40] },
                                                { text: '_________________________', alignment: 'center' },
                                                { text: 'PPIC Dept', alignment: 'center', margin: [0, 5, 0, 0] }
                                            ]
                                        }
                                    ]
                                ]
                            },
                            layout: 'noBorders'
                        });
                    }
                }
            ]
        });

        $(".dataTables_filter input")
            .addClass("form-control d-inline-block")
            .css("width", "250px");

        $(".dataTables_filter").addClass("d-flex align-items-center");
        $(".dataTables_filter").append(
            '<button id="btnCari" class="btn btn-primary ml-2"><i class="fas fa-search"></i> Cari</button>'
        );

        $("#btnCari").on("click", function () {
            table.search($(".dataTables_filter input").val()).draw();
        });
    });
</script>

<?php app_close(); ?>
</body>
</html>
