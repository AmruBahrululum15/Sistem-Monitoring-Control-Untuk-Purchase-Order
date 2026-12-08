<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

$db = auth_db();
$db->multi_query(file_get_contents(__DIR__ . '/migration.sql'));
do {
    $db->store_result();
} while ($db->more_results() && $db->next_result());
echo "Authentication migration applied.\n";
