<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login();

$slug = (string)($_GET['slug'] ?? '');
$problem = db_one('SELECT * FROM problems WHERE slug = ?', [$slug]);
if (!$problem) {
    http_response_code(404);
    $page_title = 'Problem not found';
    $active = 'problems';
    require __DIR__ . '/partials/head.php';
    require __DIR__ . '/partials/header.php';
    echo '<div class="container"><div class="card empty-state"><h1>Problem not found</h1><p>It may have been removed. <a href="problems.php">Back to the problem list</a>.</p></div></div>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$tests = json_decode($problem['tests_json'], true) ?: [];
$visible = array_values(array_filter($tests, function ($t) { return !empty($t['visible']); }));
$hiddenCount = count($tests) - count($visible);

$solvedBefore = (bool)db_one(
    "SELECT id FROM submissions WHERE user_id = ? AND problem_id = ? AND status = 'pass' LIMIT 1",
    [$me['id'], $problem['id']]
);

$next = db_one('SELECT slug, title FROM problems WHERE id > ? ORDER BY id ASC LIMIT 1', [$problem['id']]);
$prev = db_one('SELECT slug, title FROM problems WHERE id < ? ORDER BY id DESC LIMIT 1', [$problem['id']]);

$payload = [
    'problemId'    => (int)$problem['id'],
    'slug'         => $problem['slug'],
    'functionName' => $problem['function_name'],
    'starter'      => $problem['starter_js'],
    'tests'        => $tests,
];

$page_title = $problem['title'];
$active = 'problems';
$tags = array_filter(array_map('trim', explode(',', $problem['tags'])));

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/header.php';
?>
<script id="problemData" type="application/json"><?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<div class="container wide">
  <nav class="crumbs">
    <a href="problems.php">← Practice</a>
    <span class="crumbs-nav">
      <?php if ($prev): ?><a href="problem.php?slug=<?= urlencode($prev['slug']) ?>" title="<?= e($prev['title']) ?>">‹ Prev</a><?php endif; ?>
      <?php if ($next): ?><a href="problem.php?slug=<?= urlencode($next['slug']) ?>" title="<?= e($next['title']) ?>">Next ›</a><?php endif; ?>
    </span>
  </nav>

  <div class="split">
    <section class="pane pane-left">
      <div class="pane-scroll problem-desc">
        <div class="problem-title-row">
          <h1><?= e($problem['title']) ?></h1>
          <?php if ($solvedBefore): ?><span class="solved-check">✓ solved</span><?php endif; ?>
        </div>
        <div class="problem-meta-row">
          <span class="badge <?= difficulty_badge_class($problem['difficulty']) ?>"><?= e($problem['difficulty']) ?></span>
          <span class="pts"><?= (int)$problem['points'] ?> pts</span>
          <?php foreach ($tags as $t): ?><span class="tag"><?= e($t) ?></span><?php endforeach; ?>
        </div>
        <div class="desc-body"><?= allow_html($problem['description']) ?></div>

        <h4 class="tests-preview-title">Visible tests</h4>
        <ul class="tests-preview">
          <?php foreach ($visible as $t): ?>
          <li><code><?= e($problem['function_name']) ?>(<?= e(implode(', ', array_map(function ($a) { return json_encode($a, JSON_UNESCAPED_SLASHES); }, $t['args']))) ?>)</code>
              → <code><?= e(json_encode($t['expected'], JSON_UNESCAPED_SLASHES)) ?></code></li>
          <?php endforeach; ?>
          <?php if ($hiddenCount > 0): ?><li class="muted">+ <?= $hiddenCount ?> hidden edge-case test<?= $hiddenCount > 1 ? 's' : '' ?> run on submit</li><?php endif; ?>
        </ul>
      </div>
    </section>

    <section class="pane pane-right">
      <div class="editor-toolbar">
        <span class="lang-label">JavaScript</span>
        <span class="toolbar-note" title="Code runs in a sandboxed worker in your browser — never on our servers">runs locally 🔒</span>
        <span class="spacer"></span>
        <button class="btn btn-ghost btn-sm" id="btnReset" type="button">Reset</button>
        <button class="btn btn-outline btn-sm" id="btnRun" type="button">▶ Run tests</button>
        <button class="btn btn-primary btn-sm" id="btnSubmit" type="button">Submit</button>
      </div>
      <div id="editorHost" class="editor-host"></div>
      <div class="results-bar" id="resultsBar">
        <span id="resultsSummary" class="muted">Run the tests to see results.</span>
        <span id="resultsTime" class="muted"></span>
      </div>
      <div id="results" class="results"></div>
    </section>
  </div>
</div>

<?php
$page_scripts = ['assets/js/editor.js', 'assets/js/runner.js', 'assets/js/problem.js'];
require __DIR__ . '/partials/footer.php';
?>
