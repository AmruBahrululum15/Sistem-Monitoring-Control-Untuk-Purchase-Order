<?php
require_once __DIR__ . '/layouts/app.php';

$db = auth_db(false);
$select = 'SELECT i.id, i.po_id, i.nama_supplier, i.jumlah, i.tanggal, p.po_number FROM invoices i LEFT JOIN po_masuk p ON p.id = i.po_id';
$format = auth_input('export', $_GET);
if (in_array($format, ['excel','pdf'], true)) {
    $invoice = $db->execute_query($select . ' WHERE i.id = ?', [(int) auth_input('id', $_GET)])->fetch_assoc();
    if (!$invoice) {
        http_response_code(404);
        exit('Invoice tidak ditemukan.');
    }
    require_once __DIR__ . '/vendor/autoload.php';
    $data = ['ID invoice'=>(string) $invoice['id'],'Purchase order'=>$invoice['po_number'] ?? '—','Supplier'=>$invoice['nama_supplier'],
        'Tanggal'=>$invoice['tanggal'],'Jumlah tercatat'=>(string) $invoice['jumlah']];
    $filename = 'Invoice-' . (int) $invoice['id'];
    if ($format === 'pdf') {
        $pdf = new TCPDF('P','mm','A4',true,'UTF-8',false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica','B',15);
        $pdf->Cell(0,10,$filename,0,1);
        $pdf->SetFont('helvetica','',11);
        foreach ($data as $label=>$value) {
            $pdf->MultiCell(0,8,$label . '  ' . $value,0,'L');
        }
        $pdf->Output($filename . '.pdf','D');
        exit;
    }
    $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $book->getActiveSheet();
    $sheet->fromArray(array_keys($data), null, 'A1');
    $column = 'A';
    foreach ($data as $value) {
        $sheet->setCellValueExplicit($column++ . '2', $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
    exit;
}
$invoices = $db->query($select . ' ORDER BY i.tanggal DESC, i.id DESC');
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Daftar Invoice | Namura</title>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<?php app_head(); ?></head>
<body class="ws-app"><?php app_open('Daftar Invoice');
app_heading('Daftar Invoice','Lihat invoice tercatat dan unduh ringkasannya.');
app_metrics(['Invoice tercatat'=>$invoices->num_rows]);
?>
<section class="ws-panel ws-padded">
<?php if (!$invoices->num_rows): ?><div class="ws-empty"><?= app_icon('file') ?><h2>Belum ada invoice</h2><p>Invoice yang tercatat akan tampil di sini.</p></div>
<?php else: ?><div class="ws-table-scroll"><table id="invoice-table"><thead><tr>
<th scope="col">ID invoice</th><th scope="col">Purchase order</th><th scope="col">Supplier</th><th scope="col">Tanggal</th><th scope="col">Jumlah tercatat</th><th scope="col">Aksi</th>
</tr></thead><tbody>
    <?php while($row = $invoices->fetch_assoc()):
        $detail = $row;
        $detail['tanggal'] = date('d/m/Y',strtotime($row['tanggal']));
        $detail['jumlah'] = number_format((float) $row['jumlah'],2,',','.');
        $data = auth_e(json_encode($detail, JSON_INVALID_UTF8_SUBSTITUTE));
        ?>
        <tr><td><?= (int) $row['id'] ?></td><td><?= auth_e($row['po_number'] ?? '—') ?></td>
        <td><?= auth_e($row['nama_supplier']) ?></td><td data-order="<?= auth_e($row['tanggal']) ?>"><?= auth_e($detail['tanggal']) ?></td><td class="ws-number"><?= auth_e($detail['jumlah']) ?></td>
        <td><details class="ws-popover ws-row-actions"><summary class="ws-icon-button" aria-label="Aksi invoice <?= (int) $row['id'] ?>"><?= app_icon('more') ?></summary><div class="ws-menu">
            <button type="button" data-ws-dialog="invoice-detail" data-ws-values="<?= $data ?>">Lihat detail</button>
            <a href="?export=pdf&amp;id=<?= (int) $row['id'] ?>">Unduh PDF</a>
            <a href="?export=excel&amp;id=<?= (int) $row['id'] ?>">Unduh Excel</a>
        </div></details></td></tr>
    <?php endwhile ?>
</tbody></table></div><?php endif ?>
</section>
<dialog class="ws-dialog" id="invoice-detail" aria-labelledby="invoice-title">
    <div class="ws-dialog-header"><h2 id="invoice-title">Detail invoice</h2><button type="button" class="ws-icon-button" aria-label="Tutup" data-ws-dismiss><?= app_icon('close') ?></button></div>
    <dl class="ws-definition"><?php foreach (['id'=>'ID invoice','po_number'=>'Purchase order','nama_supplier'=>'Supplier','tanggal'=>'Tanggal','jumlah'=>'Jumlah tercatat'] as $key=>$label): ?>
        <div><dt><?= $label ?></dt><dd data-ws-value="<?= $key ?>"></dd></div>
    <?php endforeach ?></dl>
</dialog>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script>if (window.jQuery?.fn.DataTable && document.getElementById('invoice-table')) jQuery('#invoice-table').DataTable({ order: [[3,'desc']], columnDefs: [{orderable:false,targets:5}] });</script>
<?php app_close(); ?></body></html>
