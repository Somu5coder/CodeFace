<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$displayName = trim((string)($data['display_name'] ?? ''));
$bio = trim((string)($data['bio'] ?? ''));

if (mb_strlen($displayName) < 2 || mb_strlen($displayName) > 50) {
    json_response(['error' => 'Display name must be 2–50 characters'], 400);
}
if (mb_strlen($bio) > 500) {
    json_response(['error' => 'Bio must be 500 characters or less'], 400);
}

db()->prepare("UPDATE users SET display_name = ?, bio = ? WHERE id = ?")
    ->execute([$displayName, $bio, (int)$u['id']]);

$_SESSION['user']['display_name'] = $displayName;
$_SESSION['user']['bio'] = $bio;

json_response(['success' => true, 'display_name' => $displayName, 'bio' => $bio]);
