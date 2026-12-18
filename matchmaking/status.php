<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
$pdo = db();
$uid = (int)$u['id'];

$inQueue = (bool)$pdo->prepare("SELECT 1 FROM matchmaking_queue WHERE user_id = ?")->execute([$uid]);
$qStmt = $pdo->prepare("SELECT id FROM matchmaking_queue WHERE user_id = ?");
$qStmt->execute([$uid]);
$stillInQueue = (bool)$qStmt->fetchColumn();

if ($stillInQueue) {
    json_response(['in_queue' => true, 'matched' => false, 'room_code' => null]);
}

// Check if recently matched into a "Match:" room
$rStmt = $pdo->prepare(
    "SELECT r.code FROM rooms r
     JOIN room_members m ON m.room_id = r.id
     WHERE m.user_id = ? AND r.name LIKE 'Match:%'
     ORDER BY r.id DESC LIMIT 1"
);
$rStmt->execute([$uid]);
$code = $rStmt->fetchColumn();

json_response([
    'in_queue'  => false,
    'matched'   => (bool)$code,
    'room_code' => $code ?: null,
]);
