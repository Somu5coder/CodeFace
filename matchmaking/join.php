<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$language = trim((string)($data['language'] ?? 'javascript'));
$difficulty = trim((string)($data['difficulty'] ?? 'easy'));
if (!isset($GLOBALS['LANGS'][$language])) $language = 'javascript';
if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) $difficulty = 'easy';

$pdo = db();
$uid = (int)$u['id'];
$rating = (int)($u['rating'] ?? 1200);

// Remove stale entry for self
$pdo->prepare("DELETE FROM matchmaking_queue WHERE user_id = ?")->execute([$uid]);

// Look for closest-rated waiting partner with matching language & difficulty
$candStmt = $pdo->prepare(
    "SELECT q.user_id, q.rating, u.username
     FROM matchmaking_queue q
     JOIN users u ON u.id = q.user_id
     WHERE q.language = ? AND q.difficulty = ? AND q.user_id != ?
     ORDER BY ABS(q.rating - ?) ASC, q.joined_at ASC
     LIMIT 1"
);
$candStmt->execute([$language, $difficulty, $uid, $rating]);
$partner = $candStmt->fetch();

if ($partner) {
    $pid = (int)$partner['user_id'];
    $pdo->prepare("DELETE FROM matchmaking_queue WHERE user_id IN (?, ?)")->execute([$uid, $pid]);

    // Pick a random problem of that difficulty
    $pStmt = $pdo->prepare("SELECT id, title, slug, starters_json FROM problems WHERE difficulty = ? AND ai_user_id IS NULL ORDER BY RANDOM() LIMIT 1");
    if (db_driver() === 'mysql') {
        $pStmt = $pdo->prepare("SELECT id, title, slug, starters_json FROM problems WHERE difficulty = ? AND ai_user_id IS NULL ORDER BY RAND() LIMIT 1");
    }
    $pStmt->execute([$difficulty]);
    $prob = $pStmt->fetch();

    // Generate unique 6-letter room code
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    $chk = $pdo->prepare("SELECT id FROM rooms WHERE code = ?");
    for ($i = 0; $i < 20; $i++) {
        $cand = '';
        for ($j = 0; $j < 6; $j++) $cand .= $chars[random_int(0, strlen($chars) - 1)];
        $chk->execute([$cand]);
        if (!$chk->fetchColumn()) { $code = $cand; break; }
    }

    $roomName = 'Match: ' . ($prob ? $prob['title'] : ucfirst($difficulty));
    $pdo->prepare("INSERT INTO rooms (code, name, created_by) VALUES (?, ?, ?)")->execute([$code, $roomName, $uid]);
    $roomId = (int)$pdo->lastInsertId();

    $nowIso = gmdate('Y-m-d\TH:i:s\Z');
    $memStmt = $pdo->prepare("INSERT INTO room_members (room_id, user_id, last_seen) VALUES (?, ?, ?)");
    $memStmt->execute([$roomId, $uid, $nowIso]);
    $memStmt->execute([$roomId, $pid, $nowIso]);

    $starter = "// Matched on " . ($prob['title'] ?? 'Practice') . " ({$difficulty})\n";
    if ($prob) {
        $starters = json_decode($prob['starters_json'], true);
        if (isset($starters[$language])) {
            $starter = "// Problem: {$prob['title']} ({$difficulty})\n" . $starters[$language];
        }
    }
    $pdo->prepare("INSERT INTO room_pads (room_id, language, content, version, updated_at) VALUES (?, ?, ?, 1, ?)")
        ->execute([$roomId, $language, $starter, $nowIso]);

    json_response([
        'matched'    => true,
        'room_code'  => $code,
        'opponent'   => ['username' => $partner['username'], 'rating' => (int)$partner['rating']],
        'problem_id' => $prob ? (int)$prob['id'] : null,
    ]);
}

// Otherwise join queue
$pdo->prepare("INSERT INTO matchmaking_queue (user_id, language, difficulty, rating, joined_at) VALUES (?, ?, ?, ?, ?)")
    ->execute([$uid, $language, $difficulty, $rating, gmdate('Y-m-d\TH:i:s\Z')]);

$posStmt = $pdo->prepare("SELECT COUNT(*) FROM matchmaking_queue WHERE language = ? AND difficulty = ?");
$posStmt->execute([$language, $difficulty]);

json_response([
    'matched'        => false,
    'queue_position' => (int)$posStmt->fetchColumn(),
]);
