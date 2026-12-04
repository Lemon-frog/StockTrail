<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
require_admin();

$me = current_user();
$errors = [];
$form = ['name' => '', 'username' => '', 'role' => 'staff'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');

    if ($action === 'add') {
        $form['name'] = post_str('name');
        $form['username'] = post_str('username');
        $form['role'] = post_str('role');
        $rawPass = $_POST['password'] ?? '';
        $password = is_string($rawPass) ? $rawPass : '';

        if ($form['name'] === '' || text_len($form['name']) > 100) {
            $errors[] = 'Name is required (up to 100 characters).';
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $form['username'])) {
            $errors[] = 'Username must be 3 to 30 characters: letters, numbers, dot, dash, or underscore.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Password must be 8 to 72 characters.';
        }
        if (!in_array($form['role'], ['admin', 'staff'], true)) {
            $errors[] = 'Please pick a valid role.';
        }

        if (!$errors) {
            try {
                $ins = db()->prepare(
                    'INSERT INTO users (name, username, password, role) VALUES (:n, :u, :p, :r)'
                );
                $ins->execute([
                    ':n' => $form['name'],
                    ':u' => $form['username'],
                    ':p' => password_hash($password, PASSWORD_DEFAULT),
                    ':r' => $form['role'],
                ]);
                flash('User added.');
                redirect('users.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors[] = 'That username is already taken.';
                } else {
                    throw $ex;
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = ctype_digit(post_str('id')) ? (int)post_str('id') : 0;
        if ($id === (int)$me['id']) {
            flash('You cannot delete your own account.', 'error');
        } elseif ($id > 0) {
            try {
                $st = db()->prepare('DELETE FROM users WHERE id = :id');
                $st->execute([':id' => $id]);
                flash($st->rowCount() ? 'User deleted.' : 'User not found.', $st->rowCount() ? 'ok' : 'error');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    flash('This user has stock records, so the account cannot be deleted.', 'error');
                } else {
                    throw $ex;
                }
            }
        }
        redirect('users.php');
    }
}

$users = db()->query('SELECT id, name, username, role, created_at FROM users ORDER BY role, name')->fetchAll();

$pageTitle = 'Users';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading row-between"><div><div class="eyebrow section-eyebrow">ACCESS MANAGEMENT</div><h1>Users</h1><p class="muted">Manage administrator and staff accounts.</p></div><a class="btn primary" href="#add-user"><?= ui_icon('plus') ?> Add user</a></div>
<section class="card table-panel"><div class="panel-heading"><div><h2>Team members <span class="count-pill"><?= count($users) ?></span></h2><p>Accounts with access to StockTrail</p></div></div>

<div class="table-scroll" tabindex="0" role="region" aria-label="Users"><table><thead>
  <tr><th>Name</th><th>Username</th><th>Role</th><th>Created</th><th>Actions</th></tr>
  </thead><tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td class="product-name"><span class="table-icon"><?= ui_icon('users') ?></span><?= e($u['name']) ?></td>
      <td><?= e($u['username']) ?></td>
      <td><span class="badge <?= $u['role'] === 'admin' ? 'admin-badge' : 'okb' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
      <td><?= e($u['created_at']) ?></td>
      <td>
        <?php if ((int)$u['id'] !== (int)$me['id']): ?>
          <form method="post" class="inline" onsubmit="return confirm('Delete this user?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <button class="btn small danger">Delete</button>
          </form>
        <?php else: ?>
          <span class="muted">You</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</tbody></table></div></section>

<div id="add-user" class="page-heading secondary-heading"><h2>Add user</h2><p class="muted">Create a new account with the appropriate role.</p></div>
<?php if ($errors): ?>
  <div class="alert err" role="alert">
    <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>
<form method="post" class="card form">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <label>Name
    <input type="text" name="name" maxlength="100" required value="<?= e($form['name']) ?>">
  </label>
  <label>Username
    <input type="text" name="username" maxlength="30" required value="<?= e($form['username']) ?>">
  </label>
  <label>Password (at least 8 characters)
    <input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
  </label>
  <label>Role
    <select name="role">
      <option value="staff" <?= $form['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
      <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
  </label>
  <button class="btn primary">Add user</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
