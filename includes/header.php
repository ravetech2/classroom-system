<?php $u = user(); $base = app_base(); $home = ($u && $u['role'] === 'admin') ? 'pages/admin_assign.php' : 'pages/dashboard.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Classroom') ?></title>
<link rel="stylesheet" href="<?= e($base) ?>/assets/css/style.css">
<script src="<?= e($base) ?>/assets/js/app.js" defer></script>
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= e($base) ?>/<?= e($home) ?>">Classroom</a>
  <?php if ($u): ?>
  <nav>
    <?php if ($u['role'] === 'admin'): ?>
      <a href="<?= e($base) ?>/pages/admin_assign.php">Assign Subjects</a>
      <a href="<?= e($base) ?>/pages/admin_subjects.php">Subjects</a>
      <a href="<?= e($base) ?>/pages/admin_teachers.php">Teachers</a>
    <?php else: ?>
      <a href="<?= e($base) ?>/pages/dashboard.php">Subjects</a>
      <a href="<?= e($base) ?>/pages/teachers.php">Teachers</a>
      <?php if ($u['role'] === 'student'): ?><a href="<?= e($base) ?>/pages/grades.php">My Grades</a><?php endif; ?>
    <?php endif; ?>
    <a href="<?= e($base) ?>/pages/account.php" class="who"><?= e($u['name']) ?> (<?= e($u['role']) ?>)</a>
    <a href="<?= e($base) ?>/pages/logout.php">Logout</a>
  </nav>
  <?php endif; ?>
</header>
<main class="container">
