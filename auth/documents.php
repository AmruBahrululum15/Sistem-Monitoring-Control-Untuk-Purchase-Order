<?php
declare(strict_types=1);

function document_upload(string $field, int $nameLimit): array
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Pilih dokumen yang valid untuk diunggah.');
    }
    $path = $file['tmp_name'];
    $size = filesize($path);
    if (!$size || $size > 4_000_000) {
        throw new DomainException('Ukuran dokumen maksimal 4 MB.');
    }
    $name = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
    if ($name === '' || strlen($name) > $nameLimit || !mb_check_encoding($name, 'UTF-8')
        || preg_match('/[\x00-\x1f\x7f]/', $name)) {
        throw new DomainException('Nama dokumen tidak valid.');
    }
    $extensions = ['pdf' => ['application/pdf'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'], 'xlsx' => ['application/zip','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']];
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, $extensions[$extension] ?? [], true)) {
        throw new DomainException('Unggah dokumen PDF, gambar PNG/JPEG, atau spreadsheet XLSX yang valid.');
    }
    if ($extension === 'xlsx') {
        $archive = new ZipArchive();
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Dokumen XLSX tidak valid.');
        }
        $valid = $archive->locateName('xl/workbook.xml') !== false;
        $archive->close();
        if (!$valid) {
            throw new DomainException('Dokumen XLSX tidak valid.');
        }
    }
    $contents = file_get_contents($path);
    if ($contents === false || strlen($contents) !== $size) {
        throw new RuntimeException('Unable to read uploaded file.');
    }
    return [$name, $contents];
}

function document_can_access_shipping(): bool
{
    return in_array($_SESSION['role'], ['ppic','gudang','admin'], true);
}

function document_record(string $scope, string $field): int
{
    [$name, $contents] = document_upload($field, $scope === 'wip' ? 100 : 255);
    return auth_tx(static function () use ($scope, $name, $contents) {
        if ($scope === 'shipping') {
            auth_sql("INSERT INTO konfirmasi_pengiriman (nama_file, status) VALUES (?, 'Pending')", [$name]);
        } else {
            auth_sql('INSERT INTO upload (namafile) VALUES (?)', [$name]);
        }
        $id = auth_db()->insert_id;
        auth_sql('INSERT INTO private_documents (scope, record_id, owner_id, contents) VALUES (?,?,?,?)',
            [$scope, $id, $_SESSION['user_id'], $contents]);
        auth_audit('document_uploaded', null, $scope . ':' . $id);
        return $id;
    });
}

