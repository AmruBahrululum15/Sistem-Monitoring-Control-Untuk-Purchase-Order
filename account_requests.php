<?php
require_once __DIR__ . '/auth/guard.php';
require_once __DIR__ . '/auth/layout.php';

if (!auth_has($authCurrentUser, 'review_accounts') && !auth_has($authCurrentUser, 'manage_access')) {
    http_response_code(403);
    exit('Access denied.');
}

header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$statuses = ['pending' => 'Pending approval', 'active' => 'Active', 'rejected' => 'Rejected', 'suspended' => 'Suspended', 'inactive' => 'Inactive'];
$roles = ['Purchasing' => 'Purchasing', 'PPIC' => 'PPIC', 'produksi' => 'Production', 'gudang' => 'Warehouse', 'finance' => 'Finance'];
$id = max(0, (int) auth_input('id', $_GET));
$error = '';
$notice = $_SESSION['account_notice'] ?? '';
unset($_SESSION['account_notice']);

if (auth_post()) {
    $id = (int) auth_input('id');
    $action = auth_input('intent');
    $role = auth_input('role');
    $reason = trim(auth_input('reason'));
    try {
        $mail = auth_tx(static function () use ($authCurrentUser, $id, $action, $role, $roles, $reason) {
            // Lock the actor and target in a consistent order and check current privileges.
            $rows = auth_sql('SELECT * FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$authCurrentUser['id'], $id])->fetch_all(MYSQLI_ASSOC);
            $users = array_column($rows, null, 'id');
            $actor = $users[$authCurrentUser['id']] ?? null;
            $user = $users[$id] ?? null;
            if (!auth_ready($actor) || (int) $actor['session_version'] !== $_SESSION['version']
                || !$user || $id === (int) $actor['id'] || $user['role'] === 'admin'
                || ($actor['role'] !== 'admin' && ($user['can_review_accounts'] || $user['can_manage_access']))) {
                throw new DomainException('You cannot change this account.');
            }
            $state = $user['account_status'];
            $review = auth_has($actor, 'review_accounts');
            $manage = auth_has($actor, 'manage_access');
            $mail = null;
            $detail = null;
            switch ($action) {
                case 'approve':
                    if ($actor['role'] !== 'admin' || $state !== 'pending' || !isset($roles[$role])) {
                        throw new DomainException('Approval requires a superadmin, a pending request, and an assigned role.');
                    }
                    auth_sql("UPDATE users SET account_status = 'active', role = ?, approved_at = NOW() WHERE id = ?", [$role, $id]);
                    $detail = $role;
                    $mail = ['Account approved', 'Your account has been approved. You can now sign in with your username or email and password.'];
                    break;
                case 'reject':
                    if (!$review || $state !== 'pending' || $reason === '' || !mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) > 400) {
                        throw new DomainException('A pending request and a rejection reason of up to 400 characters are required.');
                    }
                    auth_sql("UPDATE users SET account_status = 'rejected' WHERE id = ?", [$id]);
                    $detail = $reason;
                    $mail = ['Account request rejected', $reason];
                    break;
                case 'activate':
                case 'deactivate':
                case 'suspend':
                    $transitions = ['activate' => ['active', ['inactive', 'suspended']], 'deactivate' => ['inactive', ['active', 'suspended']],
                        'suspend' => ['suspended', ['active', 'inactive']]];
                    [$next, $allowed] = $transitions[$action];
                    if (!$manage || !in_array($state, $allowed, true) || !isset($roles[$user['role']])) {
                        throw new DomainException('This status change is unavailable.');
                    }
                    auth_sql('UPDATE users SET account_status = ? WHERE id = ?', [$next, $id]);
                    $detail = $state . ' → ' . $next;
                    break;
                case 'change_password':
                    if ($actor['role'] !== 'admin') {
                        throw new DomainException('Only a superadmin can change another user’s password.');
                    }
                    $password = auth_input('new_password');
                    $validation = auth_password_error($password, auth_input('confirm_password'));
                    if ($validation !== '') {
                        throw new DomainException($validation);
                    }
                    auth_sql('UPDATE users SET password = ? WHERE id = ?', [auth_hash($password), $id]);
                    $mail = ['Your password was changed', 'An administrator changed your Purchase Order Management password. Existing sessions were signed out. Contact your administrator if you did not expect this change.'];
                    break;
                case 'permissions':
                    if (!$manage || !isset($roles[$role]) || in_array($state, ['pending', 'rejected'], true)) {
                        throw new DomainException('Role changes require an approved account and an available role.');
                    }
                    $canReview = $actor['role'] === 'admin' ? (int) (auth_input('review') === '1') : (int) $user['can_review_accounts'];
                    $canManage = $actor['role'] === 'admin' ? (int) (auth_input('manage') === '1') : (int) $user['can_manage_access'];
                    auth_sql('UPDATE users SET role = ?, can_review_accounts = ?, can_manage_access = ? WHERE id = ?', [$role, $canReview, $canManage, $id]);
                    $detail = $user['role'] . ' → ' . $role . ', review ' . $user['can_review_accounts'] . ' → ' . $canReview
                        . ', manage ' . $user['can_manage_access'] . ' → ' . $canManage;
                    break;
                default:
                    throw new DomainException('Choose an available action.');
            }
            auth_sql('UPDATE users SET session_version = session_version + 1 WHERE id = ?', [$id]);
            auth_sql("DELETE FROM auth_tokens WHERE user_id = ? AND purpose IN ('remember','reset')", [$id]);
            auth_audit('account_' . $action, $id, $detail);
            return $mail && $user['email'] ? [$user['email'], ...$mail] : null;
        });
        if ($mail) {
            auth_mail(...$mail);
        }
        $_SESSION['account_notice'] = $action === 'change_password' ? 'Password changed. Existing sessions were signed out.' : 'Account updated.';
        auth_redirect('account_requests.php?id=' . $id);
    } catch (DomainException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    }
}

$review = auth_has($authCurrentUser, 'review_accounts');
$manage = auth_has($authCurrentUser, 'manage_access');
$totals = auth_row("SELECT SUM(account_status = 'pending') AS pending, SUM(approved_at IS NOT NULL) AS approved,
    SUM(account_status = 'rejected') AS rejected,
    SUM(account_status = 'active' AND role IS NOT NULL) AS active FROM users");
$select = 'SELECT u.*, d.name AS department FROM users u LEFT JOIN auth_departments d ON u.department_id = d.id';
$detailUser = $id ? auth_row($select . ' WHERE u.id = ?', [$id]) : null;
if ($id && !$detailUser) {
    http_response_code(404);
    $error = 'The account could not be found.';
}
$query = mb_substr(trim(auth_input('q', $_GET)), 0, 100);
$status = auth_input('status', $_GET);
$filter = [];
$args = [];
if (isset($statuses[$status])) {
    $filter[] = 'u.account_status = ?';
    $args[] = $status;
}
if ($query !== '') {
    $filter[] = 'INSTR(CONCAT_WS(" ", u.full_name, u.employee_id, u.username, u.email, d.name), ?) > 0';
    $args[] = $query;
}
$where = $filter ? ' WHERE ' . implode(' AND ', $filter) : '';
$total = (int) auth_row('SELECT COUNT(*) AS total FROM users u LEFT JOIN auth_departments d ON u.department_id = d.id' . $where, $args)['total'];
$pages = max(1, (int) ceil($total / 15));
$pageNumber = max(1, min($pages, (int) auth_input('page', $_GET)));
$offset = ($pageNumber - 1) * 15;
$accounts = auth_sql($select . $where . " ORDER BY u.account_status = 'pending' DESC, u.id DESC LIMIT 15 OFFSET $offset", $args);
$pageUrl = static fn(int $page) => 'account_requests.php?' . http_build_query(['q' => $query, 'status' => $status, 'page' => $page]);
function review_role(array $roles, ?string $selected): void
{
    ?><div class="field"><label for="role">Role</label><select id="role" name="role" required>
    <option value="">Select a role</option><?php foreach ($roles as $value => $label): ?>
        <option value="<?= auth_e($value) ?>" <?= $value === $selected ? 'selected' : '' ?>><?= auth_e($label) ?></option>
    <?php endforeach ?></select></div><?php
}
function review_form(int $id, string $action): void
{
    auth_form('account_requests.php?id=' . $id);
    ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="intent" value="<?= auth_e($action) ?>"><?php
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Account requests | Namura</title><link rel="stylesheet" href="css/auth.css"><link rel="stylesheet" href="css/account-requests.css"><script src="js/auth.js" defer></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head><body class="ws-app admin-page">
<?php app_open('Account requests'); ?>

<main class="admin-main">
<h1>Account requests</h1>
<?php auth_notice($error, true); if ($notice): ?><div class="admin-toast"><?php auth_notice($notice); ?></div><?php endif ?>
<section class="metrics" aria-label="Account totals">
    <?php foreach (['pending' => 'Pending requests', 'approved' => 'Approved accounts', 'rejected' => 'Rejected accounts', 'active' => 'Active users'] as $key => $label): ?>
        <div><span><?= auth_e($label) ?></span><strong><?= (int) $totals[$key] ?></strong></div>
    <?php endforeach ?>
</section>
<?php if ($detailUser): ?>
<section class="panel">
    <div class="panel-heading"><h2><?= auth_e($detailUser['full_name'] ?? $detailUser['username']) ?></h2><a href="<?= auth_e($pageUrl($pageNumber)) ?>">Close detail</a></div>
    <dl class="account-detail">
        <?php foreach (['employee_id' => 'Employee ID', 'username' => 'Username', 'email' => 'Email', 'department' => 'Department', 'registered_at' => 'Registered (UTC)', 'role' => 'Role'] as $key => $label): ?>
            <div><dt><?= auth_e($label) ?></dt><dd><?= auth_e($detailUser[$key] ?? '—') ?></dd></div>
        <?php endforeach ?><div><dt>Status</dt><dd><?= auth_e($statuses[$detailUser['account_status']]) ?></dd></div>
    </dl>
    <?php $editable = $detailUser['role'] !== 'admin' && (int) $detailUser['id'] !== (int) $authCurrentUser['id']
        && ($authCurrentUser['role'] === 'admin' || (!$detailUser['can_review_accounts'] && !$detailUser['can_manage_access']));
    if ($editable && $detailUser['account_status'] === 'pending' && $review): ?>
        <div class="management">
            <?php if ($authCurrentUser['role'] === 'admin'): review_form($id, 'approve'); review_role($roles, null); ?><p>Check the employee’s identity and email before approving. The email is used for password recovery.</p><?php auth_button('Approve account'); ?></form><?php endif ?>
            <?php review_form($id, 'reject'); ?>
            <div class="field"><label for="reason">Rejection reason</label><input id="reason" name="reason" required maxlength="400"></div>
            <?php auth_button('Reject account'); ?></form>
        </div>
    <?php elseif ($editable && $manage && isset($roles[$detailUser['role']]) && $detailUser['account_status'] !== 'rejected'): ?>
        <div class="management">
            <?php review_form($id, 'permissions'); review_role($roles, $detailUser['role']); ?>
            <?php if ($authCurrentUser['role'] === 'admin'): ?>
                <label class="checkbox"><input type="checkbox" name="review" value="1" <?= $detailUser['can_review_accounts'] ? 'checked' : '' ?>> Review account requests</label>
                <label class="checkbox"><input type="checkbox" name="manage" value="1" <?= $detailUser['can_manage_access'] ? 'checked' : '' ?>> Manage account access</label>
            <?php endif ?>
            <?php auth_button('Save access'); ?></form>
            <div class="status-actions">
                <?php
                $actions = match ($detailUser['account_status']) {
                    'active' => ['deactivate', 'suspend'], 'inactive' => ['activate', 'suspend'],
                    'suspended' => ['activate', 'deactivate'], default => [],
                };
                foreach ($actions as $action): review_form($id, $action); auth_button(ucfirst($action) . ' account'); ?>
                </form><?php endforeach ?>
            </div>
        </div>
    <?php endif ?>
    <?php if ($editable && $authCurrentUser['role'] === 'admin'): ?>
        <details class="password-settings" <?= $error && ($action ?? '') === 'change_password' ? 'open' : '' ?>>
            <summary>Change password</summary>
            <p>Set a new password for this user. This signs the user out of all existing sessions.</p>
            <?php review_form($id, 'change_password');
                auth_field('new_password', 'New password', 'password', 'new-password', '', '', true);
                auth_field('confirm_password', 'Confirm new password', 'password', 'new-password');
                auth_button('Save new password');
            ?></form>
        </details>
    <?php endif ?>
    <h3>Audit and approval history</h3>
    <div class="table-scroll"><table><thead><tr><th>UTC date</th><th>Activity</th><th>Actor</th><th>Details</th><th>IP address</th></tr></thead><tbody>
    <?php $history = auth_sql('SELECT a.*, u.username FROM auth_audit a LEFT JOIN users u ON a.actor_id = u.id WHERE a.subject_id = ? ORDER BY a.id DESC LIMIT 100', [$id]); ?>
    <?php if (!$history->num_rows): ?><tr><td colspan="5">No account activity recorded.</td></tr><?php endif ?>
    <?php while ($event = $history->fetch_assoc()): ?><tr>
        <td><?= auth_e($event['occurred_at']) ?></td><td><?= auth_e(ucfirst(str_replace('_', ' ', $event['action']))) ?></td>
        <td><?= auth_e($event['username'] ?? '—') ?></td><td><?= auth_e($event['detail'] ?? '—') ?></td><td><?= auth_e($event['ip']) ?></td>
    </tr><?php endwhile ?></tbody></table></div>
</section>
<?php endif ?>
<section class="panel">
<form class="filters" method="get">
    <div class="field"><label for="q">Search accounts</label><input id="q" name="q" maxlength="100" value="<?= auth_e($query) ?>"></div>
    <div class="field"><label for="status">Account status</label><select id="status" name="status"><option value="">All statuses</option>
    <?php foreach ($statuses as $value => $label): ?><option value="<?= auth_e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= auth_e($label) ?></option><?php endforeach ?>
    </select></div><button class="primary">Apply filters</button>
</form>
<div class="table-scroll"><table><thead><tr><th>Full name</th><th>Employee ID</th><th>Username</th><th>Email</th><th>Department</th><th>Registered (UTC)</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if (!$accounts->num_rows): ?><tr><td colspan="8">No accounts match these filters.</td></tr><?php endif ?>
<?php while ($account = $accounts->fetch_assoc()): ?><tr>
    <?php foreach (['full_name', 'employee_id', 'username', 'email', 'department', 'registered_at'] as $column): ?><td><?= auth_e($account[$column] ?? '—') ?></td><?php endforeach ?>
    <td><span class="status <?= auth_e($account['account_status']) ?>"><?= auth_e($statuses[$account['account_status']]) ?></span></td>
    <td><a aria-label="View <?= auth_e($account['username']) ?>" href="<?= auth_e($pageUrl($pageNumber) . '&id=' . (int) $account['id']) ?>">View details</a></td>
</tr><?php endwhile ?>
</tbody></table></div>
<nav class="pagination" aria-label="Account pages"><span>Page <?= $pageNumber ?> of <?= $pages ?> · <?= $total ?> accounts</span>
    <?php if ($pageNumber > 1): ?><a href="<?= auth_e($pageUrl($pageNumber - 1)) ?>">Previous</a><?php endif ?>
    <?php if ($pageNumber < $pages): ?><a href="<?= auth_e($pageUrl($pageNumber + 1)) ?>">Next</a><?php endif ?>
</nav>
</section>
</main><?php app_close(); ?>
</body></html>
