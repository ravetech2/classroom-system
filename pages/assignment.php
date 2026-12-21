<?php
require __DIR__ . '/../includes/config.php';
require_login();
$u = user();
$id = (int)($_GET['id'] ?? 0);

$a = db_fetch_one($mysqli, "SELECT a.*, c.name cname, c.subject, c.section, t.name tname FROM assignments a JOIN classes c ON c.id=a.class_id JOIN users t ON t.id=c.teacher_id WHERE a.id=?", 'i', [$id]);
if (!$a || !class_access($mysqli, $a['class_id'])) exit('Assignment not found or access denied.');

$isTeacher = $u['role'] === 'teacher';
$deadlineTs = strtotime($a['deadline']);
$isPast = time() > $deadlineTs;
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($isTeacher && $action === 'grade') {
        $sid = (int)$_POST['submission_id'];
        $score = (float)$_POST['score'];
        if ($score < 0 || $score > $a['points']) {
            $err = "Score must be between 0 and {$a['points']}.";
        } else {
            db_execute($mysqli, "UPDATE submissions SET score=?, feedback=?, graded_at=NOW() WHERE id=? AND assignment_id=?", 'dsii', [$score, trim($_POST['feedback'] ?? ''), $sid, $id]);
            $msg = 'Score saved.';
        }
    }

    if ($isTeacher && $action === 'delete') {
        db_execute($mysqli, "DELETE FROM assignments WHERE id=?", 'i', [$id]);
        redirect('class.php?id=' . $a['class_id']);
    }

    if (!$isTeacher && $action === 'submit') {
        $existing = db_fetch_one($mysqli, "SELECT * FROM submissions WHERE assignment_id=? AND student_id=?", 'ii', [$id, $u['id']]);

        if ($isPast && !$a['allow_late']) {
            $err = 'The deadline has passed. Submissions are closed.';
        } elseif ($existing && $existing['score'] !== null) {
            $err = 'Already graded. You can no longer change your submission.';
        } else {
            $text = trim($_POST['answer_text'] ?? '');
            $path = $existing['file_path'] ?? null;

            if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','jpg','jpeg','png','zip'];
                if (!in_array($ext, $allowed)) { $err = 'File type not allowed.'; }
                elseif ($_FILES['file']['size'] > 5 * 1024 * 1024) { $err = 'File is larger than 5 MB.'; }
                else {
                    $uploadDir = realpath(__DIR__ . '/../uploads');
                    if ($uploadDir === false || !is_dir($uploadDir)) {
                        $err = 'The uploads folder is missing. Create classroom-system/uploads and give the web server write access.';
                    } elseif (!is_writable($uploadDir)) {
                        $err = 'The uploads folder is not writable by Apache/PHP. Fix its owner and permissions, then try again.';
                    } else {
                        $name = bin2hex(random_bytes(10)) . '.' . $ext;
                        $destination = $uploadDir . DIRECTORY_SEPARATOR . $name;
                        if (!is_uploaded_file($_FILES['file']['tmp_name']) || !move_uploaded_file($_FILES['file']['tmp_name'], $destination)) {
                            $err = 'PHP received the file but could not move it into uploads. Check folder ownership, permissions, and available disk space.';
                        } else {
                            $path = $name;
                        }
                    }
                }
            }
            if (!$err && $text === '' && !$path) $err = 'Write an answer or attach a file.';
            if (!$err) {
                db_execute($mysqli, "INSERT INTO submissions (assignment_id,student_id,answer_text,file_path,submitted_at)
                    VALUES (?,?,?,?,NOW())
                    ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text), file_path=VALUES(file_path), submitted_at=NOW()", 'iiss', [$id, $u['id'], $text, $path]);
                $msg = 'Turned in successfully.';
            }
        }
    }
}

$mine = null; $rows = [];
if ($isTeacher) {
    $rows = db_fetch_all($mysqli, "SELECT u.id uid, u.name, s.id sid, s.answer_text, s.file_path, s.submitted_at, s.score, s.feedback
        FROM enrollments e JOIN users u ON u.id=e.student_id
        LEFT JOIN submissions s ON s.student_id=u.id AND s.assignment_id=?
        WHERE e.class_id=? ORDER BY u.name", 'ii', [$id, $a['class_id']]);
} else {
    $mine = db_fetch_one($mysqli, "SELECT * FROM submissions WHERE assignment_id=? AND student_id=?", 'ii', [$id, $u['id']]);
}

$pageTitle = $a['title'];
include __DIR__ . '/../includes/header.php';
?>
<p><a href="class.php?id=<?= $a['class_id'] ?>">&larr; <?= e($a['cname']) ?></a></p>
<div class="card">
  <p class="muted">Subject: <b><?= e($a['subject'] ?: $a['cname']) ?></b><?= $a['section'] ? ' (' . e($a['section']) . ')' : '' ?> &middot; Teacher: <b><?= e($a['tname']) ?></b></p>
  <h2><?= e($a['title']) ?></h2>
  <p class="muted"><?= $a['points'] ?> points &middot; Due <b><?= fmt($a['deadline']) ?></b>
    <?php if ($isPast): ?><span class="badge red">Deadline passed<?= $a['allow_late'] ? ' (late allowed)' : '' ?></span><?php endif; ?></p>
  <p><?= nl2br(e($a['instructions'])) ?></p>
  <?php if (!empty($a['attachment_path'])): ?><p><b>Activity file:</b> <a href="file.php?type=assignment&amp;id=<?= (int)$a['id'] ?>" target="_blank" rel="noopener">Open / download activity file</a></p><?php endif; ?>
</div>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>

<?php if (!$isTeacher): ?>
<div class="card">
  <h3>Your work</h3>
  <?php if ($mine): ?>
    <p>Turned in: <?= fmt($mine['submitted_at']) ?>
      <?php if (strtotime($mine['submitted_at']) > $deadlineTs): ?><span class="badge red">Late</span><?php endif; ?></p>
    <?php if ($mine['answer_text']): ?><p><?= nl2br(e($mine['answer_text'])) ?></p><?php endif; ?>
    <?php if ($mine['file_path']): ?><p><a href="file.php?type=submission&amp;id=<?= (int)$mine['id'] ?>" target="_blank" rel="noopener">Open / download submitted activity</a></p><?php endif; ?>
    <?php if ($mine['score'] !== null): ?>
      <div class="score">Score: <b><?= rtrim(rtrim($mine['score'], '0'), '.') ?> / <?= $a['points'] ?></b></div>
      <?php if ($mine['feedback']): ?><p><b>Teacher feedback:</b> <?= nl2br(e($mine['feedback'])) ?></p><?php endif; ?>
    <?php else: ?><p class="muted">Not graded yet.</p><?php endif; ?>
  <?php endif; ?>

  <?php if (!($mine && $mine['score'] !== null) && (!$isPast || $a['allow_late'])): ?>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="action" value="submit">
      <label>Answer</label><textarea name="answer_text" rows="5"><?= e($mine['answer_text'] ?? '') ?></textarea>
      <label>Attach file (pdf, doc, ppt, xls, image, zip, max 5 MB)</label><input type="file" name="file">
      <button class="btn"><?= $mine ? 'Resubmit' : 'Turn in' ?></button>
    </form>
  <?php elseif (!$mine): ?>
    <p class="alert">Submissions are closed. You have no submission for this assignment.</p>
  <?php endif; ?>
</div>

<?php else: ?>
<h3>Student submissions</h3>
<?php foreach ($rows as $r): ?>
<div class="card">
  <div class="between">
    <b><?= e($r['name']) ?></b>
    <?php if (!$r['sid']): ?><span class="badge <?= $isPast ? 'red' : '' ?>"><?= $isPast ? 'Missing' : 'Not submitted' ?></span>
    <?php else: ?><span class="badge blue">Turned in <?= fmt($r['submitted_at']) ?></span>
      <?php if (strtotime($r['submitted_at']) > $deadlineTs): ?><span class="badge red">Late</span><?php endif; ?>
    <?php endif; ?>
  </div>
  <?php if ($r['sid']): ?>
    <?php if ($r['answer_text']): ?><p><?= nl2br(e($r['answer_text'])) ?></p><?php endif; ?>
    <?php if ($r['file_path']): ?><p><a href="file.php?type=submission&amp;id=<?= (int)$r['sid'] ?>" target="_blank" rel="noopener">Open / download student activity</a></p><?php endif; ?>
    <form method="post" class="inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="grade"><input type="hidden" name="submission_id" value="<?= $r['sid'] ?>">
      <input type="number" step="0.01" min="0" max="<?= $a['points'] ?>" name="score" value="<?= e($r['score']) ?>" placeholder="Score / <?= $a['points'] ?>" required style="width:130px">
      <input name="feedback" value="<?= e($r['feedback']) ?>" placeholder="Feedback (optional)">
      <button class="btn">Save score</button>
    </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><p>No students enrolled yet.</p><?php endif; ?>

<form method="post" onsubmit="return confirm('Delete this assignment and all submissions?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn danger">Delete assignment</button>
</form>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
