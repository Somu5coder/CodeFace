<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$code = strtoupper(trim((string)($data['code'] ?? '')));
$lang = trim((string)($data['language'] ?? 'javascript'));
$content = (string)($data['content'] ?? '');
$baseVersion = (int)($data['base_version'] ?? 0);

if ($code === '' || !isset($GLOBALS['LANGS'][$lang])) {
    json_response(['error' => 'Invalid room code or language'], 400);
}
if (strlen($content) > 204800) {
    json_response(['error' => 'Pad content exceeds 200 KB limit'], 413);
}

$pdo = db();
$rStmt = $pdo->prepare("SELECT id FROM rooms WHERE code = ?");
$rStmt->execute([$code]);
$roomId = (int)$rStmt->fetchColumn();
if ($roomId <= 0) {
    json_response(['error' => 'Room not found'], 404);
}

$nowIso = gmdate('Y-m-d\TH:i:s\Z');
$pStmt = $pdo->prepare("SELECT id, content, version FROM room_pads WHERE room_id = ? AND language = ?");
$pStmt->execute([$roomId, $lang]);
$pad = $pStmt->fetch();

if (!$pad) {
    $pdo->prepare("INSERT INTO room_pads (room_id, language, content, version, updated_at) VALUES (?, ?, ?, 1, ?)")
        ->execute([$roomId, $lang, $content, $nowIso]);
    json_response(['success' => true, 'version' => 1]);
}

$curVersion = (int)$pad['version'];
if ($baseVersion !== $curVersion) {
    json_response([
        'conflict' => true,
        'content'  => $pad['content'],
        'version'  => $curVersion,
    ], 409);
}

$newVersion = $curVersion + 1;
$pdo->prepare("UPDATE room_pads SET content = ?, version = ?, updated_at = ? WHERE id = ?")
    ->execute([$content, $newVersion, $nowIso, (int)$pad['id']]);

json_response(['success' => true, 'version' => $newVersion]);
