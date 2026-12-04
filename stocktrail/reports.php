<?php
declare(strict_types=1);
require __DIR__.'/includes/auth.php'; require __DIR__.'/includes/reporting.php'; require_admin();
[$f,$where,$params,$errors]=movement_filters();
$inventory=db()->query('SELECT p.name,COALESCE(c.name,\'Uncategorized\') AS category,p.price,p.quantity,p.reorder_level FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.archived_at IS NULL ORDER BY p.name,p.id')->fetchAll();
$rows=movement_rows($where,$params);
$export=query_text('export');
if ($export!=='') {
    if ($errors && $export==='movements') { http_response_code(400); exit('Invalid report filters.'); }
    if ($export==='movements') export_csv('stocktrail-movements.csv',['Date','Product','Type','Quantity','Recorded by','Note'],array_map(fn($r)=>[$r['date'],$r['product_name'],$r['type'],$r['quantity'],$r['user_name'],$r['note']],$rows));
    if (in_array($export,['inventory','low'],true)) {
        $data=[]; foreach($inventory as $r) { $q=(int)$r['quantity']; $re=(int)$r['reorder_level']; if($export==='low' && $q>$re) continue; $data[]=[$r['name'],$r['category'],$r['price'],$q,$re,$q===0?'Out of stock':($q<=$re?'Low stock':'In stock')]; }
        export_csv('stocktrail-'.$export.'.csv',['Product','Category','Unit price (PHP)','Quantity','Reorder level','Status'],$data);
    }
    http_response_code(400); exit('Unknown export.');
}
$in=0;$out=0;foreach($rows as $r) { if($r['type']==='in') $in+=(int)$r['quantity'];else $out+=(int)$r['quantity']; }
$pageTitle='Reports'; require __DIR__.'/includes/header.php'; ?>
<div class="page-heading"><div class="eyebrow section-eyebrow">ADMINISTRATION</div><h1>Reports</h1><p class="muted">Review current inventory and export transaction records.</p></div>
<section class="card table-panel"><div class="panel-heading"><div><h2>Current inventory</h2><p>Live balances · independent of transaction date filters</p></div><div class="action-group"><a class="btn small" href="reports.php?export=low">Export low stock</a><a class="btn primary small" href="reports.php?export=inventory">Export inventory CSV</a></div></div>
<?php if(!$inventory): ?><div class="empty-state">No products yet.</div><?php else: ?><div class="table-scroll" tabindex="0" role="region" aria-label="Inventory report"><table><thead><tr><th>Product</th><th>Category</th><th class="r">Price</th><th class="r">Quantity</th><th class="r">Reorder level</th><th>Status</th></tr></thead><tbody><?php foreach($inventory as $r): ?><tr><td class="product-name"><?= e($r['name']) ?></td><td><?= e($r['category']) ?></td><td class="r">₱<?= number_format((float)$r['price'],2) ?></td><td class="r"><?= number_format((int)$r['quantity']) ?></td><td class="r"><?= (int)$r['reorder_level'] ?></td><td><?= stock_badge((int)$r['quantity'],(int)$r['reorder_level']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php foreach($errors as $error): ?><div class="alert err"><?= e($error) ?></div><?php endforeach; ?>
<section class="card table-panel"><div class="panel-heading"><div><h2>Stock movement report</h2><p>Filter by product, dates and movement type</p></div><?php if(!$errors): ?><a class="btn primary small" href="reports.php?<?= e(http_build_query(array_merge($f,['export'=>'movements']))) ?>">Export movements CSV</a><?php endif; ?></div>
<?php movement_filter_form($f); ?><div class="report-summary"><span>Transactions <strong><?= count($rows) ?></strong></span><span>Units in <strong><?= number_format($in) ?></strong></span><span>Units out <strong><?= number_format($out) ?></strong></span></div><?php movement_table($rows); ?></section>
<?php require __DIR__.'/includes/footer.php'; ?>
