<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$name = trim((string)($data['name'] ?? ''));
if ($name === '') $name = 'Pair Room';
$name = mb_substr($name, 0, 80);

$pdo = db();
$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
$chk = $pdo->prepare("SELECT id FROM rooms WHERE code = ?");
for ($attempt = 0; $attempt < 20; $attempt++) {
    $cand = '';
    for ($i = 0; $i < 6; $i++) {
        $cand .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $chk->execute([$cand]);
    if (!$chk->fetchColumn()) {
        $code = $cand;
        break;
    }
}
if ($code === '') {
    json_response(['error' => 'Could not allocate room code'], 500);
}

$pdo->prepare("INSERT INTO rooms (code, name, created_by) VALUES (?, ?, ?)")
    ->execute([$code, $name, (int)$u['id']]);
$roomId = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?)")
    ->execute([$roomId, (int)$u['id'], gmdate('Y-m-d\TH:i:s\Z')]);

$pdo->prepare("INSERT INTO room_pads (room_id, language, content, version) VALUES (?, 'javascript', ?, 1)")
    ->execute([$roomId, "// Room {$code} — start typing together!\n"]);

json_response(['success' => true, 'code' => $code, 'room_id' => $roomId]);
