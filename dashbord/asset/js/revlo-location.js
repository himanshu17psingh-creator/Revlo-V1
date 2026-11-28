/*
====================================================================
 REVLO — revlo-location.js  (shared location module)

 ONE place that owns browser geolocation for every page.
 Load it as a normal <script> BEFORE dashboard.js, nearby-fuel.js
 and the refuel module. It exposes window.RevloLocation.

 API
   RevloLocation.getState()            -> 'granted'|'prompt'|'denied'|'unsupported'
   RevloLocation.getPosition(opts)     -> Promise<{ lat, lng, accuracy, ts, source }>
   RevloLocation.ensure(opts)          -> Promise<position|null>   (owns the UI)
   RevloLocation.forget()              -> clears cached position + flags (use on logout)

 getPosition opts
   accuracy  'low' (default) | 'high'      low = fast, battery-friendly
   maxAgeMs  default 10 min                 cached/recent fix is reused
   timeoutMs default 10 s
   ask       default false                  false = NEVER triggers the browser
                                            prompt (rejects 'prompt-needed').
                                            Pass true only from a user tap.

 Error codes (err.code)
   unsupported | denied | prompt-needed | timeout | unavailable

 Events (on document)
   revlo:location            detail = position, fired on every fresh GPS fix
   revlo:locationpermission  detail = { state }, fired when the user changes
                             the permission in browser/app settings

 Behaviour
 - Silent when permission is already granted (no UI, no prompt).
 - When not yet asked, ensure() shows a friendly "soft ask" card; the real
   browser prompt only appears after the user taps "Enable location".
   "Not now" is remembered for 7 days.
 - When denied, never re-prompts; shows a one-time help card per session.
 - If the user later turns location on in settings, the card disappears and
   consumers are notified automatically.
 - The last position is cached in sessionStorage (this tab only, 10 min).
====================================================================
*/

(() => {
  'use strict';

  if (window.RevloLocation) return;

  const SUPPORTED = 'geolocation' in navigator;

  const CACHE_KEY      = 'revlo_loc_v1';
  const GRANTED_FLAG   = 'revlo_loc_granted';
  const SNOOZE_KEY     = 'revlo_loc_snooze_until';
  const DENIED_SEEN    = 'revlo_loc_denied_seen';
  const SNOOZE_MS      = 7 * 24 * 60 * 60 * 1000;

  const DEFAULTS = Object.freeze({
    accuracy: 'low',
    maxAgeMs: 10 * 60 * 1000,
    timeoutMs: 10000,
    ask: false
  });

  const MESSAGES = Object.freeze({
    unsupported:     'Location is not supported on this device.',
    denied:          'Location access is turned off.',
    'prompt-needed': 'Location permission has not been granted yet.',
    timeout:         'Finding your location took too long.',
    unavailable:     "Couldn't determine your location."
  });


  /* ── storage helpers (never throw) ── */

  const ls = {
    get(k)    { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* unavailable */ } },
    del(k)    { try { window.localStorage.removeItem(k); } catch (e) { /* unavailable */ } }
  };

  const ss = {
    get(k)    { try { return window.sessionStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { window.sessionStorage.setItem(k, v); } catch (e) { /* unavailable */ } },
    del(k)    { try { window.sessionStorage.removeItem(k); } catch (e) { /* unavailable */ } }
  };

  function fail(code) {
    const err = new Error(MESSAGES[code] || code);
    err.code = code;
    return err;
  }

  function emit(name, detail) {
    document.dispatchEvent(new CustomEvent(name, { detail }));
  }


  /* ── cache ── */

  function readCache(accuracy, maxAgeMs) {
    try {
      const raw = ss.get(CACHE_KEY);
      if (!raw) return null;
      const c = JSON.parse(raw);
      if (!c || !Number.isFinite(c.lat) || !Number.isFinite(c.lng)) return null;
      if (Date.now() - c.ts > maxAgeMs) return null;
      // A 'low' fix must not be reused for a 'high' accuracy request.
      if (accuracy === 'high' && c.level !== 'high') return null;
      return { lat: c.lat, lng: c.lng, accuracy: c.accuracy, ts: c.ts, source: 'cache' };
    } catch (e) {
      return null;
    }
  }

  function writeCache(position, level) {
    ss.set(CACHE_KEY, JSON.stringify({ ...position, level }));
  }


  /* ── permission state ── */

  let permissionStatus = null;

  function onPermissionChange() {
    const state = permissionStatus.state;
    emit('revlo:locationpermission', { state });

    if (state === 'granted') {
      ls.set(GRANTED_FLAG, '1');
      removeCard();
      // Fresh fix so consumers waiting on a position get one.
      getPosition({ accuracy: 'low', maxAgeMs: 0 }).catch(() => {});
    } else if (state === 'denied') {
      ls.del(GRANTED_FLAG);
      ss.del(CACHE_KEY);
    }
  }

  async function getState() {
    if (!SUPPORTED) return 'unsupported';

    if (navigator.permissions && typeof navigator.permissions.query === 'function') {
      try {
        const status = await navigator.permissions.query({ name: 'geolocation' });
        if (!permissionStatus) {
          permissionStatus = status;
          status.addEventListener('change', onPermissionChange);
        }
        return status.state; // 'granted' | 'prompt' | 'denied'
      } catch (e) { /* Permissions API not available for geolocation */ }
    }

    // No Permissions API: trust our own record of a previous successful grant.
    return ls.get(GRANTED_FLAG) === '1' ? 'granted' : 'prompt';
  }


  /* ── position ── */

  const inflight = {};

  async function getPosition(options) {
    const o = { ...DEFAULTS, ...options };

    if (!SUPPORTED) throw fail('unsupported');

    const cached = readCache(o.accuracy, o.maxAgeMs);
    if (cached) return cached;

    const state = await getState();
    if (state === 'denied') throw fail('denied');
    if (state !== 'granted' && !o.ask) throw fail('prompt-needed');

    // Share a single lookup between callers asking at the same time.
    if (inflight[o.accuracy]) return inflight[o.accuracy];

    const request = new Promise((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const position = {
            lat: pos.coords.latitude,
            lng: pos.coords.longitude,
            accuracy: pos.coords.accuracy,
            ts: Date.now(),
            source: 'gps'
          };
          writeCache(position, o.accuracy);
          ls.set(GRANTED_FLAG, '1');
          emit('revlo:location', position);
          resolve(position);
        },
        (err) => {
          if (err && err.code === 1) {
            ls.del(GRANTED_FLAG);
            ss.del(CACHE_KEY);
            reject(fail('denied'));
          } else if (err && err.code === 3) {
            reject(fail('timeout'));
          } else {
            reject(fail('unavailable'));
          }
        },
        {
          enableHighAccuracy: o.accuracy === 'high',
          timeout: o.timeoutMs,
          maximumAge: o.maxAgeMs
        }
      );
    }).finally(() => { delete inflight[o.accuracy]; });

    inflight[o.accuracy] = request;
    return request;
  }


  /* ── UI: one small card, owned by this module ── */

  let currentCard = null;

  function injectStyles() {
    if (document.getElementById('rl-styles')) return;

    const style = document.createElement('style');
    style.id = 'rl-styles';
    style.textContent =
      '.rl-card{display:flex;align-items:center;gap:14px;flex-wrap:wrap;width:100%;max-width:var(--content-max,1580px);' +
      'margin:0 auto 18px;padding:14px 18px;border:1px solid var(--line,#DFE6EF);border-radius:16px;' +
      'background:var(--surface,#fff);box-shadow:var(--shadow-card,0 2px 8px rgba(15,23,42,.06));font-family:var(--font,inherit)}' +
      '.rl-icon{display:flex;align-items:center;justify-content:center;flex:0 0 auto;width:38px;height:38px;border-radius:11px;' +
      'background:var(--revlo-blue-soft,#EEF5FF);color:var(--revlo-blue,#2563EB)}' +
      '.rl-text{flex:1;min-width:200px}' +
      '.rl-title{margin:0;font-size:12px;font-weight:700;color:var(--text-primary,#172033)}' +
      '.rl-body{margin:3px 0 0;font-size:10px;line-height:1.5;color:var(--text-secondary,#59677D)}' +
      '.rl-actions{display:flex;gap:8px}' +
      '.rl-btn{min-height:36px;padding:0 14px;border:1px solid var(--line,#DFE6EF);border-radius:10px;' +
      'background:var(--surface-soft,#F8FAFC);color:var(--text-primary,#172033);font-size:10px;font-weight:700;cursor:pointer}' +
      '.rl-btn.primary{border-color:var(--revlo-blue,#2563EB);background:var(--revlo-blue,#2563EB);color:#fff}' +
      '.rl-btn:disabled{opacity:.6;cursor:wait}';
    document.head.appendChild(style);
  }

  function removeCard() {
    if (currentCard && currentCard.parentNode) currentCard.parentNode.removeChild(currentCard);
    currentCard = null;
  }

  /** actions: [{ label, primary, onClick(button) }] */
  function renderCard(mount, { title, body, actions }) {
    if (!mount) return null;

    injectStyles();
    removeCard();

    const card = document.createElement('div');
    card.className = 'rl-card';
    card.setAttribute('role', 'region');
    card.setAttribute('aria-label', title);

    const icon = document.createElement('div');
    icon.className = 'rl-icon';
    icon.innerHTML = '<i class="fa-solid fa-location-dot" aria-hidden="true"></i>';

    const text = document.createElement('div');
    text.className = 'rl-text';
    const h = document.createElement('p');
    h.className = 'rl-title';
    h.textContent = title;
    const p = document.createElement('p');
    p.className = 'rl-body';
    p.textContent = body;
    text.append(h, p);

    const row = document.createElement('div');
    row.className = 'rl-actions';
    (actions || []).forEach((a) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rl-btn' + (a.primary ? ' primary' : '');
      btn.textContent = a.label;
      btn.addEventListener('click', () => a.onClick(btn, p));
      row.appendChild(btn);
    });

    card.append(icon, text, row);
    mount.insertBefore(card, mount.firstChild);
    currentCard = card;
    return card;
  }

  function isSnoozed() {
    return Number(ls.get(SNOOZE_KEY) || 0) > Date.now();
  }

  function showSoftAsk(o) {
    return new Promise((resolve) => {
      const finish = (value) => { removeCard(); resolve(value); };

      renderCard(o.mount, {
        title: 'Use your location?',
        body: (o.reason || 'See nearby fuel prices and local weather.') +
              ' You can turn this off any time in your browser settings.',
        actions: [
          {
            label: 'Not now',
            onClick: () => { ls.set(SNOOZE_KEY, String(Date.now() + SNOOZE_MS)); finish(null); }
          },
          {
            label: 'Enable location',
            primary: true,
            onClick: async (btn, bodyEl) => {
              btn.disabled = true;
              try {
                // The tap above is the user's consent moment — the browser prompt is now allowed.
                finish(await getPosition({ ...o, ask: true }));
              } catch (err) {
                btn.disabled = false;
                if (err.code === 'denied') {
                  finish(await showDenied(o));
                } else {
                  bodyEl.textContent = "We couldn't get your location. Please try again.";
                }
              }
            }
          }
        ]
      });
    });
  }

  function showDenied(o) {
    // Once per session is enough — never nag.
    if (ss.get(DENIED_SEEN) === '1') return Promise.resolve(null);
    ss.set(DENIED_SEEN, '1');

    return new Promise((resolve) => {
      renderCard(o.mount, {
        title: 'Location is turned off',
        body: 'Turn it on in your browser or app settings to see nearby fuel prices and local weather. ' +
              "We'll pick it up automatically.",
        actions: [{ label: 'Got it', onClick: () => { removeCard(); resolve(null); } }]
      });
    });
  }

  function showRetry(o, err) {
    return new Promise((resolve) => {
      renderCard(o.mount, {
        title: "Couldn't get your location",
        body: (MESSAGES[err.code] || MESSAGES.unavailable) + ' Check that GPS is on and try again.',
        actions: [
          { label: 'Not now', onClick: () => { removeCard(); resolve(null); } },
          {
            label: 'Try again',
            primary: true,
            onClick: async (btn) => {
              btn.disabled = true;
              try {
                const pos = await getPosition({ ...o, ask: true, maxAgeMs: 0 });
                removeCard();
                resolve(pos);
              } catch (e) {
                btn.disabled = false;
              }
            }
          }
        ]
      });
    });
  }

  /**
   * Gets a position the friendliest way available.
   * opts: getPosition options + { mount: Element, reason: string }
   * Resolves with a position, or null if the user declined / it's unavailable.
   */
  async function ensure(options) {
    const o = { ...DEFAULTS, ...options };
    const state = await getState();

    if (state === 'unsupported') return null;
    if (state === 'denied') return showDenied(o);

    if (state === 'granted') {
      try {
        return await getPosition(o);
      } catch (err) {
        if (err.code === 'denied') return showDenied(o);
        return showRetry(o, err);
      }
    }

    // Not asked yet.
    if (isSnoozed()) return null;
    return showSoftAsk(o);
  }

  function forget() {
    ss.del(CACHE_KEY);
    ss.del(DENIED_SEEN);
    ls.del(GRANTED_FLAG);
    ls.del(SNOOZE_KEY);
    removeCard();
  }

  window.RevloLocation = Object.freeze({ getState, getPosition, ensure, forget });
})();