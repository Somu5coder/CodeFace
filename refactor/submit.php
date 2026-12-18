<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

if (!pro_unlocked((int)$u['id'])) {
    json_response(['error' => 'Pro Mode locked. Solve 10 practice problems first.'], 403);
}

$data = read_json_body();
$slug = trim((string)($data['challenge_slug'] ?? ''));
$score = max(0, min(100, (int)($data['score'] ?? 0)));
$testsPassed = (int)($data['tests_passed'] ?? 0);
$testsTotal = (int)($data['tests_total'] ?? 0);
$metrics = json_encode($data['metrics'] ?? []);

if ($slug === '' || $testsTotal <= 0) {
    json_response(['error' => 'Invalid submission'], 400);
}
if ($testsPassed !== $testsTotal) {
    json_response(['error' => 'All safety tests must pass before submitting'], 400);
}

$pdo = db();
$pdo->prepare("INSERT INTO refactor_runs (user_id, challenge_slug, score, tests_passed, tests_total, metrics) VALUES (?, ?, ?, ?, ?, ?)")
    ->execute([(int)$u['id'], $slug, $score, $testsPassed, $testsTotal, $metrics]);

$bestStmt = $pdo->prepare("SELECT MAX(score) FROM refactor_runs WHERE user_id = ? AND challenge_slug = ?");
$bestStmt->execute([(int)$u['id'], $slug]);
$best = (int)$bestStmt->fetchColumn();

json_response([
    'success'    => true,
    'score'      => $score,
    'best_score' => $best,
]);
