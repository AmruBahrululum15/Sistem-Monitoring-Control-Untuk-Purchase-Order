<?php
require_once __DIR__ . '/auth/guard.php';
if ($_SESSION['role'] !== 'purchasing') {
    http_response_code(403);
    exit;
}
if (auth_post()) {
    $name = trim(auth_input('nama_barang'));
    $code = auth_input('id');
    if ($name !== '' && $code !== '') {
        auth_db(false)->execute_query('UPDATE master_barang SET nama_barang = ? WHERE kode_barang = ?', [$name,$code]);
    }
}
auth_redirect('master_barang.php');
