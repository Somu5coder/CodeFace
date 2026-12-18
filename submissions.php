<?php
require_once dirname(__DIR__, 1) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$problemId = (int)($data['problem_id'] ?? 0);
$language = (string)($data['language'] ?? 'javascript');
$code = (string)($data['code'] ?? '');
$status = ($data['status'] ?? '') === 'pass' ? 'pass' : 'fail';
$passed = (int)($data['passed'] ?? 0);
$total = (int)($data['total'] ?? 0);

if ($problemId <= 0) {
    json_response(['error' => 'Invalid problem_id'], 400);
}

$pdo = db();
$pStmt = $pdo->prepare("SELECT id, points, ai_user_id FROM problems WHERE id = ?");
$pStmt->execute([$problemId]);
$prob = $pStmt->fetch();
if (!$prob) {
    json_response(['error' => 'Problem not found'], 404);
}
if ($prob['ai_user_id'] !== null && (int)$prob['ai_user_id'] !== (int)$u['id']) {
    json_response(['error' => 'Forbidden'], 403);
}

$ins = $pdo->prepare("INSERT INTO submissions (user_id, problem_id, status, code, language, passed, total) VALUES (?, ?, ?, ?, ?, ?, ?)");
$ins->execute([(int)$u['id'], $problemId, $status, substr($code, 0, 200000), $language, $passed, $total]);

// Recompute rating = 1200 + distinct passed problem points
$ptsStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.points), 0) FROM problems p
     WHERE p.id IN (SELECT DISTINCT problem_id FROM submissions WHERE user_id = ? AND status = 'pass')"
);
$ptsStmt->execute([(int)$u['id']]);
$points = (int)$ptsStmt->fetchColumn();
$newRating = 1200 + $points;

$pdo->prepare("UPDATE users SET rating = ? WHERE id = ?")->execute([$newRating, (int)$u['id']]);
$_SESSION['user']['rating'] = $newRating;

$solved = solved_count((int)$u['id']);

json_response([
    'success'      => true,
    'status'       => $status,
    'solved_count' => $solved,
    'pro_unlocked' => $solved >= 10,
    'points'       => $points,
    'rating'       => $newRating,
]);
