<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

if (!pro_unlocked((int)$u['id'])) {
    json_response(['error' => 'Pro Mode locked. Solve 10 practice problems first.'], 403);
}

$data = read_json_body();
$slug = trim((string)($data['lab_slug'] ?? ''));
if ($slug === '') {
    json_response(['error' => 'Missing lab_slug'], 400);
}

$valid = false;
foreach (get_labs() as $lab) {
    if ($lab['slug'] === $slug) { $valid = true; break; }
}
if (!$valid && str_starts_with($slug, "ai-lab-u{$u['id']}-")) {
    $batch = ai_get_lab_batch((int)$u['id'], db());
    for ($b = 1; $b <= $batch; $b++) {
        foreach (ai_generate_labs((int)$u['id'], $b) as $lab) {
            if ($lab['slug'] === $slug) { $valid = true; break 2; }
        }
    }
}
if (!$valid) {
    json_response(['error' => 'Lab not found'], 404);
}

$driver = db_driver();
$sql = $driver === 'mysql'
    ? "INSERT IGNORE INTO lab_progress (user_id, lab_slug) VALUES (?, ?)"
    : "INSERT OR IGNORE INTO lab_progress (user_id, lab_slug) VALUES (?, ?)";
db()->prepare($sql)->execute([(int)$u['id'], $slug]);

json_response(['success' => true, 'lab_slug' => $slug]);
