<?php
require __DIR__ . '/../includes/config.php';
require_login();
$u = user();
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if ($type === 'assignment') {
    $row = db_fetch_one($mysqli, "SELECT a.attachment_path, a.title, a.class_id FROM assignments a WHERE a.id=?", 'i', [$id]);
    if (!$row || !$row['attachment_path'] || !class_access($mysqli, $row['class_id'])) {
        http_response_code(404); exit('File not found or access denied.');
    }
    $stored = $row['attachment_path'];
    $label = $row['title'];
} elseif ($type === 'submission') {
    $row = db_fetch_one($mysqli, "SELECT s.file_path, s.student_id, a.class_id, a.title FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=?", 'i', [$id]);
    if (!$row || !$row['file_path']) { http_response_code(404); exit('File not found.'); }
    $allowed = false;
    if ($u['role'] === 'teacher') {
        $allowed = (bool)class_access($mysqli, $row['class_id']);
    } elseif ($u['role'] === 'student') {
        $allowed = (int)$row['student_id'] === (int)$u['id'] && (bool)class_access($mysqli, $row['class_id']);
    } elseif ($u['role'] === 'admin') {
        $allowed = true;
    }
    if (!$allowed) { http_response_code(403); exit('Access denied.'); }
    $stored = $row['file_path'];
    $label = $row['title'] . '-student-work';
} else {
    http_response_code(400); exit('Invalid file request.');
}

$path = realpath(__DIR__ . '/../uploads/' . basename($stored));
$uploadDir = realpath(__DIR__ . '/../uploads');
if (!$path || !$uploadDir || strpos($path, $uploadDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('File not found.');
}
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mimeMap = [
    'pdf'=>'application/pdf','txt'=>'text/plain','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png',
    'doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt'=>'application/vnd.ms-powerpoint','pptx'=>'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'xls'=>'application/vnd.ms-excel','xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','zip'=>'application/zip'
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';
$inline = in_array($ext, ['pdf','txt','jpg','jpeg','png'], true);
$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $label) . '.' . $ext;
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
readfile($path);
exit;
