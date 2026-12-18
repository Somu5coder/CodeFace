<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

$data = read_json_body();
$track = trim((string)($data['track'] ?? ''));
$level = (int)($data['level'] ?? -1);
$lessonIndex = (int)($data['lesson_index'] ?? -1);

if ($track === '' || $level < 0 || $level > 3 || $lessonIndex < 0 || $lessonIndex > 3) {
    json_response(['error' => 'Invalid lesson parameters'], 400);
}

$pdo = db();
$chk = $pdo->prepare("SELECT id FROM learn_lessons WHERE track = ? AND level = ? AND lesson_index = ?");
$chk->execute([$track, $level, $lessonIndex]);
if (!$chk->fetchColumn()) {
    json_response(['error' => 'Lesson not found'], 404);
}

if (!is_level_unlocked((int)$u['id'], $track, $level)) {
    json_response(['error' => 'Level is locked. Complete all 4 lessons of the previous level first.'], 403);
}

$driver = db_driver();
$sql = $driver === 'mysql'
    ? "INSERT IGNORE INTO learn_progress (user_id, track, level, lesson_index) VALUES (?, ?, ?, ?)"
    : "INSERT OR IGNORE INTO learn_progress (user_id, track, level, lesson_index) VALUES (?, ?, ?, ?)";
$pdo->prepare($sql)->execute([(int)$u['id'], $track, $level, $lessonIndex]);

$nextUnlocked = $level < 3 ? is_level_unlocked((int)$u['id'], $track, $level + 1) : false;

json_response([
    'success'       => true,
    'track'         => $track,
    'level'         => $level,
    'lesson_index'  => $lessonIndex,
    'next_unlocked' => $nextUnlocked,
]);
