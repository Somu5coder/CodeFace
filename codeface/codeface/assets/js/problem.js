/* Codeface — problem page controller */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var data = JSON.parse(document.getElementById('problemData').textContent);
  var host = document.getElementById('editorHost');
  var resultsEl = document.getElementById('results');
  var summaryEl = document.getElementById('resultsSummary');
  var timeEl = document.getElementById('resultsTime');
  var btnRun = document.getElementById('btnRun');
  var btnSubmit = document.getElementById('btnSubmit');
  var btnReset = document.getElementById('btnReset');

  var storeKey = 'cf:code:' + data.slug;
  var saved = null;
  try { saved = localStorage.getItem(storeKey); } catch (e) {}

  CFEditor.create(host, {
    language: 'javascript',
    value: saved !== null ? saved : data.starter,
    onChange: CF.debounce(function (v) {
      try { localStorage.setItem(storeKey, v); } catch (e) {}
    }, 300)
  }).then(function (editor) {
    var busy = false;

    btnReset.addEventListener('click', function () {
      if (!window.confirm('Reset to the starter code? Your local draft will be discarded.')) return;
      editor.setValue(data.starter);
      try { localStorage.removeItem(storeKey); } catch (e) {}
      CF.toast('Editor reset to starter code.');
    });

    function setBusy(b) {
      busy = b;
      btnRun.disabled = b; btnSubmit.disabled = b; btnReset.disabled = b;
    }

    function runAll(submit) {
      if (busy) return;
      setBusy(true);
      resultsEl.innerHTML = '';
      summaryEl.textContent = 'Running tests…';
      timeEl.textContent = '';
      var t0 = performance.now();
      var listEl = document.createElement('div');
      resultsEl.appendChild(listEl);

      CFRunner.run({
        code: editor.getValue(),
        tests: data.tests,
        fnName: data.functionName,
        onResult: function (m) { CFRunner.renderItem(listEl, m); }
      }).then(function (out) {
        var elapsed = Math.round(performance.now() - t0);
        timeEl.textContent = elapsed + 'ms total · runs in your browser';
        var counts = CFRunner.renderSummary(summaryEl, out.results, data.tests.length, out);
        setBusy(false);

        if (submit && !out.bootError && !out.timedOut) {
          CF.api('api/submissions.php', {
            body: {
              problem_id: data.problemId,
              code: editor.getValue(),
              passed: counts.passed,
              total: counts.total,
              runtime_ms: elapsed
            }
          }).then(function (r) {
            if (r.status === 'pass') {
              CF.toast(r.first_solve
                ? '🎉 Solved! +' + r.points + ' pts — new rating ' + r.rating
                : 'All tests passing — attempt saved (already solved before).', 'ok', 5000);
            } else {
              CF.toast('Attempt saved — ' + counts.passed + '/' + counts.total + ' passing. Keep going!', 'info');
            }
          }).catch(function (e) {
            CF.toast('Could not save submission: ' + e.message, 'err');
          });
        }
      });
    }

    btnRun.addEventListener('click', function () { runAll(false); });
    btnSubmit.addEventListener('click', function () { runAll(true); });

    // Ctrl/Cmd + Enter = run
  host.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); runAll(false); }
    });
    if (!editor.monaco) CF.toast('Monaco CDN unreachable — using the offline fallback editor.', 'info', 5000);
  });
});
