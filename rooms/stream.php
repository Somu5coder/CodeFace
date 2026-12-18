<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
// Release session lock immediately so concurrent POSTs from this user never block!
session_write_close();

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
if ($code === '') {
    http_response_code(400);
    exit;
}

$pdo = db();
$rStmt = $pdo->prepare("SELECT id, code, name FROM rooms WHERE code = ?");
$rStmt->execute([$code]);
$room = $rStmt->fetch();
if (!$room) {
    http_response_code(404);
    exit;
}
$roomId = (int)$room['id'];

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) {
    ob_end_flush();
}

function sse_emit(string $event, $data): void {
    echo "event: {$event}\n";
    echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
    @flush();
}

// Initial snapshot
$padsStmt = $pdo->prepare("SELECT language, content, version FROM room_pads WHERE room_id = ?");
$padsStmt->execute([$roomId]);
$lastPads = [];
foreach ($padsStmt->fetchAll() as $p) {
    $lastPads[$p['language']] = ['content' => $p['content'], 'version' => (int)$p['version']];
}

$memStmt = $pdo->prepare("SELECT m.user_id, u.username, m.last_seen FROM room_members m JOIN users u ON u.id = m.user_id WHERE m.room_id = ? ORDER BY u.username ASC");
$memStmt->execute([$roomId]);
$members = $memStmt->fetchAll();

$chatStmt = $pdo->prepare("SELECT c.id, u.username, c.message, c.created_at FROM room_chat c JOIN users u ON u.id = c.user_id WHERE c.room_id = ? ORDER BY c.id DESC LIMIT 50");
$chatStmt->execute([$roomId]);
$chat = array_reverse($chatStmt->fetchAll());
$lastChatId = !empty($chat) ? (int)$chat[count($chat) - 1]['id'] : 0;

sse_emit('snapshot', [
    'room'    => $room,
    'pads'    => $lastPads,
    'members' => $members,
    'chat'    => $chat,
]);

$lastMembersHash = md5(json_encode($members));
$newChatStmt = $pdo->prepare("SELECT c.id, u.username, c.message, c.created_at FROM room_chat c JOIN users u ON u.id = c.user_id WHERE c.room_id = ? AND c.id > ? ORDER BY c.id ASC");

// Stream diffs every 600ms for ~50 seconds, then rotate cleanly
for ($iter = 0; $iter < 80; $iter++) {
    if (connection_aborted()) break;
    usleep(600000);

    $diff = [];

    $padsStmt->execute([$roomId]);
    $curPads = [];
    foreach ($padsStmt->fetchAll() as $p) {
        $lang = $p['language'];
        $ver = (int)$p['version'];
        $curPads[$lang] = ['content' => $p['content'], 'version' => $ver];
        if (!isset($lastPads[$lang]) || $lastPads[$lang]['version'] !== $ver) {
            $diff['pads'][$lang] = $curPads[$lang];
        }
    }
    $lastPads = $curPads;

    $newChatStmt->execute([$roomId, $lastChatId]);
    $newMsgs = $newChatStmt->fetchAll();
    if (!empty($newMsgs)) {
        $diff['chat'] = $newMsgs;
        $lastChatId = (int)$newMsgs[count($newMsgs) - 1]['id'];
    }

    $memStmt->execute([$roomId]);
    $curMembers = $memStmt->fetchAll();
    $memHash = md5(json_encode($curMembers));
    if ($memHash !== $lastMembersHash) {
        $diff['members'] = $curMembers;
        $lastMembersHash = $memHash;
    }

    if (!empty($diff)) {
        sse_emit('diff', $diff);
    } elseif ($iter % 15 === 0) {
        echo ": keepalive\n\n";
        @flush();
    }
}
