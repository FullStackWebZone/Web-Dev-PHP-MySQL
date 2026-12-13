<?php
require_once '../db.php';
require_admin();
$title = 'Users';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_role'])) {
    check_csrf();
    if (in_array($_POST['role'], ['customer', 'vendor'])) {
        $pdo->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$_POST['role'], (int)$_POST['id']]);
        // a vendor needs a vendors row, create one if missing
        if ($_POST['role'] == 'vendor') {
            $c = $pdo->prepare("SELECT id FROM vendors WHERE user_id = ?");
            $c->execute([(int)$_POST['id']]);
            if (!$c->fetch()) {
                $n = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $n->execute([(int)$_POST['id']]);
                $pdo->prepare("INSERT INTO vendors (user_id, name, status) VALUES (?,?, 'approved')")->execute([(int)$_POST['id'], $n->fetchColumn() . "'s Shop"]);
            }
        }
        flash('success', 'Role updated.');
    }
    redirect('users.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    check_csrf();
    try {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('success', 'User deleted.');
    } catch (PDOException $ex) {
        flash('danger', 'Cannot delete a user who has placed orders.');
    }
    redirect('users.php');
}
$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders FROM users u ORDER BY u.id DESC")->fetchAll();
include 'includes/header.php';
?>
<h3>Users</h3>
<table class="table table-bordered bg-white table-sm">
  <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Orders</th><th>Joined</th><th></th></tr>
  <?php foreach ($users as $u): ?>
  <tr><td><?= $u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
      <select name="role" class="form-select form-select-sm"><?php foreach (['customer', 'vendor'] as $r): ?><option <?= $u['role'] == $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
      <button name="set_role" class="btn btn-sm btn-outline-primary">Set</button></form></td><td><?= $u['orders'] ?></td><td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
    <td><form method="post" onsubmit="return confirm('Delete this user?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button name="delete" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
