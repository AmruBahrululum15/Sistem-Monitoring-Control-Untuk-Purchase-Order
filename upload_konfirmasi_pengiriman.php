<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php    
require 'koneksi.php';
require_once __DIR__ . '/auth/documents.php';
if (!document_can_access_shipping()) {
    http_response_code(403);
    exit('Access denied.');
}
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

if (auth_post()) {
    if (isset($_POST['upload_file'])) {
        try {
            document_record('shipping', 'file_konfirmasi');
            $_SESSION['success'] = 'Dokumen berhasil diunggah.';
        } catch (DomainException $exception) {
            $_SESSION['error'] = $exception->getMessage();
        }
        auth_redirect('upload_konfirmasi_pengiriman.php');
    }

    if (!in_array($_SESSION['role'], ['ppic','admin'], true)) {
        http_response_code(403);
        exit('Access denied.');
    }

    if (isset($_POST['approve_id'])) {
        $approve_id = intval($_POST['approve_id']);
        $mysqli->query("UPDATE konfirmasi_pengiriman SET status = 'Approved', reason_rejected = NULL WHERE id = $approve_id");
        $_SESSION['success'] = "File telah disetujui.";

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    if (isset($_POST['reject_id'])) {
        $reject_id = intval($_POST['reject_id']);
        $reason = trim(auth_input('reason'));
        $mysqli->execute_query("UPDATE konfirmasi_pengiriman SET status = 'Rejected', reason_rejected = ? WHERE id = ?", [$reason, $reject_id]);
        $_SESSION['success'] = "File telah ditolak dengan alasan.";

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Tangani pesan notifikasi dari session
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Proses pencarian
$search = isset($_GET['search']) ? $mysqli->real_escape_string(trim($_GET['search'])) : '';
if ($search !== '') {
    $po_result = $mysqli->query("SELECT * FROM konfirmasi_pengiriman WHERE nama_file LIKE '%$search%' ORDER BY id DESC");
} else {
    $po_result = $mysqli->query("SELECT * FROM konfirmasi_pengiriman ORDER BY id DESC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Upload Data Pengiriman</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Upload Data Pengiriman'); ?>
<div class="wrapper">

    <!-- Navbar -->


    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content pt-4">
            <div class="container-fluid">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Upload Data Pengiriman</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                        <?php elseif ($error): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
                            <input type="hidden" name="upload_file" value="1">
                            <div class="form-group">
                                <label for="file_konfirmasi">Pilih File</label>
                                <input type="file" name="file_konfirmasi" class="form-control" required accept=".pdf,.png,.jpg,.jpeg,.xlsx">
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">
                                <i class="fas fa-upload"></i> Upload
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tabel List Dokumen -->
        <section class="content pt-2 pb-5">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">List of Documents</h3>
                    </div>
                    <div class="card-body">
                        <!-- Form Pencarian -->
                        <form method="GET" class="form-inline mb-3">
                            <input type="text" name="search" class="form-control mr-2" placeholder="Cari nama file..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Cari</button>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary ml-2"><i class="fas fa-sync"></i> Reset</a>
                        </form>

                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>File Name</th>
                                    <th>Status</th>
                                    <th>Alasan Penolakan</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($po_result->num_rows > 0): ?>
                                    <?php while ($po = $po_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <a href="download_document.php?scope=shipping&amp;id=<?= (int) $po['id'] ?>" target="_blank">
                                                <?= htmlspecialchars($po['nama_file']) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php if ($po['status'] == 'Pending'): ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php elseif ($po['status'] == 'Approved'): ?>
                                                <span class="badge badge-success">Approved</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($po['reason_rejected'] ?? '-') ?></td>
                                        <td>
                                            <?php if (in_array($_SESSION['role'], ['ppic','admin'], true)): ?>
                                            <form method="post" action="hapus_konfirmasi.php">
                                                <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
                                                <input type="hidden" name="id" value="<?= (int) $po['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus file ini?')">Delete</button>
                                            </form>
                                            <?php endif ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Data tidak ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>


        </section>
    </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<?php app_close(); ?>
</body>
</html>
