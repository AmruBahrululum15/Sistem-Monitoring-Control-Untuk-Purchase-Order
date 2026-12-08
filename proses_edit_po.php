<?php
require_once __DIR__ . '/auth/guard.php';
if ($_SESSION['role'] !== 'purchasing') {
    http_response_code(403);
    exit;
}
if (!auth_post()) {
    auth_redirect('datapomasuk.php');
}

try {
    auth_db(false)->execute_query('UPDATE po_masuk SET po_number=?, supplier=?, nama_barang=?, jumlah=?, tanggal=?, harga=? WHERE id=?', [
        auth_input('po_number'), auth_input('supplier'), auth_input('nama_barang'), auth_input('jumlah'),
        auth_input('tanggal'), (int) auth_input('harga'), (int) auth_input('id'),
    ]);
    $_SESSION['success'] = 'Purchase order berhasil diperbarui.';
} catch (mysqli_sql_exception $exception) {
    error_log('ControlPO purchase order edit failed: ' . $exception->getCode());
    $_SESSION['error'] = true;
}
auth_redirect('datapomasuk.php');
