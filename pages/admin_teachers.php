<?php
require __DIR__ . '/../includes/config.php';
require_login('admin');
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['password'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            $err = 'Enter a name, a valid email, and a password of at least 6 characters.';
        } else {
            if (db_fetch_one($mysqli, "SELECT id FROM users WHERE email=?", 's', [$email])) { $err = 'That email is already used.'; }
            else {
                db_execute($mysqli, "INSERT INTO users (name,email,password,role) VALUES (?,?,?, 'teacher')", 'sss', [$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                $msg = 'Teacher account created.';
            }
        }
    } elseif ($action === 'reset') {
        if (strlen($_POST['password'] ?? '') < 6) { $err = 'Password must be at least 6 characters.'; }
        else {
            db_execute($mysqli, "UPDATE users SET password=? WHERE id=? AND role='teacher'", 'si', [password_hash($_POST['password'], PASSWORD_DEFAULT), (int)$_POST['id']]);
            $msg = 'Password updated.';
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ((int)db_scalar($mysqli, "SELECT COUNT(*) FROM classes WHERE teacher_id=?", 'i', [$id]) > 0) { $err = 'This teacher still has assigned subjects. Remove those first.'; }
        else {
            db_execute($mysqli, "DELETE FROM users WHERE id=? AND role='teacher'", 'i', [$id]);
            $msg = 'Teacher deleted.';
        }
    }
}

$teachers = db_fetch_all($mysqli, "SELECT u.*, (SELECT COUNT(*) FROM classes WHERE teacher_id=u.id) subjects
    FROM users u WHERE role='teacher' ORDER BY name");
$pageTitle = 'Manage Teachers';
include __DIR__ . '/../includes/header.php';
?>
<h2>Teachers</h2>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>

<div class="card">
  <h3>Add teacher</h3>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="row">
      <div><label>Full name</label><input name="name" required></div>
      <div><label>Email (login)</label><input type="email" name="email" required></div>
      <div><label>Password</label><input type="text" name="password" required></div>
    </div>
    <button class="btn">Create teacher</button>
  </form>
</div>

<div class="card">
<table>
  <tr><th>Name</th><th>Email</th><th>Subjects</th><th>Reset password</th><th></th></tr>
  <?php foreach ($teachers as $t): ?>
  <tr>
    <td><?= e($t['name']) ?></td><td><?= e($t['email']) ?></td><td><?= $t['subjects'] ?></td>
    <td>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= $t['id'] ?>">
        <input name="password" placeholder="New password" style="width:140px" required>
        <button class="btn">Set</button>
      </form>
    </td>
    <td>
      <form method="post" onsubmit="return confirm('Delete this teacher?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>">
        <button class="btn danger" style="margin-top:0">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php if (!$teachers): ?><p>No teachers yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
