<?php
declare(strict_types=1);
require __DIR__.'/includes/auth.php';
require __DIR__.'/includes/stock.php';
require_login();
$type = ($_GET['type'] ?? '') === 'out' ? 'out' : 'in';
$pageTitle = $type==='in' ? 'Stock In' : 'Stock Out';
$selected = is_string($_GET['product']??null) ? $_GET['product'] : '';
$quantity=''; $note=''; $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $selected=post_str('product'); $quantity=post_str('quantity'); $note=post_str('note');
    $id=positive_int($selected); $qty=positive_int($quantity);
    if (!$id) $errors[]='Select a valid product.';
    if (!$qty) $errors[]='Enter a positive whole number (maximum 4,294,967,295).';
    if (text_len($note)>255) $errors[]='Notes must be at most 255 characters.';
    if (!$errors) {
        try {
            $r=record_stock(db(),$id,$type,$qty,$note,(int)current_user()['id']);
            $message=$pageTitle.' recorded for '.$r['name'].'. Quantity: '.$r['before'].' → '.$r['after'].'.';
            if ($r['after']===0) $message.=' Out of stock.'; elseif ($r['after']<=$r['reorder']) $message.=' Low stock: reorder level reached.';
            flash($message); redirect('movements.php');
        } catch (DomainException $ex) { $errors[]=$ex->getMessage(); }
        catch (Throwable $ex) { error_log('Stock movement failed: '.$ex->getMessage()); $errors[]='The transaction could not be saved. No partial stock change was saved; check the history before retrying.'; }
    }
}
$products=db()->query('SELECT id,name,quantity,reorder_level FROM products WHERE archived_at IS NULL ORDER BY name,id')->fetchAll();
require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div class="eyebrow section-eyebrow">STOCK OPERATIONS</div><h1><?= e($pageTitle) ?></h1><p class="muted"><?= $type==='in'?'Record a delivery or received items.':'Record items sold or used.' ?> Every change is logged.</p></div>
<?php if ($errors): ?><div class="alert err" role="alert"><?php foreach($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<div class="movement-layout"><form method="post" class="card form" action="stock.php?type=<?= e($type) ?>" id="stock-form" data-type="<?= e($type) ?>">
<div class="form-heading"><h2>Transaction details</h2><p>Choose a product and enter the number of units.</p></div>
<?= csrf_field() ?>
<label>Product<select name="product" id="stock-product" required><option value="">Choose a product</option><?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>" data-stock="<?= (int)$p['quantity'] ?>" data-reorder="<?= (int)$p['reorder_level'] ?>" <?= $selected===(string)$p['id']?'selected':'' ?>><?= e($p['name']) ?> · <?= number_format((int)$p['quantity']) ?> units</option><?php endforeach; ?></select></label>
<label>Quantity (units)<input id="stock-quantity" type="number" name="quantity" min="1" max="4294967295" step="1" required value="<?= e($quantity) ?>"></label>
<label>Notes (optional)<textarea name="note" maxlength="255" rows="3" placeholder="Delivery reference, sale or reason"><?= e($note) ?></textarea></label>
<div class="row-between"><a class="btn" href="products.php">Cancel</a><button class="btn primary" <?= !$products?'disabled':'' ?>>Record <?= e($pageTitle) ?></button></div></form>
<section class="card panel stock-preview" aria-live="polite"><div class="panel-heading"><div><h2>Stock preview</h2><p>Estimated result before saving</p></div><?= ui_icon('layers') ?></div><div class="preview-line"><span>Current stock</span><strong id="stock-current">—</strong></div><div class="preview-line"><span>Reorder level</span><strong id="stock-reorder">—</strong></div><div class="preview-line"><span>After transaction</span><strong id="stock-after">—</strong></div><p class="info-note" id="stock-preview-note">Select a product to see its stock level. The server checks the latest quantity when saving.</p></section></div>
<?php require __DIR__.'/includes/footer.php'; ?>
