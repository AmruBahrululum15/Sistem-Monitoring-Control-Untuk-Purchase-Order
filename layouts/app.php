<?php
require_once __DIR__ . '/../auth/guard.php';

function app_icon(string $name): string
{
    $icons = [
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8"/>',
        'box'=>'<path d="m21 8-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5m-9 5v8m-4.5-15.5 9 5"/>',
        'truck'=>'<path d="M1 4h15v13H1zM16 8h4l3 4v5h-7"/><circle cx="5.5" cy="18" r="2.5"/><circle cx="18.5" cy="18" r="2.5"/>',
        'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
        'chevron'=>'<path d="m9 18 6-6-6-6"/>',
        'down'=>'<path d="m6 9 6 6 6-6"/>',
        'more'=>'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'download'=>'<path d="M12 3v12m-4-4 4 4 4-4M4 17v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'close'=>'<path d="m18 6-12 12M6 6l12 12"/>',
    ];
    return '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
}

function app_navigation(string $role): array
{
    return match ($role) {
        'purchasing' => [
            'Ringkasan'=>['Dashboard'=>['dashboard_purchasing.php','grid']],
            'Pengadaan'=>['Data PO Masuk'=>['datapomasuk.php','file'],'Pembelian Barang'=>['pembelian.php','box'],
                'Daftar Pembelian'=>['pembelian_list.php','file'],'Master Barang'=>['master_barang.php','box']]],
        'ppic' => ['Ringkasan'=>['Dashboard'=>['dashboard_ppic.php','grid']],
            'Perencanaan & Pengiriman'=>['Monitoring PO'=>['dashboard_ppic2.php','file'],'Barang Keluar'=>['databarangkeluar.php','box'],
                'Konfirmasi Pengiriman'=>['approve_konfirmasi_pengiriman.php','truck'],'Buat Surat Jalan'=>['surat_jalan.php','file'],
                'Riwayat Surat Jalan'=>['data_surat_jalan.php','truck'],'Pilih Barang'=>['pilih_barang.php','box']]],
        'produksi' => ['Produksi'=>['Dashboard Produksi'=>['dashboard_produksi.php','grid']]],
        'gudang' => ['Ringkasan'=>['Dashboard'=>['dashboard_warehouse.php','grid']],
            'Inventaris & Pengiriman'=>['Barang Finish Good'=>['barang_finish_good.php','box'],'Stok Consumable'=>['barang_consumable.php','box'],
                'Barang Keluar Consumable'=>['barang_keluar_consumable.php','box'],'Pengiriman'=>['barang_pengiriman.php','truck']]],
        'finance' => ['Keuangan'=>['Daftar Invoice'=>['invoice_list.php','file'],'Pilih Barang'=>['pilih_barang.php','box']]],
        'admin' => ['Administrasi'=>['Account Requests'=>['account_requests.php','grid']]],
        default => [],
    };
}

function app_head(): void
{
    echo '<meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="css/workspace.css"><script src="js/workspace.js" defer></script>';
}

function app_open(string $title): void
{
    global $authCurrentUser;
    $user = $authCurrentUser;
    $role = strtolower($user['role']);
    $department = ['admin'=>'Administrator','purchasing'=>'Purchasing','ppic'=>'PPIC','produksi'=>'Produksi','gudang'=>'Warehouse','finance'=>'Finance'][$role];
    $page = strtolower(basename($_SERVER['SCRIPT_NAME']));
    $home = auth_roles()[$user['role']];
    $groups = app_navigation($role);
    $review = auth_has($user, 'review_accounts') || auth_has($user, 'manage_access');
    if ($review && $role !== 'admin') {
        $groups += app_navigation('admin');
    }
    if (in_array($page, ['dashboard.php','index.php','masuk.php','keluar.php','perbulan.php'], true)) {
        $groups['Persediaan WIP'] = ['Ringkasan WIP'=>['dashboard.php','grid'],'Data PO Barang'=>['index.php','file'],
            'Barang Masuk WIP'=>['masuk.php','box'],'Barang Keluar WIP'=>['keluar.php','box'],'Laporan Per Bulan'=>['perbulan.php','file']];
    }
    $current = ['pembelian_edit.php'=>'pembelian_list.php','detail_pembelian.php'=>'pembelian_list.php',
        'detail_po.php'=>'dashboard_ppic.php','approve_po.php'=>'dashboard_ppic.php','admin.php'=>'account_requests.php',
        'edit_barang_fg.php'=>'barang_finish_good.php','edit_barang_consumable.php'=>'barang_consumable.php',
        'edit_pengiriman.php'=>'barang_pengiriman.php','edit_barangkeluar.php'=>'databarangkeluar.php'][$page] ?? $page;
    $name = $user['full_name'] ?: $user['username'];
    $initials = mb_strtoupper(mb_substr($name, 0, 2));
    $pending = $review ? (int) auth_row("SELECT COUNT(*) AS total FROM users WHERE account_status = 'pending'")['total'] : 0;
    ?>
    <a class="ws-skip" href="#workspace-content">Lewati ke konten</a>
    <button type="button" class="ws-overlay" data-ws-close aria-label="Tutup navigasi" hidden></button>
    <aside class="ws-sidebar" id="workspace-sidebar" aria-label="Navigasi workspace">
        <a class="ws-brand" href="<?= auth_e($home) ?>"><img src="logonamura.png" alt=""><span>Purchase Order System<small>PT. Namura Tehnik Sejahtera</small></span></a>
        <div class="ws-workspace"><span>Workspace</span><strong><?= auth_e($department) ?></strong></div>
        <nav class="ws-nav" aria-label="Menu utama">
        <?php foreach ($groups as $section => $links): ?>
            <div class="ws-group"><p><?= auth_e($section) ?></p>
            <?php foreach ($links as $label => [$url, $icon]): ?>
                <a href="<?= auth_e($url) ?>" title="<?= auth_e($label) ?>" <?= $current === $url ? 'aria-current="page"' : '' ?>>
                    <?= app_icon($icon) ?><span><?= auth_e($label) ?></span>
                    <?php if ($url === 'account_requests.php' && $pending): ?><small><?= $pending ?></small><?php endif ?>
                </a>
            <?php endforeach ?>
            </div>
        <?php endforeach ?>
        </nav>
        <div class="ws-sidebar-account"><span class="ws-avatar"><?= auth_e($initials) ?></span><div><strong><?= auth_e($name) ?></strong><small><?= auth_e($department) ?></small></div></div>
    </aside>
    <div class="ws-frame">
        <header class="ws-topbar">
            <button class="ws-icon-button" type="button" data-ws-toggle aria-controls="workspace-sidebar" aria-expanded="true" aria-label="Tampilkan atau sembunyikan navigasi"><?= app_icon('menu') ?></button>
            <nav class="ws-breadcrumb" aria-label="Breadcrumb"><a href="<?= auth_e($home) ?>"><?= auth_e($department) ?></a><?= app_icon('chevron') ?><span aria-current="page"><?= auth_e($title) ?></span></nav>
            <div class="ws-top-actions">
                <?php if ($review): ?>
                <details class="ws-popover"><summary class="ws-icon-button" aria-label="Notifikasi"><?= app_icon('bell') ?><?php if ($pending): ?><span class="ws-dot"></span><?php endif ?></summary>
                    <div class="ws-menu"><strong>Notifikasi</strong><a href="account_requests.php?status=pending"><?= $pending ? $pending . ' pengajuan menunggu review' : 'Tidak ada pengajuan tertunda' ?></a></div>
                </details>
                <?php endif ?>
                <details class="ws-popover"><summary class="ws-profile-trigger" aria-label="Menu akun"><span class="ws-avatar"><?= auth_e($initials) ?></span><span class="ws-profile-name"><?= auth_e($name) ?></span><?= app_icon('down') ?></summary>
                    <div class="ws-menu"><strong>Profil saya</strong><small><?= auth_e($user['username']) ?> · <?= auth_e($department) ?></small><?php if ($user['email']): ?><small><?= auth_e($user['email']) ?></small><?php endif ?><?php if ($role === 'admin'): ?><a href="change_password.php">Ubah kata sandi</a><?php elseif ($user['email']): ?><a href="lupa_password.php">Ubah kata sandi</a><?php endif ?><a href="logout.php">Keluar</a></div>
                </details>
            </div>
        </header>
        <div class="ws-content" id="workspace-content" role="main" tabindex="-1">
    <?php
}

function app_close(): void
{
    ?>
        </div>
        <footer class="ws-footer">© <?= date('Y') ?> PT. Namura Tehnik Sejahtera <span>Purchase Order System</span></footer>
    </div>
    <?php
}

function app_heading(string $title, string $description = '', string $actions = ''): void
{
    ?><header class="ws-page-heading"><div><h1><?= auth_e($title) ?></h1><?php if ($description): ?><p><?= auth_e($description) ?></p><?php endif ?></div><?= $actions ?></header><?php
}

function app_metrics(array $metrics): void
{
    ?><div class="ws-metrics"><?php foreach ($metrics as $label => $value): ?>
        <div class="ws-metric"><span><?= auth_e($label) ?></span><strong><?= auth_e($value) ?></strong></div>
    <?php endforeach ?></div><?php
}
