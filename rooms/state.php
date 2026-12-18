<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
$code = strtoupper(trim((string)($_GET['code'] ?? '')));
if ($code === '') {
    json_response(['error' => 'Missing room code'], 400);
}

$pdo = db();
$rStmt = $pdo->prepare("SELECT id, code, name, created_by, created_at FROM rooms WHERE code = ?");
$rStmt->execute([$code]);
$room = $rStmt->fetch();
if (!$room) {
    json_response(['error' => 'Room not found'], 404);
}
$roomId = (int)$room['id'];
$nowIso = gmdate('Y-m-d\TH:i:s\Z');

$driver = db_driver();
$memSql = $driver === 'mysql'
    ? "INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)"
    : "INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?) ON CONFLICT(room_id, user_id) DO UPDATE SET last_seen = excluded.last_seen";
$pdo->prepare($memSql)->execute([$roomId, (int)$u['id'], $nowIso]);

$padsRows = $pdo->prepare("SELECT language, content, version, updated_at FROM room_pads WHERE room_id = ?");
$padsRows->execute([$roomId]);
$pads = [];
foreach ($padsRows->fetchAll() as $p) {
    $pads[$p['language']] = ['content' => $p['content'], 'version' => (int)$p['version']];
}

$memRows = $pdo->prepare(
    "SELECT m.user_id, u.username, m.last_seen
     FROM room_members m JOIN users u ON u.id = m.user_id
     WHERE m.room_id = ? ORDER BY u.username ASC"
);
$memRows->execute([$roomId]);
$members = $memRows->fetchAll();

$chatRows = $pdo->prepare(
    "SELECT c.id, u.username, c.message, c.created_at
     FROM room_chat c JOIN users u ON u.id = c.user_id
     WHERE c.room_id = ? ORDER BY c.id DESC LIMIT 50"
);
$chatRows->execute([$roomId]);
$chat = array_reverse($chatRows->fetchAll());

json_response([
    'room'      => $room,
    'pads'      => $pads,
    'members'   => $members,
    'chat'      => $chat,
    'timestamp' => $nowIso,
]);
