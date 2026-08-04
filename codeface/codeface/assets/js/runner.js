/*
 * Codeface — runner orchestration + results rendering.
 * Spawns assets/js/runner-worker.js, enforces an overall timeout, and
 * renders per-test result cards. Shared by problem.js and room.js.
 */
window.CFRunner = (function () {
  'use strict';

  function run(opts) {
    var code = opts.code, tests = opts.tests, fnName = opts.fnName;
    var onBoot = opts.onBoot || function () {};
    var onResult = opts.onResult || function () {};
    var timeout = opts.timeout || Math.max(6000, tests.length * 2000);

    return new Promise(function (resolve) {
      var worker;
      try {
        worker = new Worker('assets/js/runner-worker.js');
      } catch (e) {
        resolve({ ok: false, bootError: 'Web Workers are not available in this browser.', results: [] });
        return;
      }
      var results = new Array(tests.length);
      var settled = false;
      var timer = setTimeout(function () {
        finish({ timedOut: true });
      }, timeout);

      function finish(extra) {
        if (settled) return;
        settled = true;
        clearTimeout(timer);
        try { worker.terminate(); } catch (e) {}
        var out = { ok: true, results: results };
        for (var k in (extra || {})) out[k] = extra[k];
        resolve(out);
      }

      worker.onmessage = function (ev) {
        var m = ev.data;
        if (m.type === 'boot') {
          onBoot(m);
          if (!m.ok) finish({ bootError: m.error });
        } else if (m.type === 'result') {
          results[m.index] = m;
          onResult(m);
        } else if (m.type === 'done') {
          finish({});
        }
      };
      worker.onerror = function (e) {
        finish({ bootError: String(e.message || 'worker error') });
      };
      worker.postMessage({ code: code, tests: tests, fnName: fnName });
    });
  }

  /** Append a single test result card (used for live incremental rendering). */
  function renderItem(listEl, m) {
    var item = document.createElement('div');
    item.className = 'result-item ' + (m.pass ? 'pass' : 'fail');
    var html =
      '<div class="result-head">' +
        '<span class="result-pill">' + (m.pass ? 'PASS' : 'FAIL') + '</span>' +
        '<code class="result-call">' + CF.escapeHtml(m.call) + '</code>' +
        '<span class="rt">' + m.timeMs + 'ms</span>' +
      '</div>';
    if (!m.pass) {
      html += '<div class="result-detail">' +
        '<div><span class="lbl">expected</span> <code>' + CF.escapeHtml(m.expected) + '</code></div>' +
        '<div><span class="lbl">got</span> <code>' + CF.escapeHtml(m.got) + '</code></div>' +
      '</div>';
    }
    if (m.stdout) {
      html += '<pre class="console-out">' + CF.escapeHtml(m.stdout) + '</pre>';
    }
    item.innerHTML = html;
    listEl.appendChild(item);
  }

  function renderSummary(el, results, total, extra) {
    var passed = 0, finished = 0;
    results.forEach(function (r) { if (r) { finished++; if (r.pass) passed++; } });
    var cls = passed === total ? 'ok-text' : 'err-text';
    var text = passed + '/' + total + ' tests passing';
    if (extra && extra.bootError) {
      el.innerHTML = '<span class="err-text">⚠ ' + CF.escapeHtml(extra.bootError) + '</span>';
      return { passed: 0, total: total };
    }
    if (extra && extra.timedOut) {
      text += ' · stopped: time limit exceeded (infinite loop?)';
    }
    el.innerHTML = '<span class="' + cls + '">' + text + '</span>';
    return { passed: passed, total: total };
  }

  return { run: run, renderItem: renderItem, renderSummary: renderSummary };
})();
