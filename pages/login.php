<?php
require __DIR__ . '/../includes/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row = db_fetch_one($mysqli, "SELECT * FROM users WHERE email=?", 's', [strtolower(trim($_POST['email'] ?? ''))]);
    if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$row['id'], 'name'=>$row['name'], 'role'=>$row['role']];
        redirect('dashboard.php');
    }
    $error = 'Wrong email or password.';
}
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h2>Log in</h2>
  <?php if (isset($_GET['registered'])): ?><p class="ok">Account created. You can log in now.</p><?php endif; ?>
  <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><div class="password-wrap"><input type="password" name="password" id="account-password" required><button type="button" class="password-toggle" data-toggle-password="account-password">Show</button></div>
    <button class="btn">Log in</button>
  </form>
  <p>No account? <a href="register.php">Register</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
