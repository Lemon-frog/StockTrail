<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

$error = '';
$username = '';
require_once __DIR__ . '/includes/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post_str('username');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    $st = db()->prepare('SELECT id, password FROM users WHERE username = :u');
    $st->execute([':u' => $username]);
    $user = $st->fetch();

    // Always run password_verify so the response time is the same
    // whether or not the username exists.
    $dummy = '$2y$10$d5I3JVySCUUmgsMZ4IR.gu.pP4lwiJxpAVkOEvehgMJ1Wlh4YlVL.';
    $ok = password_verify($password, $user['password'] ?? $dummy);

    if ($user && $ok) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $up = db()->prepare('UPDATE users SET password = :p WHERE id = :id');
            $up->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
        }
        redirect('dashboard.php');
    }
    $error = 'Wrong username or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | <?= e(APP_NAME) ?></title>
<link rel="icon" href="assets/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css?v=2">
<script src="assets/app.js?v=2" defer></script>
</head>
<body class="login-page">
<section class="login-brand-panel">
  <a class="brand" href="login.php"><img src="assets/logo.svg" width="46" height="46" alt=""><span><?= e(APP_NAME) ?><small>Inventory workspace</small></span></a>
  <div class="login-intro"><div class="eyebrow"><span></span> SMART INVENTORY MANAGEMENT</div><h1>Inventory.<br><em>Under control.</em></h1><p>Manage products, monitor stock levels, and keep a clear trail of every movement.</p>
    <div class="login-features"><div><?= ui_icon('box') ?> Organized product records</div><div><?= ui_icon('alert') ?> Stock level visibility</div><div><?= ui_icon('lock') ?> Secure, role-based access</div></div>
  </div>
  <div class="login-decoration" aria-hidden="true"><svg viewBox="0 0 280 200" fill="none"><g stroke="#5B91A3" stroke-width="1.3"><path d="m16 105 76-42 76 42-76 42-76-42Zm0 0v49l76 42 76-42v-49M92 147v49M54 84l76 42"/><path d="m112 55 76-42 76 42-76 42-76-42Zm0 0v49l76 42 76-42V55M188 97v49M150 34l76 42"/></g></svg></div>
  <div class="login-tagline">Track stock. Trace every movement.</div>
</section>
<main class="login-main"><div class="login-box">
  <div class="login-mobile-brand"><img src="assets/logo.svg" width="36" height="36" alt=""> StockTrail</div>
  <div class="login-kicker">YOUR WORKSPACE</div><h2>Welcome back</h2><p class="muted login-subtitle">Sign in to your StockTrail account.</p>
  <?php if ($error !== ''): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="username">Username</label><input id="username" type="text" name="username" placeholder="Enter your username" required maxlength="30" autocomplete="username" value="<?= e($username) ?>">
    <label for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password"><button class="password-toggle icon-btn" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle><span class="show-icon"><?= ui_icon('eye') ?></span><span class="hide-icon" hidden><?= ui_icon('eyeoff') ?></span></button></div>
    <button class="btn primary full" type="submit">Sign in <?= ui_icon('arrow') ?></button>
  </form>
  <p class="login-help"><?= ui_icon('lock') ?> Contact your administrator for account assistance.</p>
</div><div class="login-footer">© 2026 StockTrail · Inventory Management System</div></main>
</body>
</html>
