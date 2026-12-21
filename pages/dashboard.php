<?php
require __DIR__ . '/../includes/config.php';
require_login();
$u = user();
if ($u['role'] === 'admin') redirect('admin_assign.php');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u['role'] === 'student' && isset($_POST['code'])) {
    $c = db_fetch_one($mysqli, "SELECT id FROM classes WHERE code=?", 's', [strtoupper(trim($_POST['code']))]);
    if ($c) {
        db_execute($mysqli, "INSERT IGNORE INTO enrollments (class_id,student_id) VALUES (?,?)", 'ii', [$c['id'], $u['id']]);
        $msg = 'You joined the subject.';
    } else { $msg = 'Invalid subject code.'; }
}

if ($u['role'] === 'teacher') {
    $classes = db_fetch_all($mysqli, "SELECT c.*, (SELECT COUNT(*) FROM enrollments WHERE class_id=c.id) students FROM classes c WHERE teacher_id=? ORDER BY c.subject", 'i', [$u['id']]);
} else {
    $classes = db_fetch_all($mysqli, "SELECT c.*, t.name teacher FROM classes c JOIN enrollments e ON e.class_id=c.id JOIN users t ON t.id=c.teacher_id WHERE e.student_id=? ORDER BY c.subject", 'i', [$u['id']]);
}

$pageTitle = 'Subjects';
include __DIR__ . '/../includes/header.php';
?>
<h2>My Subjects</h2>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>

<?php if ($u['role'] === 'student'): ?>
<div class="card">
  <form method="post" class="inline">
    <?= csrf_field() ?>
    <input name="code" placeholder="Enter subject code from your teacher" required>
    <button class="btn">Join subject</button>
  </form>
</div>
<?php endif; ?>

<div class="grid">
<?php foreach ($classes as $c): ?>
  <a class="tile" href="class.php?id=<?= $c['id'] ?>">
    <h3><?= e($c['subject'] ?: $c['name']) ?></h3>
    <?php if ($c['section']): ?><p><?= e($c['section']) ?></p><?php endif; ?>
    <?php if ($u['role'] === 'teacher'): ?>
      <p>Code: <b><?= e($c['code']) ?></b></p><p><?= $c['students'] ?> student(s)</p>
    <?php else: ?>
      <p>Teacher: <b><?= e($c['teacher']) ?></b></p>
    <?php endif; ?>
  </a>
<?php endforeach; ?>
<?php if (!$classes): ?><p><?= $u['role'] === 'teacher' ? 'No subjects assigned to you yet. Ask the admin.' : 'No subjects yet. Join one with a code.' ?></p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
