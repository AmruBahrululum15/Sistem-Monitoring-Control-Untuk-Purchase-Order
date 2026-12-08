<?php
declare(strict_types=1);

ini_set('display_errors', '0');

final class AuthConfigurationException extends RuntimeException {}


function auth_setting(string $name): string|false
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    if (getenv('VERCEL') === '1' || getenv('CONTROLPO_ENV') === 'production') {
        return false;
    }

    static $localSettings;
    if ($localSettings === null) {
        $path = dirname(__DIR__) . '/.env';
        $localSettings = is_readable($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
    }
    return $localSettings[$name] ?? false;
}

function auth_db(bool $utc = true): mysqli
{
    static $connections = [];
    if (!isset($connections[$utc])) {
        if (!auth_setting('CONTROLPO_DB_USER')) {
            throw new AuthConfigurationException('Configure CONTROLPO_DB_USER.');
        }
        $production = auth_setting('CONTROLPO_ENV') === 'production' || getenv('VERCEL') === '1';
        $host = auth_setting('CONTROLPO_DB_HOST');
        $database = auth_setting('CONTROLPO_DB_NAME');
        if ($production && (!$host || !$database || in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true))) {
            throw new AuthConfigurationException('Configure the remote database host and name.');
        }

        $db = mysqli_init();
        $timeout = (int) auth_setting('CONTROLPO_DB_CONNECT_TIMEOUT');
        $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, $timeout > 0 ? min($timeout, 20) : 5);
        $ca = auth_setting('CONTROLPO_DB_SSL_CA');
        if ($ca) {
            if (!is_readable($ca)) {
                throw new AuthConfigurationException('The database CA file is unavailable.');
            }
            $db->ssl_set(null, null, $ca, null, null);
            $db->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
        }
        $db->real_connect(
            $host ?: 'localhost',
            auth_setting('CONTROLPO_DB_USER'),
            auth_setting('CONTROLPO_DB_PASSWORD') ?: '',
            $database ?: 'controlpo',
            (int) (auth_setting('CONTROLPO_DB_PORT') ?: 3306),
            null,
            $ca ? MYSQLI_CLIENT_SSL : 0
        );
        if ($ca && empty($db->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch_row()[1])) {
            throw new AuthConfigurationException('The database connection did not negotiate TLS.');
        }
        $db->set_charset('utf8mb4');
        if ($utc) {
            $db->query("SET time_zone = '+00:00'");
        }
        $connections[$utc] = $db;
    }
    return $connections[$utc];
}

function auth_sql(string $sql, array $args = []): mysqli_result|bool
{
    $stmt = auth_db()->prepare($sql);
    $stmt->execute($args);
    return $stmt->field_count ? $stmt->get_result() : true;
}

function auth_row(string $sql, array $args = []): ?array
{
    return auth_sql($sql, $args)->fetch_assoc();
}

function auth_tx(callable $work): mixed
{
    $db = auth_db();
    $db->begin_transaction();
    try {
        $result = $work();
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

function auth_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_input(string $key, ?array $source = null): string
{
    $value = ($source ?? $_POST)[$key] ?? '';
    return is_string($value) ? $value : '';
}

function auth_secure(): bool
{
    return getenv('VERCEL') === '1' || auth_setting('CONTROLPO_ENV') === 'production'
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

function auth_cookie(int $expiry = 0): array
{
    return [
        'expires' => $expiry, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
        'secure' => auth_secure(), 'httponly' => true, 'samesite' => 'Lax',
    ];
}

function auth_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('controlpo_session');
    $options = auth_cookie();
    unset($options['expires']);
    session_set_cookie_params($options);
    $sessionStore = auth_setting('CONTROLPO_SESSION_STORE') ?: (getenv('VERCEL') === '1' ? 'database' : 'files');
    if ($sessionStore === 'database') {
        require_once __DIR__ . '/database_session.php';
        session_set_save_handler(new AuthDatabaseSession(), true);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    } elseif ($sessionStore !== 'files' || getenv('VERCEL') === '1') {
        http_response_code(503);
        exit('Sessions are temporarily unavailable.');
    }
    if (!session_start()) {
        http_response_code(503);
        exit('Sessions are temporarily unavailable.');
    }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
}

function auth_redirect(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

function auth_csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function auth_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!hash_equals(auth_csrf(), auth_input('csrf'))) {
        http_response_code(403);
        exit('Your form expired. Reload the page and try again.');
    }
    return true;
}

function auth_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function auth_limit(string $scope, string $key, int $max, int $seconds): bool
{
    $bucket = hash('sha256', $scope . ':' . strtolower($key));
    $window = intdiv(time(), $seconds);
    return auth_tx(static function () use ($bucket, $window, $max) {
        auth_sql('INSERT INTO auth_limits (bucket, window_id, hits) VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE hits = IF(window_id = VALUES(window_id), hits + 1, 1), window_id = VALUES(window_id)',
            [$bucket, $window]);
        return (int) auth_row('SELECT hits FROM auth_limits WHERE bucket = ?', [$bucket])['hits'] <= $max;
    });
}

function auth_audit(string $action, ?int $subject = null, ?string $detail = null): void
{
    auth_sql('INSERT INTO auth_audit (actor_id, subject_id, action, detail, ip) VALUES (?, ?, ?, ?, ?)',
        [$_SESSION['user_id'] ?? null, $subject, $action, $detail, auth_ip()]);
}

function auth_token(int $id, string $purpose, int $seconds): string
{
    $token = bin2hex(random_bytes(32));
    auth_sql('INSERT INTO auth_tokens (token_hash, user_id, purpose, expires_at) VALUES (?, ?, ?, ?)',
        [hash('sha256', $token), $id, $purpose, gmdate('Y-m-d H:i:s', time() + $seconds)]);
    return $token;
}

function auth_token_row(string $token, string $purpose): ?array
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        return null;
    }
    return auth_row('SELECT * FROM auth_tokens WHERE token_hash = ? AND purpose = ? AND expires_at > NOW()',
        [hash('sha256', $token), $purpose]);
}

function auth_take_token(array $token): bool
{
    $stmt = auth_db()->prepare('DELETE FROM auth_tokens WHERE token_hash = ? AND expires_at > NOW()');
    $stmt->execute([$token['token_hash']]);
    return $stmt->affected_rows === 1;
}

function auth_roles(): array
{
    return [
        'Purchasing' => 'dashboard_purchasing.php', 'PPIC' => 'dashboard_ppic.php',
        'produksi' => 'dashboard_produksi.php', 'gudang' => 'dashboard_warehouse.php',
        'finance' => 'invoice_list.php', 'admin' => 'account_requests.php',
    ];
}

function auth_ready(?array $user): bool
{
    return $user && $user['account_status'] === 'active' && isset(auth_roles()[$user['role']]);
}

function auth_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'], 'username' => $user['username'],
        'role' => strtolower($user['role']), 'log' => true,
        'version' => (int) $user['session_version'], 'last_activity' => time(),
    ];
}

function auth_forget(): void
{
    $token = auth_input('controlpo_remember', $_COOKIE);
    if ($token !== '') {
        auth_sql("DELETE FROM auth_tokens WHERE token_hash = ? AND purpose = 'remember'", [hash('sha256', $token)]);
    }
    setcookie('controlpo_remember', '', auth_cookie(time() - 3600));
}

function auth_user(): ?array
{
    if (isset($_SESSION['user_id'])) {
        $user = auth_row('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']]);
        if (auth_ready($user) && (int) $user['session_version'] === ($_SESSION['version'] ?? -1)
            && time() - ($_SESSION['last_activity'] ?? 0) <= 120) {
            $_SESSION['last_activity'] = time();
            return $user;
        }
        auth_forget();
        $_SESSION = ['timed_out' => true];
        session_regenerate_id(true);
        return null;
    }

    $token = auth_token_row(auth_input('controlpo_remember', $_COOKIE), 'remember');
    if (!$token) {
        return null;
    }
    $issued = auth_tx(static function () use ($token) {
        $user = auth_row('SELECT * FROM users WHERE id = ? FOR UPDATE', [$token['user_id']]);
        if (!auth_take_token($token) || !auth_ready($user)) {
            return null;
        }
        return [$user, auth_token((int) $user['id'], 'remember', 14 * 86400)];
    });
    if (!$issued) {
        setcookie('controlpo_remember', '', auth_cookie(time() - 3600));
        return null;
    }
    [$user, $replacement] = $issued;
    auth_session($user);
    setcookie('controlpo_remember', $replacement, auth_cookie(time() + 14 * 86400));
    auth_audit('remember_sign_in', (int) $user['id']);
    return $user;
}

function auth_has(array $user, string $permission): bool
{
    return $user['role'] === 'admin' || !empty($user['can_' . $permission]);
}

function auth_password_error(string $password, string $confirm): string
{
    if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 12
        || strlen($password) > (defined('PASSWORD_ARGON2ID') ? 1024 : 72) || str_contains($password, chr(0))) {
        return 'Use at least 12 characters. A passphrase of several words works well.';
    }
    return $password === $confirm ? '' : 'Passwords do not match.';
}

function auth_hash(string $password): string
{
    return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
}

function auth_mail(string $to, string $title, string $message, string $page = '', string $button = ''): void
{
    $mode = auth_setting('CONTROLPO_MAIL_MODE') ?: 'off';
    if ($mode === 'off' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $base = rtrim(auth_setting('CONTROLPO_BASE_URL') ?: 'http://localhost/controlpo', '/');
    if (!filter_var($base, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//', $base)
        || (auth_setting('CONTROLPO_ENV') === 'production' && !str_starts_with($base, 'https://'))) {
        error_log('ControlPO mail base URL is invalid.');
        return;
    }
    $action = $page ? '<p style="margin:28px 0"><a style="background:#2563eb;color:#fff;padding:12px 18px;border-radius:10px;text-decoration:none" href="'
        . auth_e($base . '/' . $page) . '">' . auth_e($button) . '</a></p>' : '';
    $html = '<!doctype html><html lang="en"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<body style="margin:0;background:#f8fafc;color:#1e293b;font:15px Arial,sans-serif"><main style="max-width:560px;margin:auto;padding:24px">'
        . '<header style="background:#0f172a;color:white;padding:24px">PT. Namura Tehnik Sejahtera</header>'
        . '<section style="background:white;padding:24px;border:1px solid #e2e8f0"><h1 style="font-size:24px">'
        . auth_e($title) . '</h1><p style="line-height:1.6">' . auth_e($message) . '</p>' . $action
        . '</section><p style="color:#64748b;font-size:12px">Monitoring &amp; Control Purchase Order System</p></main></body></html>';
    if ($mode === 'log' && auth_setting('CONTROLPO_ENV') !== 'production') {
        $path = auth_setting('CONTROLPO_MAIL_LOG');
        if (!$path || !file_put_contents($path, json_encode(['to' => $to, 'subject' => $title, 'html' => $html]) . PHP_EOL, FILE_APPEND | LOCK_EX)) {
            error_log('ControlPO mail log is unavailable.');
        }
    } elseif ($mode === 'mail') {
        $from = auth_setting('CONTROLPO_MAIL_FROM');
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !mail($to, $title, $html,
            ['From' => $from, 'MIME-Version' => '1.0', 'Content-Type' => 'text/html; charset=UTF-8'])) {
            error_log('ControlPO mail transport failed.');
        }
    }
}

