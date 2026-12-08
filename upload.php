<?php
require_once __DIR__ . '/auth/guard.php';
require_once __DIR__ . '/auth/layout.php';
require_once __DIR__ . '/auth/documents.php';

$error = '';
if (auth_post()) {
    try {
        $id = document_record('wip', 'NamaFile');
        $_SESSION['uploaded_wip_id'] = $id;
        auth_redirect('upload.php');
    } catch (DomainException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    }
}
$uploadedId = (int) ($_SESSION['uploaded_wip_id'] ?? 0);
unset($_SESSION['uploaded_wip_id']);
auth_begin('Upload Dokumen', 'Unggah PDF, PNG, JPEG, atau XLSX hingga 4 MB.');
auth_notice($error, true);
if ($uploadedId) {
    auth_notice('Dokumen berhasil disimpan.');
    ?><p><a href="download_document.php?scope=wip&amp;id=<?= $uploadedId ?>">Unduh dokumen yang baru disimpan</a></p><?php
}
?>
<form action="upload.php" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= auth_csrf() ?>">
    <div class="field"><label for="NamaFile">Dokumen</label><input id="NamaFile" type="file" name="NamaFile" required accept=".pdf,.png,.jpg,.jpeg,.xlsx"></div>
    <?php auth_button('Upload'); ?>
</form>
<p class="auth-nav"><a href="index.php">Kembali</a></p>
<?php auth_end();
