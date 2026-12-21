<?php
// Shared application configuration. Keep this file included before any HTML output.
date_default_timezone_set('Asia/Manila');

// Derive the installation folder (works in /classroom-system and nested deployments).
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$scriptDir = rtrim(dirname($scriptName), '/');
if (preg_match('~/pages$~', $scriptDir)) {
    $scriptDir = dirname($scriptDir);
}
define('APP_BASE', ($scriptDir === '.' || $scriptDir === '/') ? '' : $scriptDir);

// Configure session cookies for localhost/subfolder installations.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE !== '' ? APP_BASE . '/' : '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli('localhost', 'root', '', 'classroom_db');
$mysqli->set_charset('utf8mb4');

function db_execute($mysqli, $sql, $types = '', $params = [])
{
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $bind = [$types];
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
    }
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $insertId = $stmt->insert_id;
    $stmt->close();
    return ['affected_rows' => $affected, 'insert_id' => $insertId];
}

function db_fetch_all($mysqli, $sql, $types = '', $params = [])
{
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $bind = [$types];
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function db_fetch_one($mysqli, $sql, $types = '', $params = [])
{
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $bind = [$types];
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

function db_scalar($mysqli, $sql, $types = '', $params = [])
{
    $row = db_fetch_one($mysqli, $sql, $types, $params);
    return $row ? reset($row) : null;
}

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function user()
{
    return $_SESSION['user'] ?? null;
}
function app_base()
{
    return APP_BASE;
}

// Accepts either a page filename (dashboard.php) or a project-relative path (pages/dashboard.php).
function redirect($target)
{
    $target = ltrim((string) $target, '/');
    if (strpos($target, 'pages/') !== 0) {
        $target = 'pages/' . $target;
    }
    header('Location: ' . APP_BASE . '/' . $target, true, 302);
    exit;
}

function require_login($role = null)
{
    if (!user()) {
        redirect('login.php');
    }
    if ($role && user()['role'] !== $role) {
        http_response_code(403);
        exit('Access denied');
    }
}

function csrf_field()
{
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sessionToken = $_SESSION['csrf'] ?? '';
    $postedToken = $_POST['csrf'] ?? '';
    if (!$sessionToken || !$postedToken || !hash_equals($sessionToken, $postedToken)) {
        http_response_code(400);
        exit('Invalid or expired form token. Go back, refresh the page, and try again.');
    }
}

function fmt($dt)
{
    return $dt ? date('M j, Y g:i A', strtotime($dt)) : '-';
}

function class_access($mysqli, $classId)
{
    $u = user();
    if (!$u)
        return null;
    if ($u['role'] === 'teacher') {
        return db_fetch_one($mysqli, "SELECT * FROM classes WHERE id=? AND teacher_id=?", 'ii', [$classId, $u['id']]);
    }
    return db_fetch_one($mysqli, "SELECT c.* FROM classes c JOIN enrollments e ON e.class_id=c.id WHERE c.id=? AND e.student_id=?", 'ii', [$classId, $u['id']]);
}
