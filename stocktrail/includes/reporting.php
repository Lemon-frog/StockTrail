<?php
declare(strict_types=1);
function query_text(string $name): string { $v=$_GET[$name]??''; return is_string($v)?trim($v):''; }
function date_filter(string $v): bool { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) return false; [$y,$m,$d]=array_map('intval',explode('-',$v)); return $y>=1000 && $y<=9998 && checkdate($m,$d,$y); }
function movement_filters(): array {
    $f=['from'=>query_text('from'),'to'=>query_text('to'),'type'=>query_text('type'),'q'=>query_text('q')];
    $errors=[]; $where=[]; $params=[];
    foreach (['from','to'] as $key) if ($f[$key]!=='' && !date_filter($f[$key])) $errors[]='Enter a valid '.$key.' date.';
    if ($f['from']!=='' && $f['to']!=='' && $f['from']>$f['to']) $errors[]='Start date must not be after end date.';
    if (!in_array($f['type'],['','in','out'],true)) $errors[]='Invalid movement type.';
    if (text_len($f['q'])>100) $errors[]='Search must be at most 100 characters.';
    if ($errors) return [$f,' WHERE 1=0',[],$errors];
    if ($f['from']!=='') { $where[]='m.date >= ?'; $params[]=$f['from'].' 00:00:00'; }
    if ($f['to']!=='') { $where[]='m.date < DATE_ADD(?, INTERVAL 1 DAY)'; $params[]=$f['to'].' 00:00:00'; }
    if ($f['type']!=='') { $where[]='m.type = ?'; $params[]=$f['type']; }
    if ($f['q']!=='') { $where[]='p.name LIKE ?'; $params[]='%'.addcslashes($f['q'],'%_\\').'%'; }
    return [$f,$where?' WHERE '.implode(' AND ',$where):'',$params,[]];
}
function movement_rows(string $where,array $params): array {
    $st=db()->prepare('SELECT m.id,p.name AS product_name,m.type,m.quantity,m.note,u.name AS user_name,m.date FROM stock_movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.user_id'.$where.' ORDER BY m.date DESC,m.id DESC');
    $st->execute($params); return $st->fetchAll();
}
function csv_cell(mixed $v): string { $s=(string)$v; return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/',$s) ? "'".$s : $s; }
function export_csv(string $filename,array $headers,array $rows): never {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="'.$filename.'"'); header('Cache-Control: no-store');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,$headers,',','"','');
    foreach($rows as $row) fputcsv($out,array_map('csv_cell',$row),',','"',''); fclose($out); exit;
}
function movement_filter_form(array $f): void { ?>
<form class="filters report-filters" method="get"><label>Product<input name="q" maxlength="100" placeholder="Search product" value="<?= e($f['q']) ?>"></label><label>From<input type="date" name="from" value="<?= e($f['from']) ?>"></label><label>To<input type="date" name="to" value="<?= e($f['to']) ?>"></label><label>Type<select name="type"><option value="">All movements</option><option value="in" <?= $f['type']==='in'?'selected':'' ?>>Stock In</option><option value="out" <?= $f['type']==='out'?'selected':'' ?>>Stock Out</option></select></label><button class="btn primary">Apply filters</button><a class="btn" href="<?= e(basename($_SERVER['SCRIPT_NAME'])) ?>">Reset</a></form><?php }
function movement_table(array $rows): void { ?>
<?php if(!$rows): ?><div class="empty-state">No matching movements.</div><?php else: ?><div class="table-scroll" tabindex="0" role="region" aria-label="Stock movements"><table><thead><tr><th>Date</th><th>Product</th><th>Type</th><th class="r">Quantity</th><th>Recorded by</th><th>Note</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['date']) ?></td><td class="product-name"><?= e($r['product_name']) ?></td><td><span class="badge <?= $r['type']==='in'?'okb':'admin-badge' ?>"><?= $r['type']==='in'?'Stock In':'Stock Out' ?></span></td><td class="r"><?= $r['type']==='in'?'+':'−' ?><?= number_format((int)$r['quantity']) ?></td><td><?= e($r['user_name']) ?></td><td class="note-cell"><?= e($r['note']??'—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?><?php }
