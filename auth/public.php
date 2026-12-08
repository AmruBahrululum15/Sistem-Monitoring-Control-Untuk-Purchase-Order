<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/layout.php';

auth_start();
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$post = auth_post();
$error = '';
$fields = [];
$notice = '';
$values = [];
$token = auth_input('token', $post ? $_POST : $_GET);

if ($page === 'login') {
    if ($user = auth_user()) {
        auth_redirect(auth_roles()[$user['role']]);
    }
    $notice = isset($_GET['logout']) ? 'You signed out successfully.' : '';
    if (!empty($_SESSION['password_changed'])) {
        $notice = 'Password changed. Sign in with your new password.';
        unset($_SESSION['password_changed']);
    }
    if (isset($_GET['timeout']) || !empty($_SESSION['timed_out'])) {
        $notice = 'Your session expired. Sign in again to continue.';
    }
    if ($post) {
        $identity = trim(auth_input('username'));
        $password = auth_input('password');
        if (!auth_limit('login_ip', auth_ip(), 25, 900) || !auth_limit('login_identity', $identity, 8, 900)) {
            $error = 'Too many sign-in attempts. Try again in 15 minutes.';
        } else {
            $column = str_contains($identity, '@') ? 'email' : 'username';
            $user = auth_row("SELECT * FROM users WHERE $column = ?", [$identity]);
            // A valid cost-12 placeholder ensures unknown identifiers still incur a password check.
            $dummyHash = '$2y$12$g8MsM4j8B3j.W2WT4JmQN.A9L7uoPlF64IoJdP1XbpdRpH5dKMxwq';
            $valid = strlen($password) <= 1024 && password_verify($password, $user['password'] ?? $dummyHash);
            if (!$user || !$valid) {
                auth_audit('sign_in_failed');
                $error = 'The username, email or password is incorrect.';
            } elseif ($user['account_status'] === 'pending') {
                auth_audit('sign_in_blocked', (int) $user['id']);
                auth_redirect('account_pending.php');
            } elseif (!auth_ready($user)) {
                auth_audit('sign_in_blocked', (int) $user['id']);
                $error = 'Your account cannot sign in. Contact your administrator.';
            } else {
                $remember = auth_input('remember') === '1';
                $issued = auth_tx(static function () use ($user, $remember) {
                    $current = auth_row('SELECT * FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
                    if (!auth_ready($current) || $current['session_version'] !== $user['session_version']
                        || $current['password'] !== $user['password']) {
                        return null;
                    }
                    auth_forget();
                    return ['user' => $current, 'token' => $remember ? auth_token((int) $current['id'], 'remember', 14 * 86400) : ''];
                });
                if ($issued) {
                    auth_session($issued['user']);
                    if ($issued['token']) {
                        setcookie('controlpo_remember', $issued['token'], auth_cookie(time() + 14 * 86400));
                    }
                    auth_audit('sign_in', (int) $issued['user']['id']);
                    auth_redirect(auth_roles()[$issued['user']['role']]);
                }
                $error = 'Your account changed. Sign in again.';
            }
        }
    }

    auth_begin('Welcome back', 'Sign in to access your workspace.', '', 'auth-login');
    auth_notice($notice);
    auth_notice($error, true);
    auth_form();
    auth_field('username', 'Username or email', 'text', 'username', $identity ?? '');
    auth_field('password', 'Password', 'password', 'current-password');
    ?>
    <div class="form-row"><label class="checkbox"><input type="checkbox" name="remember" value="1" <?= auth_input('remember') === '1' ? 'checked' : '' ?>> Remember me</label>
        <a href="lupa_password.php">Forgot password?</a></div>
    <?php auth_button('Sign in'); ?>
    </form><p class="auth-nav">Don't have an account? <a href="register.php">Create account</a></p>
    <?php
}

if ($page === 'register') {
    $departments = auth_sql('SELECT id, name FROM auth_departments WHERE enabled = 1 ORDER BY name')->fetch_all(MYSQLI_ASSOC);
    if ($post) {
        foreach (['full_name', 'employee_id', 'username', 'email', 'department_id'] as $name) {
            $values[$name] = trim(auth_input($name));
        }
        $values['email'] = strtolower($values['email']);
        $values['employee_id'] = strtoupper($values['employee_id']);
        $password = auth_input('password');
        if (!auth_limit('register', auth_ip(), 12, 3600)) {
            $error = 'Too many registration attempts. Try again later.';
        } else {
            if (!preg_match('/\A[^\p{C}]{2,100}\z/u', $values['full_name'])) {
                $fields['full_name'] = 'Enter your full name (2–100 characters).';
            }
            if (!preg_match('/\A[A-Z0-9][A-Z0-9-]{2,31}\z/', $values['employee_id'])) {
                $fields['employee_id'] = 'Enter 3–32 letters, numbers or hyphens.';
            }
            if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]{2,49}\z/', $values['username'])) {
                $fields['username'] = 'Use 3–50 letters, numbers, periods, underscores or hyphens.';
            }
            if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $fields['email'] = 'Enter a valid email address.';
            }
            if (!in_array($values['department_id'], array_map('strval', array_column($departments, 'id')), true)) {
                $fields['department_id'] = 'Select an available department.';
            }
            $passwordError = auth_password_error($password, auth_input('confirm'));
            if ($passwordError) {
                $fields[$passwordError === 'Passwords do not match.' ? 'confirm' : 'password'] = $passwordError;
            }
            if (!$fields) {
                try {
                    $id = auth_tx(static function () use ($values, $password) {
                        auth_sql("INSERT INTO users (full_name, employee_id, username, email, department_id, password, registered_at, account_status)
                            VALUES (?, ?, ?, ?, ?, ?, NOW(), 'pending')", [...array_values($values), auth_hash($password)]);
                        $id = auth_db()->insert_id;
                        auth_audit('registered', $id);
                        return $id;
                    });
                    $adminEmail = auth_setting('CONTROLPO_APPROVAL_EMAIL');
                    if ($adminEmail) {
                        auth_mail($adminEmail, 'New account request', 'A new employee account is ready for review.',
                            'account_requests.php?id=' . $id, 'View account request');
                    }
                    auth_redirect('account_pending.php');
                } catch (mysqli_sql_exception $exception) {
                    if ($exception->getCode() !== 1062) {
                        throw $exception;
                    }
                    $error = 'An account request already uses one or more of these details. Review your information or contact your administrator.';
                }
            } else {
                $error = 'Review the highlighted fields and try again.';
            }
        }
    }

    auth_begin('Create your account', 'Register to access the Purchase Order Management System.');
    auth_notice($error, true);
    auth_form();
    $field = static function ($key, $label, $type, $autocomplete) use ($fields, $values) {
        auth_field($key, $label, $type, $autocomplete, $values[$key] ?? '', $fields[$key] ?? '');
    };
    ?>
    <div class="register-grid">
        <?php
        $field('full_name', 'Full name', 'text', 'name');
        $field('employee_id', 'Employee ID / NIK', 'text', 'off');
        $field('username', 'Username', 'text', 'username');
        $field('email', 'Email', 'email', 'email');
        ?>
        <div class="field wide">
            <label for="department_id">Department</label>
            <select id="department_id" name="department_id" required <?= isset($fields['department_id']) ? 'aria-invalid="true" aria-describedby="department-error"' : '' ?>>
                <option value="">Select a department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= (int) $department['id'] ?>" <?= (string) $department['id'] === ($values['department_id'] ?? '') ? 'selected' : '' ?>><?= auth_e($department['name']) ?></option>
                <?php endforeach ?>
            </select>
            <?php if (isset($fields['department_id'])): ?><small class="field-error" id="department-error"><?= auth_e($fields['department_id']) ?></small><?php endif ?>
        </div>
        <div class="wide"><?php auth_field('password', 'Password', 'password', 'new-password', '', $fields['password'] ?? '', true); ?></div>
        <div class="wide"><?php $field('confirm', 'Confirm password', 'password', 'new-password'); ?></div>
    </div>
    <?php auth_button('Create account'); ?>
    </form><p class="auth-nav">Already have an account? <a href="login.php">Sign in</a></p>
    <?php
}

if ($page === 'forgot') {
    if ($post) {
        $email = strtolower(trim(auth_input('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $error = 'Enter a valid email address.';
        } else {
            if (time() >= ($_SESSION['reset_resend'] ?? 0) && auth_limit('reset_ip', auth_ip(), 15, 3600)
                && auth_limit('reset_email', $email, 1, 60) && auth_limit('reset_hour', $email, 5, 3600)) {
                $issued = auth_tx(static function () use ($email) {
                    $user = auth_row("SELECT id, email FROM users WHERE email = ? AND account_status IN ('pending','active','inactive','suspended') FOR UPDATE", [$email]);
                    if (!$user) {
                        return null;
                    }
                    auth_sql("DELETE FROM auth_tokens WHERE user_id = ? AND purpose = 'reset'", [$user['id']]);
                    auth_audit('reset_requested', (int) $user['id']);
                    return [$user, auth_token((int) $user['id'], 'reset', 1800)];
                });
                if ($issued) {
                    [$user, $issuedToken] = $issued;
                    auth_mail($user['email'], 'Reset your password', 'This link expires in 30 minutes. If you did not request a reset, you can ignore this email.',
                        'reset_password.php?token=' . $issuedToken, 'Reset password');
                }
            }
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_resend'] = time() + 60;
            auth_redirect('check_email.php');
        }
    }

    auth_begin('Forgot your password?', "Enter your registered email address and we'll send you a password reset link.", 'lock');
    auth_notice($error, true);
    auth_form('lupa_password.php');
    auth_field('email', 'Email address', 'email', 'email', $email ?? ($_SESSION['reset_email'] ?? ''));
    auth_button('Send reset link', max(0, ($_SESSION['reset_resend'] ?? 0) - time()));
    ?></form><p class="auth-nav"><a href="login.php">Back to sign in</a></p><?php
}

if ($page === 'check') {
    auth_begin('Check your email', 'If an account exists with this email address, a password reset link will be sent.', 'mail');
    if (isset($_SESSION['reset_email'])) {
        auth_form('lupa_password.php');
        ?><input type="hidden" name="email" value="<?= auth_e($_SESSION['reset_email']) ?>"><?php
        auth_button('Resend reset link', max(0, ($_SESSION['reset_resend'] ?? 0) - time()));
        ?></form><?php
    }
    ?><p class="auth-nav"><a href="login.php">Back to sign in</a></p><?php
}

if ($page === 'pending') {
    auth_begin('Account pending', 'Your account is waiting for superadmin approval. You can sign in after it is approved.', 'clock');
    ?><a class="primary" href="login.php">Back to sign in</a><?php
}

if ($page === 'reset') {
    $entry = auth_token_row($token, 'reset');
    $changed = false;
    $password = auth_input('password');
    if ($post && $entry) {
        $error = auth_password_error($password, auth_input('confirm'));
        if (!$error) {
            $hash = auth_hash($password);
            $user = auth_tx(static function () use ($entry, $hash) {
                $user = auth_row('SELECT id, email FROM users WHERE id = ? FOR UPDATE', [$entry['user_id']]);
                if (!$user || !auth_take_token($entry)) {
                    return null;
                }
                auth_sql('UPDATE users SET password = ?, session_version = session_version + 1 WHERE id = ?', [$hash, $user['id']]);
                auth_sql("DELETE FROM auth_tokens WHERE user_id = ? AND purpose IN ('reset','remember')", [$user['id']]);
                auth_audit('password_reset', (int) $user['id']);
                return $user;
            });
            $changed = (bool) $user;
            if ($changed) {
                auth_mail($user['email'], 'Your password was changed', 'Your Purchase Order Management password was changed and older sessions were signed out.');
                if ((int) ($_SESSION['user_id'] ?? 0) === (int) $user['id']) {
                    $_SESSION = [];
                    auth_forget();
                    session_regenerate_id(true);
                }
            } else {
                $entry = null;
            }
        }
    }

    if ($changed) {
        auth_begin('Password changed', 'Your new password is ready. Sign in to continue.', 'check');
        ?><a class="primary" href="login.php">Back to sign in</a><?php
    } elseif (!$entry) {
        auth_begin('Reset link unavailable', 'This link has expired or has already been used.', 'lock');
        ?><a class="primary" href="lupa_password.php">Request a new link</a><?php
    } else {
        auth_begin('Set a new password', 'Choose a passphrase or a password you can remember.', 'lock');
        auth_form('reset_password.php');
        ?><input type="hidden" name="token" value="<?= auth_e($token) ?>"><?php
        auth_field('password', 'New password', 'password', 'new-password', '', $error === 'Passwords do not match.' ? '' : $error, true);
        auth_field('confirm', 'Confirm new password', 'password', 'new-password', '', $error === 'Passwords do not match.' ? $error : '');
        auth_button('Reset password');
        ?></form><p class="auth-nav"><a href="login.php">Back to sign in</a></p><?php
    }
}

auth_end();

