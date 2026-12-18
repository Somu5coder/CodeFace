<?php
require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$u = auth_required();
csrf_check();

db()->prepare("DELETE FROM matchmaking_queue WHERE user_id = ?")->execute([(int)$u['id']]);
json_response(['success' => true]);
