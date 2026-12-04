<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_login();

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$cat = isset($_GET['category']) && is_string($_GET['category']) && ctype_digit($_GET['category'])
    ? (int)$_GET['category'] : 0;

$sql = 'SELECT p.id, p.name, p.price, p.quantity, p.reorder_level, c.name AS category_name
        FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.archived_at IS NULL';
$params = [];
if ($q !== '') {
    $sql .= ' AND p.name LIKE :q';
    $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($cat > 0) {
    $sql .= ' AND p.category_id = :cat';
    $params[':cat'] = $cat;
}
$status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$conditions = ['attention' => 'p.quantity <= p.reorder_level', 'low' => 'p.quantity > 0 AND p.quantity <= p.reorder_level', 'out' => 'p.quantity = 0', 'healthy' => 'p.quantity > p.reorder_level'];
if (isset($conditions[$status])) $sql .= ' AND (' . $conditions[$status] . ')';
else $status = '';
$sql .= ' ORDER BY p.name ASC';

$st = db()->prepare($sql);
$st->execute($params);
$products = $st->fetchAll();
$cats = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$pageTitle = 'Products';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading row-between">
  <div><div class="eyebrow section-eyebrow">PRODUCT CATALOG</div><h1>Products</h1><p class="muted">Manage and monitor your inventory items.</p></div>
  <?php if (is_admin()): ?>
    <a class="btn primary" href="product_form.php"><?= ui_icon('plus') ?> Add product</a>
  <?php endif; ?>
</div>

<section class="card table-panel"><div class="panel-heading"><div><h2>All products <span class="count-pill"><?= count($products) ?></span></h2><p>Search and filter your product catalog</p></div></div>
<form method="get" class="filters">
  <input type="text" name="q" aria-label="Search product name" placeholder="Search product name" value="<?= e($q) ?>" maxlength="100">
  <select name="category" aria-label="Category">
    <option value="0">All categories</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status" aria-label="Stock status"><option value="">All stock statuses</option><?php foreach (['attention'=>'Needs attention','healthy'=>'In stock','low'=>'Low stock','out'=>'Out of stock'] as $key=>$label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  <button class="btn primary">Search</button>
  <a class="btn" href="products.php">Reset</a>
</form>

<?php if (!$products): ?>
  <div class="empty-state"><?= ui_icon('box') ?><strong>No products found</strong><span>Try a different search or clear your filters.</span></div>
<?php else: ?>
  <div class="table-scroll" tabindex="0" role="region" aria-label="Products"><table><thead>
    <tr>
      <th>Name</th><th>Category</th><th class="r">Price</th>
      <th class="r">Quantity</th><th class="r">Reorder level</th><th>Status</th>
      <th>Actions</th>
    </tr>
    </thead><tbody>
    <?php foreach ($products as $p): ?>
      <tr>
        <td class="product-name"><span class="table-icon"><?= ui_icon('box') ?></span><?= e($p['name']) ?></td>
        <td><?= e($p['category_name'] ?? 'None') ?></td>
        <td class="r">₱<?= e(number_format((float)$p['price'], 2)) ?></td>
        <td class="r"><?= (int)$p['quantity'] ?></td>
        <td class="r"><?= (int)$p['reorder_level'] ?></td>
        <td><?= stock_badge((int)$p['quantity'],(int)$p['reorder_level']) ?></td>
        <td class="actions">
            <a class="btn small" href="stock.php?type=in&amp;product=<?= (int)$p['id'] ?>">Stock In</a>
            <a class="btn small" href="stock.php?type=out&amp;product=<?= (int)$p['id'] ?>">Stock Out</a>
            <?php if (is_admin()): ?>
            <a class="btn small" href="product_form.php?id=<?= (int)$p['id'] ?>">Edit</a>
            <form method="post" action="product_delete.php" class="inline"
                  onsubmit="return confirm('Delete this product?');">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn small danger">Delete</button>
            </form>
            <?php endif; ?>
          </td>
      </tr>
    <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
