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

// Approve PO
if (isset($_POST['approve'])) {
    $id = mysqli_real_escape_string($controlpo, $_POST['id']);
    $update_query = "UPDATE uploads SET status='Approved', rejection_reason=NULL WHERE id='$id'";
    mysqli_query($controlpo, $update_query);
    header("Location: approve_po.php?success=PO Approved");
    exit();
}

// Reject PO
if (isset($_POST['reject'])) {
    $id = mysqli_real_escape_string($controlpo, $_POST['id']);
    $reason = mysqli_real_escape_string($controlpo, $_POST['reason']);
    $update_query = "UPDATE uploads SET status='Rejected', rejection_reason='$reason' WHERE id='$id'";
    mysqli_query($controlpo, $update_query);
    header("Location: approve_po.php?success=PO Rejected");
    exit();
}

// Ambil semua data uploads
$query = "SELECT * FROM uploads ORDER BY id DESC";
$po_result = mysqli_query($controlpo, $query);
if (!$po_result) {
    die("Query gagal: " . mysqli_error($controlpo));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Approve PO - PPIC</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Approve PO - PPIC'); ?>
<div class="wrapper">

    <!-- Navbar -->


    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="m-0">Approve Purchase Orders</h1>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar PO</h3>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>File</th>
                                    <th>Uploaded By</th>
                                    <th>Status</th>
                                    <th>Alasan Penolakan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($po = mysqli_fetch_assoc($po_result)): ?>
                                    <tr>
                                        <td><a href="download_document.php?scope=po&amp;id=<?= (int) $po['id'] ?>" target="_blank"><?= htmlspecialchars($po['file_name']) ?></a></td>
                                        <td><?= htmlspecialchars($po['uploaded_by']) ?></td>
                                        <td><?= htmlspecialchars($po['status']) ?></td>
                                        <td>
                                            <?php if ($po['status'] === 'Rejected' && !empty($po['rejection_reason'])): ?>
                                                <small><?= nl2br(htmlspecialchars($po['rejection_reason'])) ?></small>
                                            <?php else: ?>
                                                <em>-</em>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($po['status'] === 'Pending'): ?>
                                                <form action="" method="POST" style="display:inline-block;">
                                                    <input type="hidden" name="id" value="<?= $po['id'] ?>">
                                                    <button type="submit" name="approve" class="btn btn-success btn-sm">Approve</button>
                                                </form>

                                                <button class="btn btn-danger btn-sm" onclick="showRejectForm(<?= $po['id'] ?>)">Reject</button>

                                                <form id="reject-form-<?= $po['id'] ?>" action="" method="POST" style="display:none; margin-top:5px;">
                                                    <input type="hidden" name="id" value="<?= $po['id'] ?>">
                                                    <textarea name="reason" class="form-control mb-1" rows="2" placeholder="Alasan penolakan..." required></textarea>
                                                    <button type="submit" name="reject" class="btn btn-warning btn-sm">Kirim Penolakan</button>
                                                </form>
                                            <?php elseif ($po['status'] === 'Approved'): ?>
                                                <span class="badge badge-success">Approved</span>
                                            <?php elseif ($po['status'] === 'Rejected'): ?>
                                                <span class="badge badge-danger">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Footer -->

</div>

<!-- Script -->
<script>
function showRejectForm(id) {
    document.querySelectorAll("[id^='reject-form-']").forEach(form => {
        form.style.display = "none";
    });

    const selectedForm = document.getElementById('reject-form-' + id);
    if (selectedForm) {
        selectedForm.style.display = 'block';
    }
}
</script>

<!-- Footer -->


<?php app_close(); ?>
</body>
</html>
