<?php
require __DIR__ . '/../includes/config.php';
require_login('admin');
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'add') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        if ($code === '' || $name === '') { $err = 'Enter a subject code and name.'; }
        else {
            if (db_fetch_one($mysqli, "SELECT id FROM subjects WHERE code=?", 's', [$code])) { $err = 'That subject code already exists.'; }
            else { db_execute($mysqli, "INSERT INTO subjects (code,name) VALUES (?,?)", 'ss', [$code, $name]); $msg = 'Subject added.'; }
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $id = (int)$_POST['id'];
        if ((int)db_scalar($mysqli, "SELECT COUNT(*) FROM classes WHERE subject_id=?", 'i', [$id]) > 0) { $err = 'This subject is assigned to a teacher. Remove the assignment first.'; }
        else { db_execute($mysqli, "DELETE FROM subjects WHERE id=?", 'i', [$id]); $msg = 'Subject deleted.'; }
    }
}

$subjects = db_fetch_all($mysqli, "SELECT s.*, (SELECT COUNT(*) FROM classes WHERE subject_id=s.id) used FROM subjects s ORDER BY code");
$pageTitle = 'Manage Subjects';
include __DIR__ . '/../includes/header.php';
?>
<h2>Subjects</h2>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>

<div class="card">
  <h3>Add subject</h3>
  <form method="post" class="inline">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <input name="code" placeholder="Code (e.g. IT101)" style="width:160px" required>
    <input name="name" placeholder="Subject name (e.g. Web Systems)" required>
    <button class="btn">Add</button>
  </form>
</div>

<div class="card">
<table>
  <tr><th>Code</th><th>Subject</th><th>Assigned</th><th></th></tr>
  <?php foreach ($subjects as $s): ?>
  <tr>
    <td><?= e($s['code']) ?></td><td><?= e($s['name']) ?></td><td><?= $s['used'] ?> section(s)</td>
    <td>
      <form method="post" onsubmit="return confirm('Delete this subject?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>">
        <button class="btn danger" style="margin-top:0">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php if (!$subjects): ?><p>No subjects yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
