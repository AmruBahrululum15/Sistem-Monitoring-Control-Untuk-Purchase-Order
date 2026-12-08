<?php
require_once __DIR__ . '/layouts/app.php';
require_once __DIR__ . '/layouts/po-filters.php';
if ($_SESSION['role'] !== 'purchasing') {
    auth_redirect('login.php');
}
$db = auth_db(false);
$filters = po_filters();
[$where, $params] = po_where($filters);
$totals = $db->execute_query("SELECT COUNT(*) AS records, COALESCE(SUM(jumlah),0) AS quantity, COALESCE(SUM(harga),0) AS value FROM po_masuk WHERE $where", $params)->fetch_assoc();
$customers = $db->execute_query('SELECT DISTINCT supplier FROM po_masuk WHERE tanggal >= ? AND tanggal < ? ORDER BY supplier', po_period($filters));
$years = $db->query('SELECT DISTINCT YEAR(tanggal) AS year FROM po_masuk ORDER BY year DESC')->fetch_all(MYSQLI_ASSOC);
$yearOptions = array_unique([$filters['tahun'], (int) date('Y'), ...array_map('intval', array_column($years, 'year'))]);
rsort($yearOptions);
$columns = ['po_number'=>'PO Number','supplier'=>'Customer','nama_barang'=>'Nama barang','jumlah'=>'Jumlah','tanggal'=>'Tanggal','harga'=>'Harga'];
$sort = auth_input('sort', $_GET);
$sort = isset($columns[$sort]) ? $sort : 'tanggal';
$direction = auth_input('dir', $_GET) === 'asc' ? 'ASC' : 'DESC';
$size = (int) auth_input('size', $_GET);
$size = in_array($size, [10,25,50,100], true) ? $size : 25;
$count = (int) $totals['records'];
$pages = max(1, (int) ceil($count / $size));
$page = min($pages, max(1, (int) auth_input('page', $_GET)));
$offset = ($page - 1) * $size;
$rows = $db->execute_query("SELECT * FROM po_masuk WHERE $where ORDER BY $sort $direction, id DESC LIMIT ? OFFSET ?", [...$params, $size, $offset]);
$url = static fn(array $change = []): string => 'datapomasuk.php?' . http_build_query(array_replace($filters, ['sort'=>$sort,'dir'=>strtolower($direction),'size'=>$size,'page'=>$page], $change));
$money = static fn($value): string => 'Rp ' . number_format((float) $value, 0, ',', '.');
$months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$success = $_SESSION['success'] ?? '';
$error = isset($_SESSION['error']);
unset($_SESSION['success'], $_SESSION['error']);

function po_dialog_header(string $id, string $title): void
{
    ?><div class="ws-dialog-header"><h2 id="<?= $id ?>"><?= auth_e($title) ?></h2><button type="button" class="ws-icon-button" data-ws-dismiss aria-label="Tutup"><?= app_icon('close') ?></button></div><?php
}

function po_form(bool $editing): void
{
    $id = $editing ? 'po-edit' : 'po-add';
    ?>
    <dialog class="ws-dialog" id="<?= $id ?>" aria-labelledby="<?= $id ?>-title">
        <?php po_dialog_header($id . '-title', $editing ? 'Edit purchase order' : 'Tambah purchase order'); ?>
        <form class="ws-form" method="post" action="<?= $editing ? 'proses_edit_po.php' : 'proses_tambah_po.php' ?>">
            <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
            <?php if ($editing): ?><input type="hidden" name="id"><input type="hidden" name="edit" value="1"><?php endif ?>
            <div class="ws-form-grid">
                <label>PO Number <input name="po_number" maxlength="50" required autofocus></label>
                <label>Nama customer <input name="supplier" maxlength="100" required></label>
                <label>Nama barang <input name="nama_barang" maxlength="100" required></label>
                <label>Jumlah <input name="jumlah" type="number" min="1" required></label>
                <label>Tanggal PO <input name="tanggal" type="date" required></label>
                <label>Harga (Rp) <input name="harga" type="number" min="1" required></label>
            </div>
            <div class="ws-form-actions"><button type="button" class="ws-button" data-ws-dismiss>Batal</button>
                <button type="submit" class="ws-button ws-button-primary"><?= $editing ? 'Simpan perubahan' : 'Simpan PO' ?></button></div>
        </form>
    </dialog>
    <?php
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Data PO Masuk | Namura</title><?php app_head(); ?></head>
<body class="ws-app"><?php app_open('Data PO Masuk'); ?>
<?php
app_heading('Data PO Masuk', 'Kelola dan monitor seluruh purchase order pelanggan.',
    '<button class="ws-button ws-button-primary" data-ws-dialog="po-add" type="button">' . app_icon('plus') . ' Tambah PO</button>');
app_metrics(['Total purchase order'=>number_format($count,0,',','.'), 'Total quantity'=>number_format((int) $totals['quantity'],0,',','.'), 'Total nilai PO'=>$money($totals['value'])]);
?>
<?php if ($success): ?><div class="ws-toast" role="status"><?= auth_e($success) ?></div><?php endif ?>
<?php if ($error): ?><div class="ws-toast" role="alert">Perubahan belum tersimpan. Periksa isian dan coba lagi.</div><?php endif ?>
<section class="ws-panel" aria-label="Daftar purchase order">
    <div class="ws-toolbar">
        <form method="get" class="ws-filter">
            <label class="ws-search">Cari PO<span class="ws-field-icon"><?= app_icon('search') ?><input name="q" value="<?= auth_e($filters['q']) ?>" maxlength="150" placeholder="PO, customer, atau barang"></span></label>
            <label>Bulan<select name="bulan"><?php foreach ($months as $index => $month): ?><option value="<?= $index+1 ?>" <?= $filters['bulan'] === $index+1 ? 'selected' : '' ?>><?= auth_e($month) ?></option><?php endforeach ?></select></label>
            <label>Tahun<select name="tahun"><?php foreach ($yearOptions as $year): ?><option value="<?= $year ?>" <?= $filters['tahun'] === $year ? 'selected' : '' ?>><?= $year ?></option><?php endforeach ?></select></label>
            <label>Customer<select name="customer"><option value="">Semua customer</option><?php if ($filters['customer'] !== ''): ?><option selected value="<?= auth_e($filters['customer']) ?>"><?= auth_e($filters['customer']) ?></option><?php endif ?><?php while ($customer = $customers->fetch_assoc()): if ($customer['supplier'] !== $filters['customer']): ?><option><?= auth_e($customer['supplier']) ?></option><?php endif; endwhile ?></select></label>
            <input type="hidden" name="size" value="<?= $size ?>">
            <button class="ws-button" type="submit">Terapkan</button><a class="ws-button" href="datapomasuk.php">Reset</a>
        </form>
        <details class="ws-popover"><summary class="ws-button"><?= app_icon('download') ?> Export <?= app_icon('down') ?></summary>
            <div class="ws-menu"><?php foreach (['excel'=>'Excel','pdf'=>'PDF'] as $type => $label): ?><a href="exportpomasuk.php?<?= auth_e(http_build_query($filters + ['type'=>$type])) ?>">Export <?= $label ?></a><?php endforeach ?></div>
        </details>
    </div>
    <?php if (!$count): ?>
        <div class="ws-empty"><?= app_icon('file') ?>
            <?php if ($filters['q'] !== '' || $filters['customer'] !== ''): ?><h2>Tidak ada hasil yang cocok</h2><p>Coba kata kunci lain atau reset filter pencarian.</p><a class="ws-button" href="<?= auth_e($url(['q'=>'','customer'=>'','page'=>1])) ?>">Reset pencarian</a>
            <?php else: ?><h2>Belum ada purchase order</h2><p>Belum terdapat purchase order pada periode yang dipilih.</p><button type="button" class="ws-button" data-ws-dialog="po-add"><?= app_icon('plus') ?> Tambah PO</button><?php endif ?>
        </div>
    <?php else: ?>
        <div class="ws-table-scroll" tabindex="0" aria-label="Tabel purchase order"><table>
            <thead><tr><th scope="col">No.</th><?php foreach ($columns as $key => $label): ?>
                <th scope="col" <?= $key === $sort ? 'aria-sort="' . ($direction === 'ASC' ? 'ascending' : 'descending') . '"' : '' ?> class="<?= in_array($key,['jumlah','harga'],true) ? 'ws-number' : '' ?>">
                    <a href="<?= auth_e($url(['sort'=>$key,'dir'=>$sort === $key && $direction === 'ASC' ? 'desc' : 'asc','page'=>1])) ?>"><?= auth_e($label) ?> <span aria-hidden="true"><?= $sort === $key ? ($direction === 'ASC' ? '↑' : '↓') : '↕' ?></span></a></th>
            <?php endforeach ?><th scope="col">Aksi</th></tr></thead>
            <tbody><?php $number = $offset; while ($row = $rows->fetch_assoc()):
                $payload = array_intersect_key($row, array_flip(['id','po_number','supplier','nama_barang','jumlah','tanggal','harga']));
                $details = $payload + ['status'=>$row['status'],'ppic'=>$row['status_ppic'],'notes'=>$row['catatan_penolakan']];
                $details['harga'] = $money($row['harga']);
                $details['tanggal'] = date('d/m/Y', strtotime($row['tanggal']));
                $data = auth_e(json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE));
                $detailData = auth_e(json_encode($details, JSON_INVALID_UTF8_SUBSTITUTE));
                ?>
                <tr>
                    <td><?= ++$number ?></td>
                    <td><button type="button" class="ws-po-link ws-link-button" data-ws-dialog="po-detail" data-ws-values="<?= $detailData ?>"><?= auth_e($row['po_number']) ?></button></td>
                    <td><?= auth_e($row['supplier']) ?></td><td><?= auth_e($row['nama_barang']) ?></td>
                    <td class="ws-number"><?= number_format((int) $row['jumlah'],0,',','.') ?></td>
                    <td><?= auth_e($details['tanggal']) ?></td><td class="ws-number"><?= auth_e($details['harga']) ?></td>
                    <td><details class="ws-popover ws-row-actions"><summary class="ws-icon-button" aria-label="Aksi PO <?= auth_e($row['po_number']) ?>"><?= app_icon('more') ?></summary>
                        <div class="ws-menu">
                            <button type="button" data-ws-dialog="po-detail" data-ws-values="<?= $detailData ?>">Lihat detail</button>
                            <button type="button" data-ws-dialog="po-edit" data-ws-values="<?= $data ?>">Edit</button>
                            <form action="proses_hapus_po.php" method="post"><input type="hidden" name="csrf" value="<?= auth_csrf() ?>"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="ws-danger-action" type="submit" data-ws-confirm="Hapus purchase order ini?">Hapus</button></form>
                        </div>
                    </details></td>
                </tr>
            <?php endwhile ?></tbody>
        </table></div>
        <div class="ws-pagination"><span>Menampilkan <?= $offset + 1 ?>–<?= min($offset+$size,$count) ?> dari <?= $count ?> PO</span>
            <form method="get" class="ws-page-links"><?php foreach ($filters + ['sort'=>$sort,'dir'=>strtolower($direction)] as $key=>$value): ?><input type="hidden" name="<?= $key ?>" value="<?= auth_e($value) ?>"><?php endforeach ?>
                <label for="page-size">Baris per halaman</label><select id="page-size" name="size"><?php foreach ([10,25,50,100] as $option): ?><option <?= $size===$option?'selected':'' ?>><?= $option ?></option><?php endforeach ?></select><button type="submit" class="ws-button">Terapkan</button></form>
            <nav class="ws-page-links" aria-label="Halaman purchase order">
                <?php if ($page>1): ?><a class="ws-button" rel="prev" href="<?= auth_e($url(['page'=>$page-1])) ?>">Sebelumnya</a><?php endif ?>
                <span aria-current="page"><?= $page ?> / <?= $pages ?></span>
                <?php if ($page<$pages): ?><a class="ws-button" rel="next" href="<?= auth_e($url(['page'=>$page+1])) ?>">Berikutnya</a><?php endif ?>
            </nav>
        </div>
    <?php endif ?>
</section>
<?php po_form(false); po_form(true); ?>
<dialog class="ws-dialog" id="po-detail" aria-labelledby="po-detail-title">
    <?php po_dialog_header('po-detail-title','Detail purchase order'); ?>
    <dl class="ws-definition"><?php foreach (['po_number'=>'PO Number','supplier'=>'Customer','nama_barang'=>'Nama barang','jumlah'=>'Jumlah','tanggal'=>'Tanggal','harga'=>'Harga','status'=>'Status PO','ppic'=>'Status PPIC','notes'=>'Catatan PPIC'] as $key=>$label): ?>
        <div><dt><?= $label ?></dt><dd data-ws-value="<?= $key ?>"></dd></div>
    <?php endforeach ?></dl>
</dialog>
<?php app_close(); ?></body></html>
