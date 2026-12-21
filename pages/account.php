<?php
require __DIR__ . '/../includes/config.php';
require_login();
$u = user();
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storedPassword = db_scalar($mysqli, "SELECT password FROM users WHERE id=?", 'i', [$u['id']]);
    if (!password_verify($_POST['current'] ?? '', $storedPassword ?? '')) { $err = 'Current password is wrong.'; }
    elseif (strlen($_POST['new'] ?? '') < 8) { $err = 'New password must be at least 8 characters.'; }
    elseif (($_POST['new'] ?? '') !== ($_POST['confirm'] ?? '')) { $err = 'New passwords do not match.'; }
    else {
        db_execute($mysqli, "UPDATE users SET password=? WHERE id=?", 'si', [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
        $msg = 'Password changed.';
    }
}
$pageTitle = 'Change Password';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h2>Change password</h2>
  <?php if ($msg): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Current password</label><input type="password" name="current" required>
    <label>New password</label><div class="password-wrap"><input type="password" name="new" id="new-password" minlength="8" required><button type="button" class="password-toggle" data-toggle-password="new-password">Show</button></div>
    <label>Confirm new password</label><input type="password" name="confirm" minlength="8" required>
    <button class="btn">Update password</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
