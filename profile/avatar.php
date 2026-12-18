<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    json_response(['error' => 'No file uploaded or upload error'], 400);
}

$file = $_FILES['avatar'];
if ($file['size'] > 2 * 1024 * 1024) {
    json_response(['error' => 'File must be 2 MB or smaller'], 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
if (!isset($allowed[$mime])) {
    json_response(['error' => 'Only JPG, PNG, GIF, or WebP images are allowed'], 400);
}

$dir = $GLOBALS['cfg']['app']['upload_dir'];
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$filename = (int)$u['id'] . '.' . $allowed[$mime];
$dest = $dir . '/' . $filename;
if (!move_uploaded_file($file['tmp_name'], $dest)) {
    json_response(['error' => 'Failed to save avatar'], 500);
}

db()->prepare("UPDATE users SET avatar_path = ? WHERE id = ?")->execute([$filename, (int)$u['id']]);
$_SESSION['user']['avatar_path'] = $filename;

json_response([
    'success'    => true,
    'avatar_url' => BASE_URL . '/frontend/avatar.php?user_id=' . (int)$u['id'] . '&t=' . time(),
]);
