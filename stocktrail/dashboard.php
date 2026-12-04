<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_login();

$summary = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(quantity),0) AS units,
    COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= reorder_level THEN 1 ELSE 0 END),0) AS low_count,
    COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END),0) AS out_count FROM products WHERE archived_at IS NULL')->fetch();
$total = (int)$summary['total'];
$units = (int)$summary['units'];
$lowCount = (int)$summary['low_count'];
$outCount = (int)$summary['out_count'];
$healthy = $total - $lowCount - $outCount;
$low = db()->query('SELECT name, quantity, reorder_level FROM products WHERE archived_at IS NULL AND quantity <= reorder_level ORDER BY quantity ASC, name ASC')->fetchAll();
$categories = db()->query("SELECT COALESCE(c.name, 'Uncategorized') AS name, SUM(p.quantity) AS units FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.archived_at IS NULL GROUP BY p.category_id, c.name ORDER BY units DESC, name ASC")->fetchAll();
$recent = db()->query('SELECT p.name AS product_name, m.type, m.quantity, m.note, m.date, u.name AS user_name FROM stock_movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.user_id ORDER BY m.date DESC, m.id DESC LIMIT 5')->fetchAll();
$maxUnits = max(1, ...array_merge([0], array_map(static fn($c) => (int)$c['units'], $categories)));
$healthyPct = $total ? $healthy / $total * 100 : 0;
$lowEnd = $total ? ($healthy + $lowCount) / $total * 100 : 0;
$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
$stats = [ ['Total products',$total,'box','Catalog items',''], ['Units in stock',$units,'layers','Across all products',''], ['Low stock',$lowCount,'alert','At or below reorder level','warn'], ['Out of stock',$outCount,'empty','No remaining quantity','danger-text'] ];
?>
<div class="page-heading row-between"><div><div class="eyebrow section-eyebrow">INVENTORY OVERVIEW</div><h1>Dashboard</h1><p class="muted">Here's what's happening with your inventory.</p></div><div class="action-group"><a class="btn primary" href="stock.php?type=in"><?= ui_icon('stockin') ?> Stock In</a><a class="btn" href="stock.php?type=out"><?= ui_icon('stockout') ?> Stock Out</a><?php if (is_admin()): ?><a class="btn" href="product_form.php"><?= ui_icon('plus') ?> Add product</a><?php endif; ?></div></div>
<div class="stats-grid">
<?php foreach ($stats as [$label,$value,$icon,$note,$tone]): ?>
  <article class="card stat"><div class="stat-top"><span><?= e($label) ?></span><span class="stat-icon <?= e($tone) ?>"><?= ui_icon($icon) ?></span></div><strong class="num <?= e($tone) ?>"><?= number_format($value) ?></strong><small><?= e($note) ?></small></article>
<?php endforeach; ?>
</div>
<div class="dashboard-grid">
  <section class="card panel"><div class="panel-heading"><div><h2>Inventory by category</h2><p>Current units on hand</p></div><?= ui_icon('layers') ?></div>
    <?php if (!$categories): ?><div class="empty-state">No products yet.</div><?php else: ?><div class="bar-chart"><?php foreach ($categories as $c): $v=(int)$c['units']; ?><div class="bar-row"><span class="bar-label"><?= e($c['name']) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= e(number_format($v/$maxUnits*100,2,'.','')) ?>%"></div></div><strong><?= number_format($v) ?></strong></div><?php endforeach; ?></div><?php endif; ?>
  </section>
  <section class="card panel"><div class="panel-heading"><div><h2>Inventory health</h2><p>Product stock status</p></div><?= ui_icon('dashboard') ?></div>
    <div class="health-layout"><div class="donut" style="--healthy:<?= e(number_format($healthyPct,2,'.','')) ?>%;--low-end:<?= e(number_format($lowEnd,2,'.','')) ?>%" <?= $total === 0 ? 'data-empty="true"' : '' ?> role="img" aria-label="<?= $healthy ?> in stock, <?= $lowCount ?> low stock, <?= $outCount ?> out of stock"><div><strong><?= number_format($total) ?></strong><span>Products</span></div></div><div class="legend"><div><i class="dot healthy"></i> In stock <strong><?= $healthy ?></strong></div><div><i class="dot low"></i> Low stock <strong><?= $lowCount ?></strong></div><div><i class="dot out"></i> Out of stock <strong><?= $outCount ?></strong></div></div></div>
  </section>
</div>
<section class="card table-panel"><div class="panel-heading"><div><h2>Low stock alerts <span class="count-pill"><?= count($low) ?></span></h2><p>Products that need attention, including out-of-stock items</p></div><a class="text-link" href="products.php?status=attention">View products <?= ui_icon('arrow') ?></a></div>
<?php if (!$low): ?><div class="empty-state"><?= ui_icon('check') ?><strong>You're all caught up</strong><span>No products are at or below their reorder level.</span></div><?php else: ?>
<div class="table-scroll" tabindex="0" role="region" aria-label="Low stock alerts"><table><thead><tr><th>Product</th><th class="r">Quantity</th><th class="r">Reorder level</th><th>Status</th></tr></thead><tbody><?php foreach ($low as $row): ?><tr><td class="product-name"><span class="table-icon"><?= ui_icon('box') ?></span><?= e($row['name']) ?></td><td class="r"><?= number_format((int)$row['quantity']) ?></td><td class="r"><?= number_format((int)$row['reorder_level']) ?></td><td><?= stock_badge((int)$row['quantity'],(int)$row['reorder_level']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
<section class="card table-panel"><div class="panel-heading"><div><h2>Recent stock movements</h2><p>Latest five records, including initial stock</p></div><a class="text-link" href="movements.php">View history <?= ui_icon('arrow') ?></a></div>
<?php if (!$recent): ?><div class="empty-state">No recorded stock movements yet.</div><?php else: ?><div class="table-scroll" tabindex="0" role="region" aria-label="Recent stock movements"><table><thead><tr><th>Product</th><th>Type</th><th class="r">Quantity</th><th>Recorded by</th><th>Date</th><th>Note</th></tr></thead><tbody><?php foreach ($recent as $m): ?><tr><td><?= e($m['product_name']) ?></td><td><span class="badge <?= $m['type'] === 'in' ? 'okb' : 'out' ?>"><?= $m['type'] === 'in' ? 'Stock in' : 'Stock out' ?></span></td><td class="r"><?= number_format((int)$m['quantity']) ?></td><td><?= e($m['user_name']) ?></td><td><?= e($m['date']) ?></td><td><?= e($m['note'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
