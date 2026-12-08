<?php
require_once __DIR__ . '/auth/guard.php';
if (!in_array($_SESSION['role'], ['ppic','admin'], true)) {
    http_response_code(403);
    exit;
}
if (auth_post()) {
    $id = (int) auth_input('id');
    auth_tx(static function () use ($id) {
        auth_sql('DELETE FROM konfirmasi_pengiriman WHERE id = ?', [$id]);
        auth_sql("DELETE FROM private_documents WHERE scope = 'shipping' AND record_id = ?", [$id]);
    });
}
auth_redirect('upload_konfirmasi_pengiriman.php');
