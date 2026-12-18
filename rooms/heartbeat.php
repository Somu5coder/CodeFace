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
if ($roomId <= 0) {
    json_response(['error' => 'Room not found'], 404);
}

$nowIso = gmdate('Y-m-d\TH:i:s\Z');
$driver = db_driver();
$sql = $driver === 'mysql'
    ? "INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)"
    : "INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?) ON CONFLICT(room_id, user_id) DO UPDATE SET last_seen = excluded.last_seen";
$pdo->prepare($sql)->execute([$roomId, (int)$u['id'], $nowIso]);

json_response(['success' => true, 'last_seen' => $nowIso]);
