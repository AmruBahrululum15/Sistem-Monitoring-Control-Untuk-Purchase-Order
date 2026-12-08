<?php
require_once __DIR__ . '/bootstrap.php';

auth_start();
$authCurrentUser = auth_user();
if (!$authCurrentUser) {
    auth_redirect('login.php' . (!empty($_SESSION['timed_out']) ? '?timeout=1' : ''));
}


$roleRoutes = [
    'purchasing' => ['dashboardpuchasing', 'pembelian_edit', 'pembelian_update', 'proses_simpan_pb', 'hapus_pembelian',
        'detail_pembelian', 'export_pembelian', 'export_pembelian_filter'],
    'produksi' => ['dashboard_produksi', 'export_produksi', 'update_status'],
    'gudang' => ['dashboard_warehouse', 'barang_finish_good', 'barang_pengiriman', 'barang_consumable',
        'barang_keluar_consumable', 'edit_barang_consumable', 'edit_barang_fg', 'edit_barangkeluar_consumable',
        'edit_pengiriman', 'hapus_barang_consumable', 'hapus_barang_fg', 'hapus_barang_keluar_consumable',
        'hapus_barangkeluar_consumable', 'hapus_pengiriman', 'tambah_barang_pengiriman', 'proses_tambah_barang_gudang',
        'export_excel_fg', 'export_pdf_fg', 'export_excel_consumable', 'export_pdf_consumable', 'export_excel_pengiriman',
        'export_pdf_pengiriman', 'export_pdf_barangkeluar_consumable', 'export_barang_keluar_consumable',
        'export_barang_keluar_consumable_excel'],
];
$route = strtolower(pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME));
foreach ($roleRoutes as $owner => $routes) {
    if (in_array($route, $routes, true) && $_SESSION['role'] !== $owner) {
        http_response_code(403);
        exit('Access denied.');
    }
}
