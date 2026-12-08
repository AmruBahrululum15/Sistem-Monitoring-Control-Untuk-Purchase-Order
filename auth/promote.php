<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/bootstrap.php';

$username = $argv[1] ?? '';
if ($username === '') {
    fwrite(STDERR, "Usage: php auth/promote.php <existing-username>\n");
    exit(1);
}
auth_tx(static function () use ($username) {
    $user = auth_row('SELECT * FROM users WHERE username = ? FOR UPDATE', [$username]);
    if (!auth_ready($user)) {
        fwrite(STDERR, "Choose an active account with an assigned role.\n");
        exit(1);
    }
    auth_sql("UPDATE users SET role = 'admin', session_version = session_version + 1 WHERE id = ?", [$user['id']]);
    auth_sql("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'remember'", [$user['id']]);
    auth_audit('administrator_provisioned', (int) $user['id']);
});
echo "Administrator access granted. Sign in again to continue.\n";
