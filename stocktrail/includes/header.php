<?php
require_once __DIR__ . '/ui.php';
$pageTitle = $pageTitle ?? 'Page';
$me = current_user();
$flash = flash_pull();
$here = basename($_SERVER['SCRIPT_NAME']);
$nav = [ ['Dashboard','dashboard.php','dashboard',['dashboard.php']], ['Products','products.php','box',['products.php','product_form.php']] ];
if (is_admin()) $nav[] = ['Categories','categories.php','layers',['categories.php']];
$nav[]=['Stock In','stock.php?type=in','stockin',[]];
$nav[]=['Stock Out','stock.php?type=out','stockout',[]];
$nav[]=['Movement History','movements.php','history',['movements.php']];
if (is_admin()) { $nav[]=['Reports','reports.php','report',['reports.php']]; $nav[]=['Users','users.php','users',['users.php']]; }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
<link rel="icon" href="assets/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css?v=3">
<script src="assets/app.js?v=3" defer></script>
</head>
<body class="app-page">
<a class="skip-link" href="#main">Skip to content</a>
<button class="nav-overlay" type="button" aria-label="Close navigation" hidden></button>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="dashboard.php"><img src="assets/logo.svg" alt="" width="39" height="39"><span><?= e(APP_NAME) ?><small>Inventory workspace</small></span></a>
  <div class="nav-caption">WORKSPACE</div>
  <nav aria-label="Main navigation">
    <?php foreach ($nav as [$label,$url,$icon,$pages]): $active = in_array($here,$pages,true) || ($here==='stock.php' && $url==='stock.php?type='.(($_GET['type']??'')==='out'?'out':'in'));  ?>
      <a href="<?= e($url) ?>" class="<?= $active ? 'active' : '' ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= ui_icon($icon) ?><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom">
    <div class="sidebar-note"><?= ui_icon('lock') ?><span>Signed in securely<small>Role-based workspace</small></span></div>
    <div class="account"><span class="avatar"><?= ui_icon('users') ?></span><span class="account-name"><?= e($me['name']) ?><small><?= is_admin() ? 'Administrator' : 'Staff' ?></small></span></div>
    <form method="post" action="logout.php"><?= csrf_field() ?><button class="logout-btn" type="submit"><?= ui_icon('logout') ?> Log out</button></form>
  </div>
</aside>
<div class="workspace">
<header class="topbar"><div class="top-left"><button class="icon-btn menu-toggle" type="button" aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="true"><?= ui_icon('menu') ?></button><span class="breadcrumb">Workspace <span>/</span> <strong><?= e($pageTitle) ?></strong></span></div><div class="top-account"><span class="role-label"><?= is_admin() ? 'Administrator' : 'Staff' ?></span><span class="avatar"><?= ui_icon('users') ?></span></div></header>
<main class="wrap" id="main">
<?php if ($flash): ?>
  <div role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
