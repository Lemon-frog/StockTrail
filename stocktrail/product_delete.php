<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';

post_only();
require_admin();
csrf_check();

$id = ctype_digit(post_str('id')) ? (int)post_str('id') : 0;
if ($id > 0) {
    $st = db()->prepare('UPDATE products SET archived_at = CURRENT_TIMESTAMP WHERE id = :id AND archived_at IS NULL');
    $st->execute([':id' => $id]);
    flash($st->rowCount() ? 'Product deleted.' : 'Product not found or already archived.', $st->rowCount() ? 'ok' : 'error');
}
redirect('products.php');
