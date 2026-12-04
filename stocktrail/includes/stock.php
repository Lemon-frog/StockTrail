<?php
declare(strict_types=1);
// All stock changes pass through this transaction. Lock the product before reading its balance.
function positive_int(string $value): ?int {
    if (!preg_match('/^[0-9]{1,10}$/D', $value)) return null;
    $n = (int)$value;
    return $n > 0 && $n <= 4294967295 ? $n : null;
}
function record_stock(PDO $pdo, int $product, string $type, int $quantity, string $note, int $user): array {
    if (!in_array($type, ['in','out'], true) || $quantity < 1 || $quantity > 4294967295 || $product < 1 || $user < 1 || text_len($note)>255) throw new DomainException('Invalid stock movement.');
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id,name,quantity,reorder_level,archived_at FROM products WHERE id=? FOR UPDATE');
        $st->execute([$product]); $p=$st->fetch();
        if (!$p) throw new DomainException('Product not found.');
        if ($p['archived_at'] !== null) throw new DomainException('This product is archived and cannot receive stock movements.');
        $old=(int)$p['quantity'];
        if ($type==='out' && $quantity>$old) throw new DomainException('Insufficient stock. Only '.number_format($old).' units are available.');
        $new=$type==='in' ? $old+$quantity : $old-$quantity;
        if ($new>4294967295) throw new DomainException('The new quantity exceeds the supported limit.');
        $pdo->prepare('UPDATE products SET quantity=? WHERE id=?')->execute([$new,$product]);
        $pdo->prepare('INSERT INTO stock_movements(product_id,type,quantity,note,user_id) VALUES(?,?,?,?,?)')->execute([$product,$type,$quantity,$note===''?null:$note,$user]);
        $pdo->commit();
        return ['name'=>$p['name'],'before'=>$old,'after'=>$new,'reorder'=>(int)$p['reorder_level']];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
}
