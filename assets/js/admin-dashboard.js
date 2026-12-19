(function () {
  'use strict';

  function initCommandDashboard() {
    var root = document.getElementById('dpi-cmd-root');
    if (!root) return;

    // 0. Strip one-time query params (dpi_tab, dpi_dash_msg) so browser refresh always opens cleanly
    if (window.history && window.history.replaceState && window.location.search) {
      try {
        var params = new URLSearchParams(window.location.search);
        var dirty = false;
        ['dpi_tab', 'dpi_dash_msg', 'dpi_stocks_preview', 'dpi_draft_id', 'dpi_plugin_open', 'dpi_cleaned'].forEach(function (k) {
          if (params.has(k)) {
            params.delete(k);
            dirty = true;
          }
        });
        if (dirty) {
          var qs = params.toString();
          window.history.replaceState({}, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
        }
      } catch (e) {}
    }

    // 1. Collapsible Site Control Dropdown Cards (keep only 1 open at a time for compact layout)
    var accCards = root.querySelectorAll('details.dpi-cmd-acc-card[data-acc-group="site-controls"]');
    for (var i = 0; i < accCards.length; i++) {
      accCards[i].addEventListener('toggle', function () {
        if (!this.open) return;
        for (var j = 0; j < accCards.length; j++) {
          if (accCards[j] !== this && accCards[j].open) {
            accCards[j].open = false;
          }
        }
      });
    }

    // 2. Interactive Plugin Command Drawer
    var pluginBtns = root.querySelectorAll('[data-plugin-panel]');
    var pluginDrawers = root.querySelectorAll('[data-plugin-drawer]');

    function openPluginDrawer(key) {
      for (var j = 0; j < pluginBtns.length; j++) {
        pluginBtns[j].classList.toggle('is-selected', pluginBtns[j].getAttribute('data-plugin-panel') === key);
      }
      for (var k = 0; k < pluginDrawers.length; k++) {
        pluginDrawers[k].classList.toggle('is-open', pluginDrawers[k].getAttribute('data-plugin-drawer') === key);
      }
    }

    for (var m = 0; m < pluginBtns.length; m++) {
      pluginBtns[m].addEventListener('click', function () {
        openPluginDrawer(this.getAttribute('data-plugin-panel'));
      });
    }

    // Allow KPI cards to jump straight to a specific plugin drawer (e.g. Active Plugins -> All)
    var jumpLinks = root.querySelectorAll('[data-open-plugin-panel]');
    for (var n = 0; n < jumpLinks.length; n++) {
      jumpLinks[n].addEventListener('click', function () {
        openPluginDrawer(this.getAttribute('data-open-plugin-panel'));
      });
    }

    // 3. Defense Stocks & Newsletter Sync Provider Toggles
    var provSel = document.getElementById('dpi-stocks-provider-select');
    var keyRow = document.getElementById('dpi-stocks-apikey-row');
    if (provSel && keyRow) {
      var syncProv = function () {
        keyRow.classList.toggle('is-hidden', provSel.value !== 'twelvedata');
      };
      provSel.addEventListener('change', syncProv);
      syncProv();
    }

    var nlProvSel = document.getElementById('dpi-nl-provider-select');
    var nlSyncRow = document.getElementById('dpi-nl-sync-fields');
    if (nlProvSel && nlSyncRow) {
      var syncNlProv = function () {
        nlSyncRow.classList.toggle('is-hidden', nlProvSel.value === 'none');
      };
      nlProvSel.addEventListener('change', syncNlProv);
      syncNlProv();
    }

    var wlTabs = root.querySelectorAll('[data-wl-region]');
    var wlPanels = root.querySelectorAll('[data-wl-panel]');
    var dashStkBox = document.getElementById('dpi-dash-stk-preview');
    var dashStkHead = document.getElementById('dpi-dash-stk-head');
    var dashStkTs = document.getElementById('dpi-dash-stk-ts');
    var dashStkGrid = document.getElementById('dpi-dash-stk-grid');
    var dashStkCfg = typeof window.dpiDashStocks === 'object' && window.dpiDashStocks ? window.dpiDashStocks : null;
    var activeDashRegion = (dashStkBox && dashStkBox.getAttribute('data-active-region')) || (dashStkCfg && dashStkCfg.defaultRegion) || 'IN';

    function escH(s) {
      return String(s || '').replace(/[&<>"']/g, function (c) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
      });
    }

    function syncDashStocksPreview(region) {
      if (!dashStkCfg || !dashStkCfg.restUrl || !dashStkGrid) return;
      var reg = region || activeDashRegion || 'IN';
      activeDashRegion = reg;
      var sep = dashStkCfg.restUrl.indexOf('?') === -1 ? '?' : '&';
      if (dashStkTs) dashStkTs.textContent = 'Syncing ' + reg + '...';
      fetch(dashStkCfg.restUrl + sep + 'region=' + encodeURIComponent(reg) + '&_t=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !Array.isArray(data.items) || !data.items.length) return;
          if (dashStkHead) {
            dashStkHead.innerHTML = '<strong>' + escH(data.regionLabel || reg) + '</strong> &bull; ' + escH(String(data.provider || 'YAHOO').toUpperCase()) + ' (' + data.items.length + ')';
          }
          if (dashStkTs) {
            dashStkTs.textContent = data.updatedHuman || 'Just now';
          }
          dashStkGrid.innerHTML = data.items.map(function (st) {
            return '<div class="dpi-stk-chip"><span class="dpi-stk-chip-sym">' + escH(st.label) + '</span><strong>' + escH(st.price) + '</strong><em class="' + (st.isNeg ? 'is-neg' : 'is-pos') + '">' + escH(st.change) + '</em></div>';
          }).join('');
        })
        .catch(function () {});
    }

    for (var w = 0; w < wlTabs.length; w++) {
      wlTabs[w].addEventListener('click', function () {
        var reg = this.getAttribute('data-wl-region');
        for (var a = 0; a < wlTabs.length; a++) {
          wlTabs[a].classList.toggle('is-active', wlTabs[a].getAttribute('data-wl-region') === reg);
        }
        for (var b = 0; b < wlPanels.length; b++) {
          wlPanels[b].classList.toggle('is-active', wlPanels[b].getAttribute('data-wl-panel') === reg);
        }
        syncDashStocksPreview(reg);
      });
    }

    if (dashStkCfg && dashStkCfg.restUrl && dashStkGrid) {
      var dashPollMs = Math.max(60000, ((dashStkCfg.cacheMinutes || 5) * 60 * 1000));
      setInterval(function () {
        if (document.hidden) return;
        syncDashStocksPreview(activeDashRegion);
      }, dashPollMs);
    }

    // 4. Comments Moderation Live Filters (by Post & Status) + Inline Reply Toggle
    var cmtPostSel = document.getElementById('dpi-cmt-filter-post');
    var cmtStatusSel = document.getElementById('dpi-cmt-filter-status');
    var cmtList = document.getElementById('dpi-cmt-list');
    if (cmtList && (cmtPostSel || cmtStatusSel)) {
      var filterComments = function () {
        var postVal = cmtPostSel ? cmtPostSel.value : 'all';
        var stVal = cmtStatusSel ? cmtStatusSel.value : 'all';
        var items = cmtList.querySelectorAll('.dpi-cmt-item');
        for (var c = 0; c < items.length; c++) {
          var matchPost = (postVal === 'all' || items[c].getAttribute('data-cmt-post') === postVal);
          var matchSt = (stVal === 'all' || items[c].getAttribute('data-cmt-status') === stVal);
          items[c].style.display = (matchPost && matchSt) ? '' : 'none';
        }
      };
      if (cmtPostSel) cmtPostSel.addEventListener('change', filterComments);
      if (cmtStatusSel) cmtStatusSel.addEventListener('change', filterComments);
    }

    var replyBtns = root.querySelectorAll('[data-toggle-reply]');
    for (var rb = 0; rb < replyBtns.length; rb++) {
      replyBtns[rb].addEventListener('click', function () {
        var cid = this.getAttribute('data-toggle-reply');
        var box = document.getElementById('dpi-reply-box-' + cid);
        if (box) box.classList.toggle('is-hidden');
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCommandDashboard);
  } else {
    initCommandDashboard();
  }
})();
