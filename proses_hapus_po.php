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
    $db = auth_db(false);
    $db->execute_query('DELETE FROM po_masuk WHERE id = ?', [(int) auth_input('id')]);
    if ($db->affected_rows === 1) {
        $_SESSION['success'] = 'Purchase order dihapus.';
    }
} catch (mysqli_sql_exception $exception) {
    error_log('ControlPO purchase order delete failed: ' . $exception->getCode());
    $_SESSION['error'] = true;
}
auth_redirect('datapomasuk.php');
