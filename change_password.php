<?php
require_once __DIR__ . '/auth/guard.php';
require_once __DIR__ . '/auth/layout.php';

if ($authCurrentUser['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$error = '';
$fieldErrors = [];
if (auth_post()) {
    $id = (int) $authCurrentUser['id'];
    $currentPassword = auth_input('current_password');
    $newPassword = auth_input('new_password');
    $validation = auth_password_error($newPassword, auth_input('confirm_password'));
    if ($validation !== '') {
        $field = $validation === 'Passwords do not match.' ? 'confirm_password' : 'new_password';
        $fieldErrors[$field] = $validation;
    } elseif (!auth_limit('own_password_change', (string) $id, 8, 900)) {
        http_response_code(429);
        $error = 'Too many attempts. Try again in 15 minutes.';
    } elseif (strlen($currentPassword) > 1024 || !password_verify($currentPassword, $authCurrentUser['password'])) {
        $fieldErrors['current_password'] = 'The current password is incorrect.';
    } elseif (hash_equals($currentPassword, $newPassword)) {
        $fieldErrors['new_password'] = 'Choose a password different from the current one.';
    } else {
        $hash = auth_hash($newPassword);
        $changed = auth_tx(static function () use ($id, $hash, $authCurrentUser) {
            $user = auth_row('SELECT * FROM users WHERE id = ? FOR UPDATE', [$id]);
            if (!auth_ready($user) || $user['role'] !== 'admin'
                || (int) $user['session_version'] !== $_SESSION['version']
                || $user['password'] !== $authCurrentUser['password']) {
                return false;
            }
            auth_sql('UPDATE users SET password = ?, session_version = session_version + 1 WHERE id = ?', [$hash, $id]);
            auth_sql("DELETE FROM auth_tokens WHERE user_id = ? AND purpose IN ('remember','reset')", [$id]);
            auth_audit('password_changed_by_self', $id);
            return true;
        });
        if ($changed) {
            auth_forget();
            session_regenerate_id(true);
            $_SESSION = ['password_changed' => true];
            auth_redirect('login.php');
        }
        auth_redirect('login.php?timeout=1');
    }
}

auth_begin('Change your password', 'After saving, sign in again with your new password.', 'lock');
auth_notice($error, true);
auth_form('change_password.php');
auth_field('current_password', 'Current password', 'password', 'current-password', '', $fieldErrors['current_password'] ?? '');
auth_field('new_password', 'New password', 'password', 'new-password', '', $fieldErrors['new_password'] ?? '', true);
auth_field('confirm_password', 'Confirm new password', 'password', 'new-password', '', $fieldErrors['confirm_password'] ?? '');
auth_button('Save new password');
?></form><p class="auth-nav"><a href="account_requests.php">Back to workspace</a></p><?php
auth_end();

