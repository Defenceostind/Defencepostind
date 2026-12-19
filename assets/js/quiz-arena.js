(function () {
  'use strict';

  var STORAGE_KEY = 'dpi_quiz_history_v1';
  var TOKEN_KEY = 'dpi_quiz_client_token_v1';
  var LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatTime(totalSec) {
    var s = Math.max(0, Math.floor(totalSec));
    var h = Math.floor(s / 3600);
    var m = Math.floor((s % 3600) / 60);
    var r = s % 60;
    if (h > 0) {
      return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (r < 10 ? '0' : '') + r;
    }
    return (m < 10 ? '0' : '') + m + ':' + (r < 10 ? '0' : '') + r;
  }

  function shuffleArr(arr) {
    var copy = arr.slice();
    for (var i = copy.length - 1; i > 0; i--) {
      var j = Math.floor(Math.random() * (i + 1));
      var tmp = copy[i];
      copy[i] = copy[j];
      copy[j] = tmp;
    }
    return copy;
  }

  function loadHistory() {
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      return raw ? JSON.parse(raw) : {};
    } catch (e) {
      return {};
    }
  }

  function saveHistory(hist) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(hist));
    } catch (e) {}
  }

  function getClientToken() {
    try {
      var tok = localStorage.getItem(TOKEN_KEY);
      if (!tok) {
        tok = 'dpi_' + Math.random().toString(36).slice(2) + '_' + Date.now().toString(36);
        localStorage.setItem(TOKEN_KEY, tok);
      }
      return tok;
    } catch (e) {
      return 'dpi_anon_' + Date.now();
    }
  }

  function getRank(pct) {
    if (pct >= 90) return { title: 'Field Marshal / Air Chief Marshal', note: 'Outstanding strategic mastery.' };
    if (pct >= 75) return { title: 'Brigadier / Air Commodore', note: 'Strong operational command.' };
    if (pct >= 60) return { title: 'Major / Squadron Leader', note: 'Solid tactical readiness.' };
    if (pct >= 40) return { title: 'Lieutenant / Flying Officer', note: 'Good foundation — review missed briefings.' };
    return { title: 'Officer Cadet', note: 'Review the debrief explanations and retake to sharpen accuracy.' };
  }

  function iconSvg(name) {
    var svgs = {
      award: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>',
      clock: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
      list: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>',
      search: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
      sliders: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>',
      flag: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>',
      play: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>',
      shield: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
      trophy: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>'
    };
    return svgs[name] || '';
  }

  function getQuizSumSec(q) {
    if (typeof q.totalSeconds === 'number' && q.totalSeconds > 0 && q.timerMode === 'auto_sum') return q.totalSeconds;
    var def = q.timerPerQ || 30;
    var sum = 0;
    var qs = q.questions || [];
    for (var i = 0; i < qs.length; i++) {
      sum += (qs[i] && qs[i].seconds) ? parseInt(qs[i].seconds, 10) : def;
    }
    return sum;
  }

  function timerLabel(q) {
    if (q.timerMode === 'untimed') return 'Untimed';
    if (q.timerMode === 'auto_sum') return formatTime(getQuizSumSec(q)) + ' total';
    if (q.timerMode === 'per_question') {
      var qs = q.questions || [];
      var def = q.timerPerQ || 30;
      var minS = Infinity, maxS = 0;
      for (var i = 0; i < qs.length; i++) {
        var s = (qs[i] && qs[i].seconds) ? parseInt(qs[i].seconds, 10) : def;
        if (s < minS) minS = s;
        if (s > maxS) maxS = s;
      }
      var perLbl = (minS === maxS || !qs.length) ? (def + 's/Q') : (minS + '-' + maxS + 's/Q');
      return perLbl + ' (' + formatTime(getQuizSumSec(q)) + ')';
    }
    return q.timerMinutes + ' min';
  }

  function mountArena(root) {
    var config;
    try {
      config = JSON.parse(root.getAttribute('data-dpi-quiz-config') || '{}');
    } catch (e) {
      config = {};
    }

    var quizzes = Array.isArray(config.quizzes) ? config.quizzes : [];
    var categories = Array.isArray(config.categories) ? config.categories : [];
    var restUrl = (config.restUrl || '').replace(/\/+$/, '');
    var adminUrl = config.adminUrl || '';
    var singleMode = Boolean(config.singleMode);
    var currentUser = (config.currentUser && typeof config.currentUser === 'object')
      ? config.currentUser
      : { loggedIn: false, displayName: '', loginUrl: '', logoutUrl: '', googleReady: false, restNonce: '' };
    var serverOffsetSec = config.serverTime ? (config.serverTime - Math.floor(Date.now() / 1000)) : 0;

    function nowServerSec() {
      return Math.floor(Date.now() / 1000) + serverOffsetSec;
    }

    function getLiveStatus(q) {
      if (!q.live || !q.live.isLiveEvent) return 'none';
      var now = nowServerSec();
      if (q.live.startTs > 0 && now < q.live.startTs) return 'upcoming';
      if (q.live.endTs > 0 && now > q.live.endTs) return 'ended';
      return 'live';
    }

    var state = {
      view: 'lobby', // lobby | running | results
      selectedCat: 'all',
      selectedDiff: 'all',
      selectedSort: 'featured',
      search: '',
      page: 1,
      reviewFilter: 'all',
      activeQuiz: null,
      isOfficialLiveAttempt: false,
      livePlayer: null, // { name, city, email }
      liveSubmitRes: null, // { rank, leaderboard, error }
      questions: [],
      currentIndex: 0,
      answers: {},
      flagged: {},
      remainingSec: 0,
      elapsedSec: 0,
      timerId: null,
      lobbyTickId: null,
      autoSubmitted: false,
      copiedMsg: '',

      // Modals
      liveEntryQuiz: null,
      liveEntryErr: '',
      loginGateQuiz: null,
      lbModal: null, // { quizId, title, data, loading, error }
      lbPollId: null
    };

    function api(path, method, body) {
      if (!restUrl) return Promise.resolve({ error: 'Live API endpoint not configured.' });
      var opts = { method: method || 'GET', credentials: 'same-origin', cache: 'no-store', headers: {} };
      if (currentUser.restNonce) {
        opts.headers['X-WP-Nonce'] = currentUser.restNonce;
      }
      if (body) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
      return fetch(restUrl + path, opts).then(function (r) {
        return r.json().then(function (data) {
          data._status = r.status;
          return data;
        });
      }).catch(function () {
        return { error: 'Network error connecting to live server.' };
      });
    }

    function stopTimer() {
      if (state.timerId) {
        clearInterval(state.timerId);
        state.timerId = null;
      }
    }

    function stopLbPoll() {
      if (state.lbPollId) {
        clearInterval(state.lbPollId);
        state.lbPollId = null;
      }
    }

    function ensureLobbyCountdownTick() {
      if (state.lobbyTickId) return;
      state.lobbyTickId = setInterval(function () {
        if (state.view !== 'lobby') return;
        var nodes = root.querySelectorAll('[data-live-cd-ts]');
        var needRerender = false;
        var now = nowServerSec();
        for (var i = 0; i < nodes.length; i++) {
          var target = parseInt(nodes[i].getAttribute('data-live-cd-ts'), 10);
          var prefix = nodes[i].getAttribute('data-live-cd-prefix') || '';
          var diff = target - now;
          if (diff <= 0) {
            needRerender = true;
          } else {
            nodes[i].textContent = prefix + formatTime(diff);
          }
        }
        if (needRerender) render();
      }, 1000);
    }

    function prepareQuestions(quiz) {
      var list = (quiz.questions || []).map(function (item, origIdx) {
        var opts = (item.options || []).map(function (txt, idx) {
          return { text: txt, isCorrect: idx === item.correct };
        });
        if (quiz.shuffleOpts) {
          opts = shuffleArr(opts);
        }
        var newCorrect = 0;
        for (var i = 0; i < opts.length; i++) {
          if (opts[i].isCorrect) {
            newCorrect = i;
            break;
          }
        }
        return {
          origIndex: origIdx,
          question: item.question,
          options: opts.map(function (o) { return o.text; }),
          correct: newCorrect,
          seconds: (item.seconds && parseInt(item.seconds, 10) >= 5) ? parseInt(item.seconds, 10) : (quiz.timerPerQ || 30),
          explanation: item.explanation || ''
        };
      });
      return quiz.shuffleQ ? shuffleArr(list) : list;
    }

    function startQuiz(quiz, officialPlayer) {
      stopTimer();
      stopLbPoll();
      state.activeQuiz = quiz;
      state.isOfficialLiveAttempt = Boolean(officialPlayer);
      state.livePlayer = officialPlayer || null;
      state.liveSubmitRes = null;
      state.liveEntryQuiz = null;
      state.questions = prepareQuestions(quiz);
      state.currentIndex = 0;
      state.answers = {};
      state.flagged = {};
      state.elapsedSec = 0;
      state.autoSubmitted = false;
      state.reviewFilter = 'all';
      state.copiedMsg = '';
      state.view = 'running';

      if (quiz.timerMode === 'auto_sum') {
        var totalS = 0;
        for (var qi = 0; qi < state.questions.length; qi++) {
          totalS += state.questions[qi].seconds || quiz.timerPerQ || 30;
        }
        state.remainingSec = totalS || 60;
      } else if (quiz.timerMode === 'total') {
        state.remainingSec = (quiz.timerMinutes || 5) * 60;
      } else if (quiz.timerMode === 'per_question') {
        state.remainingSec = (state.questions[0] && state.questions[0].seconds) ? state.questions[0].seconds : (quiz.timerPerQ || 30);
      } else {
        state.remainingSec = 0;
      }

      startTick();
      render();
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function startTick() {
      stopTimer();
      state.timerId = setInterval(function () {
        if (state.view !== 'running' || !state.activeQuiz) {
          stopTimer();
          return;
        }
        state.elapsedSec += 1;

        if (state.activeQuiz.timerMode === 'total' || state.activeQuiz.timerMode === 'auto_sum') {
          state.remainingSec -= 1;
          updateTimerDom();
          if (state.remainingSec <= 0) {
            state.autoSubmitted = true;
            finishQuiz();
          }
        } else if (state.activeQuiz.timerMode === 'per_question') {
          state.remainingSec -= 1;
          updateTimerDom();
          if (state.remainingSec <= 0) {
            if (state.currentIndex < state.questions.length - 1) {
              state.currentIndex += 1;
              state.remainingSec = (state.questions[state.currentIndex] && state.questions[state.currentIndex].seconds)
                ? state.questions[state.currentIndex].seconds
                : (state.activeQuiz.timerPerQ || 30);
              render();
            } else {
              state.autoSubmitted = true;
              finishQuiz();
            }
          }
        } else {
          updateTimerDom();
        }
      }, 1000);
    }

    function updateTimerDom() {
      var el = root.querySelector('[data-dpi-timer]');
      if (!el || !state.activeQuiz) return;
      var textEl = el.querySelector('[data-dpi-timer-text]');
      if (state.activeQuiz.timerMode === 'untimed') {
        if (textEl) textEl.textContent = formatTime(state.elapsedSec);
        return;
      }
      if (textEl) textEl.textContent = formatTime(state.remainingSec);
      el.classList.remove('is-warn', 'is-danger');
      var warnThresh = state.activeQuiz.timerMode === 'per_question' ? 12 : 60;
      var dangerThresh = state.activeQuiz.timerMode === 'per_question' ? 6 : 20;
      if (state.remainingSec <= dangerThresh) el.classList.add('is-danger');
      else if (state.remainingSec <= warnThresh) el.classList.add('is-warn');
    }

    function computeScore() {
      var total = state.questions.length;
      var correct = 0;
      var wrong = 0;
      var skipped = 0;
      for (var i = 0; i < total; i++) {
        if (typeof state.answers[i] !== 'number') skipped++;
        else if (state.answers[i] === state.questions[i].correct) correct++;
        else wrong++;
      }
      var pct = total > 0 ? Math.round((correct / total) * 100) : 0;
      return { total: total, correct: correct, wrong: wrong, skipped: skipped, pct: pct };
    }

    function finishQuiz() {
      stopTimer();
      state.view = 'results';
      var stats = computeScore();

      if (state.activeQuiz && state.activeQuiz.id) {
        var hist = loadHistory();
        var key = String(state.activeQuiz.id);
        var prev = hist[key];
        if (!prev || stats.pct > prev.bestPct) {
          hist[key] = {
            bestPct: stats.pct,
            correct: stats.correct,
            total: stats.total,
            date: new Date().toISOString().slice(0, 10)
          };
          saveHistory(hist);
        }
      }

      if (state.activeQuiz && state.activeQuiz.id && restUrl) {
        if (state.isOfficialLiveAttempt && state.livePlayer) {
          submitScoreToBoard(state.livePlayer.name, state.livePlayer.city, state.livePlayer.email);
        } else {
          // Regular quiz: always load & display the quiz leaderboard on results screen!
          state.liveSubmitRes = { loading: true, canPost: true, posted: false };
          render();
          api('/leaderboard/' + state.activeQuiz.id).then(function (lb) {
            if (state.view !== 'results' || !state.activeQuiz) return;
            state.liveSubmitRes = {
              loading: false,
              canPost: true,
              posted: false,
              leaderboard: lb.error ? null : { totalParticipants: lb.totalParticipants, entries: lb.entries },
              error: lb.error || ''
            };
            render();
          });
        }
      } else {
        render();
      }
      root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function submitScoreToBoard(name, city, email) {
      if (!state.activeQuiz || !restUrl) return;
      var answersPayload = {};
      for (var i = 0; i < state.questions.length; i++) {
        var q = state.questions[i];
        var chosenIdx = state.answers[i];
        if (typeof chosenIdx === 'number' && q.options[chosenIdx] !== undefined) {
          answersPayload[q.origIndex] = q.options[chosenIdx];
        }
      }
      state.liveSubmitRes = { loading: true, canPost: false, posted: false };
      render();
      api('/submit', 'POST', {
        quizId: state.activeQuiz.id,
        playerName: name,
        playerCity: city || '',
        playerEmail: email || '',
        clientToken: getClientToken(),
        elapsedSec: Math.max(1, state.elapsedSec),
        answers: answersPayload
      }).then(function (res) {
        state.liveSubmitRes = res;
        state.liveSubmitRes.posted = !res.error;
        state.liveSubmitRes.canPost = Boolean(res.error && !res.alreadySent);
        render();
        stopLbPoll();
        state.lbPollId = setInterval(function () {
          if (state.view !== 'results' || !state.activeQuiz) {
            stopLbPoll();
            return;
          }
          api('/leaderboard/' + state.activeQuiz.id).then(function (lb) {
            if (!lb.error && state.liveSubmitRes) {
              state.liveSubmitRes.leaderboard = {
                totalParticipants: lb.totalParticipants,
                entries: lb.entries
              };
              render();
            }
          });
        }, 6000);
      });
    }

    function openLeaderboardModal(quiz) {
      stopLbPoll();
      state.lbModal = { quizId: quiz.id, title: quiz.title, loading: true, data: null, error: '' };
      render();
      function fetchLb() {
        api('/leaderboard/' + quiz.id).then(function (res) {
          if (!state.lbModal || state.lbModal.quizId !== quiz.id) return;
          state.lbModal.loading = false;
          if (res.error) state.lbModal.error = res.error;
          else state.lbModal.data = res;
          render();
        });
      }
      fetchLb();
      state.lbPollId = setInterval(function () {
        if (!state.lbModal) { stopLbPoll(); return; }
        fetchLb();
      }, 5000);
    }

    function renderLeaderboardTable(entries, myAttemptId) {
      if (!entries || !entries.length) {
        return '<div class="dpi-qa-empty" style="padding:1.25rem;">No official scores submitted yet. Be the first on the board!</div>';
      }
      return (
        '<div style="overflow-x:auto;"><table class="dpi-qa-lb-table">' +
        '<thead><tr><th>Rank</th><th>Callsign / Name</th><th>City</th><th>Score</th><th>Time</th></tr></thead><tbody>' +
        entries.map(function (e) {
          var isMe = myAttemptId && e.id === myAttemptId;
          var medal = e.rank === 1 ? '&#129351; ' : e.rank === 2 ? '&#129352; ' : e.rank === 3 ? '&#129353; ' : '';
          var verBadge = e.verified ? ' <span class="dpi-qa-verified-tag" title="Verified Account">&#10003; Verified</span>' : '';
          return (
            '<tr class="' + (isMe ? 'dpi-qa-lb-row-me' : '') + '">' +
            '<td><strong>' + medal + '#' + e.rank + '</strong></td>' +
            '<td>' + esc(e.name) + verBadge + (isMe ? ' <span class="dpi-qa-pill dpi-qa-pill-cat" style="margin-left:4px;">You</span>' : '') + '</td>' +
            '<td>' + esc(e.city || '—') + '</td>' +
            '<td><strong>' + e.score + '/' + e.total + '</strong> (' + e.percent + '%)</td>' +
            '<td>' + formatTime(e.elapsedSec) + '</td>' +
            '</tr>'
          );
        }).join('') +
        '</tbody></table></div>'
      );
    }

    function googleSvgInline() {
      return '<svg class="dpi-google-svg" width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">' +
        '<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>' +
        '<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>' +
        '<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>' +
        '<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>' +
        '</svg>';
    }

    function renderModalsHtml() {
      var html = '';
      if (state.loginGateQuiz) {
        var gq = state.loginGateQuiz;
        var loginHref = currentUser.loginUrl || '/wp-login.php';
        html +=
          '<div class="dpi-qa-modal-backdrop" data-action="close-modals">' +
          '<div class="dpi-qa-modal" data-stop-prop="1">' +
          '<div class="dpi-qa-modal-head">' +
          '<div><span class="dpi-qa-pill dpi-qa-pill-lock">Verified Entry Required</span>' +
          '<h3>' + esc(gq.title) + '</h3></div>' +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="close-modals">&times;</button>' +
          '</div>' +
          '<p style="font-size:0.84rem;color:var(--qa-muted);margin:0 0 1.1rem;">This contest requires a verified account so every participant gets one fair, verified leaderboard rank.</p>' +
          '<div style="display:flex;flex-direction:column;gap:0.65rem;align-items:stretch;">' +
          (currentUser.googleReady
            ? '<a href="' + esc(loginHref) + '" class="dpi-google-btn" style="justify-content:center;" data-plugin="nsl" data-action="connect" data-provider="google">' + googleSvgInline() + '<span>Continue with Google</span></a>'
            : '<a href="' + esc(loginHref) + '" class="dpi-qa-btn dpi-qa-btn-primary" style="justify-content:center;text-decoration:none;">Sign In to Enter Quiz</a>') +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="close-modals">Maybe Later</button>' +
          '</div></div></div>';
      }

      if (state.liveEntryQuiz) {
        var q = state.liveEntryQuiz;
        var prefillName = currentUser.loggedIn ? currentUser.displayName : '';
        html +=
          '<div class="dpi-qa-modal-backdrop" data-action="close-modals">' +
          '<div class="dpi-qa-modal" data-stop-prop="1">' +
          '<div class="dpi-qa-modal-head">' +
          '<div><span class="dpi-qa-pill dpi-qa-pill-live"><span class="dpi-qa-live-dot" style="background:#fff;width:7px;height:7px;"></span> Official Live Contest</span>' +
          '<h3>' + esc(q.title) + '</h3></div>' +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="close-modals">&times;</button>' +
          '</div>' +
          (state.liveEntryErr ? '<div class="dpi-qa-err">' + esc(state.liveEntryErr) + '</div>' : '') +
          (currentUser.loggedIn
            ? '<p style="font-size:0.8rem;color:var(--qa-success);font-weight:700;margin:0 0 0.75rem;">&#10003; Signed in as ' + esc(currentUser.displayName) + ' — your leaderboard entry will carry a Verified badge.</p>'
            : '<p style="font-size:0.82rem;color:var(--qa-muted);margin:0 0 0.85rem;">Enter your callsign/name to appear on the official live leaderboard. Timer starts immediately when you click Begin.</p>' +
              (currentUser.googleReady && currentUser.loginUrl
                ? '<div style="margin-bottom:0.85rem;"><a href="' + esc(currentUser.loginUrl) + '" class="dpi-google-btn" style="width:100%;justify-content:center;" data-plugin="nsl" data-action="connect" data-provider="google">' + googleSvgInline() + '<span>Sign in with Google for Verified Badge</span></a></div>'
                : '')) +
          '<div class="dpi-qa-field"><label for="dpi-le-name">Your Name / Callsign *</label><input type="text" id="dpi-le-name" value="' + esc(prefillName) + '" placeholder="e.g., Vikram / WingCmdr_IN" required></div>' +
          '<div class="dpi-qa-field"><label for="dpi-le-city">City / State (optional)</label><input type="text" id="dpi-le-city" placeholder="e.g., Bengaluru, Pune, Delhi"></div>' +
          (!currentUser.loggedIn ? '<div class="dpi-qa-field"><label for="dpi-le-email">Email (optional — kept private, not shown on board)</label><input type="email" id="dpi-le-email" placeholder="you@example.com"></div>' : '') +
          '<div style="display:flex;justify-content:flex-end;gap:0.6rem;margin-top:1.1rem;">' +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="close-modals">Cancel</button>' +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="confirm-live-start">' + iconSvg('play') + ' Begin Official Timed Quiz</button>' +
          '</div></div></div>';
      }

      if (state.lbModal) {
        var m = state.lbModal;
        html +=
          '<div class="dpi-qa-modal-backdrop" data-action="close-modals">' +
          '<div class="dpi-qa-modal dpi-qa-modal-lg" data-stop-prop="1">' +
          '<div class="dpi-qa-modal-head">' +
          '<div><span class="dpi-qa-pill dpi-qa-pill-cat">' + iconSvg('trophy') + ' Leaderboard</span>' +
          '<h3>' + esc(m.title) + '</h3></div>' +
          '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="close-modals">&times;</button>' +
          '</div>' +
          (m.loading ? '<p style="text-align:center;padding:1.5rem;">Loading standings...</p>' :
            m.error ? '<div class="dpi-qa-err">' + esc(m.error) + '</div>' :
              '<p style="font-size:0.8rem;color:var(--qa-subtle);margin:0 0 0.8rem;">Total participants: <strong>' + (m.data ? m.data.totalParticipants : 0) + '</strong> &bull; Ranked by highest score, then fastest time.</p>' +
              renderLeaderboardTable(m.data ? m.data.entries : [], 0)) +
          '</div></div>';
      }
      return html;
    }

    function renderLobby() {
      ensureLobbyCountdownTick();
      var hist = loadHistory();
      var totalQuestions = quizzes.reduce(function (acc, q) { return acc + (q.questions ? q.questions.length : 0); }, 0);
      var liveCount = quizzes.filter(function (q) { return getLiveStatus(q) === 'live'; }).length;
      var upcomingCount = quizzes.filter(function (q) { return getLiveStatus(q) === 'upcoming'; }).length;
      var diffSet = {};
      quizzes.forEach(function (q) { if (q.difficulty) diffSet[q.difficulty] = true; });
      var diffs = Object.keys(diffSet);

      var filtered = quizzes.filter(function (q) {
        if (state.selectedCat === '__live__') {
          if (!q.live || !q.live.isLiveEvent) return false;
        } else if (state.selectedCat !== 'all' && q.categorySlug !== state.selectedCat) {
          return false;
        }
        if (state.selectedDiff !== 'all' && q.difficulty !== state.selectedDiff) return false;
        if (state.search) {
          var s = state.search.toLowerCase();
          var hay = (q.title + ' ' + q.summary + ' ' + q.categoryName + ' ' + q.difficulty).toLowerCase();
          if (hay.indexOf(s) === -1) return false;
        }
        return true;
      }).sort(function (a, b) {
        if (state.selectedSort === 'newest') {
          var na = a.createdTs || 0;
          var nb = b.createdTs || 0;
          if (na !== nb) return nb - na;
          return (b.id || 0) - (a.id || 0);
        }
        if (state.selectedSort === 'questions') {
          var qa = a.questions ? a.questions.length : 0;
          var qb = b.questions ? b.questions.length : 0;
          if (qa !== qb) return qb - qa;
          return (b.id || 0) - (a.id || 0);
        }
        if (state.selectedSort === 'quickest') {
          var durA = (a.timerMode === 'total' && a.timerTotal) ? a.timerTotal : (getQuizSumSec(a) || ((a.questions ? a.questions.length : 0) * 30));
          var durB = (b.timerMode === 'total' && b.timerTotal) ? b.timerTotal : (getQuizSumSec(b) || ((b.questions ? b.questions.length : 0) * 30));
          if (durA !== durB) return durA - durB;
          return (b.id || 0) - (a.id || 0);
        }
        function tier(q) {
          var st = getLiveStatus(q);
          if (st === 'live') return 0;
          if (st === 'upcoming') return 1;
          return 2;
        }
        var ta = tier(a);
        var tb = tier(b);
        if (ta !== tb) return ta - tb;
        if (ta === 1) {
          var sa = (a.live && a.live.startTs) ? a.live.startTs : 0;
          var sb = (b.live && b.live.startTs) ? b.live.startTs : 0;
          if (sa !== sb) return sa - sb;
        }
        var ca = a.createdTs || 0;
        var cb = b.createdTs || 0;
        if (ca !== cb) return cb - ca;
        return (b.id || 0) - (a.id || 0);
      });

      var liveEventsTotal = quizzes.filter(function (q) { return q.live && q.live.isLiveEvent; }).length;

      var selectedTopicLabel = 'All Topics (' + quizzes.length + ')';
      if (state.selectedCat === '__live__') {
        selectedTopicLabel = 'Live Contests (' + liveEventsTotal + ')';
      } else if (state.selectedCat !== 'all') {
        for (var ci = 0; ci < categories.length; ci++) {
          if (categories[ci].slug === state.selectedCat) {
            selectedTopicLabel = categories[ci].name + ' (' + categories[ci].count + ')';
            break;
          }
        }
      }

      var sortOptions = [
        { key: 'featured', label: 'Live & Featured' },
        { key: 'newest', label: 'Newest First' },
        { key: 'questions', label: 'Most Questions' },
        { key: 'quickest', label: 'Quickest Drill' }
      ];
      var selectedSortLabel = 'Live & Featured';
      for (var si = 0; si < sortOptions.length; si++) {
        if (sortOptions[si].key === state.selectedSort) {
          selectedSortLabel = sortOptions[si].label;
          break;
        }
      }

      var hasActiveFilters = state.selectedCat !== 'all' || state.selectedDiff !== 'all' || state.selectedSort !== 'featured' || !!state.search;
      var chevSvg = '<svg class="dpi-qa-dd-chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>';

      var topicMenuItems =
        '<button type="button" role="option" aria-selected="' + (state.selectedCat === 'all' ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (state.selectedCat === 'all' ? ' is-active' : '') + '" data-cat="all"><span>All Topics</span><span class="dpi-qa-dd-cnt">(' + quizzes.length + ')</span></button>' +
        (liveEventsTotal > 0
          ? '<button type="button" role="option" aria-selected="' + (state.selectedCat === '__live__' ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (state.selectedCat === '__live__' ? ' is-active' : '') + '" data-cat="__live__"><span>Live Contests</span><span class="dpi-qa-dd-cnt">(' + liveEventsTotal + ')</span></button>'
          : '') +
        categories.map(function (c) {
          var act = state.selectedCat === c.slug;
          return '<button type="button" role="option" aria-selected="' + (act ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (act ? ' is-active' : '') + '" data-cat="' + esc(c.slug) + '"><span>' + esc(c.name) + '</span><span class="dpi-qa-dd-cnt">(' + c.count + ')</span></button>';
        }).join('');

      var diffMenuItems =
        '<button type="button" role="option" aria-selected="' + (state.selectedDiff === 'all' ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (state.selectedDiff === 'all' ? ' is-active' : '') + '" data-action="diff-pick" data-diff="all"><span>All Difficulties</span></button>' +
        diffs.map(function (d) {
          var act = state.selectedDiff === d;
          return '<button type="button" role="option" aria-selected="' + (act ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (act ? ' is-active' : '') + '" data-action="diff-pick" data-diff="' + esc(d) + '"><span>' + esc(d) + '</span></button>';
        }).join('');

      var sortMenuItems = sortOptions.map(function (so) {
        var act = state.selectedSort === so.key;
        return '<button type="button" role="option" aria-selected="' + (act ? 'true' : 'false') + '" class="dpi-qa-dd-item' + (act ? ' is-active' : '') + '" data-action="sort-pick" data-sort="' + esc(so.key) + '"><span>' + esc(so.label) + '</span></button>';
      }).join('');

      var headerCardHtml = singleMode
        ? ''
        : '<div class="dpi-qa-controls dpi-qa-unified-card">' +
          '<div class="dpi-qa-hero-grid">' +
          '<div class="dpi-qa-title-row">' +
          '<h1>Quiz Arena</h1>' +
          (hasActiveFilters ? '<button type="button" class="dpi-qa-reset-btn" data-action="reset-filters">&times; Reset Filters</button>' : '') +
          '</div>' +
          '<div class="dpi-qa-stats">' +
          '<div class="dpi-qa-stat"><span class="dpi-qa-stat-val">' + liveCount + '</span><span class="dpi-qa-stat-lbl">Live</span></div>' +
          '<div class="dpi-qa-stat"><span class="dpi-qa-stat-val">' + upcomingCount + '</span><span class="dpi-qa-stat-lbl">Upcoming</span></div>' +
          '<div class="dpi-qa-stat"><span class="dpi-qa-stat-val">' + quizzes.length + '</span><span class="dpi-qa-stat-lbl">Quizzes</span></div>' +
          '</div>' +
          '</div>' +
          '<div class="dpi-qa-filters-bar">' +
          '<div class="dpi-qa-filter-col">' +
          '<span class="dpi-qa-filter-label"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg><span>Topic</span></span>' +
          '<details class="dpi-qa-dd" data-qa-dd>' +
          '<summary class="dpi-qa-dd-btn" aria-label="Filter by Topic"><span class="dpi-qa-dd-label">' + esc(selectedTopicLabel) + '</span>' + chevSvg + '</summary>' +
          '<div class="dpi-qa-dd-menu" role="listbox" aria-label="Topic Filter">' + topicMenuItems + '</div>' +
          '</details>' +
          '</div>' +
          '<div class="dpi-qa-filter-col">' +
          '<span class="dpi-qa-filter-label"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 20h.01"/><path d="M7 20v-4"/><path d="M12 20v-8"/><path d="M17 20V8"/><path d="M22 4v16"/></svg><span>Difficulty</span></span>' +
          '<details class="dpi-qa-dd" data-qa-dd>' +
          '<summary class="dpi-qa-dd-btn" aria-label="Filter by Difficulty"><span class="dpi-qa-dd-label">' + esc(state.selectedDiff === 'all' ? 'All Difficulties' : state.selectedDiff) + '</span>' + chevSvg + '</summary>' +
          '<div class="dpi-qa-dd-menu" role="listbox" aria-label="Difficulty Filter">' + diffMenuItems + '</div>' +
          '</details>' +
          '</div>' +
          '<div class="dpi-qa-filter-col">' +
          '<span class="dpi-qa-filter-label"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="14" y2="12"/><line x1="4" y1="18" x2="9" y2="18"/></svg><span>Sort By</span></span>' +
          '<details class="dpi-qa-dd" data-qa-dd>' +
          '<summary class="dpi-qa-dd-btn" aria-label="Sort Quizzes"><span class="dpi-qa-dd-label">' + esc(selectedSortLabel) + '</span>' + chevSvg + '</summary>' +
          '<div class="dpi-qa-dd-menu" role="listbox" aria-label="Sort Order">' + sortMenuItems + '</div>' +
          '</details>' +
          '</div>' +
          '<div class="dpi-qa-filter-col">' +
          '<label class="dpi-qa-filter-label"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><span>Search Quizzes</span></label>' +
          '<div class="dpi-qa-search dpi-qa-search-bar"><span class="dpi-qa-search-ico">' + iconSvg('search') + '</span>' +
          '<input type="search" placeholder="Filter by topic, exam..." value="' + esc(state.search) + '" data-action="search">' +
          '</div>' +
          '</div>' +
          '</div>' +
          '</div>';

      var PER_PAGE = 6;
      var totalFiltered = filtered.length;
      var totalPages = Math.max(1, Math.ceil(totalFiltered / PER_PAGE));
      if (state.page > totalPages) state.page = totalPages;
      if (state.page < 1) state.page = 1;
      var startIdx = (state.page - 1) * PER_PAGE;
      var pageItems = filtered.slice(startIdx, startIdx + PER_PAGE);
      var endIdx = Math.min(totalFiltered, startIdx + pageItems.length);

      var cardsHtml = '';
      if (!totalFiltered) {
        cardsHtml =
          '<div class="dpi-qa-empty">' +
          '<p style="font-weight:700;font-size:0.98rem;margin:0 0 0.4rem;">' + (quizzes.length ? 'No quizzes match your filter.' : 'No Defence Quizzes published yet.') + '</p>' +
          '<p style="font-size:0.82rem;margin:0;">' + (quizzes.length ? 'Switch back to All Topics or clear search.' : 'Create your first quiz in WordPress Admin &rarr; Defence Quizzes &rarr; Add New Quiz.') + '</p>' +
          (adminUrl && !quizzes.length ? '<div style="margin-top:1rem;"><a class="dpi-qa-btn dpi-qa-btn-primary" href="' + esc(adminUrl) + '">+ Create First Quiz in WP Admin</a></div>' : '') +
          '</div>';
      } else {
        var now = nowServerSec();
        cardsHtml = pageItems.map(function (q) {
          var best = hist[String(q.id)];
          var lStatus = getLiveStatus(q);
          var liveBadge = '';
          var liveCountdown = '';
          var footRight = '';

          if (lStatus === 'live') {
            liveBadge = '<span class="dpi-qa-pill dpi-qa-pill-live"><span class="dpi-qa-live-dot" style="background:#fff;width:6px;height:6px;"></span> LIVE NOW</span>';
            if (q.live.endTs > now) {
              liveCountdown = '<div class="dpi-qa-live-countdown">' + iconSvg('clock') + ' <span data-live-cd-ts="' + q.live.endTs + '" data-live-cd-prefix="Live window ends in ">Live window ends in ' + formatTime(q.live.endTs - now) + '</span></div>';
            }
            footRight =
              '<div style="display:flex;gap:0.4rem;flex-wrap:wrap;">' +
              '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" style="padding:0.48rem 0.7rem;" data-action="open-lb" data-id="' + q.id + '">' + iconSvg('trophy') + '</button>' +
              '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="enter-live" data-id="' + q.id + '">' + iconSvg('play') + ' Enter Live</button>' +
              '</div>';
          } else if (lStatus === 'upcoming') {
            liveBadge = '<span class="dpi-qa-pill dpi-qa-pill-upcoming">UPCOMING LIVE</span>';
            liveCountdown = '<div class="dpi-qa-live-countdown">' + iconSvg('clock') + ' <span data-live-cd-ts="' + q.live.startTs + '" data-live-cd-prefix="Starts in ">Starts in ' + formatTime(q.live.startTs - now) + '</span></div>';
            footRight = '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" disabled>Opens Soon</button>';
          } else if (lStatus === 'ended') {
            liveBadge = '<span class="dpi-qa-pill dpi-qa-pill-ended">LIVE ENDED</span>';
            footRight =
              '<div style="display:flex;gap:0.4rem;flex-wrap:wrap;">' +
              '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" data-action="open-lb" data-id="' + q.id + '">' + iconSvg('trophy') + ' Board</button>' +
              (q.live.allowReplay ? '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="start-quiz" data-id="' + q.id + '">Practice</button>' : '') +
              '</div>';
          } else {
            footRight =
              '<div style="display:flex;gap:0.4rem;flex-wrap:wrap;">' +
              (restUrl ? '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" style="padding:0.48rem 0.7rem;" title="View Leaderboard" data-action="open-lb" data-id="' + q.id + '">' + iconSvg('trophy') + '</button>' : '') +
              '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="start-quiz" data-id="' + q.id + '">' + iconSvg('play') + ' Start Quiz</button>' +
              '</div>';
          }

          return (
            '<article class="dpi-qa-card">' +
            '<div>' +
            '<div class="dpi-qa-card-top">' +
            '<span class="dpi-qa-pill dpi-qa-pill-cat">' + esc(q.categoryName) + '</span>' +
            '<div style="display:flex;gap:0.35rem;flex-wrap:wrap;">' +
            liveBadge +
            (q.requireLogin ? '<span class="dpi-qa-pill dpi-qa-pill-lock" title="Requires Google / Account Sign-In">&#128274; Verified</span>' : '') +
            (q.badge && !liveBadge ? '<span class="dpi-qa-pill dpi-qa-pill-badge">' + esc(q.badge) + '</span>' : '') +
            '<span class="dpi-qa-pill dpi-qa-pill-diff">' + esc(q.difficulty) + '</span>' +
            '</div>' +
            '</div>' +
            liveCountdown +
            '<h3>' + esc(q.title) + '</h3>' +
            (q.summary ? '<p class="dpi-qa-card-summary">' + esc(q.summary) + '</p>' : '') +
            '</div>' +
            '<div>' +
            '<div class="dpi-qa-card-meta">' +
            '<span class="dpi-qa-meta-item">' + iconSvg('list') + ' ' + q.questions.length + ' Qs</span>' +
            '<span class="dpi-qa-meta-item">' + iconSvg('clock') + ' ' + esc(timerLabel(q)) + '</span>' +
            '<span class="dpi-qa-meta-item">' + iconSvg('shield') + ' ' + (q.revealMode === 'exam' ? 'Exam Mode' : 'Instant Mode') + '</span>' +
            '</div>' +
            '<div class="dpi-qa-card-foot">' +
            '<span class="dpi-qa-best">' + (best ? 'Best: ' + best.bestPct + '% (' + best.correct + '/' + best.total + ')' : 'Pass: ' + q.passPercent + '%') + '</span>' +
            footRight +
            '</div>' +
            '</div>' +
            '</article>'
          );
        }).join('');
      }

      var paginationHtml = '';
      if (totalPages > 1) {
        var pageBtns = '';
        if (state.page > 1) {
          pageBtns += '<button type="button" class="dpi-qa-page-btn" data-page="' + (state.page - 1) + '">&larr; Prev</button>';
        }
        for (var p = 1; p <= totalPages; p++) {
          pageBtns += '<button type="button" class="dpi-qa-page-btn' + (p === state.page ? ' is-current' : '') + '" data-page="' + p + '">' + p + '</button>';
        }
        if (state.page < totalPages) {
          pageBtns += '<button type="button" class="dpi-qa-page-btn" data-page="' + (state.page + 1) + '">Next &rarr;</button>';
        }
        paginationHtml =
          '<div class="dpi-qa-pagination">' +
          '<div class="dpi-qa-page-info">Showing <strong>' + (startIdx + 1) + '</strong>&ndash;<strong>' + endIdx + '</strong> of <strong>' + totalFiltered + '</strong> defence quizzes</div>' +
          '<nav aria-label="Quizzes pagination" class="dpi-qa-page-nav">' + pageBtns + '</nav>' +
          '</div>';
      }

      root.innerHTML = headerCardHtml + '<div class="dpi-qa-grid">' + cardsHtml + '</div>' + paginationHtml + renderModalsHtml();
    }

    function renderRunner() {
      var quiz = state.activeQuiz;
      var q = state.questions[state.currentIndex];
      var total = state.questions.length;
      var answeredCount = Object.keys(state.answers).length;
      var userChoice = state.answers[state.currentIndex];
      var hasAnswered = typeof userChoice === 'number';
      var showInstant = quiz.revealMode === 'instant' && hasAnswered;
      var pctProgress = Math.round(((state.currentIndex + 1) / total) * 100);

      var timerValue = quiz.timerMode === 'untimed' ? formatTime(state.elapsedSec) : formatTime(state.remainingSec);
      var timerTitle = quiz.timerMode === 'untimed' ? 'Elapsed Time' : quiz.timerMode === 'per_question' ? 'Question Timer' : 'Time Remaining';
      var timerWarnClass = '';
      if (quiz.timerMode !== 'untimed') {
        var warnT = quiz.timerMode === 'per_question' ? 12 : 60;
        var dangerT = quiz.timerMode === 'per_question' ? 6 : 20;
        if (state.remainingSec <= dangerT) timerWarnClass = ' is-danger';
        else if (state.remainingSec <= warnT) timerWarnClass = ' is-warn';
      }

      var navPills = state.questions.map(function (_, idx) {
        var cls = ['dpi-qa-nav-pill'];
        if (idx === state.currentIndex) cls.push('is-current');
        if (state.flagged[idx]) cls.push('is-flagged');
        if (typeof state.answers[idx] === 'number') {
          if (quiz.revealMode === 'instant') {
            cls.push(state.answers[idx] === state.questions[idx].correct ? 'is-correct-pill' : 'is-wrong-pill');
          } else {
            cls.push('is-answered');
          }
        }
        var disabledAttr = quiz.timerMode === 'per_question' ? ' disabled' : '';
        return '<button type="button" class="' + cls.join(' ') + '" data-action="jump" data-idx="' + idx + '"' + disabledAttr + '>' + (idx + 1) + '</button>';
      }).join('');

      var optionsHtml = q.options.map(function (optText, oi) {
        var cls = ['dpi-qa-option'];
        if (showInstant) {
          if (oi === q.correct) cls.push('is-correct');
          else if (oi === userChoice) cls.push('is-wrong');
        } else if (oi === userChoice) {
          cls.push('is-selected');
        }
        return (
          '<button type="button" class="' + cls.join(' ') + '" data-action="answer" data-oi="' + oi + '"' + (showInstant ? ' disabled' : '') + '>' +
          '<span class="dpi-qa-option-key">' + (LETTERS[oi] || oi + 1) + '</span>' +
          '<span>' + esc(optText) + '</span>' +
          '</button>'
        );
      }).join('');

      var expHtml = '';
      if (showInstant) {
        var isRight = userChoice === q.correct;
        expHtml =
          '<div class="dpi-qa-explanation ' + (isRight ? 'is-right' : 'is-wrong') + '">' +
          '<strong>' + (isRight ? 'Correct!' : 'Incorrect — Correct Answer: ' + (LETTERS[q.correct] || '') + ') ' + esc(q.options[q.correct])) + '</strong>' +
          (q.explanation ? '<div>' + esc(q.explanation) + '</div>' : '') +
          '</div>';
      }

      var isLast = state.currentIndex === total - 1;
      var flagActive = Boolean(state.flagged[state.currentIndex]);

      root.innerHTML =
        '<div class="dpi-qa-runner">' +
        '<div class="dpi-qa-hud">' +
        '<div class="dpi-qa-hud-row">' +
        '<div class="dpi-qa-hud-title">' +
        '<div style="display:flex;gap:0.4rem;flex-wrap:wrap;align-items:center;">' +
        (state.isOfficialLiveAttempt ? '<span class="dpi-qa-pill dpi-qa-pill-live">OFFICIAL LIVE CONTEST</span>' : '') +
        '<span class="dpi-qa-pill dpi-qa-pill-cat">' + esc(quiz.categoryName) + '</span>' +
        '<span class="dpi-qa-pill dpi-qa-pill-diff">' + esc(quiz.difficulty) + '</span>' +
        '</div>' +
        '<h2>' + esc(quiz.title) + '</h2>' +
        '</div>' +
        '<div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">' +
        '<div class="dpi-qa-timer' + timerWarnClass + '" data-dpi-timer title="' + esc(timerTitle) + '">' +
        iconSvg('clock') + ' <span data-dpi-timer-text>' + timerValue + '</span>' +
        '</div>' +
        '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="exit">Exit</button>' +
        '</div>' +
        '</div>' +
        '<div class="dpi-qa-progress-wrap">' +
        '<div class="dpi-qa-progress-meta"><span>Question ' + (state.currentIndex + 1) + ' of ' + total + '</span><span>' + answeredCount + ' / ' + total + ' answered</span></div>' +
        '<div class="dpi-qa-progress-track"><div class="dpi-qa-progress-fill" style="width:' + pctProgress + '%"></div></div>' +
        '</div>' +
        '<div class="dpi-qa-nav-pills">' + navPills + '</div>' +
        '</div>' +

        '<div class="dpi-qa-qbox">' +
        '<div class="dpi-qa-qhead">' +
        '<span class="dpi-qa-qnum">Dispatch Question ' + (state.currentIndex + 1) + ' / ' + total + '</span>' +
        '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" style="padding:0.32rem 0.65rem;font-size:0.74rem;' + (flagActive ? 'border-color:#f59e0b;color:#d97706;' : '') + '" data-action="flag">' + iconSvg('flag') + ' ' + (flagActive ? 'Flagged' : 'Flag') + '</button>' +
        '</div>' +
        '<h3 class="dpi-qa-qtext">' + esc(q.question) + '</h3>' +
        '<div class="dpi-qa-options">' + optionsHtml + '</div>' +
        expHtml +
        '<div class="dpi-qa-qfoot">' +
        '<div style="display:flex;gap:0.5rem;">' +
        (quiz.timerMode !== 'per_question' ? '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" data-action="prev"' + (state.currentIndex === 0 ? ' disabled' : '') + '>&larr; Prev</button>' : '') +
        '</div>' +
        '<span class="dpi-qa-kbd-hint">Keys: 1-4 answer &bull; Enter next</span>' +
        '<div style="display:flex;gap:0.5rem;">' +
        (!isLast ? '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="next">Next &rarr;</button>' : '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="submit">' + (state.isOfficialLiveAttempt ? 'Submit Official Score' : 'Submit Quiz') + '</button>') +
        '</div>' +
        '</div>' +
        '</div>' +
        '</div>';
    }

    function renderResults() {
      var quiz = state.activeQuiz;
      var stats = computeScore();
      var rank = getRank(stats.pct);
      var passed = stats.pct >= (quiz.passPercent || 60);
      var radius = 54;
      var circ = 2 * Math.PI * radius;
      var offset = circ - (stats.pct / 100) * circ;
      var strokeColor = passed ? '#16a34a' : '#ea580c';

      var liveBoardHtml = '';
      if (state.liveSubmitRes) {
        var r = state.liveSubmitRes;
        if (r.loading) {
          liveBoardHtml = '<div class="dpi-qa-score-card"><p style="margin:0;font-weight:700;">Loading leaderboard...</p></div>';
        } else {
          var postFormHtml = '';
          if (r.canPost && !r.posted && !state.isOfficialLiveAttempt && !(quiz.live && quiz.live.isLiveEvent && getLiveStatus(quiz) !== 'live')) {
            var defaultPostName = currentUser.loggedIn ? currentUser.displayName : '';
            postFormHtml =
              '<div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;margin-bottom:0.95rem;padding:0.8rem;border-radius:0.75rem;background:var(--qa-surface);border:1px solid var(--qa-border);">' +
              '<input type="text" id="dpi-post-lb-name" value="' + esc(defaultPostName) + '" placeholder="Your Callsign / Name" style="flex:1 1 160px;padding:0.48rem 0.7rem;border-radius:0.55rem;border:1px solid var(--qa-border);background:var(--qa-bg);color:var(--qa-text);font-size:0.82rem;">' +
              '<input type="text" id="dpi-post-lb-city" placeholder="City (optional)" style="flex:0 1 140px;padding:0.48rem 0.7rem;border-radius:0.55rem;border:1px solid var(--qa-border);background:var(--qa-bg);color:var(--qa-text);font-size:0.82rem;">' +
              '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="post-lb-score">' + (currentUser.loggedIn ? 'Save Verified Score' : 'Save Score to Leaderboard') + '</button>' +
              '</div>';
          }
          liveBoardHtml =
            '<div class="dpi-qa-score-card">' +
            '<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.6rem;margin-bottom:0.85rem;">' +
            '<h3 style="font-family:var(--font-serif,Georgia,serif);margin:0;">' + iconSvg('trophy') + ' ' + (state.isOfficialLiveAttempt ? 'Live Contest Leaderboard' : 'Leaderboard') + '</h3>' +
            (r.rank ? '<span class="dpi-qa-pill dpi-qa-pill-live">Your Rank: #' + r.rank + ' of ' + (r.leaderboard ? r.leaderboard.totalParticipants : 1) + '</span>' : '') +
            '</div>' +
            (r.error ? '<div class="dpi-qa-err">' + esc(r.error) + '</div>' : '') +
            postFormHtml +
            (r.leaderboard ? renderLeaderboardTable(r.leaderboard.entries, r.attemptId || 0) : '') +
            '</div>';
        }
      }

      var reviewItems = state.questions.map(function (q, idx) {
        var userAns = state.answers[idx];
        var isRight = userAns === q.correct;
        if (state.reviewFilter === 'right' && !isRight) return '';
        if (state.reviewFilter === 'wrong' && isRight) return '';
        var userText = typeof userAns === 'number' ? (LETTERS[userAns] || '') + ') ' + q.options[userAns] : 'Not answered';
        var corrText = (LETTERS[q.correct] || '') + ') ' + q.options[q.correct];
        return (
          '<div class="dpi-qa-review-item ' + (isRight ? 'is-right' : 'is-wrong') + '">' +
          '<h4>Q' + (idx + 1) + '. ' + esc(q.question) + '</h4>' +
          '<div class="dpi-qa-review-ans"><strong>Your Answer:</strong> ' + esc(userText) + (isRight ? ' &check;' : ' &times;') + '</div>' +
          (!isRight ? '<div class="dpi-qa-review-ans" style="color:var(--qa-success);"><strong>Correct Answer:</strong> ' + esc(corrText) + '</div>' : '') +
          (q.explanation ? '<div class="dpi-qa-review-exp">' + esc(q.explanation) + '</div>' : '') +
          '</div>'
        );
      }).join('');

      if (!reviewItems) reviewItems = '<div class="dpi-qa-empty" style="padding:1.5rem;">No questions in this filter.</div>';

      root.innerHTML =
        '<div class="dpi-qa-results">' +
        '<div class="dpi-qa-score-card">' +
        (state.autoSubmitted ? '<div style="margin-bottom:1rem;padding:0.65rem 0.9rem;border-radius:0.7rem;background:var(--qa-warn-bg);border:1px solid var(--qa-warn-border);color:var(--qa-warn);font-size:0.82rem;font-weight:700;">Time expired — your quiz was automatically submitted.</div>' : '') +
        '<div class="dpi-qa-score-top">' +
        '<div class="dpi-qa-ring-wrap">' +
        '<svg width="132" height="132" viewBox="0 0 132 132">' +
        '<circle cx="66" cy="66" r="' + radius + '" fill="none" stroke="var(--qa-surface-2)" stroke-width="10"/>' +
        '<circle cx="66" cy="66" r="' + radius + '" fill="none" stroke="' + strokeColor + '" stroke-width="10" stroke-linecap="round" stroke-dasharray="' + circ.toFixed(1) + '" stroke-dashoffset="' + offset.toFixed(1) + '"/>' +
        '</svg>' +
        '<div class="dpi-qa-ring-val"><span class="dpi-qa-ring-pct">' + stats.pct + '%</span><span class="dpi-qa-ring-sub">' + (passed ? 'PASSED' : 'RETRY') + '</span></div>' +
        '</div>' +
        '<div>' +
        '<span class="dpi-qa-rank-badge">' + iconSvg('award') + ' Rank: ' + esc(rank.title) + '</span>' +
        '<h2 style="font-family:var(--font-serif,Georgia,serif);font-size:1.35rem;font-weight:800;margin:0 0 0.35rem;">' + esc(quiz.title) + '</h2>' +
        '<p style="margin:0;font-size:0.86rem;color:var(--qa-muted);">' + esc(rank.note) + '</p>' +
        '</div>' +
        '</div>' +
        '<div class="dpi-qa-score-metrics">' +
        '<div class="dpi-qa-metric"><strong>' + stats.correct + ' / ' + stats.total + '</strong><span>Correct</span></div>' +
        '<div class="dpi-qa-metric"><strong>' + stats.wrong + '</strong><span>Incorrect</span></div>' +
        '<div class="dpi-qa-metric"><strong>' + stats.skipped + '</strong><span>Skipped</span></div>' +
        '<div class="dpi-qa-metric"><strong>' + formatTime(state.elapsedSec) + '</strong><span>Time Taken</span></div>' +
        '</div>' +
        '<div class="dpi-qa-result-actions">' +
        (!state.isOfficialLiveAttempt ? '<button type="button" class="dpi-qa-btn dpi-qa-btn-primary" data-action="retake">Retake Quiz</button>' : '') +
        '<button type="button" class="dpi-qa-btn dpi-qa-btn-secondary" data-action="back-lobby">All Quizzes</button>' +
        '<button type="button" class="dpi-qa-btn dpi-qa-btn-ghost" data-action="copy-result">' + (state.copiedMsg || 'Copy Score Summary') + '</button>' +
        '</div>' +
        '</div>' +
        liveBoardHtml +
        '<div class="dpi-qa-review-head">' +
        '<h3 style="font-family:var(--font-serif,Georgia,serif);font-size:1.1rem;font-weight:700;margin:0;">Tactical Debrief &amp; Explanations</h3>' +
        '<div class="dpi-qa-cats">' +
        '<button type="button" class="dpi-qa-cat-btn' + (state.reviewFilter === 'all' ? ' is-active' : '') + '" data-review-filter="all">All (' + stats.total + ')</button>' +
        '<button type="button" class="dpi-qa-cat-btn' + (state.reviewFilter === 'wrong' ? ' is-active' : '') + '" data-review-filter="wrong">Missed (' + (stats.wrong + stats.skipped) + ')</button>' +
        '<button type="button" class="dpi-qa-cat-btn' + (state.reviewFilter === 'right' ? ' is-active' : '') + '" data-review-filter="right">Correct (' + stats.correct + ')</button>' +
        '</div>' +
        '</div>' +
        reviewItems +
        '</div>';
    }

    function render() {
      if (state.view === 'running') renderRunner();
      else if (state.view === 'results') renderResults();
      else renderLobby();
    }

    function findQuizById(id) {
      for (var i = 0; i < quizzes.length; i++) {
        if (quizzes[i].id === id) return quizzes[i];
      }
      return null;
    }

    root.addEventListener('click', function (e) {
      if (e.target.closest('[data-stop-prop="1"]') && !e.target.closest('[data-action]')) return;

      var catBtn = e.target.closest('button[data-cat]');
      if (catBtn) { state.selectedCat = catBtn.getAttribute('data-cat'); state.page = 1; render(); return; }

      var pageBtn = e.target.closest('button[data-page]');
      if (pageBtn) {
        var nextP = parseInt(pageBtn.getAttribute('data-page'), 10);
        if (!isNaN(nextP) && nextP >= 1) {
          state.page = nextP;
          render();
          root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        return;
      }

      var revBtn = e.target.closest('button[data-review-filter]');
      if (revBtn) { state.reviewFilter = revBtn.getAttribute('data-review-filter'); render(); return; }

      var btn = e.target.closest('[data-action]');
      if (!btn) return;
      var action = btn.getAttribute('data-action');

      if (action === 'close-modals') {
        if (btn.classList.contains('dpi-qa-modal-backdrop') && e.target !== btn) return;
        stopLbPoll();
        state.liveEntryQuiz = null;
        state.liveEntryErr = '';
        state.loginGateQuiz = null;
        state.lbModal = null;
        render();
      } else if (action === 'start-quiz') {
        var q1 = findQuizById(parseInt(btn.getAttribute('data-id'), 10));
        if (q1) {
          if (q1.requireLogin && !currentUser.loggedIn) {
            state.loginGateQuiz = q1;
            render();
          } else {
            startQuiz(q1, null);
          }
        }
      } else if (action === 'enter-live') {
        var q2 = findQuizById(parseInt(btn.getAttribute('data-id'), 10));
        if (q2) {
          if (q2.requireLogin && !currentUser.loggedIn) {
            state.loginGateQuiz = q2;
            render();
          } else {
            state.liveEntryQuiz = q2;
            state.liveEntryErr = '';
            render();
          }
        }
      } else if (action === 'confirm-live-start' && state.liveEntryQuiz) {
        var nEl = root.querySelector('#dpi-le-name');
        var cEl = root.querySelector('#dpi-le-city');
        var eEl = root.querySelector('#dpi-le-email');
        var pname = nEl ? nEl.value.trim() : '';
        if (!pname) {
          state.liveEntryErr = 'Please enter your Name / Callsign to join the official live contest.';
          render();
          return;
        }
        startQuiz(state.liveEntryQuiz, {
          name: pname,
          city: cEl ? cEl.value.trim() : '',
          email: eEl ? eEl.value.trim() : ''
        });
      } else if (action === 'open-lb') {
        var q3 = findQuizById(parseInt(btn.getAttribute('data-id'), 10));
        if (q3) openLeaderboardModal(q3);
      } else if (action === 'post-lb-score') {
        var pNameEl = root.querySelector('#dpi-post-lb-name');
        var pCityEl = root.querySelector('#dpi-post-lb-city');
        var pName = pNameEl ? pNameEl.value.trim() : '';
        if (!pName) {
          if (state.liveSubmitRes) {
            state.liveSubmitRes.error = 'Please enter your Name / Callsign to save your score.';
            render();
          }
          return;
        }
        submitScoreToBoard(pName, pCityEl ? pCityEl.value.trim() : '', '');
      } else if (action === 'answer') {
        var oi = parseInt(btn.getAttribute('data-oi'), 10);
        if (!isNaN(oi)) { state.answers[state.currentIndex] = oi; render(); }
      } else if (action === 'flag') {
        state.flagged[state.currentIndex] = !state.flagged[state.currentIndex];
        render();
      } else if (action === 'jump') {
        var idx = parseInt(btn.getAttribute('data-idx'), 10);
        if (!isNaN(idx) && idx >= 0 && idx < state.questions.length) { state.currentIndex = idx; render(); }
      } else if (action === 'prev' && state.currentIndex > 0) {
        state.currentIndex -= 1; render();
      } else if (action === 'next' && state.currentIndex < state.questions.length - 1) {
        state.currentIndex += 1;
        if (state.activeQuiz && state.activeQuiz.timerMode === 'per_question') {
          state.remainingSec = (state.questions[state.currentIndex] && state.questions[state.currentIndex].seconds)
            ? state.questions[state.currentIndex].seconds
            : (state.activeQuiz.timerPerQ || 30);
        }
        render();
      } else if (action === 'submit') {
        finishQuiz();
      } else if (action === 'exit') {
        if (window.confirm('Exit this quiz? Your current progress will be lost.')) {
          stopTimer(); stopLbPoll(); state.view = 'lobby'; render();
        }
      } else if (action === 'retake' && state.activeQuiz) {
        startQuiz(state.activeQuiz, null);
      } else if (action === 'back-lobby') {
        stopTimer(); stopLbPoll(); state.view = 'lobby'; render();
      } else if (action === 'diff-pick') {
        state.selectedDiff = el.getAttribute('data-diff') || 'all';
        state.page = 1;
        render();
      } else if (action === 'sort-pick') {
        state.selectedSort = el.getAttribute('data-sort') || 'featured';
        state.page = 1;
        render();
      } else if (action === 'reset-filters') {
        state.selectedCat = 'all';
        state.selectedDiff = 'all';
        state.selectedSort = 'featured';
        state.search = '';
        state.page = 1;
        render();
      } else if (action === 'copy-result' && state.activeQuiz) {
        var s = computeScore();
        var rk = getRank(s.pct);
        var summaryText =
          'DefencePostInd Quiz Arena — ' + state.activeQuiz.title + '\n' +
          'Score: ' + s.correct + '/' + s.total + ' (' + s.pct + '%) | Rank: ' + rk.title + ' | Time: ' + formatTime(state.elapsedSec) + '\n' +
          window.location.href;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(summaryText).then(function () { state.copiedMsg = 'Copied!'; render(); });
        }
      }
    });

    root.addEventListener('input', function (e) {
      if (e.target.getAttribute('data-action') === 'search') {
        state.search = e.target.value;
        state.page = 1;
        var pos = e.target.selectionStart;
        render();
        var inp = root.querySelector('input[data-action="search"]');
        if (inp) { inp.focus(); try { inp.setSelectionRange(pos, pos); } catch (err) {} }
      }
    });

    root.addEventListener('change', function (e) {
      if (e.target.getAttribute('data-action') === 'diff-filter') {
        state.selectedDiff = e.target.value;
        state.page = 1;
        render();
      }
    });

    root.addEventListener('toggle', function (e) {
      var target = e.target;
      if (target && target.matches && target.matches('details[data-qa-dd]') && target.open) {
        root.querySelectorAll('details[data-qa-dd]').forEach(function (other) {
          if (other !== target && other.open) other.open = false;
        });
      }
    }, true);

    document.addEventListener('click', function (e) {
      root.querySelectorAll('details[data-qa-dd]').forEach(function (dd) {
        if (dd.open && !dd.contains(e.target)) {
          dd.open = false;
        }
      });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        var closedAny = false;
        root.querySelectorAll('details[data-qa-dd]').forEach(function (dd) {
          if (dd.open) { dd.open = false; closedAny = true; }
        });
        if (closedAny) return;
      }
      if (state.view !== 'running' || !state.activeQuiz) return;
      if (e.target && (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT')) return;
      var q = state.questions[state.currentIndex];
      var locked = state.activeQuiz.revealMode === 'instant' && typeof state.answers[state.currentIndex] === 'number';
      if (!locked && e.key >= '1' && e.key <= '6') {
        var oi = parseInt(e.key, 10) - 1;
        if (oi >= 0 && oi < q.options.length) { state.answers[state.currentIndex] = oi; render(); }
      } else if (e.key === 'Enter' || e.key === 'ArrowRight') {
        if (state.currentIndex < state.questions.length - 1) {
          state.currentIndex += 1;
          if (state.activeQuiz.timerMode === 'per_question') {
            state.remainingSec = (state.questions[state.currentIndex] && state.questions[state.currentIndex].seconds)
              ? state.questions[state.currentIndex].seconds
              : (state.activeQuiz.timerPerQ || 30);
          }
          render();
        } else if (e.key === 'Enter') {
          finishQuiz();
        }
      } else if (e.key === 'ArrowLeft' && state.activeQuiz.timerMode !== 'per_question' && state.currentIndex > 0) {
        state.currentIndex -= 1; render();
      }
    });

    render();
  }

  function initAll() {
    var nodes = document.querySelectorAll('.dpi-quiz-root[data-dpi-quiz-config]');
    for (var i = 0; i < nodes.length; i++) {
      mountArena(nodes[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }
})();
