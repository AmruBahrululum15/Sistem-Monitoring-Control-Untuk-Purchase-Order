<?php
require_once __DIR__ . '/auth/guard.php';
require_once __DIR__ . '/auth/documents.php';

$scope = auth_input('scope', $_GET);
$id = (int) auth_input('id', $_GET);
$record = match ($scope) {
    'wip' => ['upload','id_file','namafile',null],
    'shipping' => ['konfirmasi_pengiriman','id','nama_file','uploads_konfirmasi_pengiriman'],
    'po' => ['uploads','id','file_name','uploads'],
    default => null,
};
if (!$record || $id < 1) {
    http_response_code(404);
    exit;
}
if (($scope === 'shipping' && !document_can_access_shipping()) || ($scope === 'po' && $_SESSION['role'] !== 'ppic')) {
    http_response_code(403);
    exit;
}
[$table, $key, $field, $legacyDirectory] = $record;
$document = auth_row("SELECT r.$field AS filename, d.owner_id, d.contents FROM $table r
    LEFT JOIN private_documents d ON d.scope = ? AND d.record_id = r.$key WHERE r.$key = ?", [$scope,$id]);
if (!$document || ($scope === 'wip' && $_SESSION['role'] !== 'admin' && (int) $document['owner_id'] !== (int) $_SESSION['user_id'])) {
    http_response_code(404);
    exit;
}
$name = $document['filename'];
$contents = $document['contents'];
if ($contents === null && $legacyDirectory !== null && !str_contains($name, '/') && !str_contains($name, '\\')) {
    $root = realpath(__DIR__ . '/' . $legacyDirectory);
    $file = $root ? realpath($root . DIRECTORY_SEPARATOR . $name) : false;
    if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
        $contents = file_get_contents($file);
    }
}
if (!is_string($contents)) {
    http_response_code(404);
    exit;
}
header('Content-Type: application/octet-stream');
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name));
header('Content-Length: ' . strlen($contents));
echo $contents;

