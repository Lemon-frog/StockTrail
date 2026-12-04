<?php
declare(strict_types=1);
require __DIR__.'/includes/auth.php'; require __DIR__.'/includes/reporting.php'; require_login();
[$f,$where,$params,$errors]=movement_filters(); $rows=movement_rows($where,$params);
$pageTitle='Movement History'; require __DIR__.'/includes/header.php'; ?>
<div class="page-heading row-between"><div><div class="eyebrow section-eyebrow">STOCK OPERATIONS</div><h1>Movement history</h1><p class="muted">A read-only trail of inventory transactions.</p></div><div class="action-group"><a class="btn primary" href="stock.php?type=in">Stock In</a><a class="btn" href="stock.php?type=out">Stock Out</a></div></div>
<?php foreach($errors as $error): ?><div class="alert err"><?= e($error) ?></div><?php endforeach; ?>
<section class="card table-panel"><div class="panel-heading"><div><h2>Transactions <span class="count-pill"><?= count($rows) ?></span></h2><p>Newest first · records cannot be edited or deleted</p></div></div><?php movement_filter_form($f); movement_table($rows); ?></section>
<?php require __DIR__.'/includes/footer.php'; ?>
