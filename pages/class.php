<?php
require __DIR__ . '/../includes/config.php';
require_login();
$u = user();
$classId = (int)($_GET['id'] ?? 0);
$class = class_access($mysqli, $classId);
if (!$class) exit('Class not found or access denied.');
$msg = '';
$teacherName = db_scalar($mysqli, "SELECT name FROM users WHERE id=?", 'i', [$class['teacher_id']]);

// Teacher posts an assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $u['role'] === 'teacher') {
    $title = trim($_POST['title'] ?? '');
    $deadline = str_replace('T', ' ', $_POST['deadline'] ?? '');
    $points = max(1, (int)($_POST['points'] ?? 100));
    $attachment = null;
    if ($title === '' || !strtotime($deadline)) {
        $msg = 'Title and a valid deadline are required.';
    } else {
        if (!empty($_FILES['activity_file']['name'])) {
            $file = $_FILES['activity_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','jpg','jpeg','png','zip'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $uploadErrors = [
                    UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload_max_filesize limit.',
                    UPLOAD_ERR_FORM_SIZE => 'The file exceeds the form upload limit.',
                    UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
                    UPLOAD_ERR_NO_FILE => 'No file was selected.',
                    UPLOAD_ERR_NO_TMP_DIR => 'The server temporary upload folder is missing.',
                    UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file to disk.',
                    UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.'
                ];
                $msg = $uploadErrors[$file['error']] ?? 'The activity file could not be uploaded. (Upload error ' . (int)$file['error'] . ')';
            } elseif (!in_array($ext, $allowed, true)) {
                $msg = 'Activity file type not allowed.';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                $msg = 'Activity file must be 10 MB or smaller.';
            } else {
                $uploadDir = realpath(__DIR__ . '/../uploads');
                if ($uploadDir === false || !is_dir($uploadDir)) {
                    $msg = 'The uploads folder is missing. Create classroom-system/uploads and give the web server write access.';
                } elseif (!is_writable($uploadDir)) {
                    $msg = 'The uploads folder is not writable by Apache/PHP. Fix its owner and permissions, then try again.';
                } else {
                    $attachment = bin2hex(random_bytes(16)) . '.' . $ext;
                    $destination = $uploadDir . DIRECTORY_SEPARATOR . $attachment;
                    if (!is_uploaded_file($file['tmp_name']) || !move_uploaded_file($file['tmp_name'], $destination)) {
                        $attachment = null;
                        $msg = 'PHP received the file but could not move it into uploads. Check folder ownership, permissions, and available disk space.';
                    }
                }
            }
        }
        if ($msg === '') {
            db_execute($mysqli, "INSERT INTO assignments (class_id,title,instructions,attachment_path,points,deadline,allow_late) VALUES (?,?,?,?,?,?,?)", 'isssisi', [$classId, $title, trim($_POST['instructions'] ?? ''), $attachment, $points, date('Y-m-d H:i:s', strtotime($deadline)), isset($_POST['allow_late']) ? 1 : 0]);
            $msg = 'Assignment posted.';
        }
    }
}

$assignments = db_fetch_all($mysqli, "SELECT a.*, s.submitted_at, s.score
    FROM assignments a
    LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=?
    WHERE a.class_id=? ORDER BY a.deadline DESC", 'ii', [$u['id'], $classId]);

$students = [];
if ($u['role'] === 'teacher') {
    $students = db_fetch_all($mysqli, "SELECT u.name, u.email FROM enrollments e JOIN users u ON u.id=e.student_id WHERE e.class_id=? ORDER BY u.name", 'i', [$classId]);
}

$pageTitle = $class['name'];
include __DIR__ . '/../includes/header.php';
?>
<p><a href="dashboard.php">&larr; All classes</a></p>
<h2><?= e($class['subject'] ?: $class['name']) ?></h2>
<p class="muted"><?php if ($class['section']): ?>Section: <?= e($class['section']) ?> &middot; <?php endif; ?>Teacher: <b><?= e($teacherName) ?></b></p>
<?php if ($u['role'] === 'teacher'): ?><p>Join code: <b><?= e($class['code']) ?></b> &middot; share this with students of this subject &middot; <a href="gradebook.php?id=<?= $classId ?>">Open gradebook</a></p><?php endif; ?>
<?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>

<?php if ($u['role'] === 'teacher'): ?>
<div class="card">
  <h3>Post an assignment</h3>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Title</label><input name="title" required>
    <label>Instructions</label><textarea name="instructions" rows="4"></textarea>
    <label>Attach activity file (PDF, DOCX, PPTX, XLSX, image or ZIP; max 10 MB)</label><input type="file" name="activity_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.zip">
    <div class="row">
      <div><label>Points</label><input type="number" name="points" value="100" min="1"></div>
      <div><label>Deadline</label><input type="datetime-local" name="deadline" required></div>
    </div>
    <label class="check"><input type="checkbox" name="allow_late"> Allow late submissions</label>
    <button class="btn">Post</button>
  </form>
</div>
<?php endif; ?>

<h3>Assignments</h3>
<?php foreach ($assignments as $a):
    $past = strtotime($a['deadline']) < time();
?>
<a class="card item" href="assignment.php?id=<?= $a['id'] ?>">
  <div>
    <b><?= e($a['title']) ?></b>
    <div class="muted">Due <?= fmt($a['deadline']) ?> &middot; <?= $a['points'] ?> pts</div>
  </div>
  <div>
  <?php if ($u['role'] === 'student'): ?>
    <?php if ($a['score'] !== null): ?><span class="badge green"><?= rtrim(rtrim($a['score'], '0'), '.') ?>/<?= $a['points'] ?></span>
    <?php elseif ($a['submitted_at']): ?><span class="badge blue">Turned in</span>
    <?php elseif ($past): ?><span class="badge red">Missing</span>
    <?php else: ?><span class="badge">Assigned</span><?php endif; ?>
  <?php else: ?>
    <span class="badge <?= $past ? 'red' : '' ?>"><?= $past ? 'Closed' : 'Open' ?></span>
  <?php endif; ?>
  </div>
</a>
<?php endforeach; ?>
<?php if (!$assignments): ?><p>No assignments yet.</p><?php endif; ?>

<?php if ($u['role'] === 'teacher'): ?>
<h3>Students (<?= count($students) ?>)</h3>
<div class="card">
  <?php foreach ($students as $s): ?><div><?= e($s['name']) ?> <span class="muted"><?= e($s['email']) ?></span></div><?php endforeach; ?>
  <?php if (!$students): ?>No students have joined yet.<?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
