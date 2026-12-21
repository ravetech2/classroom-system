<?php
require __DIR__ . '/../includes/config.php';
require_login('admin');
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'assign') {
        $tid = (int)$_POST['teacher_id'];
        $sid = (int)$_POST['subject_id'];
        $section = trim($_POST['section'] ?? '');
        $t = db_fetch_one($mysqli, "SELECT id FROM users WHERE id=? AND role='teacher'", 'i', [$tid]);
        $subj = db_fetch_one($mysqli, "SELECT * FROM subjects WHERE id=?", 'i', [$sid]);
        if (!$t || !$subj) { $err = 'Choose a teacher and a subject.'; }
        else {
            $name = $section !== '' ? $subj['name'] . ' - ' . $section : $subj['name'];
            for ($i = 0; $i < 5; $i++) {
                $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                try {
                    db_execute($mysqli, "INSERT INTO classes (teacher_id,subject_id,name,subject,section,code) VALUES (?,?,?,?,?,?)", 'iissss', [$tid, $sid, $name, $subj['name'], $section, $code]);
                    $msg = "Assigned. Students join with code $code.";
                    break;
                } catch (mysqli_sql_exception $ex) { /* code collision, retry */ }
            }
        }
    } elseif ($action === 'remove') {
        db_execute($mysqli, "DELETE FROM classes WHERE id=?", 'i', [(int)$_POST['id']]);
        $msg = 'Assignment removed.';
    }
}

$teachers = db_fetch_all($mysqli, "SELECT id,name FROM users WHERE role='teacher' ORDER BY name");
$subjects = db_fetch_all($mysqli, "SELECT id,code,name FROM subjects ORDER BY code");
$rows = db_fetch_all($mysqli, "SELECT c.id, c.subject, c.section, c.code, t.name tname, s.code scode,
        (SELECT COUNT(*) FROM enrollments WHERE class_id=c.id) students
    FROM classes c JOIN users t ON t.id=c.teacher_id LEFT JOIN subjects s ON s.id=c.subject_id
    ORDER BY t.name, c.subject");

$pageTitle = 'Assign Subjects';
include __DIR__ . '/../includes/header.php';
?>
<h2>Assign subjects to teachers</h2>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>

<div class="card">
<?php if (!$teachers || !$subjects): ?>
  <p>First <a href="admin_teachers.php">add a teacher</a> and <a href="admin_subjects.php">add a subject</a>.</p>
<?php else: ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="assign">
    <div class="row">
      <div><label>Teacher</label>
        <select name="teacher_id"><?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Subject</label>
        <select name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['code'] . ' - ' . $s['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Section</label><input name="section" placeholder="e.g. BSIT 3A"></div>
    </div>
    <button class="btn">Assign</button>
  </form>
<?php endif; ?>
</div>

<div class="card">
<table>
  <tr><th>Teacher</th><th>Subject</th><th>Section</th><th>Join code</th><th>Students</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['tname']) ?></td>
    <td><?= e(($r['scode'] ? $r['scode'] . ' - ' : '') . $r['subject']) ?></td>
    <td><?= e($r['section']) ?></td>
    <td><b><?= e($r['code']) ?></b></td>
    <td><?= $r['students'] ?></td>
    <td>
      <form method="post" onsubmit="return confirm('Remove this assignment? Its assignments, submissions and scores will be deleted.')">
        <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button class="btn danger" style="margin-top:0">Remove</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php if (!$rows): ?><p>No subjects assigned yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
