<?php
require __DIR__ . '/lib/bootstrap.php';

$me = current_user();
$page_title = 'Practice problems';
$active = 'problems';

$difficulty = strtolower(trim((string)($_GET['difficulty'] ?? '')));
$q          = trim((string)($_GET['q'] ?? ''));
if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) $difficulty = '';

$where = [];
$params = [];
if ($difficulty !== '') { $where[] = 'p.difficulty = ?'; $params[] = $difficulty; }
if ($q !== '') {
    $where[] = '(p.title LIKE ? OR p.tags LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like;
}
$sql = 'SELECT p.id, p.slug, p.title, p.difficulty, p.points, p.tags,
               (SELECT COUNT(*) FROM submissions s WHERE s.problem_id = p.id) AS attempts
        FROM problems p'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY p.id ASC';
$problems = db_all($sql, $params);

$solved = [];
if ($me) {
    foreach (db_all("SELECT DISTINCT problem_id FROM submissions WHERE user_id = ? AND status = 'pass'", [$me['id']]) as $r) {
        $solved[(int)$r['problem_id']] = true;
    }
}
$counts = ['easy' => 0, 'medium' => 0, 'hard' => 0];
foreach (db_all('SELECT difficulty, COUNT(*) AS c FROM problems GROUP BY difficulty') as $r) $counts[$r['difficulty']] = (int)$r['c'];
$solvedCount = count($solved);
$total = max(1, array_sum($counts));

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/header.php';
?>
<div class="container">
  <div class="page-head">
    <div>
      <h1>Practice</h1>
      <p class="page-sub">Pick a problem, write code, get instant feedback.
      <?php if ($me): ?>You've solved <strong><?= $solvedCount ?></strong> of <?= $total ?>.<?php endif; ?></p>
    </div>
    <?php if ($me): ?>
    <div class="progress-ring" title="<?= $solvedCount ?>/<?= $total ?> solved">
      <span><?= $solvedCount ?><em>/<?= $total ?></em></span>
    </div>
    <?php endif; ?>
  </div>

  <form class="filter-bar" method="get" action="problems.php">
    <div class="chip-row">
      <a class="chip <?= $difficulty === '' ? 'chip-on' : '' ?>" href="problems.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">All (<?= $total ?>)</a>
      <?php foreach (['easy', 'medium', 'hard'] as $d): ?>
        <a class="chip chip-<?= $d ?> <?= $difficulty === $d ? 'chip-on' : '' ?>" href="problems.php?difficulty=<?= $d ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= ucfirst($d) ?> (<?= $counts[$d] ?>)</a>
      <?php endforeach; ?>
    </div>
    <div class="search-box">
      <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search title or tag… (e.g. hashmap)">
      <?php if ($difficulty): ?><input type="hidden" name="difficulty" value="<?= e($difficulty) ?>"><?php endif; ?>
      <button class="btn btn-ghost" type="submit">Search</button>
    </div>
  </form>

  <?php if (!$problems): ?>
    <div class="card empty-state">
      <p>No problems match that filter. <a href="problems.php">Clear it</a>.</p>
    </div>
  <?php else: ?>
  <div class="problem-grid">
    <?php foreach ($problems as $p):
        $isSolved = isset($solved[(int)$p['id']]);
        $tags = array_filter(array_map('trim', explode(',', $p['tags'])));
    ?>
    <a class="card problem-card" href="problem.php?slug=<?= urlencode($p['slug']) ?>">
      <div class="problem-card-top">
        <span class="badge <?= difficulty_badge_class($p['difficulty']) ?>"><?= e($p['difficulty']) ?></span>
        <?php if ($isSolved): ?><span class="solved-check" title="Solved">✓ solved</span><?php endif; ?>
      </div>
      <h3><?= e($p['title']) ?></h3>
      <div class="tag-row">
        <?php foreach (array_slice($tags, 0, 3) as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
      </div>
      <div class="problem-card-meta">
        <span><?= (int)$p['points'] ?> pts</span>
        <span><?= (int)$p['attempts'] ?> attempts</span>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
