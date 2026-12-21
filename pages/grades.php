<?php
require __DIR__ . '/../includes/config.php';
require_login('student');
$u = user();
$rows = db_fetch_all($mysqli, "SELECT c.id cid, c.subject, c.section, t.name tname, a.id, a.title, a.points, a.deadline, s.submitted_at, s.score
    FROM enrollments e
    JOIN classes c ON c.id=e.class_id
    JOIN users t ON t.id=c.teacher_id
    JOIN assignments a ON a.class_id=c.id
    LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=e.student_id
    WHERE e.student_id=? ORDER BY c.subject, a.deadline DESC", 'i', [$u['id']]);
$subjects = [];
foreach ($rows as $r) {
    $k = $r['cid'];
    $subjects[$k]['label'] = $r['subject'] . ($r['section'] ? ' (' . $r['section'] . ')' : '');
    $subjects[$k]['teacher'] = $r['tname'];
    $subjects[$k]['rows'][] = $r;
    if ($r['score'] !== null) {
        $subjects[$k]['earned'] = ($subjects[$k]['earned'] ?? 0) + $r['score'];
        $subjects[$k]['total']  = ($subjects[$k]['total'] ?? 0) + $r['points'];
    }
}
$pageTitle = 'My Grades';
include __DIR__ . '/../includes/header.php';
?>
<h2>My Grades</h2>
<?php foreach ($subjects as $s): ?>
<div class="card">
  <div class="between">
    <div><h3 style="margin:0"><?= e($s['label']) ?></h3><span class="muted">Teacher: <?= e($s['teacher']) ?></span></div>
    <?php if (!empty($s['total'])): ?>
      <span class="badge green"><?= round($s['earned'], 2) ?> / <?= $s['total'] ?> (<?= round($s['earned'] / $s['total'] * 100, 1) ?>%)</span>
    <?php else: ?><span class="badge">No graded work yet</span><?php endif; ?>
  </div>
  <table>
    <tr><th>Assignment</th><th>Due</th><th>Status</th><th>Score</th></tr>
    <?php foreach ($s['rows'] as $r): ?>
    <tr>
      <td><a href="assignment.php?id=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td>
      <td><?= fmt($r['deadline']) ?></td>
      <td><?= $r['submitted_at'] ? 'Turned in' : (strtotime($r['deadline']) < time() ? 'Missing' : 'Assigned') ?></td>
      <td><?= $r['score'] !== null ? round($r['score'], 2) . ' / ' . $r['points'] : '-' ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endforeach; ?>
<?php if (!$subjects): ?><p>You have not joined any subject yet.</p><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
