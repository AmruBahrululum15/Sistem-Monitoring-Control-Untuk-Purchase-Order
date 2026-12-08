<?php
function auth_icon(string $name): string
{
    $paths = [
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M20 21v-2a6 6 0 0 0-6-6h-4a6 6 0 0 0-6 6v2"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/>',
        'eye' => '<path d="M2.1 12.3a1 1 0 0 1 0-.6 11 11 0 0 1 19.8 0 1 1 0 0 1 0 .6 11 11 0 0 1-19.8 0"/><circle cx="12" cy="12" r="3"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'check' => '<path d="m20 6-11 11-5-5"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    ];
    return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}

function auth_field(string $name, string $label, string $type, string $autocomplete, string $value = '', string $error = '', bool $strength = false): void
{
    $id = auth_e($name);
    $password = $type === 'password';
    $description = trim(($error ? "$id-error " : '') . ($strength ? "$id-help" : ''));
    ?>
    <div class="field">
        <label for="<?= $id ?>"><?= auth_e($label) ?></label>
        <div class="input-wrap">
            <span class="field-icon"><?= auth_icon($password ? 'lock' : ($type === 'email' ? 'mail' : 'user')) ?></span>
            <input required id="<?= $id ?>" name="<?= $id ?>" type="<?= $type ?>" autocomplete="<?= $autocomplete ?>"
                value="<?= auth_e($value) ?>" <?= $password ? 'maxlength="1024"' : 'maxlength="254"' ?>
                <?= $error ? 'aria-invalid="true"' : '' ?> <?= $description ? 'aria-describedby="' . $description . '"' : '' ?>
                <?= $strength ? 'minlength="12" data-strength' : '' ?>>
            <?php if ($password): ?>
                <button class="eye" type="button" aria-controls="<?= $id ?>" aria-label="Show password" aria-pressed="false"><?= auth_icon('eye') ?></button>
            <?php endif ?>
        </div>
        <?php if ($strength): ?>
            <div class="strength" hidden><meter min="0" max="4" value="0" aria-label="Password strength"></meter><span></span></div>
            <small id="<?= $id ?>-help">Use at least 12 characters. A passphrase of several words works well.</small>
        <?php endif ?>
        <?php if ($error): ?><small class="field-error" id="<?= $id ?>-error"><?= auth_e($error) ?></small><?php endif ?>
    </div>
    <?php
}

function auth_begin(string $title, string $description = '', string $icon = '', string $class = ''): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= auth_e($title) ?> | Namura</title>
    <link rel="stylesheet" href="css/auth.css">
    <script src="js/auth.js" defer></script>
</head>
<body class="auth-page <?= auth_e($class) ?>">
    <main class="auth-main">
        <div class="auth-content">
            <div class="app-brand">
                <span class="logo"><img src="logonamura.png" alt="NTS"></span>
                <span>PT. Namura Tehnik Sejahtera<small>Purchase Order Management System</small></span>
            </div>
            <?php if ($icon): ?><div class="state-icon <?= $icon === 'check' ? 'success-icon' : '' ?>"><?= auth_icon($icon) ?></div><?php endif ?>
            <h1><?= auth_e($title) ?></h1>
            <?php if ($description): ?><p class="intro"><?= auth_e($description) ?></p><?php endif ?>
    <?php
}

function auth_end(): void
{
    ?>
        </div>
    </main>
    <footer class="auth-footer">© <?= date('Y') ?> PT. Namura Tehnik Sejahtera. All rights reserved.</footer>
</body>
</html>
    <?php
}

function auth_notice(string $message, bool $error = false): void
{
    if ($message !== '') {
        ?><p class="notice <?= $error ? 'error' : '' ?>" role="<?= $error ? 'alert' : 'status' ?>"><?= auth_icon($error ? 'alert' : 'check') ?><span><?= auth_e($message) ?></span></p><?php
    }
}

function auth_form(string $action = ''): void
{
    ?><form method="post" <?= $action ? 'action="' . auth_e($action) . '"' : '' ?>><input type="hidden" name="csrf" value="<?= auth_csrf() ?>"><?php
}

function auth_button(string $text, int $cooldown = 0): void
{
    ?><button class="primary" type="submit" <?= $cooldown ? 'data-cooldown="' . $cooldown . '"' : '' ?>><span><?= auth_e($text) ?></span></button><?php
}

