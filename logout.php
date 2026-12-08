<?php
require_once __DIR__ . '/auth/bootstrap.php';
require_once __DIR__ . '/auth/layout.php';
auth_start();
if (auth_post()) {
    auth_forget();
    if (isset($_SESSION['user_id'])) {
        auth_audit('sign_out', (int) $_SESSION['user_id']);
    }
    $_SESSION = [];
    setcookie(session_name(), '', auth_cookie(time() - 3600));
    session_destroy();
    auth_redirect('login.php?logout=1');
}
auth_begin('Sign out', 'End your session on this device.', 'lock');
auth_form('logout.php');
auth_button('Sign out');
?></form><p class="auth-nav"><a href="login.php">Back to workspace</a></p><?php
auth_end();
