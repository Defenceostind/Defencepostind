(function () {
  'use strict';

  // 1. Live TopBar Clock
  var dateEl = document.getElementById('dpi-live-date');
  var timeEl = document.getElementById('dpi-live-time');
  if (dateEl && timeEl) {
    var weekdays = ['Sun.', 'Mon.', 'Tue.', 'Wed.', 'Thu.', 'Fri.', 'Sat.'];
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var ordinal = function (n) {
      var s = ['th', 'st', 'nd', 'rd'];
      var v = n % 100;
      return n + (s[(v - 20) % 10] || s[v] || s[0]);
    };
    var tick = function () {
      var now = new Date();
      dateEl.textContent = weekdays[now.getDay()] + ' ' + months[now.getMonth()] + ' ' + ordinal(now.getDate()) + ', ' + now.getFullYear();
      var h = now.getHours();
      var m = String(now.getMinutes()).padStart(2, '0');
      var sec = String(now.getSeconds()).padStart(2, '0');
      var ampm = h >= 12 ? 'PM' : 'AM';
      h = h % 12 || 12;
      timeEl.textContent = String(h).padStart(2, '0') + ':' + m + ':' + sec + ' ' + ampm;
    };
    tick();
    setInterval(tick, 1000);
  }

  // 2. Dark / Light Mode Toggle (synced across all pages, bfcache & open tabs)
  if (typeof window.__dpiSyncTheme === 'function') {
    window.__dpiSyncTheme();
  }
  var themeBtns = document.querySelectorAll('#dpi-theme-toggle, [data-dpi-theme-toggle]');
  themeBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var nextDark = !document.documentElement.classList.contains('dark');
      if (typeof window.__dpiSetTheme === 'function') {
        window.__dpiSetTheme(nextDark);
      } else {
        document.documentElement.classList.toggle('dark', nextDark);
        document.documentElement.style.colorScheme = nextDark ? 'dark' : 'light';
        try { localStorage.setItem('newsgo_theme', nextDark ? 'dark' : 'light'); } catch (e) {}
        try { document.cookie = 'dpi_theme=' + (nextDark ? 'dark' : 'light') + '; path=/; max-age=31536000; SameSite=Lax'; } catch (e) {}
      }
    });
  });

  var escHtml = function (s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  };

  // 3. Header Weather Pill Dropdown + Live Location & Open-Meteo Telemetry
  var wTrigger = document.getElementById('dpi-weather-trigger');
  var wFlyout = document.getElementById('dpi-weather-flyout');
  var wClose = document.getElementById('dpi-weather-close');
  var wLocate = document.getElementById('dpi-weather-locate');
  var wWrap = document.getElementById('dpi-weather-wrap');
  var wCaret = document.getElementById('dpi-weather-caret');
  var setWeatherOpen = function (open) {
    if (!wFlyout || !wTrigger) return;
    wFlyout.classList.toggle('hidden', !open);
    wTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (wCaret) wCaret.classList.toggle('rotate-180', open);
  };
  if (wTrigger) {
    wTrigger.addEventListener('click', function () {
      setWeatherOpen(wFlyout && wFlyout.classList.contains('hidden'));
    });
  }
  if (wClose) wClose.addEventListener('click', function () { setWeatherOpen(false); });
  document.addEventListener('click', function (e) {
    if (wWrap && wFlyout && !wFlyout.classList.contains('hidden') && !wWrap.contains(e.target)) {
      setWeatherOpen(false);
    }
  });

  if (wTrigger) {
    var W_CACHE_KEY = 'dpi_weather_v1';
    var W_TTL_MS = 30 * 60 * 1000;
    var wTempEl = document.getElementById('dpi-weather-temp');
    var wCityEl = document.getElementById('dpi-weather-city');
    var wfCityEl = document.getElementById('dpi-wf-city');
    var wfCondEl = document.getElementById('dpi-wf-cond');
    var wfStatusEl = document.getElementById('dpi-wf-status');
    var wfTempEl = document.getElementById('dpi-wf-temp');
    var wfHlEl = document.getElementById('dpi-wf-hl');
    var wfHumEl = document.getElementById('dpi-wf-hum');
    var wfWindEl = document.getElementById('dpi-wf-wind');
    var wfDaysEl = document.getElementById('dpi-wf-days');

    var wmoDesc = function (code) {
      if (code === 0) return 'Clear Sky';
      if (code === 1 || code === 2) return 'Partly Cloudy';
      if (code === 3) return 'Overcast';
      if (code === 45 || code === 48) return 'Foggy';
      if (code >= 51 && code <= 67) return 'Rain / Showers';
      if (code >= 71 && code <= 77) return 'Snow';
      if (code >= 80 && code <= 82) return 'Heavy Showers';
      if (code >= 85 && code <= 86) return 'Snow Showers';
      if (code >= 95) return 'Thunderstorm';
      return 'Clear';
    };

    var fetchJsonTimeout = function (url, ms) {
      var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var tid = ctrl ? setTimeout(function () { ctrl.abort(); }, ms || 4500) : null;
      return fetch(url, ctrl ? { signal: ctrl.signal } : undefined)
        .then(function (r) { if (tid) clearTimeout(tid); return r.ok ? r.json() : null; })
        .catch(function () { if (tid) clearTimeout(tid); return null; });
    };

    var applyWeather = function (w) {
      if (!w || typeof w.temp !== 'number') return;
      if (wTempEl) wTempEl.textContent = w.temp + '\u00B0C';
      if (wCityEl) wCityEl.textContent = w.city;
      if (wfCityEl) wfCityEl.textContent = w.city;
      if (wfCondEl) wfCondEl.textContent = w.desc || 'Clear';
      if (wfStatusEl) wfStatusEl.textContent = w.source === 'gps' ? 'GPS Telemetry' : 'Live Telemetry';
      if (wfTempEl) wfTempEl.textContent = w.temp + '\u00B0C';
      if (wfHlEl && typeof w.high === 'number' && typeof w.low === 'number') {
        wfHlEl.textContent = 'H: ' + w.high + '\u00B0 \u2022 L: ' + w.low + '\u00B0';
      }
      if (wfHumEl && typeof w.humidity === 'number') wfHumEl.textContent = w.humidity + '%';
      if (wfWindEl && typeof w.wind === 'number') wfWindEl.textContent = w.wind + ' km/h';
      if (wfDaysEl && Array.isArray(w.days) && w.days.length) {
        wfDaysEl.innerHTML = w.days.slice(0, 4).map(function (d) {
          return '<div class="p-1.5 rounded-lg bg-gray-50 dark:bg-[#121824] border border-gray-100 dark:border-neutral-800 text-[10px]"><span class="text-neutral-500 block">' + escHtml(d.day) + '</span><span class="font-bold text-neutral-900 dark:text-white">' + escHtml(d.temp) + '\u00B0</span></div>';
        }).join('');
      }
    };

    var GEO_COUNTRY_KEY = 'dpi_geo_country_v1';
    var saveGeoCountry = function (cc) {
      if (!cc) return;
      var code = String(cc).trim().toUpperCase();
      if (!/^[A-Z]{2}$/.test(code)) return;
      try { localStorage.setItem(GEO_COUNTRY_KEY, code); } catch (e) {}
      try { document.dispatchEvent(new CustomEvent('dpi:geo-detected', { detail: { country: code } })); } catch (e) {}
    };

    var fetchMeteo = function (lat, lon, city, source, country) {
      if (country) saveGeoCountry(country);
      var url = 'https://api.open-meteo.com/v1/forecast?latitude=' + encodeURIComponent(lat) +
        '&longitude=' + encodeURIComponent(lon) +
        '&current=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m' +
        '&daily=weather_code,temperature_2m_max,temperature_2m_min&timezone=auto';
      return fetchJsonTimeout(url, 5500).then(function (data) {
        if (!data || !data.current) return null;
        var daily = data.daily || {};
        var times = Array.isArray(daily.time) ? daily.time : [];
        var maxes = Array.isArray(daily.temperature_2m_max) ? daily.temperature_2m_max : [];
        var mins = Array.isArray(daily.temperature_2m_min) ? daily.temperature_2m_min : [];
        var dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        var days = [];
        for (var i = 1; i <= 4 && i < times.length; i++) {
          var dt = new Date(times[i] + 'T12:00:00');
          days.push({
            day: dayNames[dt.getDay()] || '',
            temp: Math.round(maxes[i] != null ? maxes[i] : data.current.temperature_2m)
          });
        }
        var payload = {
          city: city || 'New Delhi (HQ)',
          country: country || '',
          lat: lat,
          lon: lon,
          temp: Math.round(data.current.temperature_2m),
          desc: wmoDesc(data.current.weather_code),
          humidity: Math.round(data.current.relative_humidity_2m),
          wind: Math.round(data.current.wind_speed_10m),
          high: Math.round(maxes[0] != null ? maxes[0] : data.current.temperature_2m + 3),
          low: Math.round(mins[0] != null ? mins[0] : data.current.temperature_2m - 4),
          days: days,
          source: source || 'ip',
          ts: Date.now()
        };
        try { localStorage.setItem(W_CACHE_KEY, JSON.stringify(payload)); } catch (e) {}
        applyWeather(payload);
        return payload;
      });
    };

    var tzFallback = function () {
      var map = {
        'Asia/Kolkata': { lat: 28.6139, lon: 77.209, city: 'New Delhi', country: 'IN' },
        'Asia/Calcutta': { lat: 28.6139, lon: 77.209, city: 'New Delhi', country: 'IN' },
        'America/New_York': { lat: 40.7128, lon: -74.006, city: 'New York', country: 'US' },
        'America/Los_Angeles': { lat: 34.0522, lon: -118.2437, city: 'Los Angeles', country: 'US' },
        'America/Chicago': { lat: 41.8781, lon: -87.6298, city: 'Chicago', country: 'US' },
        'Europe/London': { lat: 51.5074, lon: -0.1278, city: 'London', country: 'GB' },
        'Europe/Paris': { lat: 48.8566, lon: 2.3522, city: 'Paris', country: 'FR' },
        'Europe/Berlin': { lat: 52.52, lon: 13.405, city: 'Berlin', country: 'DE' },
        'Asia/Dubai': { lat: 25.2048, lon: 55.2708, city: 'Dubai', country: 'AE' },
        'Asia/Singapore': { lat: 1.3521, lon: 103.8198, city: 'Singapore', country: 'SG' },
        'Asia/Tokyo': { lat: 35.6762, lon: 139.6503, city: 'Tokyo', country: 'JP' },
        'Australia/Sydney': { lat: -33.8688, lon: 151.2093, city: 'Sydney', country: 'AU' }
      };
      try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz && map[tz]) return map[tz];
      } catch (e) {}
      return { lat: 28.6139, lon: 77.209, city: 'New Delhi (HQ)', country: 'IN' };
    };

    // Silent IP lookup chain: ipwho.is -> get.geojs.io -> ipapi.co -> timezone fallback
    var detectByIp = function () {
      var providers = [
        {
          url: 'https://ipwho.is/',
          parse: function (d) {
            if (d && d.success !== false && d.city && d.latitude != null && d.longitude != null) {
              return { lat: Number(d.latitude), lon: Number(d.longitude), city: String(d.city), country: String(d.country_code || '') };
            }
            return null;
          }
        },
        {
          url: 'https://get.geojs.io/v1/ip/geo.json',
          parse: function (d) {
            if (d && d.city && d.latitude && d.longitude) {
              return { lat: Number(d.latitude), lon: Number(d.longitude), city: String(d.city), country: String(d.country_code || '') };
            }
            return null;
          }
        },
        {
          url: 'https://ipapi.co/json/',
          parse: function (d) {
            if (d && !d.error && d.city && d.latitude != null && d.longitude != null) {
              return { lat: Number(d.latitude), lon: Number(d.longitude), city: String(d.city), country: String(d.country_code || '') };
            }
            return null;
          }
        }
      ];

      var tryNext = function (idx) {
        if (idx >= providers.length) return Promise.resolve(tzFallback());
        var p = providers[idx];
        return fetchJsonTimeout(p.url, 4000).then(function (data) {
          var loc = p.parse(data);
          if (loc && isFinite(loc.lat) && isFinite(loc.lon)) return loc;
          return tryNext(idx + 1);
        });
      };

      return tryNext(0).then(function (loc) {
        return fetchMeteo(loc.lat, loc.lon, loc.city, 'ip', loc.country || '');
      });
    };

    var loadWeather = function (forceRefresh) {
      var cached = null;
      if (!forceRefresh) {
        try {
          cached = JSON.parse(localStorage.getItem(W_CACHE_KEY) || 'null');
          if (cached && cached.city && typeof cached.temp === 'number') {
            applyWeather(cached);
            if (cached.country) {
              saveGeoCountry(cached.country);
              if (Date.now() - (cached.ts || 0) < W_TTL_MS) return;
            }
          }
        } catch (e) {}
      }
      if (cached && cached.source === 'gps' && isFinite(cached.lat) && isFinite(cached.lon)) {
        fetchMeteo(cached.lat, cached.lon, cached.city, 'gps', cached.country || '');
        return;
      }
      detectByIp();
    };

    if (wLocate) {
      wLocate.addEventListener('click', function () {
        if (wfStatusEl) wfStatusEl.textContent = 'Locating...';
        if (navigator.geolocation && navigator.geolocation.getCurrentPosition) {
          navigator.geolocation.getCurrentPosition(
            function (pos) {
              var lat = pos.coords.latitude;
              var lon = pos.coords.longitude;
              fetchJsonTimeout(
                'https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=' + encodeURIComponent(lat) + '&longitude=' + encodeURIComponent(lon) + '&localityLanguage=en',
                4500
              ).then(function (geo) {
                var city = (geo && (geo.city || geo.locality || geo.principalSubdivision)) || 'Local Area';
                var cc = (geo && geo.countryCode) || '';
                return fetchMeteo(lat, lon, city, 'gps', cc);
              });
            },
            function () { detectByIp(); },
            { timeout: 8000, maximumAge: 300000 }
          );
        } else {
          detectByIp();
        }
      });
    }

    loadWeather(false);
  }

  // 4. Header Multipurpose Slot Tabs (Ad Space default when enabled; otherwise Defense Stocks default)
  var deskWrap = document.getElementById('dpi-header-desk-wrap');
  var slotTabs = document.querySelectorAll('.dpi-slot-tab');
  var slotPanels = document.querySelectorAll('[data-slot-panel]');
  var hasAdSlot = !!document.querySelector('[data-slot-panel="adSlot"]');
  var defaultSlot = hasAdSlot ? 'adSlot' : 'market';
  var activeSlot = defaultSlot;

  var renderSlot = function (target) {
    activeSlot = target || defaultSlot;
    slotTabs.forEach(function (t) {
      var active = t.getAttribute('data-slot-tab') === activeSlot;
      t.setAttribute('aria-selected', active ? 'true' : 'false');
      t.classList.toggle('bg-orange-600', active);
      t.classList.toggle('text-white', active);
      t.classList.toggle('shadow-xs', active);
      t.classList.toggle('bg-gray-100', !active);
      t.classList.toggle('dark:bg-[#121824]', !active);
      t.classList.toggle('text-neutral-700', !active);
      t.classList.toggle('dark:text-neutral-300', !active);
    });
    slotPanels.forEach(function (panel) {
      panel.classList.toggle('hidden', panel.getAttribute('data-slot-panel') !== activeSlot);
    });
  };

  if (slotTabs.length) {
    renderSlot(defaultSlot);
    slotTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var target = tab.getAttribute('data-slot-tab');
        var next = activeSlot === target ? defaultSlot : target;
        renderSlot(next);
        if (next === 'market' && typeof loadRegionalStocks === 'function') {
          loadRegionalStocks();
        }
      });
    });
    document.addEventListener('click', function (e) {
      if (activeSlot !== defaultSlot && deskWrap && !deskWrap.contains(e.target)) {
        renderSlot(defaultSlot);
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && activeSlot !== defaultSlot) {
        renderSlot(defaultSlot);
      }
    });
  }

  // 4b. Geo-Based Live Defense Stocks Loader (strictly auto-detected from visitor location + vertical scroll)
  var stocksPanel = document.getElementById('dpi-stocks-panel');
  var stocksHeading = document.getElementById('dpi-stocks-heading');
  var stocksMeta = document.getElementById('dpi-stocks-meta');
  var stocksGrid = document.getElementById('dpi-stocks-grid');
  var stocksCfg = typeof window.dpiStocksConfig === 'object' && window.dpiStocksConfig ? window.dpiStocksConfig : null;
  var stocksMemCache = {};
  var stocksLoadedRegion = null;

  var countryToStockRegion = function (cc) {
    var code = String(cc || '').trim().toUpperCase();
    if (code === 'IN') return 'IN';
    if (code === 'US' || code === 'CA' || code === 'MX') return 'US';
    if (['GB', 'UK', 'DE', 'FR', 'IT', 'ES', 'NL', 'BE', 'SE', 'NO', 'FI', 'DK', 'PL', 'CH', 'AT', 'IE', 'PT', 'CZ', 'GR', 'RO', 'HU', 'UA', 'SK', 'BG', 'HR'].indexOf(code) !== -1) return 'EU';
    if (['JP', 'KR', 'AU', 'NZ', 'SG', 'TW', 'MY', 'TH', 'ID', 'VN', 'PH', 'HK'].indexOf(code) !== -1) return 'APAC';
    return 'GLOBAL';
  };

  var detectGeoStockRegion = function () {
    try {
      var savedCountry = localStorage.getItem('dpi_geo_country_v1');
      if (savedCountry) return countryToStockRegion(savedCountry);
    } catch (e) {}
    return (stocksCfg && stocksCfg.defaultRegion) || (stocksPanel && stocksPanel.getAttribute('data-stocks-region')) || 'IN';
  };

  var renderRegionalStocks = function (data) {
    if (!data || !Array.isArray(data.items) || !data.items.length || !stocksGrid) return;
    if (stocksHeading && data.regionLabel) {
      var suffix = data.sortBy === 'top_gainers' ? ' — Top Performers' : (data.sortBy === 'top_movers' ? ' — Top Movers' : '');
      stocksHeading.textContent = data.regionLabel + suffix;
    }
    if (stocksMeta) {
      var metaParts = [];
      if (data.exchanges) metaParts.push(data.exchanges);
      if (data.updatedHuman && data.updatedHuman !== 'Manual') metaParts.push(data.updatedHuman);
      stocksMeta.textContent = metaParts.join(' • ');
    }
    if (data.region) {
      stocksLoadedRegion = data.region;
    }
    stocksGrid.innerHTML = data.items.map(function (st) {
      var colorClass = st.isNeg ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400';
      return '<div class="bg-white dark:bg-[#121824] p-1.5 sm:p-2 rounded-lg border border-gray-200/70 dark:border-neutral-800/90 text-center flex flex-col justify-center tabular-nums">' +
        '<div class="text-[10px] font-semibold text-neutral-500 dark:text-neutral-400 truncate" title="' + escHtml(st.symbol || st.label) + '">' + escHtml(st.label) + '</div>' +
        '<div class="text-xs sm:text-[13px] font-bold text-neutral-900 dark:text-white leading-tight my-0.5">' + escHtml(st.price) + '</div>' +
        '<div class="text-[10px] font-bold ' + colorClass + '">' + escHtml(st.change) + '</div>' +
      '</div>';
    }).join('');
    stocksGrid.scrollTop = 0;
  };

  var loadRegionalStocks = function (explicitRegion, forceFetch) {
    if (!stocksPanel || !stocksCfg || stocksCfg.mode !== 'auto' || !stocksCfg.restUrl) return;
    var region = explicitRegion || detectGeoStockRegion();
    var ttlMs = Math.max(60000, ((stocksCfg.cacheMinutes || 5) * 60 * 1000));

    var cached = stocksMemCache[region];
    if (!forceFetch && cached && (Date.now() - cached.ts) < ttlMs) {
      renderRegionalStocks(cached.data);
      return;
    }

    var sep = stocksCfg.restUrl.indexOf('?') === -1 ? '?' : '&';
    var url = stocksCfg.restUrl + sep + 'region=' + encodeURIComponent(region) + '&_t=' + Date.now();
    if (stocksMeta && !cached) stocksMeta.textContent = 'Syncing live quotes...';

    fetch(url, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (data && Array.isArray(data.items) && data.items.length) {
          stocksMemCache[region] = { ts: Date.now(), data: data };
          renderRegionalStocks(data);
        }
      })
      .catch(function () {});
  };

  if (stocksPanel && stocksCfg && stocksCfg.mode === 'auto') {
    // 1. Pre-load fresh regional stocks immediately so Defense Stocks tab is always up to date
    loadRegionalStocks(null, true);

    // 2. Auto-refresh silently in the background on the Dashboard's configured interval
    var pollMs = Math.max(60000, ((stocksCfg.cacheMinutes || 5) * 60 * 1000));
    setInterval(function () {
      if (document.hidden) return;
      loadRegionalStocks(null, true);
    }, pollMs);

    // 3. Immediately update if IP/GPS geolocation resolves a different country
    document.addEventListener('dpi:geo-detected', function (e) {
      var cc = e && e.detail && e.detail.country;
      if (!cc) return;
      var autoRegion = countryToStockRegion(cc);
      if (stocksLoadedRegion !== autoRegion) {
        loadRegionalStocks(autoRegion, true);
      }
    });
  }

  // 5. Sticky Navbar Compact Logo + Horizontal Scroll Arrows
  var stickyLogo = document.getElementById('dpi-sticky-logo');
  var navbar = document.getElementById('defencepost-primary-navbar');
  var navScroll = document.getElementById('dpi-nav-scroll');
  var navLeft = document.getElementById('dpi-nav-left');
  var navRight = document.getElementById('dpi-nav-right');
  var updateNavArrows = function () {
    if (!navScroll || !navLeft || !navRight) return;
    // Measure whether tabs fit completely when no scroll arrows are taking space.
    navLeft.classList.add('hidden');
    navLeft.classList.remove('flex');
    navRight.classList.add('hidden');
    navRight.classList.remove('flex');
    if (navScroll.scrollWidth <= navScroll.clientWidth + 6) {
      if (navScroll.scrollLeft !== 0) navScroll.scrollLeft = 0;
      return;
    }
    // Apply left arrow FIRST so navScroll.clientWidth reflects its width before measuring right overflow.
    var canLeft = navScroll.scrollLeft > 4;
    navLeft.classList.toggle('hidden', !canLeft);
    navLeft.classList.toggle('flex', canLeft);

    var canRight = (navScroll.scrollLeft + navScroll.clientWidth) < (navScroll.scrollWidth - 2);
    navRight.classList.toggle('hidden', !canRight);
    navRight.classList.toggle('flex', canRight);
  };

  if (stickyLogo && navbar) {
    var isHomeSticky = stickyLogo.getAttribute('data-home-sticky') === '1';
    var bigBrandLogo = document.querySelector('#defencepost-main-header img, #defencepost-main-header .custom-logo');

    var syncStickyLogo = function () {
      var scrolled;
      if (isHomeSticky && bigBrandLogo) {
        scrolled = bigBrandLogo.getBoundingClientRect().bottom <= 4;
      } else {
        scrolled = window.scrollY > 140;
      }

      if (isHomeSticky) {
        stickyLogo.classList.toggle('flex', scrolled);
        stickyLogo.classList.toggle('hidden', !scrolled);
      } else {
        stickyLogo.classList.toggle('lg:flex', scrolled);
        stickyLogo.classList.toggle('lg:hidden', !scrolled);
      }

      navbar.classList.toggle('shadow-lg', scrolled);
      if (window.requestAnimationFrame) {
        window.requestAnimationFrame(updateNavArrows);
      } else {
        updateNavArrows();
      }
    };

    window.addEventListener('scroll', syncStickyLogo, { passive: true });
    window.addEventListener('resize', syncStickyLogo, { passive: true });
    syncStickyLogo();
  }

  if (navScroll && navLeft && navRight) {
    navLeft.addEventListener('click', function () {
      var target = Math.max(0, navScroll.scrollLeft - 260);
      navScroll.scrollTo({ left: target, behavior: 'smooth' });
      setTimeout(updateNavArrows, 350);
    });
    navRight.addEventListener('click', function () {
      var remaining = navScroll.scrollWidth - (navScroll.scrollLeft + navScroll.clientWidth);
      // If remaining content fits within one scroll step (plus space for left arrow appearing), scroll cleanly to the exact end.
      var target = remaining <= 300 ? navScroll.scrollWidth : (navScroll.scrollLeft + 260);
      navScroll.scrollTo({ left: target, behavior: 'smooth' });
      setTimeout(function () {
        if (remaining <= 300) {
          navScroll.scrollLeft = navScroll.scrollWidth;
        }
        updateNavArrows();
      }, 360);
    });
    navScroll.addEventListener('scroll', updateNavArrows, { passive: true });
    window.addEventListener('resize', updateNavArrows);
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(updateNavArrows);
    }
    if (window.requestAnimationFrame) {
      window.requestAnimationFrame(updateNavArrows);
    } else {
      updateNavArrows();
    }
  }

  // 6. Hero Cover Story Slider
  var slider = document.getElementById('dpi-hero-slider');
  if (slider) {
    var slides = slider.querySelectorAll('[data-hero-slide]');
    var dots = slider.querySelectorAll('.dpi-hero-dot');
    var current = 0;
    var paused = false;

    var showSlide = function (index) {
      if (!slides.length) return;
      current = (index + slides.length) % slides.length;
      slides.forEach(function (s, i) {
        s.classList.toggle('hidden', i !== current);
        s.classList.toggle('flex', i === current);
      });
      dots.forEach(function (d, i) {
        var pill = d.querySelector('.dpi-hero-dot-pill') || d;
        pill.classList.toggle('w-4', i === current);
        pill.classList.toggle('sm:w-5', i === current);
        pill.classList.toggle('bg-orange-500', i === current);
        pill.classList.toggle('w-1.5', i !== current);
        pill.classList.toggle('sm:w-2', i !== current);
        pill.classList.toggle('bg-white/50', i !== current);
      });
    };

    var prevBtn = document.getElementById('dpi-hero-prev');
    var nextBtn = document.getElementById('dpi-hero-next');
    if (prevBtn) prevBtn.addEventListener('click', function () { showSlide(current - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { showSlide(current + 1); });
    dots.forEach(function (d) {
      d.addEventListener('click', function () {
        showSlide(parseInt(d.getAttribute('data-hero-dot'), 10) || 0);
      });
    });

    slider.addEventListener('mouseenter', function () { paused = true; });
    slider.addEventListener('mouseleave', function () { paused = false; });

    if (slides.length > 1) {
      setInterval(function () { if (!paused) showSlide(current + 1); }, 6500);
    }
  }

  // 7. List / Grid View Switcher
  var feed = document.getElementById('dpi-feed-container');
  var viewBtns = document.querySelectorAll('.dpi-view-btn');
  if (feed && viewBtns.length) {
    var setView = function (mode) {
      feed.setAttribute('data-view', mode);
      viewBtns.forEach(function (btn) {
        var active = btn.getAttribute('data-view-btn') === mode;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('bg-orange-600', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-neutral-500', !active);
        btn.classList.toggle('dark:text-neutral-400', !active);
        btn.classList.toggle('hover:text-neutral-900', !active);
        btn.classList.toggle('dark:hover:text-white', !active);
      });
      try { localStorage.setItem('dpi_view_mode', mode); } catch (e) {}
    };
    try {
      var saved = localStorage.getItem('dpi_view_mode');
      if (saved === 'grid' || saved === 'list') setView(saved);
    } catch (e) {}
    viewBtns.forEach(function (btn) {
      btn.addEventListener('click', function () { setView(btn.getAttribute('data-view-btn')); });
    });
  }

  // 8. Bookmarks (localStorage + Card buttons + Slide-Over Drawer)
  var BM_KEY = 'defencepost_wp_bookmarks';
  var loadBookmarks = function () {
    try {
      var raw = JSON.parse(localStorage.getItem(BM_KEY) || '[]');
      return Array.isArray(raw) ? raw : [];
    } catch (e) { return []; }
  };
  var saveBookmarks = function (items) {
    try { localStorage.setItem(BM_KEY, JSON.stringify(items)); } catch (e) {}
  };
  var bmDrawer = document.getElementById('dpi-bookmarks-drawer');
  var bmList = document.getElementById('dpi-bookmarks-list');
  var bmCount = document.getElementById('dpi-bookmarks-count');
  var bmSubtitle = document.getElementById('dpi-bookmarks-subtitle');
  var bmOpenBtn = document.getElementById('dpi-open-bookmarks');
  var bmCloseBtn = document.getElementById('dpi-close-bookmarks');
  var bmClearBtn = document.getElementById('dpi-clear-bookmarks');

  var syncBookmarksUI = function () {
    var items = loadBookmarks();
    var ids = items.map(function (i) { return String(i.id); });
    if (bmCount) {
      bmCount.textContent = String(items.length);
      bmCount.classList.toggle('hidden', items.length === 0);
      bmCount.classList.toggle('flex', items.length > 0);
    }
    if (bmSubtitle) {
      bmSubtitle.textContent = items.length + ' ' + (items.length === 1 ? 'dossier' : 'dossiers') + ' archived';
    }
    document.querySelectorAll('.dpi-bookmark-btn').forEach(function (btn) {
      var active = ids.indexOf(String(btn.getAttribute('data-post-id'))) !== -1;
      btn.classList.toggle('bg-orange-600', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('border-orange-600', active);
      btn.classList.toggle('bg-gray-100', !active);
      btn.classList.toggle('dark:bg-neutral-800', !active);
      btn.classList.toggle('text-neutral-500', !active);
    });
    if (bmList) {
      if (!items.length) {
        bmList.innerHTML = '<div class="h-full flex flex-col items-center justify-center text-center p-6 text-neutral-400"><h4 class="font-bold text-neutral-700 dark:text-neutral-300 text-sm mb-1">Your dossier archive is empty</h4><p class="text-xs text-neutral-500 max-w-xs">Click the bookmark icon on any dispatch to save it here.</p></div>';
      } else {
        bmList.innerHTML = items.map(function (it) {
          return '<div class="py-4 flex gap-3.5"><a href="' + escHtml(it.url) + '" class="shrink-0"><img src="' + escHtml(it.img) + '" alt="" class="w-20 h-16 object-cover rounded-lg bg-neutral-900"></a><div class="min-w-0 flex-1 flex flex-col justify-between"><div><span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded bg-orange-600 text-white">' + escHtml(it.cat) + '</span><a href="' + escHtml(it.url) + '" class="block font-serif font-bold text-xs sm:text-sm text-neutral-900 dark:text-white hover:text-orange-600 line-clamp-2 mt-1">' + escHtml(it.title) + '</a></div><div class="flex items-center justify-between text-[11px] text-neutral-400 mt-1"><span>' + escHtml(it.read) + '</span><button type="button" data-remove-bm="' + escHtml(it.id) + '" class="text-orange-600 hover:underline cursor-pointer">Remove</button></div></div></div>';
        }).join('');
        bmList.querySelectorAll('[data-remove-bm]').forEach(function (rb) {
          rb.addEventListener('click', function () {
            var rid = rb.getAttribute('data-remove-bm');
            saveBookmarks(loadBookmarks().filter(function (x) { return String(x.id) !== String(rid); }));
            syncBookmarksUI();
          });
        });
      }
    }
  };

  document.querySelectorAll('.dpi-bookmark-btn').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var id = String(btn.getAttribute('data-post-id'));
      var items = loadBookmarks();
      var exists = items.some(function (x) { return String(x.id) === id; });
      if (exists) {
        items = items.filter(function (x) { return String(x.id) !== id; });
      } else {
        items.unshift({
          id: id,
          title: btn.getAttribute('data-post-title') || '',
          url: btn.getAttribute('data-post-url') || '#',
          img: btn.getAttribute('data-post-img') || '',
          cat: btn.getAttribute('data-post-cat') || '',
          read: btn.getAttribute('data-post-read') || ''
        });
      }
      saveBookmarks(items);
      syncBookmarksUI();
    });
  });

  var toggleBmDrawer = function (open) {
    if (!bmDrawer) return;
    bmDrawer.classList.toggle('hidden', !open);
    bmDrawer.classList.toggle('flex', open);
    if (open) syncBookmarksUI();
  };
  if (bmOpenBtn) bmOpenBtn.addEventListener('click', function () { toggleBmDrawer(true); });
  if (bmCloseBtn) bmCloseBtn.addEventListener('click', function () { toggleBmDrawer(false); });
  if (bmClearBtn) bmClearBtn.addEventListener('click', function () { saveBookmarks([]); syncBookmarksUI(); });
  if (bmDrawer) bmDrawer.addEventListener('click', function (e) { if (e.target === bmDrawer) toggleBmDrawer(false); });
  syncBookmarksUI();

  // 9. Search Modal (click + "/" shortcut + Escape + Live Search-as-You-Type via WP REST API)
  var searchModal = document.getElementById('dpi-search-modal');
  var searchInput = document.getElementById('dpi-search-input');
  var openSearch = document.getElementById('dpi-open-search');
  var closeSearch = document.getElementById('dpi-close-search');
  var searchResultsEl = document.getElementById('dpi-search-results');
  var searchStatusEl = document.getElementById('dpi-search-status');
  var searchRestBase = searchModal ? (searchModal.getAttribute('data-rest-base') || '/wp-json/wp/v2/') : '/wp-json/wp/v2/';
  var searchPhotosBase = searchModal ? (searchModal.getAttribute('data-photos-base') || '') : '';
  var searchAbort = null;
  var searchTimer = null;
  var initialPostsCache = null;

  var deskPhotoMap = {
    'aerospace': 'stealth-fighter-amca.jpg',
    'naval': 'naval-submarine-stealth.jpg',
    'land-forces': 'mountain-light-tank.jpg',
    'strategic-affairs': 'air-defense-missile.jpg',
    'defence-tech': 'tactical-drone-tech.jpg',
    'procurement': 'aircraft-carrier-fleet.jpg',
    'space-defence': 'military-satellite-orbit.jpg'
  };

  var stripHtmlText = function (html) {
    if (!html) return '';
    if (typeof DOMParser !== 'undefined') {
      var doc = new DOMParser().parseFromString(String(html), 'text/html');
      return ((doc.body && doc.body.textContent) || '').replace(/\s+/g, ' ').trim();
    }
    return String(html).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
  };

  var safeHref = function (u) {
    var s = String(u || '').trim();
    return /^https?:\/\/|^\//i.test(s) ? s : '#';
  };

  var renderSearchItems = function (items, query) {
    if (!searchResultsEl) return;
    if (!items.length) {
      searchResultsEl.innerHTML = '<div class="py-10 text-center"><p class="text-neutral-600 dark:text-neutral-300 text-sm font-medium">No matching intelligence dossiers found' + (query ? ' for "' + escHtml(query) + '"' : '') + '.</p><p class="text-xs text-neutral-500 mt-1">Try keywords like "AMCA", "Submarine", "Zorawar", "Missile", or "Quizzes".</p></div>';
      if (searchStatusEl) searchStatusEl.textContent = '0 matching dossiers';
      return;
    }
    searchResultsEl.innerHTML = items.map(function (item) {
      var imgTag = item.img
        ? '<img src="' + escHtml(item.img) + '" alt="" width="80" height="64" loading="lazy" class="w-20 h-16 object-cover rounded-lg shrink-0 bg-neutral-900">'
        : '<div class="w-20 h-16 rounded-lg shrink-0 bg-orange-50 dark:bg-orange-950/50 border border-orange-200 dark:border-orange-900 flex items-center justify-center text-orange-600 font-bold text-[10px] uppercase">Page</div>';
      return '<a href="' + escHtml(safeHref(item.url)) + '" class="py-3 flex items-center gap-3.5 group hover:bg-gray-50 dark:hover:bg-neutral-900/60 -mx-2 px-2 rounded-xl transition-colors">' +
        imgTag +
        '<div class="min-w-0 flex-1">' +
        '<div class="flex items-center gap-2 mb-1"><span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-orange-600 text-white">' + escHtml(item.badge) + '</span>' +
        (item.date ? '<span class="text-[11px] text-neutral-500 dark:text-neutral-400">' + escHtml(item.date) + '</span>' : '') +
        '</div>' +
        '<h4 class="font-serif font-bold text-xs sm:text-sm text-neutral-900 dark:text-white group-hover:text-orange-600 dark:group-hover:text-orange-400 line-clamp-2 leading-snug">' + escHtml(item.title) + '</h4>' +
        (item.excerpt ? '<p class="text-[11px] text-neutral-600 dark:text-neutral-400 line-clamp-1 mt-0.5">' + escHtml(item.excerpt) + '</p>' : '') +
        '</div></a>';
    }).join('');
    if (searchStatusEl) {
      searchStatusEl.textContent = query
        ? 'Showing ' + items.length + ' matching ' + (items.length === 1 ? 'result' : 'results') + ' for "' + query + '"'
        : 'Latest ' + items.length + ' strategic dispatches';
    }
  };

  var mapWpPost = function (p) {
    var terms = (p._embedded && p._embedded['wp:term']) ? p._embedded['wp:term'][0] || [] : [];
    var cat = terms[0] || {};
    var media = (p._embedded && p._embedded['wp:featuredmedia']) ? p._embedded['wp:featuredmedia'][0] : null;
    var fallbackFile = deskPhotoMap[cat.slug] || 'stealth-fighter-amca.jpg';
    var img = (media && media.source_url) ? media.source_url : (searchPhotosBase ? searchPhotosBase + fallbackFile : '');
    var dt = p.date ? new Date(p.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '';
    return {
      title: stripHtmlText(p.title && p.title.rendered),
      excerpt: stripHtmlText(p.excerpt && p.excerpt.rendered),
      url: p.link || '#',
      badge: stripHtmlText(cat.name) || 'Dispatch',
      img: img,
      date: dt
    };
  };

  var mapWpPage = function (pg) {
    return {
      title: stripHtmlText(pg.title && pg.title.rendered),
      excerpt: stripHtmlText(pg.excerpt && pg.excerpt.rendered),
      url: pg.link || '#',
      badge: 'Page',
      img: '',
      date: ''
    };
  };

  var runLiveSearch = function (rawQuery) {
    var q = (rawQuery || '').trim();
    if (searchAbort) {
      try { searchAbort.abort(); } catch (e) {}
    }
    if (!q && initialPostsCache) {
      renderSearchItems(initialPostsCache, '');
      return;
    }
    if (searchStatusEl) searchStatusEl.textContent = q ? 'Searching for "' + q + '"...' : 'Loading latest dispatches...';

    var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    searchAbort = controller;
    var signal = controller ? controller.signal : undefined;

    var postsUrl = searchRestBase + 'posts?per_page=' + (q ? '8' : '5') + '&_embed=1' + (q ? '&search=' + encodeURIComponent(q) : '');
    var reqs = [fetch(postsUrl, { signal: signal }).then(function (r) { return r.ok ? r.json() : []; })];
    if (q) {
      var pagesUrl = searchRestBase + 'pages?per_page=3&search=' + encodeURIComponent(q);
      reqs.push(fetch(pagesUrl, { signal: signal }).then(function (r) { return r.ok ? r.json() : []; }));
    }

    Promise.all(reqs).then(function (res) {
      var posts = Array.isArray(res[0]) ? res[0].map(mapWpPost) : [];
      var pages = Array.isArray(res[1]) ? res[1].map(mapWpPage) : [];
      var combined = posts.concat(pages);
      if (!q) initialPostsCache = combined;
      renderSearchItems(combined, q);
    }).catch(function (err) {
      if (err && err.name === 'AbortError') return;
      if (searchStatusEl) searchStatusEl.textContent = 'Press Enter to search.';
    });
  };

  var toggleSearch = function (open) {
    if (!searchModal) return;
    searchModal.classList.toggle('hidden', !open);
    searchModal.classList.toggle('flex', open);
    if (open) {
      if (searchInput) setTimeout(function () { searchInput.focus(); }, 20);
      runLiveSearch(searchInput ? searchInput.value : '');
    }
  };

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      clearTimeout(searchTimer);
      var val = searchInput.value;
      searchTimer = setTimeout(function () { runLiveSearch(val); }, 180);
    });
  }

  document.querySelectorAll('.dpi-search-lead').forEach(function (chip) {
    chip.addEventListener('click', function () {
      var kw = chip.getAttribute('data-search-lead') || '';
      if (searchInput) {
        searchInput.value = kw;
        searchInput.focus();
      }
      runLiveSearch(kw);
    });
  });

  if (openSearch) openSearch.addEventListener('click', function () { toggleSearch(true); });
  if (closeSearch) closeSearch.addEventListener('click', function () { toggleSearch(false); });
  if (searchModal) searchModal.addEventListener('click', function (e) { if (e.target === searchModal) toggleSearch(false); });

  document.addEventListener('keydown', function (e) {
    var tag = (e.target && e.target.tagName) || '';
    if (e.key === '/' && ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(tag) === -1) {
      e.preventDefault();
      toggleSearch(true);
    } else if (e.key === 'Escape') {
      toggleSearch(false);
      toggleBmDrawer(false);
      setWeatherOpen(false);
    }
  });

  // 10. Single Post Reading Progress + Font Size + Copy Link
  var progressBar = document.getElementById('dpi-reading-progress');
  if (progressBar) {
    window.addEventListener('scroll', function () {
      var total = document.documentElement.scrollHeight - window.innerHeight;
      var pct = total > 0 ? Math.min(100, Math.max(0, (window.scrollY / total) * 100)) : 0;
      progressBar.style.width = pct + '%';
    }, { passive: true });
  }

  var articleBody = document.getElementById('dpi-article-body');
  var fontBtns = document.querySelectorAll('.dpi-font-btn');
  if (articleBody && fontBtns.length) {
    fontBtns.forEach(function (btn) {
      btn.classList.remove('hover:text-orange-600');
      btn.addEventListener('click', function () {
        var size = btn.getAttribute('data-font-btn');
        articleBody.setAttribute('data-font-size', size);
        fontBtns.forEach(function (b) {
          var active = b.getAttribute('data-font-btn') === size;
          b.classList.remove('hover:text-orange-600');
          b.classList.toggle('is-active', active);
          b.classList.toggle('bg-orange-600', active);
          b.classList.toggle('text-white', active);
          b.classList.toggle('text-neutral-500', !active);
          b.style.color = active ? '#ffffff' : '';
          b.style.webkitTextFillColor = active ? '#ffffff' : '';
        });
      });
    });
  }

  var copyBtn = document.getElementById('dpi-copy-link');
  var shareWrap = document.getElementById('dpi-share-wrap');
  var shareMenu = document.getElementById('dpi-share-menu');
  var copyToast = document.getElementById('dpi-copy-toast');
  var copyToastTimer = null;

  var showCopyToast = function () {
    if (!copyToast) return;
    copyToast.classList.remove('hidden');
    copyToast.classList.add('flex');
    if (copyToastTimer) clearTimeout(copyToastTimer);
    copyToastTimer = setTimeout(function () {
      copyToast.classList.add('hidden');
      copyToast.classList.remove('flex');
    }, 2500);
  };

  var copyTextSafe = function (text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(showCopyToast).catch(function () {
        fallbackCopy(text);
      });
    } else {
      fallbackCopy(text);
    }
  };

  var fallbackCopy = function (text) {
    try {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      showCopyToast();
    } catch (e) {}
  };

  var setShareMenuOpen = function (open) {
    if (!shareMenu || !copyBtn) return;
    shareMenu.hidden = !open;
    copyBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  if (copyBtn) {
    var shareUrl = copyBtn.getAttribute('data-url') || window.location.href;
    var shareTitle = copyBtn.getAttribute('data-title') || document.title;
    var hasNativeShare = typeof navigator.share === 'function';
    var isMobileDevice = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '') ||
      (window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

    if (shareMenu) {
      var nativeOpt = shareMenu.querySelector('[data-share-action="native"]');
      if (nativeOpt && hasNativeShare) {
        nativeOpt.hidden = false;
      }
      var copyOpt = shareMenu.querySelector('[data-share-action="copy"]');
      if (copyOpt) {
        copyOpt.addEventListener('click', function () {
          setShareMenuOpen(false);
          copyTextSafe(shareUrl);
        });
      }
      if (nativeOpt) {
        nativeOpt.addEventListener('click', function () {
          setShareMenuOpen(false);
          if (hasNativeShare) {
            navigator.share({ title: shareTitle, text: shareTitle, url: shareUrl }).catch(function () {});
          }
        });
      }
      shareMenu.querySelectorAll('a.dpi-share-item').forEach(function (link) {
        link.addEventListener('click', function () {
          setShareMenuOpen(false);
        });
      });
    }

    copyBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (isMobileDevice && hasNativeShare) {
        navigator.share({ title: shareTitle, text: shareTitle, url: shareUrl }).catch(function (err) {
          if (!err || err.name !== 'AbortError') {
            setShareMenuOpen(true);
          }
        });
        return;
      }
      if (shareMenu) {
        setShareMenuOpen(shareMenu.hidden);
      } else {
        copyTextSafe(shareUrl);
      }
    });

    document.addEventListener('click', function (e) {
      if (shareMenu && !shareMenu.hidden && shareWrap && !shareWrap.contains(e.target)) {
        setShareMenuOpen(false);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && shareMenu && !shareMenu.hidden) {
        setShareMenuOpen(false);
      }
    });
  }

  // 11. Back to Top
  var topBtn = document.getElementById('dpi-back-to-top');
  if (topBtn) {
    topBtn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
  }

  // 12. Sidebar Real-Database Newsletter Form (LiteSpeed-safe REST API)
  var nlForm = document.getElementById('dpi-newsletter-form');
  var nlMsg = document.getElementById('dpi-newsletter-msg');
  var nlMsgText = document.getElementById('dpi-newsletter-msg-text');
  var nlErr = document.getElementById('dpi-newsletter-err');
  var nlEmail = document.getElementById('dpi-nl-email');
  var nlHp = document.getElementById('dpi-nl-hp');
  var nlSubmit = document.getElementById('dpi-nl-submit');
  var nlBtnText = document.getElementById('dpi-nl-btn-text');
  var nlCfg = typeof window.dpiNewsletterConfig === 'object' && window.dpiNewsletterConfig ? window.dpiNewsletterConfig : null;

  if (nlForm && nlMsg) {
    nlForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (nlErr) {
        nlErr.textContent = '';
        nlErr.classList.add('hidden');
      }
      var emailVal = nlEmail ? nlEmail.value.trim() : '';
      if (!emailVal || !nlCfg || !nlCfg.subscribeUrl) return;

      if (nlSubmit) nlSubmit.disabled = true;
      if (nlBtnText) nlBtnText.textContent = 'Subscribing...';

      fetch(nlCfg.subscribeUrl, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          email: emailVal,
          website: nlHp ? nlHp.value : '',
          source: 'sidebar'
        })
      })
        .then(function (r) {
          return r.json().then(function (data) {
            return { ok: r.ok, data: data };
          });
        })
        .then(function (res) {
          if (nlSubmit) nlSubmit.disabled = false;
          if (nlBtnText) nlBtnText.textContent = 'Subscribe to Daily Dispatch';

          if (res.ok && res.data && (res.data.status === 'subscribed' || res.data.status === 'already_subscribed')) {
            if (nlMsgText && res.data.message) nlMsgText.textContent = res.data.message;
            nlForm.classList.add('hidden');
            nlMsg.classList.remove('hidden');
          } else {
            if (nlErr) {
              nlErr.textContent = (res.data && res.data.message) || 'Please enter a valid email address.';
              nlErr.classList.remove('hidden');
            }
          }
        })
        .catch(function () {
          if (nlSubmit) nlSubmit.disabled = false;
          if (nlBtnText) nlBtnText.textContent = 'Subscribe to Daily Dispatch';
          if (nlErr) {
            nlErr.textContent = 'Connection error. Please try again.';
            nlErr.classList.remove('hidden');
          }
        });
    });
  }

  // 13. Sidebar Real-Database Strategic Readiness Poll (LiteSpeed-safe REST API)
  var pollBox = document.getElementById('dpi-sidebar-poll');
  var pollCfg = typeof window.dpiPollConfig === 'object' && window.dpiPollConfig ? window.dpiPollConfig : null;
  if (pollBox && pollCfg && pollCfg.activeUrl && pollCfg.voteUrl) {
    var pollTotalEl = document.getElementById('dpi-poll-total');
    var pollQuestionEl = document.getElementById('dpi-poll-question');
    var pollOptionsEl = document.getElementById('dpi-poll-options');
    var pollNote = document.getElementById('dpi-poll-note');
    var pollId = parseInt(pollBox.getAttribute('data-poll-id'), 10) || 0;
    var pollSubmitting = false;

    var getPollToken = function () {
      try {
        var tk = localStorage.getItem('dpi_poll_token_v1');
        if (tk && tk.length >= 16) return tk;
        tk = 'dp_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
        localStorage.setItem('dpi_poll_token_v1', tk);
        return tk;
      } catch (e) {
        return 'dp_mem_' + Date.now().toString(36);
      }
    };

    var voterToken = getPollToken();

    var renderLivePoll = function (data, customNote) {
      if (!data || !Array.isArray(data.options) || !data.options.length) return;
      pollId = data.id || pollId;
      pollBox.setAttribute('data-poll-id', String(pollId));
      var total = parseInt(data.totalVotes, 10) || 0;
      var votedIdx = (data.userVotedIdx !== null && data.userVotedIdx !== undefined) ? parseInt(data.userVotedIdx, 10) : null;
      var showResults = (votedIdx !== null) || !data.isOpen;

      if (pollTotalEl) pollTotalEl.textContent = total + (total === 1 ? ' vote' : ' votes');
      if (pollQuestionEl && data.question) pollQuestionEl.textContent = data.question;

      if (pollOptionsEl) {
        pollOptionsEl.innerHTML = data.options.map(function (opt) {
          var isSel = votedIdx !== null && opt.idx === votedIdx;
          var borderCls = isSel ? 'border-orange-600' : 'border-gray-200 dark:border-neutral-800 hover:border-orange-400';
          var disabledAttr = showResults ? ' disabled' : '';
          var pctHidden = showResults ? '' : ' hidden';
          var widthPct = showResults ? (opt.pct || 0) : 0;
          return '<button type="button" data-poll-opt="' + opt.idx + '"' + disabledAttr + ' class="dpi-poll-opt w-full text-left p-3 rounded-xl border ' + borderCls + ' cursor-pointer bg-gray-50/40 dark:bg-neutral-800/30 transition-all">' +
            '<div class="flex items-center justify-between text-xs gap-2">' +
              '<span class="font-medium text-[#111827] dark:text-neutral-200">' + escHtml(opt.label) + '</span>' +
              '<span class="dpi-poll-pct' + pctHidden + ' font-bold font-mono text-[#111827] dark:text-white shrink-0 tabular-nums">' + (opt.pct || 0) + '%</span>' +
            '</div>' +
            '<div class="dpi-poll-bar' + pctHidden + ' w-full bg-gray-200 dark:bg-neutral-700 h-1.5 rounded-full overflow-hidden mt-1.5">' +
              '<div class="dpi-poll-fill h-full bg-orange-600 transition-all duration-500" style="width: ' + widthPct + '%;"></div>' +
            '</div>' +
          '</button>';
        }).join('');

        if (!showResults) {
          pollOptionsEl.querySelectorAll('.dpi-poll-opt').forEach(function (btn) {
            btn.addEventListener('click', function () {
              if (pollSubmitting) return;
              var optIdx = parseInt(btn.getAttribute('data-poll-opt'), 10);
              if (isNaN(optIdx)) return;
              pollSubmitting = true;
              if (pollNote) {
                pollNote.textContent = 'Recording your vote...';
                pollNote.classList.remove('text-emerald-600', 'font-bold');
              }
              var voteHeaders = { 'Content-Type': 'application/json' };
              if (pollCfg.restNonce) voteHeaders['X-WP-Nonce'] = pollCfg.restNonce;
              fetch(pollCfg.voteUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: voteHeaders,
                body: JSON.stringify({ poll_id: pollId, option_idx: optIdx, token: voterToken })
              })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (res) {
                  pollSubmitting = false;
                  if (res && Array.isArray(res.options)) {
                    var msg = res.alreadyClosed
                      ? 'Voting is closed — showing final verified results.'
                      : (res.alreadyVoted ? '✓ Your vote was already recorded for this poll.' : '✓ Your verified vote has been recorded.');
                    renderLivePoll(res, msg);
                  }
                })
                .catch(function () {
                  pollSubmitting = false;
                  if (pollNote) pollNote.textContent = 'Could not submit vote right now. Please try again.';
                });
            });
          });
        }
      }

      if (pollNote) {
        if (customNote) {
          pollNote.textContent = customNote;
          pollNote.classList.add('text-emerald-600', 'font-bold');
        } else if (!data.isOpen) {
          pollNote.textContent = 'Voting is closed — showing final verified results.';
          pollNote.classList.remove('text-emerald-600', 'font-bold');
        } else if (votedIdx !== null) {
          pollNote.textContent = '✓ Your verified vote has been recorded.';
          pollNote.classList.add('text-emerald-600', 'font-bold');
        } else {
          pollNote.textContent = data.closesLabel
            ? 'Cast your vote • Closes ' + data.closesLabel
            : 'Cast your vote to see real-time defense community results.';
          pollNote.classList.remove('text-emerald-600', 'font-bold');
        }
      }
    };

    // Hydrate live counts & check if this visitor already voted (bypasses LiteSpeed page cache)
    var pSep = pollCfg.activeUrl.indexOf('?') === -1 ? '?' : '&';
    var activeHeaders = {};
    if (pollCfg.restNonce) activeHeaders['X-WP-Nonce'] = pollCfg.restNonce;
    fetch(pollCfg.activeUrl + pSep + 'poll_id=' + encodeURIComponent(pollId) + '&token=' + encodeURIComponent(voterToken) + '&_t=' + Date.now(), {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: activeHeaders
    })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (data && !data.empty && Array.isArray(data.options)) {
          renderLivePoll(data);
        }
      })
      .catch(function () {});
  }

  // 14. Cache-Safe Single Article View Ping (works with LiteSpeed full-page cache)
  var viewCfg = typeof window.dpiViewConfig === 'object' && window.dpiViewConfig ? window.dpiViewConfig : null;
  if (viewCfg && viewCfg.hitUrl && viewCfg.postId) {
    var vwKey = 'dpi_viewed_' + viewCfg.postId;
    var alreadyPinged = false;
    try { alreadyPinged = sessionStorage.getItem(vwKey) === '1'; } catch (e) {}
    if (!alreadyPinged) {
      try { sessionStorage.setItem(vwKey, '1'); } catch (e) {}
      setTimeout(function () {
        fetch(viewCfg.hitUrl, {
          method: 'POST',
          credentials: 'same-origin',
          cache: 'no-store',
          keepalive: true,
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ post_id: viewCfg.postId })
        }).catch(function () {});
      }, 1200);
    }
  }

  // 15. Close Archive Filter Dropdowns on outside click, Escape, or opening a sibling dropdown
  var archiveDds = document.querySelectorAll('.dpi-archive-dd');
  if (archiveDds.length) {
    archiveDds.forEach(function (dd) {
      dd.addEventListener('toggle', function () {
        if (dd.open) {
          archiveDds.forEach(function (other) {
            if (other !== dd && other.open) other.open = false;
          });
        }
      });
    });
    document.addEventListener('click', function (e) {
      archiveDds.forEach(function (dd) {
        if (dd.open && !dd.contains(e.target)) {
          dd.open = false;
        }
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        archiveDds.forEach(function (dd) {
          if (dd.open) dd.open = false;
        });
      }
    });
  }

  // 16. Interactive Right-Edge Support Button (Cursor/Scroll/Touch-Tracking Eyes + Popover + Vertical Drag)
  var supDock = document.getElementById('dpi-support-dock');
  var supPill = document.getElementById('dpi-support-pill');
  if (supDock && supPill) {
    var supAvatar = supDock.querySelector('.dpi-sup-avatar');
    var supPopover = document.getElementById('dpi-support-popover');
    var supCloseBtn = supDock.querySelector('.dpi-sup-pop-close');
    var supReduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var SUP_POS_KEY = 'dpi_support_top_px_v2';

    var isCompactTouchMode = function () {
      return window.innerWidth < 640 || (window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches);
    };

    var setSupPopoverOpen = function (open) {
      supDock.classList.toggle('is-open', !!open);
      supPill.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (supPopover) supPopover.setAttribute('aria-hidden', open ? 'false' : 'true');
    };

    var setEyes = function (ex, ey) {
      supDock.style.setProperty('--dpi-eye-x', ex.toFixed(2) + 'px');
      supDock.style.setProperty('--dpi-eye-y', ey.toFixed(2) + 'px');
    };

    var getSupMinTop = function () {
      var bar = document.getElementById('wpadminbar');
      var barH = 0;
      if (bar) {
        var bRect = bar.getBoundingClientRect();
        if (bRect.bottom > 0 && window.innerWidth > 600) {
          barH = Math.round(bRect.bottom);
        }
      }
      return Math.max(66, barH + 66);
    };

    var clampSupTop = function (px) {
      var minTop = getSupMinTop();
      var maxTop = Math.max(minTop + 20, window.innerHeight - 54);
      return Math.max(minTop, Math.min(maxTop, px));
    };

    // Restore saved vertical position (defaults to top-right corner on all pages & devices)
    try {
      var savedTop = parseFloat(localStorage.getItem(SUP_POS_KEY));
      if (!isNaN(savedTop) && savedTop >= 60) {
        supDock.style.top = clampSupTop(savedTop) + 'px';
      }
    } catch (e) {}

    window.addEventListener('resize', function () {
      if (supDock.style.top) {
        var curTop = parseFloat(supDock.style.top);
        if (!isNaN(curTop)) {
          supDock.style.top = clampSupTop(curTop) + 'px';
        }
      }
    }, { passive: true });

    // Eye tracking: Desktop cursor (60fps + proximity) + Content-Aware Reading Scroll Tracking (Desktop & Mobile) + Touch/Idle curiosity
    if (supAvatar && !supReduceMotion) {
      var eyeRaf = 0;
      var scrollEyeRaf = 0;
      var lastPtrX = 0;
      var lastPtrY = 0;
      var lastMouseMoveTs = 0;
      var lastScrollY = window.scrollY || 0;
      var resetEyeTimer = null;
      var scrollEyeTimer = null;
      var readTargetsCache = null;

      var getReadTargets = function () {
        if (readTargetsCache && readTargetsCache.length) return readTargetsCache;
        var sel = '#dpi-article-body h2, #dpi-article-body h3, #dpi-article-body p, #dpi-article-body figure, #dpi-feed-container > article, .dpi-qa-card, main h2, main h3, main p, main figure';
        readTargetsCache = Array.prototype.slice.call(document.querySelectorAll(sel));
        return readTargetsCache;
      };

      var lookAtPoint = function (px, py, checkNear, maxEx, maxEy) {
        var rect = supAvatar.getBoundingClientRect();
        if (!rect.width) return;
        var cx = rect.left + rect.width / 2;
        var cy = rect.top + rect.height / 2;
        var dx = px - cx;
        var dy = py - cy;
        var dist = Math.hypot(dx, dy);
        // Map full viewport horizontally & vertically so eyes sweep left-to-right AND up-to-down smoothly
        var nx = Math.max(-1, Math.min(1, ((px / Math.max(1, window.innerWidth)) - 0.5) * 2));
        var ny = Math.max(-1, Math.min(1, (dy / Math.max(180, window.innerHeight * 0.45))));
        // Blend direct proximity vector when cursor is near the avatar for precise 360-degree tracking
        if (dist < 220 && dist > 1) {
          var blend = 1 - (dist / 220);
          var nearX = Math.max(-1, Math.min(1, dx / 70));
          var nearY = Math.max(-1, Math.min(1, dy / 70));
          nx = nx * (1 - blend) + nearX * blend;
          ny = ny * (1 - blend) + nearY * blend;
        }
        var mag = Math.hypot(nx, ny);
        if (mag > 1) {
          nx /= mag;
          ny /= mag;
        }
        setEyes(nx * (maxEx || 5.2), ny * (maxEy || 4.5));
        if (checkNear) {
          supDock.classList.toggle('is-near', dist < 165);
        }
      };

      var updateEyes = function () {
        eyeRaf = 0;
        lookAtPoint(lastPtrX, lastPtrY, true);
      };

      var updateReadingEyes = function () {
        scrollEyeRaf = 0;
        if (supDock.classList.contains('is-open') || supDock.classList.contains('is-smiling') || supDock.classList.contains('is-sleeping') || supDock.classList.contains('is-dragging')) {
          return;
        }
        // Let active mouse movement lead; seamlessly take over once user scrolls without moving cursor
        if (!isCompactTouchMode() && (Date.now() - lastMouseMoveTs) < 1100) {
          return;
        }

        var curY = window.scrollY || 0;
        var delta = curY - lastScrollY;
        lastScrollY = curY;

        var maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        var progress = Math.max(0, Math.min(1, curY / maxScroll));

        // Base reading scan across the active viewport content (sweeps left-to-right like reading lines)
        var scanX = (Math.sin(curY / 90) * 2.9) - 1.35;
        var dirY = Math.abs(delta) > 1.5 ? (delta > 0 ? 1.4 : -1.4) : 0;
        var baseY = -2.4 + (progress * 5.6) + dirY;

        // Focus toward the content block (heading, paragraph, image, or card) currently in the reading line
        var targets = getReadTargets();
        var focusY = window.innerHeight * 0.42;
        var bestEl = null;
        var bestDist = Infinity;
        for (var i = 0; i < targets.length; i++) {
          var r = targets[i].getBoundingClientRect();
          if (r.height < 18 || r.width < 60 || r.bottom < 70 || r.top > window.innerHeight - 40) continue;
          var midY = r.top + (r.height / 2);
          var d = Math.abs(midY - focusY);
          if (d < bestDist) {
            bestDist = d;
            bestEl = r;
          }
        }

        if (bestEl) {
          // Sweep gently across the active content block's width as user reads down through it
          var blockSpan = Math.max(1, bestEl.height);
          var withinBlock = Math.max(0, Math.min(1, (focusY - bestEl.top) / blockSpan));
          var readPointX = bestEl.left + (bestEl.width * (0.18 + (0.64 * ((withinBlock + ((Math.sin(curY / 110) + 1) * 0.25)) % 1))));
          var readPointY = Math.max(80, Math.min(window.innerHeight - 60, bestEl.top + (bestEl.height * 0.5) + (dirY * 22)));
          lookAtPoint(readPointX, readPointY, false, 4.6, 4.1);
        } else {
          setEyes(Math.max(-4.6, Math.min(4.6, scanX)), Math.max(-4.0, Math.min(4.2, baseY)));
        }

        // Gently settle gaze back toward the page content shortly after scrolling pauses
        clearTimeout(scrollEyeTimer);
        scrollEyeTimer = setTimeout(function () {
          if (supDock.classList.contains('is-open') || supDock.classList.contains('is-sleeping') || supDock.classList.contains('is-smiling')) return;
          if (!isCompactTouchMode() && (Date.now() - lastMouseMoveTs) < 1100) return;
          var settledY = -1.8 + (progress * 4.4);
          setEyes(-1.6, Math.max(-3.0, Math.min(3.4, settledY)));
        }, 700);
      };

      window.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        lastPtrX = e.clientX;
        lastPtrY = e.clientY;
        lastMouseMoveTs = Date.now();
        if (!eyeRaf) {
          eyeRaf = window.requestAnimationFrame(updateEyes);
        }
      }, { passive: true });

      document.addEventListener('mouseleave', function () {
        supDock.classList.remove('is-near');
        setEyes(0, 0);
      });

      // Mobile / Touch interactivity: glance toward any tap on screen
      window.addEventListener('touchstart', function (e) {
        if (!e.touches || !e.touches.length) return;
        var t = e.touches[0];
        lookAtPoint(t.clientX, t.clientY, false);
        clearTimeout(resetEyeTimer);
        resetEyeTimer = setTimeout(function () {
          if (!supDock.classList.contains('is-open')) setEyes(0, 0);
        }, 1200);
      }, { passive: true });

      // Content-aware reading eye tracking on scroll (ALL pages, both desktop & mobile)
      window.addEventListener('scroll', function () {
        if (!scrollEyeRaf) {
          scrollEyeRaf = window.requestAnimationFrame(updateReadingEyes);
        }
      }, { passive: true });

      // Playful idle glance on touch devices when resting
      setInterval(function () {
        if (!isCompactTouchMode() || supDock.classList.contains('is-open') || supDock.classList.contains('is-dragging') || supDock.classList.contains('is-sleeping')) return;
        if (document.hidden) return;
        var glances = [
          [-2.6, -1.2],
          [-2.8, 1.4],
          [-1.5, -2.2],
          [0, 0]
        ];
        var pick = glances[Math.floor(Math.random() * glances.length)];
        setEyes(pick[0], pick[1]);
        setTimeout(function () {
          if (!supDock.classList.contains('is-open') && !supDock.classList.contains('is-sleeping')) setEyes(0, 0);
        }, 900);
      }, 5200);
    }

    // Smooth vertical dragging along right edge (preserves tap/click if not dragged)
    var dragging = false;
    var movedBeyondThreshold = false;
    var suppressClickUntil = 0;
    var dragStartY = 0;
    var dragStartTop = 0;
    var activePointerId = null;

    supPill.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 && e.pointerType === 'mouse') return;
      dragging = true;
      movedBeyondThreshold = false;
      activePointerId = e.pointerId;
      dragStartY = e.clientY;
      dragStartTop = supDock.getBoundingClientRect().top;
    });

    window.addEventListener('pointermove', function (e) {
      if (!dragging || e.pointerId !== activePointerId) return;
      var dy = e.clientY - dragStartY;
      var threshold = e.pointerType === 'touch' ? 9 : 5;
      if (!movedBeyondThreshold && Math.abs(dy) > threshold) {
        movedBeyondThreshold = true;
        supDock.classList.add('is-dragging');
        setSupPopoverOpen(false);
      }
      if (movedBeyondThreshold) {
        var nextTop = clampSupTop(dragStartTop + dy);
        supDock.style.top = nextTop + 'px';
      }
    }, { passive: true });

    var endDrag = function (e) {
      if (!dragging || (activePointerId !== null && e.pointerId !== activePointerId)) return;
      dragging = false;
      activePointerId = null;
      supDock.classList.remove('is-dragging');
      if (movedBeyondThreshold) {
        suppressClickUntil = Date.now() + 280;
        var rect = supDock.getBoundingClientRect();
        try {
          localStorage.setItem(SUP_POS_KEY, String(Math.round(rect.top)));
        } catch (err) {}
      }
      movedBeyondThreshold = false;
    };

    window.addEventListener('pointerup', endDrag);
    window.addEventListener('pointercancel', endDrag);

    // Click behavior: Desktop opens Buy Me a Coffee directly; Mobile toggles interactive coffee card
    supPill.addEventListener('click', function (e) {
      if (Date.now() < suppressClickUntil) {
        e.preventDefault();
        e.stopPropagation();
        return;
      }
      if (isCompactTouchMode()) {
        e.preventDefault();
        setSupPopoverOpen(!supDock.classList.contains('is-open'));
      }
    });

    if (supCloseBtn) {
      supCloseBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        setSupPopoverOpen(false);
      });
    }

    document.addEventListener('click', function (e) {
      if (supDock.classList.contains('is-open') && !supDock.contains(e.target)) {
        setSupPopoverOpen(false);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && supDock.classList.contains('is-open')) {
        setSupPopoverOpen(false);
      }
    });

    // Mascot Life-Cycle: First-Visit Greeting, Reading/Idle Sleep, Wake-Up on Page Change & Deep-Read Cheer
    var supSpeech = document.getElementById('dpi-support-speech');
    var GREET_KEY = 'dpi_mascot_greeted_v1';
    var SLEEP_KEY = 'dpi_mascot_sleeping_v1';
    var PATH_KEY = 'dpi_mascot_last_path_v1';
    var CHEER_KEY = 'dpi_mascot_read_cheer_v1';
    var speechTimer = null;
    var wakeAnimTimer = null;
    var greetAnimTimer = null;
    var idleSleepTimer = null;
    var stayNapTimer = null;
    var isSleeping = false;
    var sleepWakeShownThisNap = false;

    var getSess = function (k) {
      try { return sessionStorage.getItem(k); } catch (e) { return null; }
    };
    var setSess = function (k, v) {
      try { sessionStorage.setItem(k, v); } catch (e) {}
    };
    var delSess = function (k) {
      try { sessionStorage.removeItem(k); } catch (e) {}
    };

    var hideSpeech = function () {
      clearTimeout(speechTimer);
      supDock.classList.remove('has-speech');
      if (supSpeech) supSpeech.setAttribute('aria-hidden', 'true');
    };

    var showSpeech = function (msg, durationMs) {
      if (!supSpeech || !msg) return;
      if (document.body.classList.contains('dpi-quiz-running')) return;
      if (supDock.classList.contains('is-open') || supDock.classList.contains('is-dragging')) return;
      supSpeech.textContent = msg;
      supSpeech.setAttribute('aria-hidden', 'false');
      supDock.classList.add('has-speech');
      clearTimeout(speechTimer);
      speechTimer = setTimeout(hideSpeech, durationMs || 4200);
    };

    var getGreetingText = function () {
      var hr = new Date().getHours();
      if (hr >= 5 && hr < 12) return 'Good morning! Welcome to DPI \uD83D\uDC4B';
      if (hr >= 12 && hr < 17) return 'Good afternoon! Welcome to DPI \uD83D\uDC4B';
      if (hr >= 17 && hr < 22) return 'Good evening! Welcome to DPI \uD83D\uDC4B';
      return 'Late-night intel briefing? \uD83D\uDC4B';
    };

    var enterSleep = function () {
      if (isSleeping) return;
      if (document.body.classList.contains('dpi-quiz-running')) return;
      if (supDock.classList.contains('is-open') || supDock.classList.contains('is-dragging')) return;
      isSleeping = true;
      sleepWakeShownThisNap = false;
      hideSpeech();
      supDock.classList.remove('is-greeting', 'is-waking', 'is-near');
      supDock.classList.add('is-sleeping');
      setSess(SLEEP_KEY, '1');
    };

    var scheduleIdleSleep = function () {
      clearTimeout(idleSleepTimer);
      // Doze off after 40s of stillness while reading/pausing
      idleSleepTimer = setTimeout(enterSleep, 40000);
    };

    var scheduleStayNap = function () {
      clearTimeout(stayNapTimer);
      // Cozy reading nap after staying on the same page for 75s without interacting with the mascot
      stayNapTimer = setTimeout(enterSleep, 75000);
    };

    var wakeUp = function (customMsg, forceSpeech) {
      if (!isSleeping && !forceSpeech) return;
      isSleeping = false;
      supDock.classList.remove('is-sleeping');
      delSess(SLEEP_KEY);
      supDock.classList.add('is-waking');
      clearTimeout(wakeAnimTimer);
      wakeAnimTimer = setTimeout(function () {
        supDock.classList.remove('is-waking');
      }, 950);

      if (customMsg && (!sleepWakeShownThisNap || forceSpeech)) {
        sleepWakeShownThisNap = true;
        showSpeech(customMsg, 3400);
      }
      scheduleIdleSleep();
      scheduleStayNap();
    };

    // 1) Page-load check: Wake up if sleeping on previous page, else greet on very first visit
    var curPath = window.location.pathname + window.location.search;
    var prevPath = getSess(PATH_KEY);
    var wasSleepingBeforeNav = getSess(SLEEP_KEY) === '1';
    var alreadyGreeted = getSess(GREET_KEY) === '1';
    setSess(PATH_KEY, curPath);

    if (wasSleepingBeforeNav && prevPath && prevPath !== curPath) {
      delSess(SLEEP_KEY);
      var wakeLines = [
        'New briefing \u2014 I\u2019m awake! \u2615',
        'Back on watch! Ready for intel \uD83D\uDC4B',
        'Ooh, new page \u2014 wide awake! \u2615'
      ];
      var wakePick = wakeLines[Math.floor(Math.random() * wakeLines.length)];
      setTimeout(function () {
        wakeUp(wakePick, true);
      }, 650);
    } else if (!alreadyGreeted) {
      setSess(GREET_KEY, '1');
      delSess(SLEEP_KEY);
      setTimeout(function () {
        if (document.body.classList.contains('dpi-quiz-running')) return;
        supDock.classList.add('is-greeting');
        showSpeech(getGreetingText(), 4600);
        clearTimeout(greetAnimTimer);
        greetAnimTimer = setTimeout(function () {
          supDock.classList.remove('is-greeting');
        }, 1600);
      }, 1100);
    } else if (wasSleepingBeforeNav) {
      // Same page reload after sleeping -> gently wake up
      delSess(SLEEP_KEY);
    }

    // Start sleep timers on every page
    scheduleIdleSleep();
    scheduleStayNap();

    // Wake up immediately when hovering or tapping the mascot directly
    supPill.addEventListener('pointerenter', function () {
      hideSpeech();
      if (isSleeping) {
        wakeUp('', false);
      } else {
        scheduleIdleSleep();
        scheduleStayNap();
      }
    });
    supPill.addEventListener('pointerdown', function () {
      hideSpeech();
      if (isSleeping) {
        wakeUp('', false);
      } else {
        scheduleIdleSleep();
        scheduleStayNap();
      }
    });

    // Reset idle timer on page interactions (wakes up if user becomes active again after idle sleep)
    var lastActTs = 0;
    var onUserActivity = function (ev) {
      var now = Date.now();
      if (now - lastActTs < 400) return;
      lastActTs = now;
      // Clicking/tapping/keying wakes up from sleep immediately; gentle reading scroll does not cancel long-stay nap
      if (isSleeping && ev && ev.type !== 'scroll') {
        wakeUp('Back on watch! \u2615', false);
      } else if (!isSleeping) {
        scheduleIdleSleep();
      }
    };
    window.addEventListener('pointerdown', onUserActivity, { passive: true });
    window.addEventListener('keydown', onUserActivity, { passive: true });
    window.addEventListener('scroll', onUserActivity, { passive: true });

    // Trigger a beaming celebratory smile with rosy cheeks + hearts when clicking Buy Me a Coffee!
    var smileTimer = null;
    var triggerCelebrationSmile = function () {
      supDock.classList.remove('is-sleeping', 'is-waking', 'is-greeting');
      supDock.classList.add('is-smiling');
      clearTimeout(smileTimer);
      setTimeout(function () {
        showSpeech('Thank you! You\u2019re awesome \uD83E\uDDE1\u2615', 3800);
      }, 120);
      smileTimer = setTimeout(function () {
        supDock.classList.remove('is-smiling');
      }, 4200);
    };

    var supCtaBtn = supDock.querySelector('.dpi-sup-pop-cta');
    if (supCtaBtn) {
      supCtaBtn.addEventListener('click', function () {
        setSupPopoverOpen(false);
        triggerCelebrationSmile();
      });
    }
    supPill.addEventListener('click', function () {
      if (!isCompactTouchMode() && Date.now() >= suppressClickUntil) {
        triggerCelebrationSmile();
      }
    });

    // End-of-article reading cheer (fires once PER article, even if mascot took a reading nap)
    var articleBodyEl = document.getElementById('dpi-article-body');
    if (articleBodyEl) {
      var cheerPageKey = CHEER_KEY + '_' + window.location.pathname;
      if (getSess(cheerPageKey) !== '1') {
        var readCheerFired = false;
        var cheerLines = [
          'Great read! Fuel the desk? \u2615',
          'Dossier complete! Coffee? \u2615',
          'Finished reading! Enjoyed it? \u2615'
        ];
        var checkReadCheer = function () {
          if (readCheerFired) return;
          var rect = articleBodyEl.getBoundingClientRect();
          if (rect.height > 180 && (window.scrollY || 0) > 120 && rect.bottom <= window.innerHeight + 160) {
            readCheerFired = true;
            setSess(cheerPageKey, '1');
            // Gently wake from reading nap if needed so reader always sees the end-of-article cheer
            if (isSleeping) {
              isSleeping = false;
              supDock.classList.remove('is-sleeping');
              delSess(SLEEP_KEY);
            }
            supDock.classList.add('is-greeting');
            var pickCheer = cheerLines[Math.floor(Math.random() * cheerLines.length)];
            showSpeech(pickCheer, 5000);
            clearTimeout(greetAnimTimer);
            greetAnimTimer = setTimeout(function () {
              supDock.classList.remove('is-greeting');
            }, 1600);
            scheduleIdleSleep();
            scheduleStayNap();
          }
        };
        window.addEventListener('scroll', checkReadCheer, { passive: true });
      }
    }
  }

  // 17. Native Contact Us Form (LiteSpeed-safe REST submission)
  var ctForm = document.getElementById('dpi-contact-form');
  if (ctForm) {
    var ctBtn = document.getElementById('dpi-ct-submit');
    var ctBtnText = document.getElementById('dpi-ct-btn-text');
    var ctFeedback = document.getElementById('dpi-ct-feedback');
    var ctEndpoint = ctForm.getAttribute('data-endpoint') || '';

    var showCtMsg = function (msg, isOk) {
      if (!ctFeedback) return;
      ctFeedback.textContent = msg;
      ctFeedback.classList.remove('hidden', 'is-success', 'is-error');
      ctFeedback.classList.add(isOk ? 'is-success' : 'is-error');
    };

    ctForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!ctEndpoint) return;

      var payload = {
        topic: (ctForm.querySelector('#dpi-ct-topic') || {}).value || 'general',
        name: ((ctForm.querySelector('#dpi-ct-name') || {}).value || '').trim(),
        email: ((ctForm.querySelector('#dpi-ct-email') || {}).value || '').trim(),
        subject: ((ctForm.querySelector('#dpi-ct-subject') || {}).value || '').trim(),
        message: ((ctForm.querySelector('#dpi-ct-message') || {}).value || '').trim(),
        company_url: ((ctForm.querySelector('#dpi-ct-hp') || {}).value || '').trim()
      };

      if (payload.name.length < 2) {
        showCtMsg('Please enter your name.', false);
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) {
        showCtMsg('Please enter a valid email address.', false);
        return;
      }
      if (payload.subject.length < 3) {
        showCtMsg('Please enter a brief subject.', false);
        return;
      }
      if (payload.message.length < 10) {
        showCtMsg('Please write at least 10 characters in your message.', false);
        return;
      }

      if (ctBtn) ctBtn.disabled = true;
      if (ctBtnText) ctBtnText.textContent = 'Sending...';
      if (ctFeedback) ctFeedback.classList.add('hidden');

      fetch(ctEndpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
        .then(function (r) {
          return r.json().then(function (data) {
            return { ok: r.ok && data && data.ok, data: data };
          });
        })
        .then(function (res) {
          if (ctBtn) ctBtn.disabled = false;
          if (ctBtnText) ctBtnText.textContent = 'Send Message';
          if (res.ok) {
            showCtMsg((res.data && res.data.message) || 'Message sent! Thank you for contacting DefencePostInd.', true);
            ctForm.reset();
          } else {
            showCtMsg((res.data && res.data.message) || 'Could not send your message. Please check your entries and try again.', false);
          }
        })
        .catch(function () {
          if (ctBtn) ctBtn.disabled = false;
          if (ctBtnText) ctBtnText.textContent = 'Send Message';
          showCtMsg('Connection error. Please try again in a moment.', false);
        });
    });
  }

  // 18. Single Article Reading Progress Bar & Auto Table of Contents ("In This Dossier")
  var progFill = document.getElementById('dpi-read-progress-fill');
  var artBodyForRead = document.getElementById('dpi-article-body');
  if (progFill && artBodyForRead) {
    var progRaf = 0;
    var updateReadProgress = function () {
      progRaf = 0;
      var rect = artBodyForRead.getBoundingClientRect();
      var total = Math.max(1, rect.height - window.innerHeight * 0.45);
      var scrolled = Math.max(0, (window.innerHeight * 0.25) - rect.top);
      var pct = Math.max(0, Math.min(1, scrolled / total));
      progFill.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
    };
    window.addEventListener('scroll', function () {
      if (!progRaf) progRaf = window.requestAnimationFrame(updateReadProgress);
    }, { passive: true });
    window.addEventListener('resize', updateReadProgress, { passive: true });
    updateReadProgress();
  }

  var tocBox = document.getElementById('dpi-article-toc');
  var tocList = document.getElementById('dpi-toc-list');
  var tocCount = document.getElementById('dpi-toc-count');
  if (tocBox && tocList && artBodyForRead) {
    var headings = artBodyForRead.querySelectorAll('h2, h3');
    if (headings.length >= 3) {
      var usedIds = {};
      var itemsHtml = '';
      var validCount = 0;
      headings.forEach(function (h, i) {
        var text = (h.textContent || '').trim();
        if (!text) return;
        var slug = h.id || ('sec-' + text.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || ('heading-' + (i + 1)));
        if (usedIds[slug]) {
          slug += '-' + (i + 1);
        }
        usedIds[slug] = true;
        h.id = slug;
        var cls = h.tagName === 'H3' ? ' class="is-sub"' : '';
        itemsHtml += '<li' + cls + '><a href="#' + escHtml(slug) + '">' + escHtml(text) + '</a></li>';
        validCount++;
      });
      if (validCount >= 3) {
        tocList.innerHTML = itemsHtml;
        if (tocCount) tocCount.textContent = validCount + ' sections';
        tocBox.classList.remove('hidden');
      }
    }
  }
})();
