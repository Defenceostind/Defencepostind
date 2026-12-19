(function () {
  'use strict';

  function initCommandDashboard() {
    var root = document.getElementById('dpi-cmd-root');
    if (!root) return;

    // 1. Live Site Controls Tabs (General | Stocks & Expo | Poll & Newsletter | Social)
    var tabBtns = root.querySelectorAll('[data-cmd-tab]');
    var tabPanels = root.querySelectorAll('[data-cmd-panel]');
    for (var i = 0; i < tabBtns.length; i++) {
      tabBtns[i].addEventListener('click', function () {
        var target = this.getAttribute('data-cmd-tab');
        for (var j = 0; j < tabBtns.length; j++) {
          tabBtns[j].classList.toggle('is-active', tabBtns[j].getAttribute('data-cmd-tab') === target);
        }
        for (var k = 0; k < tabPanels.length; k++) {
          tabPanels[k].classList.toggle('is-active', tabPanels[k].getAttribute('data-cmd-panel') === target);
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

    // 3. Defense Stocks Engine Controls (Mode toggle, API key row, Region watchlist tabs)
    var modeSel = document.getElementById('dpi-stocks-mode-select');
    var autoBox = document.getElementById('dpi-stocks-auto-box');
    var manualDet = root.querySelector('.dpi-stk-manual-details');
    if (modeSel && autoBox) {
      var syncMode = function () {
        var isAuto = modeSel.value === 'auto';
        autoBox.classList.toggle('is-hidden', !isAuto);
        if (manualDet && !isAuto) manualDet.setAttribute('open', 'open');
      };
      modeSel.addEventListener('change', syncMode);
      syncMode();
    }

    var provSel = document.getElementById('dpi-stocks-provider-select');
    var keyRow = document.getElementById('dpi-stocks-apikey-row');
    if (provSel && keyRow) {
      var syncProv = function () {
        keyRow.classList.toggle('is-hidden', provSel.value !== 'twelvedata');
      };
      provSel.addEventListener('change', syncProv);
      syncProv();
    }

    var wlTabs = root.querySelectorAll('[data-wl-region]');
    var wlPanels = root.querySelectorAll('[data-wl-panel]');
    for (var w = 0; w < wlTabs.length; w++) {
      wlTabs[w].addEventListener('click', function () {
        var reg = this.getAttribute('data-wl-region');
        for (var a = 0; a < wlTabs.length; a++) {
          wlTabs[a].classList.toggle('is-active', wlTabs[a].getAttribute('data-wl-region') === reg);
        }
        for (var b = 0; b < wlPanels.length; b++) {
          wlPanels[b].classList.toggle('is-active', wlPanels[b].getAttribute('data-wl-panel') === reg);
        }
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCommandDashboard);
  } else {
    initCommandDashboard();
  }
})();
