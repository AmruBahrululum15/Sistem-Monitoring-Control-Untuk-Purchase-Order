<?php
require_once __DIR__ . '/layouts/app.php';
if ($_SESSION['role'] !== 'ppic') {
    http_response_code(403);
    exit('Akses ditolak.');
}
$db = auth_db(false);
$id = (int) auth_input('id', $_GET);
$po = $db->execute_query('SELECT * FROM po_masuk WHERE id = ?', [$id])->fetch_assoc();
$error = '';
if (!$po) {
    http_response_code(404);
} elseif (auth_post()) {
    $status = auth_input('status_ppic');
    $notes = trim(auth_input('catatan_penolakan'));
    if (in_array($status, ['Diterima','Tidak Diterima'], true)) {
        $db->execute_query('UPDATE po_masuk SET status_ppic=?, catatan_penolakan=? WHERE id=?', [$status,$notes,$id]);
        auth_redirect('dashboard_ppic.php');
    }
    $error = 'Pilih status respons yang valid.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Detail PO | Namura</title><?php app_head(); ?></head>
<body class="ws-app"><?php app_open('Detail Purchase Order'); ?>
<?php if (!$po): ?>
    <?php app_heading('Purchase order tidak ditemukan'); ?>
    <a class="ws-button" href="dashboard_ppic.php">Kembali ke Dashboard PPIC</a>
<?php else:
    app_heading($po['po_number'], $po['supplier'], '<a class="ws-button" href="dashboard_ppic.php">Kembali ke daftar</a>');
    $status = $po['status_ppic'];
    $tone = $status === 'Diterima' ? 'success' : ($status === 'Tidak Diterima' ? 'danger' : 'warning');
?>
    <div class="ws-detail-grid">
        <section class="ws-panel ws-padded">
            <h3>Ringkasan purchase order</h3>
            <dl class="ws-definition">
                <?php foreach (['Customer'=>$po['supplier'],'Tanggal PO'=>date('d/m/Y',strtotime($po['tanggal'])),
                    'Nama barang'=>$po['nama_barang'],'Jumlah'=>number_format((int)$po['jumlah'],0,',','.'),
                    'Harga'=>'Rp ' . number_format((float)$po['harga'],0,',','.'),'Status PO'=>$po['status']] as $label=>$value): ?>
                    <div><dt><?= auth_e($label) ?></dt><dd><?= auth_e($value) ?></dd></div>
                <?php endforeach ?>
            </dl>
        </section>
        <section class="ws-panel ws-padded">
            <h3>Respons PPIC</h3>
            <p><span class="ws-badge" data-tone="<?= $tone ?>"><?= auth_e($status ?? 'Belum Direspon') ?></span></p>
            <?php if ($error): ?><p role="alert"><?= auth_e($error) ?></p><?php endif ?>
            <form method="post" class="ws-form">
                <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
                <label>Status PPIC<select name="status_ppic" required><option value="">Pilih keputusan</option>
                <?php foreach (['Diterima','Tidak Diterima'] as $choice): ?><option <?= $choice===$status?'selected':'' ?>><?= $choice ?></option><?php endforeach ?></select></label>
                <label>Catatan PPIC<textarea name="catatan_penolakan" rows="4" placeholder="Masukkan catatan, jika diperlukan"><?= auth_e($po['catatan_penolakan'] ?? '') ?></textarea></label>
                <div class="ws-form-actions"><button class="ws-button ws-button-primary" type="submit">Simpan keputusan</button></div>
            </form>
        </section>
    </div>
<?php endif; app_close(); ?></body></html>
