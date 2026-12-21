<?php
require __DIR__ . '/../includes/config.php';
require_login();
$rows = db_fetch_all($mysqli, "SELECT t.id, t.name, t.email, c.subject, c.section
    FROM users t LEFT JOIN classes c ON c.teacher_id=t.id
    WHERE t.role='teacher' ORDER BY t.name, c.subject");
$teachers = [];
foreach ($rows as $r) {
    $teachers[$r['id']]['name'] = $r['name'];
    $teachers[$r['id']]['email'] = $r['email'];
    if ($r['subject']) $teachers[$r['id']]['subjects'][] = $r['subject'] . ($r['section'] ? ' (' . $r['section'] . ')' : '');
}
$pageTitle = 'Teachers';
include __DIR__ . '/../includes/header.php';
?>
<h2>Teachers and their subjects</h2>
<div class="card">
<table>
  <tr><th>Teacher</th><th>Email</th><th>Subjects</th></tr>
  <?php foreach ($teachers as $t): ?>
  <tr>
    <td><b><?= e($t['name']) ?></b></td>
    <td><?= e($t['email']) ?></td>
    <td><?= !empty($t['subjects']) ? e(implode(', ', $t['subjects'])) : '<span class="muted">No subject yet</span>' ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php if (!$teachers): ?><p>No teachers registered yet.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
