(function () {
  'use strict';

  function fmtSec(total) {
    var s = Math.max(0, Math.floor(total));
    var h = Math.floor(s / 3600);
    var m = Math.floor((s % 3600) / 60);
    var r = s % 60;
    if (h > 0) {
      return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (r < 10 ? '0' : '') + r;
    }
    return (m < 10 ? '0' : '') + m + ':' + (r < 10 ? '0' : '') + r;
  }

  function initQuizAdmin() {
    var timerModeEl = document.getElementById('dpi_quiz_timer_mode');
    var timerTotalField = document.getElementById('dpi-field-timer-total');
    var timerPerQField = document.getElementById('dpi-field-timer-per-q');
    var timerPerQInput = document.getElementById('dpi_quiz_timer_per_q');
    var applySecAllBtn = document.getElementById('dpi-apply-sec-all');
    var timerModeDesc = document.getElementById('dpi-timer-mode-desc');
    var diffEl = document.getElementById('dpi_quiz_difficulty');
    var customDiffField = document.getElementById('dpi-field-custom-diff');
    var isLiveEl = document.getElementById('dpi_quiz_is_live');
    var liveFields = document.querySelectorAll('.dpi-live-field');

    function getDefaultSec() {
      var v = timerPerQInput ? parseInt(timerPerQInput.value, 10) : 30;
      return isNaN(v) || v < 5 ? 30 : Math.min(600, v);
    }

    function syncVisibility() {
      if (timerModeEl && timerTotalField && timerPerQField) {
        var m = timerModeEl.value;
        timerTotalField.style.display = m === 'total' ? '' : 'none';
        timerPerQField.style.display = (m === 'auto_sum' || m === 'per_question') ? '' : 'none';
        if (timerModeDesc) {
          if (m === 'auto_sum') {
            timerModeDesc.textContent = 'Default seconds for new questions. The quiz countdown timer automatically equals the sum of all question seconds below.';
          } else if (m === 'per_question') {
            timerModeDesc.textContent = 'Default seconds per question. Each question counts down its own assigned seconds and auto-advances at 00:00.';
          }
        }
      }
      if (diffEl && customDiffField) {
        customDiffField.style.display = diffEl.value === 'Custom' ? '' : 'none';
      }
      if (isLiveEl && liveFields.length) {
        var showLive = isLiveEl.checked;
        for (var i = 0; i < liveFields.length; i++) {
          liveFields[i].style.display = showLive ? '' : 'none';
        }
      }
    }
    if (timerModeEl) timerModeEl.addEventListener('change', function () { syncVisibility(); updateTotalBadge(); });
    if (diffEl) diffEl.addEventListener('change', syncVisibility);
    if (isLiveEl) isLiveEl.addEventListener('change', syncVisibility);
    syncVisibility();

    var hiddenInput = document.getElementById('dpi_quiz_questions_json');
    var listEl = document.getElementById('dpi-questions-list');
    var countEl = document.getElementById('dpi-q-count');
    var totalTimeEl = document.getElementById('dpi-q-total-time');
    var addBtn = document.getElementById('dpi-add-question');
    var toggleJsonBtn = document.getElementById('dpi-toggle-json');
    var jsonDrawer = document.getElementById('dpi-json-drawer');
    var jsonArea = document.getElementById('dpi-json-textarea');
    var jsonApplyBtn = document.getElementById('dpi-json-apply');
    var jsonExportBtn = document.getElementById('dpi-json-export');
    var jsonMsg = document.getElementById('dpi-json-msg');

    if (!hiddenInput || !listEl) return;

    var questions = [];
    try {
      var parsed = JSON.parse(hiddenInput.value || '[]');
      if (Array.isArray(parsed)) {
        questions = parsed.map(function (q) {
          var s = parseInt(q.seconds, 10);
          return {
            question: String(q.question || ''),
            options: Array.isArray(q.options) && q.options.length >= 2 ? q.options.map(String) : ['', '', '', ''],
            correct: typeof q.correct === 'number' ? q.correct : 0,
            seconds: isNaN(s) || s < 5 ? getDefaultSec() : Math.min(600, s),
            explanation: String(q.explanation || '')
          };
        });
      }
    } catch (e) {
      questions = [];
    }

    function computeSumSec() {
      var sum = 0;
      for (var i = 0; i < questions.length; i++) {
        var s = parseInt(questions[i].seconds, 10);
        sum += isNaN(s) || s < 5 ? getDefaultSec() : s;
      }
      return sum;
    }

    function updateTotalBadge() {
      if (!totalTimeEl) return;
      var sum = computeSumSec();
      var mode = timerModeEl ? timerModeEl.value : 'auto_sum';
      if (mode === 'untimed') {
        totalTimeEl.textContent = 'Mode: Untimed';
      } else if (mode === 'total') {
        var mIn = document.getElementById('dpi_quiz_timer_minutes');
        var mins = mIn ? parseInt(mIn.value, 10) || 5 : 5;
        totalTimeEl.textContent = 'Fixed Timer: ' + fmtSec(mins * 60) + ' (Sum of Qs: ' + fmtSec(sum) + ')';
      } else if (mode === 'per_question') {
        totalTimeEl.textContent = 'Per-Question Mode • Sum: ' + fmtSec(sum) + ' (' + sum + 's)';
      } else {
        totalTimeEl.textContent = 'Auto-Sum Timer: ' + fmtSec(sum) + ' (' + sum + 's across ' + questions.length + ' Qs)';
      }
    }

    function syncHidden() {
      hiddenInput.value = JSON.stringify(questions);
      if (countEl) countEl.textContent = String(questions.length);
      updateTotalBadge();
    }

    function esc(str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function render() {
      syncHidden();
      if (!questions.length) {
        listEl.innerHTML =
          '<div class="dpi-q-empty">No questions added yet. Click <strong>+ Add Question</strong> to create your first question.</div>';
        return;
      }

      var letters = ['A', 'B', 'C', 'D', 'E', 'F'];
      listEl.innerHTML = questions
        .map(function (q, qi) {
          var opts = Array.isArray(q.options) && q.options.length >= 2 ? q.options : ['', '', '', ''];
          var correct = typeof q.correct === 'number' ? q.correct : 0;
          var sec = parseInt(q.seconds, 10);
          if (isNaN(sec) || sec < 5) sec = getDefaultSec();

          var optsHtml = opts
            .map(function (opt, oi) {
              var isCorr = oi === correct;
              return (
                '<div class="dpi-q-opt-row' + (isCorr ? ' is-correct' : '') + '">' +
                '<span class="dpi-q-opt-letter">' + (letters[oi] || oi + 1) + '</span>' +
                '<label title="Mark as correct answer" style="display:inline-flex;align-items:center;gap:4px;margin:0;">' +
                '<input type="radio" name="dpi_correct_' + qi + '" data-action="correct" data-qi="' + qi + '" data-oi="' + oi + '"' + (isCorr ? ' checked' : '') + '>' +
                '</label>' +
                '<input type="text" class="regular-text" placeholder="Option ' + (letters[oi] || oi + 1) + '" value="' + esc(opt) + '" data-action="opt-text" data-qi="' + qi + '" data-oi="' + oi + '">' +
                (opts.length > 2
                  ? '<button type="button" class="button button-small" data-action="del-opt" data-qi="' + qi + '" data-oi="' + oi + '" title="Remove option">&times;</button>'
                  : '') +
                '</div>'
              );
            })
            .join('');

          return (
            '<div class="dpi-q-card" data-qi="' + qi + '">' +
            '<div class="dpi-q-head">' +
            '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">' +
            '<span class="dpi-q-badge">Question #' + (qi + 1) + '</span>' +
            '<label class="dpi-q-sec-wrap" title="Seconds allocated to this question (auto-summed into total timer)">' +
            '<span>Time:</span>' +
            '<input type="number" min="5" max="600" step="5" value="' + sec + '" data-action="q-sec" data-qi="' + qi + '">' +
            '<span>sec</span>' +
            '</label>' +
            '</div>' +
            '<div class="dpi-q-head-btns">' +
            (qi > 0 ? '<button type="button" class="button button-small" data-action="move-up" data-qi="' + qi + '">&uarr;</button>' : '') +
            (qi < questions.length - 1 ? '<button type="button" class="button button-small" data-action="move-down" data-qi="' + qi + '">&darr;</button>' : '') +
            '<button type="button" class="button button-small" data-action="dup-q" data-qi="' + qi + '">Duplicate</button>' +
            '<button type="button" class="button button-small button-link-delete" data-action="del-q" data-qi="' + qi + '">Delete</button>' +
            '</div>' +
            '</div>' +
            '<div class="dpi-admin-field">' +
            '<label><strong>Question Text</strong></label>' +
            '<textarea rows="2" class="widefat" placeholder="Enter your defence / strategic question..." data-action="q-text" data-qi="' + qi + '">' + esc(q.question || '') + '</textarea>' +
            '</div>' +
            '<div class="dpi-q-opts">' +
            '<div style="display:flex;align-items:center;justify-content:space-between;">' +
            '<strong>Answer Options (select the green radio for the correct answer)</strong>' +
            (opts.length < 6 ? '<button type="button" class="button button-small" data-action="add-opt" data-qi="' + qi + '">+ Option</button>' : '') +
            '</div>' +
            optsHtml +
            '</div>' +
            '<div class="dpi-admin-field">' +
            '<label><strong>Explanation (shown after answer / in debrief)</strong></label>' +
            '<textarea rows="2" class="widefat" placeholder="Optional briefing explanation for why the correct answer is right..." data-action="exp-text" data-qi="' + qi + '">' + esc(q.explanation || '') + '</textarea>' +
            '</div>' +
            '</div>'
          );
        })
        .join('');
    }

    listEl.addEventListener('input', function (e) {
      var t = e.target;
      var action = t.getAttribute('data-action');
      var qi = parseInt(t.getAttribute('data-qi'), 10);
      if (isNaN(qi) || !questions[qi]) return;

      if (action === 'q-text') {
        questions[qi].question = t.value;
        syncHidden();
      } else if (action === 'exp-text') {
        questions[qi].explanation = t.value;
        syncHidden();
      } else if (action === 'q-sec') {
        var v = parseInt(t.value, 10);
        questions[qi].seconds = isNaN(v) || v < 5 ? 5 : Math.min(600, v);
        syncHidden();
      } else if (action === 'opt-text') {
        var oi = parseInt(t.getAttribute('data-oi'), 10);
        if (!isNaN(oi)) {
          questions[qi].options[oi] = t.value;
          syncHidden();
        }
      }
    });

    listEl.addEventListener('change', function (e) {
      var t = e.target;
      if (t.getAttribute('data-action') === 'correct') {
        var qi = parseInt(t.getAttribute('data-qi'), 10);
        var oi = parseInt(t.getAttribute('data-oi'), 10);
        if (!isNaN(qi) && !isNaN(oi) && questions[qi]) {
          questions[qi].correct = oi;
          render();
        }
      }
    });

    listEl.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-action]');
      if (!btn) return;
      var action = btn.getAttribute('data-action');
      var qi = parseInt(btn.getAttribute('data-qi'), 10);
      if (isNaN(qi) || !questions[qi]) return;

      if (action === 'del-q') {
        questions.splice(qi, 1);
        render();
      } else if (action === 'dup-q') {
        var clone = JSON.parse(JSON.stringify(questions[qi]));
        questions.splice(qi + 1, 0, clone);
        render();
      } else if (action === 'move-up' && qi > 0) {
        var tmp = questions[qi - 1];
        questions[qi - 1] = questions[qi];
        questions[qi] = tmp;
        render();
      } else if (action === 'move-down' && qi < questions.length - 1) {
        var tmp2 = questions[qi + 1];
        questions[qi + 1] = questions[qi];
        questions[qi] = tmp2;
        render();
      } else if (action === 'add-opt' && questions[qi].options.length < 6) {
        questions[qi].options.push('');
        render();
      } else if (action === 'del-opt' && questions[qi].options.length > 2) {
        var oi = parseInt(btn.getAttribute('data-oi'), 10);
        questions[qi].options.splice(oi, 1);
        if (questions[qi].correct >= questions[qi].options.length) {
          questions[qi].correct = 0;
        }
        render();
      }
    });

    if (applySecAllBtn) {
      applySecAllBtn.addEventListener('click', function () {
        var def = getDefaultSec();
        for (var i = 0; i < questions.length; i++) {
          questions[i].seconds = def;
        }
        render();
      });
    }

    var minInput = document.getElementById('dpi_quiz_timer_minutes');
    if (minInput) minInput.addEventListener('input', updateTotalBadge);

    if (addBtn) {
      addBtn.addEventListener('click', function () {
        questions.push({
          question: '',
          options: ['', '', '', ''],
          correct: 0,
          seconds: getDefaultSec(),
          explanation: ''
        });
        render();
      });
    }

    if (toggleJsonBtn && jsonDrawer && jsonArea) {
      toggleJsonBtn.addEventListener('click', function () {
        jsonDrawer.hidden = !jsonDrawer.hidden;
        if (!jsonDrawer.hidden) {
          jsonArea.value = JSON.stringify(questions, null, 2);
          if (jsonMsg) jsonMsg.textContent = '';
        }
      });
    }

    if (jsonExportBtn && jsonArea) {
      jsonExportBtn.addEventListener('click', function () {
        jsonArea.value = JSON.stringify(questions, null, 2);
        if (jsonMsg) {
          jsonMsg.style.color = '#0f766e';
          jsonMsg.textContent = 'Refreshed from builder.';
        }
      });
    }

    if (jsonApplyBtn && jsonArea) {
      jsonApplyBtn.addEventListener('click', function () {
        try {
          var data = JSON.parse(jsonArea.value);
          if (!Array.isArray(data)) throw new Error('JSON must be an array of questions.');
          questions = data.map(function (item) {
            var s = parseInt(item.seconds, 10);
            return {
              question: String(item.question || ''),
              options: Array.isArray(item.options) && item.options.length >= 2 ? item.options.map(String) : ['', '', '', ''],
              correct: typeof item.correct === 'number' ? item.correct : 0,
              seconds: isNaN(s) || s < 5 ? getDefaultSec() : Math.min(600, s),
              explanation: String(item.explanation || '')
            };
          });
          render();
          if (jsonMsg) {
            jsonMsg.style.color = '#15803d';
            jsonMsg.textContent = 'Imported ' + questions.length + ' question(s)! Total time: ' + fmtSec(computeSumSec());
          }
        } catch (err) {
          if (jsonMsg) {
            jsonMsg.style.color = '#b91c1c';
            jsonMsg.textContent = 'Invalid JSON: ' + err.message;
          }
        }
      });
    }

    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initQuizAdmin);
  } else {
    initQuizAdmin();
  }
})();
