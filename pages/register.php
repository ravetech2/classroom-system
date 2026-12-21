<?php
require __DIR__ . '/../includes/config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $role  = 'student'; // teachers are created by the admin
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6 || !in_array($role, ['teacher','student'])) {
        $error = 'Fill in all fields. Password must be at least 6 characters.';
    } else {
        if (db_fetch_one($mysqli, "SELECT id FROM users WHERE email=?", 's', [$email])) {
            $error = 'That email is already registered.';
        } else {
            db_execute($mysqli, "INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)", 'ssss', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            redirect('login.php?registered=1');
        }
    }
}
$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow">
  <h2>Student registration</h2>
  <p class="muted">Teacher accounts are created by the admin.</p>
  <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Full name</label><input name="name" required>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><div class="password-wrap"><input type="password" name="password" id="account-password" required><button type="button" class="password-toggle" data-toggle-password="account-password">Show</button></div>
    <button class="btn">Register</button>
  </form>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
