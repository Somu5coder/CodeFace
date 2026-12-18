<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$code = strtoupper(trim((string)($data['code'] ?? '')));
if ($code === '') {
    json_response(['error' => 'Missing room code'], 400);
}

$pdo = db();
$rStmt = $pdo->prepare("SELECT id FROM rooms WHERE code = ?");
$rStmt->execute([$code]);
$roomId = (int)$rStmt->fetchColumn();
if ($roomId > 0) {
    $pdo->prepare("DELETE FROM room_members WHERE room_id = ? AND user_id = ?")
        ->execute([$roomId, (int)$u['id']]);
}

json_response(['success' => true]);
