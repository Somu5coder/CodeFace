<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$code = strtoupper(trim((string)($data['code'] ?? '')));
$msg = trim((string)($data['message'] ?? ''));

if ($code === '' || $msg === '') {
    json_response(['error' => 'Message cannot be empty'], 400);
}
if (mb_strlen($msg) > 500) {
    json_response(['error' => 'Message exceeds 500 characters'], 400);
}

$pdo = db();
$rStmt = $pdo->prepare("SELECT id FROM rooms WHERE code = ?");
$rStmt->execute([$code]);
$roomId = (int)$rStmt->fetchColumn();
if ($roomId <= 0) {
    json_response(['error' => 'Room not found'], 404);
}

$nowIso = gmdate('Y-m-d\TH:i:s\Z');
$pdo->prepare("INSERT INTO room_chat (room_id, user_id, message, created_at) VALUES (?, ?, ?, ?)")
    ->execute([$roomId, (int)$u['id'], $msg, $nowIso]);
$id = (int)$pdo->lastInsertId();

json_response([
    'success'    => true,
    'id'         => $id,
    'username'   => $u['username'],
    'message'    => $msg,
    'created_at' => $nowIso,
]);
