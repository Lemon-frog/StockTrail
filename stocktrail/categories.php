<?php
declare(strict_types=1);
require __DIR__.'/includes/auth.php'; require __DIR__.'/includes/stock.php'; require_admin();
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $action=post_str('action'); $id=positive_int(post_str('id')); $name=post_str('name');
    if (!in_array($action,['add','edit','delete'],true) || ($action!=='add' && !$id)) $errors[]='Invalid category action.';
    if ($action!=='delete' && ($name==='' || text_len($name)>100)) $errors[]='Category name is required and must be at most 100 characters.';
    if (!$errors) {
        $pdo=db();
        try {
            if ($action==='add') { $pdo->prepare('INSERT INTO categories(name) VALUES(?)')->execute([$name]); flash('Category added.'); }
            elseif ($action==='edit') { $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name,$id]); flash('Category updated (if it exists).'); }
            else {
                $pdo->beginTransaction();
                $s=$pdo->prepare('SELECT id FROM categories WHERE id=? FOR UPDATE'); $s->execute([$id]);
                if (!$s->fetch()) throw new DomainException('Category not found.');
                $s=$pdo->prepare('SELECT id FROM products WHERE category_id=? LIMIT 1'); $s->execute([$id]);
                if ($s->fetch()) throw new DomainException('This category still contains products. Move them to another category first.');
                $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); $pdo->commit(); flash('Category deleted.');
            }
            redirect('categories.php');
        } catch (DomainException $ex) { if($pdo->inTransaction()) $pdo->rollBack(); $errors[]=$ex->getMessage(); }
        catch (PDOException $ex) { if($pdo->inTransaction()) $pdo->rollBack(); if($ex->getCode()==='23000') $errors[]=$action==='delete'?'Category is in use.':'That category name already exists or the record is invalid.'; else {error_log($ex->getMessage());$errors[]='Category change could not be saved.';} }
    }
}
$cats=db()->query('SELECT c.id,c.name,COUNT(p.id) AS total FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id,c.name ORDER BY c.name')->fetchAll();
$editId=positive_int(is_string($_GET['edit']??null)?$_GET['edit']:'');$edit=null;foreach($cats as $c) if((int)$c['id']===$editId) $edit=$c;
$pageTitle='Categories';require __DIR__.'/includes/header.php'; ?>
<div class="page-heading row-between"><div><div class="eyebrow section-eyebrow">CATALOG MANAGEMENT</div><h1>Categories</h1><p class="muted">Organize products and keep inventory easy to browse.</p></div><a class="btn primary" href="categories.php#category-form"><?= ui_icon('plus') ?> Add category</a></div>
<?php foreach($errors as $error): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section class="card table-panel"><div class="panel-heading"><div><h2>Categories <span class="count-pill"><?= count($cats) ?></span></h2><p>Categories in use cannot be deleted.</p></div></div>
<?php if(!$cats): ?><div class="empty-state">No categories yet. Add one below.</div><?php else: ?><div class="table-scroll"><table><thead><tr><th>Category</th><th class="r">Products</th><th>Actions</th></tr></thead><tbody><?php foreach($cats as $c): ?><tr><td class="product-name"><?= e($c['name']) ?></td><td class="r"><?= (int)$c['total'] ?></td><td><a class="btn small" href="categories.php?edit=<?= (int)$c['id'] ?>#category-form">Edit</a> <?php if((int)$c['total']===0): ?><form class="inline" method="post" onsubmit="return confirm('Delete this category?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn small danger">Delete</button></form><?php else: ?><span class="muted">In use</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<form id="category-form" class="card form" method="post" action="categories.php<?= $edit?'?edit='.(int)$edit['id']:'' ?>"><div class="form-heading"><h2><?= $edit?'Edit category':'Add category' ?></h2></div><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit?'edit':'add' ?>"><?php if($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?><label>Category name<input name="name" maxlength="100" required value="<?= e($errors?post_str('name'):($edit['name']??'')) ?>"></label><div class="row-between"><a class="btn" href="categories.php">Cancel</a><button class="btn primary">Save category</button></div></form>
<?php require __DIR__.'/includes/footer.php'; ?>
