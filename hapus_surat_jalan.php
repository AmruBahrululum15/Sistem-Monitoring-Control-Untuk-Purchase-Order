<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
$controlpo = auth_db(false);

if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['no_surat'])) {
    $no_surat = mysqli_real_escape_string($controlpo, $_GET['no_surat']);
    $delete = mysqli_query($controlpo, "DELETE FROM surat_jalan WHERE no_surat = '$no_surat'");
    if ($delete) {
        header("Location: data_surat_jalan.php?deleted=1");
        exit();
    } else {
        echo "Gagal menghapus data.";
    }
} else {
    echo "No surat tidak valid.";
}
?>
