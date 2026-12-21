<?php
require __DIR__ . '/../includes/config.php';
require_login('teacher');
$classId = (int)($_GET['id'] ?? 0);
$class = class_access($mysqli, $classId);
if (!$class) exit('Subject not found or access denied.');

$assignments = db_fetch_all($mysqli, "SELECT id,title,points FROM assignments WHERE class_id=? ORDER BY deadline", 'i', [$classId]);
$students = db_fetch_all($mysqli, "SELECT u.id,u.name FROM enrollments e JOIN users u ON u.id=e.student_id WHERE e.class_id=? ORDER BY u.name", 'i', [$classId]);
$scores = [];
foreach (db_fetch_all($mysqli, "SELECT s.student_id, s.assignment_id, s.score FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE a.class_id=?", 'i', [$classId]) as $r) {
    $scores[$r['student_id']][$r['assignment_id']] = $r['score'];
}

$pageTitle = 'Gradebook';
include __DIR__ . '/../includes/header.php';
?>
<p><a href="class.php?id=<?= $classId ?>">&larr; <?= e($class['name']) ?></a></p>
<h2>Gradebook: <?= e($class['name']) ?></h2>
<div class="card" style="overflow-x:auto">
<table>
  <tr><th>Student</th>
    <?php foreach ($assignments as $a): ?><th><a href="assignment.php?id=<?= $a['id'] ?>"><?= e($a['title']) ?></a><br><span class="muted">/<?= $a['points'] ?></span></th><?php endforeach; ?>
    <th>Total</th></tr>
  <?php foreach ($students as $s):
      $earned = 0; $total = 0; ?>
  <tr><td><?= e($s['name']) ?></td>
    <?php foreach ($assignments as $a):
        $sc = $scores[$s['id']][$a['id']] ?? null;
        if ($sc !== null) { $earned += $sc; $total += $a['points']; } ?>
      <td><?= $sc !== null ? round($sc, 2) : '-' ?></td>
    <?php endforeach; ?>
    <td><b><?= $total ? round($earned, 2) . '/' . $total . ' (' . round($earned / $total * 100, 1) . '%)' : '-' ?></b></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php if (!$students): ?><p>No students enrolled yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
