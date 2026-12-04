<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_admin();

$id = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = $id > 0;

$cats = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$form = ['name' => '', 'category_id' => '', 'price' => '', 'quantity' => '0', 'reorder_level' => '5'];

if ($editing) {
    $st = db()->prepare('SELECT name, category_id, price, quantity, reorder_level FROM products WHERE id = :id AND archived_at IS NULL');
    $st->execute([':id' => $id]);
    $row = $st->fetch();
    if (!$row) {
        http_response_code(404);
        exit('Product not found.');
    }
    $form = array_map(static fn($v) => (string)($v ?? ''), $row);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form['name'] = post_str('name');
    $form['category_id'] = post_str('category_id');
    $form['price'] = post_str('price');
    $form['reorder_level'] = post_str('reorder_level');
    if (!$editing) {
        $form['quantity'] = post_str('quantity');
    }

    if ($form['name'] === '' || text_len($form['name']) > 100) {
        $errors[] = 'Name is required (up to 100 characters).';
    }

    $catId = null;
    if ($form['category_id'] === '') {
        $errors[] = 'Please select a category.';
    } else {
        $ids = array_map(static fn($c) => (string)$c['id'], $cats);
        if (!in_array($form['category_id'], $ids, true)) {
            $errors[] = 'Please pick a valid category.';
        } else {
            $catId = (int)$form['category_id'];
        }
    }

    if (!is_numeric($form['price']) || (float)$form['price'] < 0 || (float)$form['price'] > 99999999.99) {
        $errors[] = 'Price must be a number from 0 up.';
    }
    if (!ctype_digit($form['reorder_level']) || strlen($form['reorder_level']) > 9) {
        $errors[] = 'Reorder level must be a whole number from 0 up.';
    }
    if (!$editing && (!ctype_digit($form['quantity']) || strlen($form['quantity']) > 9)) {
        $errors[] = 'Starting quantity must be a whole number from 0 up.';
    }

    if (!$errors) {
        $price = number_format((float)$form['price'], 2, '.', '');
        $reorder = (int)$form['reorder_level'];

        if ($editing) {
            // Quantity is not edited here. It only changes through stock in and stock out,
            // so stock_movements always matches the real count.
            $up = db()->prepare(
                'UPDATE products SET name = :n, category_id = :c, price = :p, reorder_level = :r WHERE id = :id'
            );
            $up->execute([':n' => $form['name'], ':c' => $catId, ':p' => $price, ':r' => $reorder, ':id' => $id]);
            flash('Product updated.');
        } else {
            $qty = (int)$form['quantity'];
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO products (name, category_id, price, quantity, reorder_level)
                     VALUES (:n, :c, :p, :q, :r)'
                );
                $ins->execute([':n' => $form['name'], ':c' => $catId, ':p' => $price, ':q' => $qty, ':r' => $reorder]);
                $newId = (int)$pdo->lastInsertId();
                if ($qty > 0) {
                    $mv = $pdo->prepare(
                        "INSERT INTO stock_movements (product_id, type, quantity, note, user_id)
                         VALUES (:p, 'in', :q, 'Initial stock', :u)"
                    );
                    $mv->execute([':p' => $newId, ':q' => $qty, ':u' => current_user()['id']]);
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            flash('Product added.');
        }
        redirect('products.php');
    }
}

$pageTitle = $editing ? 'Edit product' : 'Add product';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><a class="text-link back-link" href="products.php">← Back to products</a><h1><?= e($pageTitle) ?></h1><p class="muted">Enter the product details below.</p></div>

<?php if ($errors): ?>
  <div class="alert err" role="alert">
    <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" class="card form"><div class="form-heading"><h2>Product details</h2><p>Fields marked by validation are required.</p></div>
  <?= csrf_field() ?>
  <label>Name
    <input type="text" name="name" maxlength="100" required value="<?= e($form['name']) ?>">
  </label>
  <label>Category
    <select name="category_id" required>
      <option value="">Choose category</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $form['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Price (₱)
    <input type="number" name="price" step="0.01" min="0" required value="<?= e($form['price']) ?>">
  </label>
  <?php if ($editing): ?>
    <p class="info-note">Quantity in stock: <strong><?= (int)$form['quantity'] ?></strong>.
      Quantity changes only through stock in and stock out, so the history stays correct.</p>
  <?php else: ?>
    <label>Starting quantity
      <input type="number" name="quantity" step="1" min="0" required value="<?= e($form['quantity']) ?>">
    </label>
  <?php endif; ?>
  <label>Reorder level (warn when stock is this number or lower)
    <input type="number" name="reorder_level" step="1" min="0" required value="<?= e($form['reorder_level']) ?>">
  </label>
  <div class="row-between">
    <a class="btn" href="products.php">Cancel</a>
    <button class="btn primary">Save</button>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
