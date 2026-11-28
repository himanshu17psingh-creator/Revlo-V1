/*
====================================================================
 REVLO — nearby-fuel.js  (v2.1 — production)

 Wires the "Nearby Fuel" dashboard card to api/near-byfs.php.
 Crowdsourced prices when available; when no pump nearby has a
 reported price yet, the card says so honestly instead of showing
 "Cheapest Nearby" above a station with no price.

 - Numbers from the API are coerced (PHP may send strings).
 - Unknown queue ratings never render "undefined".
 - Request has a timeout and checks HTTP status.
 - Result cached for 5 minutes per ~1 km cell (sessionStorage).
 - Stale responses are ignored; a failed load can retry later.
 - Location comes from js/revlo-location.js (load it first); this file
   never calls navigator.geolocation itself.

 Script tag in dashboard.php (name must match the real file exactly):
   <script src="js/nearby-fuel.js?v=<?= file_exists($f = __DIR__ . '/js/nearby-fuel.js') ? filemtime($f) : 0 ?>"></script>
====================================================================
*/

(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);

  const els = {
    recStation:    $('recommendedStation'),
    recPrice:      $('recommendedPrice'),
    recDistance:   $('recommendedDistance'),
    recQueue:      $('recommendedQueue'),
    cheapStation:  $('cheapestStation'),
    cheapPrice:    $('cheapestPrice'),
    cheapDistance: $('cheapestDistance'),
    recLabel:      document.querySelector('.fuel-block.recommended .fuel-label'),
    cheapLabel:    document.querySelector('.fuel-block.cheapest .fuel-label')
  };

  if (!els.recStation) return;

  const ENDPOINT = 'api/near-byfs.php';
  const REQUEST_TIMEOUT_MS = 12000;
  const CACHE_TTL_MS = 5 * 60 * 1000;
  const NO_PRICE = 'No price reported yet';

  const QUEUE_LABELS = Object.freeze({
    none: 'No wait',
    some: 'Some wait',
    long: 'Long wait'
  });

  const LOCATION_MESSAGES = Object.freeze({
    'prompt-needed': 'Enable location for nearby fuel prices',
    denied:          'Location is turned off',
    unsupported:     'Location not supported',
    timeout:         "Couldn't get your location",
    unavailable:     "Couldn't get your location"
  });

  const LABELS = Object.freeze({
    priced:   { rec: 'Revlo Recommended', cheap: 'Cheapest Nearby' },
    unpriced: { rec: 'Nearest station',   cheap: 'Also nearby' }
  });

  let activeController = null;
  let started = false;

    let lastPosition = null;
  let mode = null;   // 'fuel' | 'ev'

  function currentMode() {
    const s = window.AppState;
    const d = window.revloDashData;
    const unit = (s && s.vehicle && s.vehicle.energyUnit)
              || (d && d.vehicle && d.vehicle.energyUnit);
    return unit === 'kwh' ? 'ev' : 'fuel';
  }


  /* ── tiny helpers ── */

  function put(el, text) {
    if (el) el.textContent = text;
  }

  /** Changes a label's text but keeps its leading <i> icon. */
  function setLabel(el, text) {
    if (!el) return;
    const icon = el.querySelector('i');
    el.textContent = '';
    if (icon) el.appendChild(icon);
    el.appendChild(document.createTextNode(' ' + text));
  }

  function priceOf(grade) {
    const p = Number(grade && grade.price_per_litre);
    return Number.isFinite(p) && p > 0 ? p : null;
  }

  function formatPrice(p) {
    return '₹' + p.toFixed(2) + '/L';
  }

  function formatDistance(km) {
    const d = Number(km);
    return Number.isFinite(d) ? (Math.round(d * 10) / 10) + ' km' : '';
  }

  function stationLabel(station) {
    return (station && (station.brand || station.name)) || 'Unknown station';
  }

  function pricedGrades(station) {
    return Array.isArray(station && station.grades)
      ? station.grades.filter((g) => priceOf(g) !== null)
      : [];
  }

  function cheapestGradeAt(station) {
    const grades = pricedGrades(station);
    if (!grades.length) return null;
    return grades.reduce((min, g) => (priceOf(g) < priceOf(min) ? g : min));
  }

  function findCheapestOverall(stations) {
    let best = null;
    stations.forEach((station) => {
      pricedGrades(station).forEach((grade) => {
        if (!best || priceOf(grade) < priceOf(best.grade)) best = { station, grade };
      });
    });
    return best;
  }


  /* ── states ── */

  function setBothBlocks(station, price) {
    setLabel(els.recLabel, LABELS.priced.rec);
    setLabel(els.cheapLabel, LABELS.priced.cheap);
    put(els.recStation, station);
    put(els.recPrice, price);
    put(els.recDistance, '');
    put(els.recQueue, '');
    put(els.cheapStation, station);
    put(els.cheapPrice, price);
    put(els.cheapDistance, '');
  }

  const setLoading = () => setBothBlocks('Finding nearby stations…', '—');
  const setEmpty = (message) => setBothBlocks(message, '—');

    function renderEvPlaceholder() {
    setLabel(els.recLabel, 'Nearby charging');
    setLabel(els.cheapLabel, 'Chargers');
    put(els.recStation, 'Charging stations coming soon');
    put(els.recPrice, '');
    put(els.recDistance, '');
    put(els.recQueue, '');
    put(els.cheapStation, 'Log sessions with the Charge button');
    put(els.cheapPrice, '');
    put(els.cheapDistance, '');
  }


  /* ── rendering ── */

  /** At least one nearby pump has a reported price. */
  function renderPriced(stations, cheapest) {
    setLabel(els.recLabel, LABELS.priced.rec);
    setLabel(els.cheapLabel, LABELS.priced.cheap);

    const station = stations[0];
    const grade = cheapestGradeAt(station);

    put(els.recStation, stationLabel(station));
    put(els.recDistance, formatDistance(station.distance_km));

    if (grade) {
      put(els.recPrice, formatPrice(priceOf(grade)));
      put(els.recQueue, QUEUE_LABELS[grade.queue_rating] || '');
    } else {
      put(els.recPrice, NO_PRICE);
      put(els.recQueue, '');
    }

    put(els.cheapStation, stationLabel(cheapest.station));
    put(els.cheapPrice, formatPrice(priceOf(cheapest.grade)));
    put(els.cheapDistance, formatDistance(cheapest.station.distance_km));
  }

  /** No pump nearby has a price yet — be honest, and don't repeat the same pump twice. */
  function renderUnpriced(stations) {
    setLabel(els.recLabel, LABELS.unpriced.rec);
    setLabel(els.cheapLabel, LABELS.unpriced.cheap);

    const first = stations[0];
    put(els.recStation, stationLabel(first));
    put(els.recPrice, NO_PRICE);
    put(els.recDistance, formatDistance(first.distance_km));
    put(els.recQueue, '');

    const second = stations[1];
    if (second) {
      put(els.cheapStation, stationLabel(second));
      put(els.cheapPrice, NO_PRICE);
      put(els.cheapDistance, formatDistance(second.distance_km));
    } else {
      put(els.cheapStation, 'No other stations nearby');
      put(els.cheapPrice, '—');
      put(els.cheapDistance, '');
    }
  }

  function renderStations(stations) {
    const cheapest = findCheapestOverall(stations);
    if (cheapest) {
      renderPriced(stations, cheapest);
    } else {
      renderUnpriced(stations);
    }
  }


  /* ── cache ── */

  function cacheKey(lat, lng) {
    return 'revlo_nearby_fuel_' + lat.toFixed(2) + '_' + lng.toFixed(2);
  }

  function readCache(key) {
    try {
      const raw = window.sessionStorage.getItem(key);
      if (!raw) return null;
      const cached = JSON.parse(raw);
      return cached && Date.now() - cached.t < CACHE_TTL_MS ? cached.stations : null;
    } catch (e) {
      return null;
    }
  }

  function writeCache(key, stations) {
    try {
      window.sessionStorage.setItem(key, JSON.stringify({ t: Date.now(), stations }));
    } catch (e) { /* storage unavailable */ }
  }


  /* ── data ── */

  /** Resolves true when the card was filled, false when it should be retried later. */
  async function loadNearbyFuel(lat, lng) {
    const key = cacheKey(lat, lng);
    const cached = readCache(key);

    if (cached && cached.length) {
      renderStations(cached);
      return true;
    }

    if (activeController) activeController.abort();
    const controller = new AbortController();
    activeController = controller;
    const timer = window.setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

    try {
      const res = await fetch(
        ENDPOINT + '?lat=' + encodeURIComponent(lat.toFixed(5)) + '&lng=' + encodeURIComponent(lng.toFixed(5)),
        { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal }
      );
      if (!res.ok) throw new Error('HTTP ' + res.status);

      const data = await res.json();

      if (!data || !data.success || !Array.isArray(data.stations) || !data.stations.length) {
        setEmpty('No stations found nearby');
        return true; // a valid answer — nothing to retry
      }

      writeCache(key, data.stations);
      renderStations(data.stations);
      return true;
    } catch (err) {
      if (err && err.name === 'AbortError' && activeController !== controller) return true;
      console.error('Nearby fuel fetch failed:', err);
      setEmpty("Couldn't load fuel data");
      return false;
    } finally {
      window.clearTimeout(timer);
      if (activeController === controller) activeController = null;
    }
  }

    function start(position) {
    if (!position) return;
    lastPosition = position;
    if (mode === 'ev') return;   // charger search arrives in the next step
    if (started) return;
    started = true;

    loadNearbyFuel(position.lat, position.lng).then((ok) => {
      if (!ok) started = false; // allow a later location event to retry
    });
  }

  // function start(position) {
  //   if (started || !position) return;
  //   started = true;

  //   loadNearbyFuel(position.lat, position.lng).then((ok) => {
  //     if (!ok) started = false; // allow a later location event to retry
  //   });
  // }


    function requestPosition() {
    const loc = window.RevloLocation;
    if (!loc) { setEmpty('Location not supported'); return; }

    // Never asks the browser itself. The dashboard owns the one prompt;
    // this card uses the cached position or waits for it.
    loc.getPosition({ accuracy: 'low' })
      .then(start)
      .catch((err) => setEmpty(LOCATION_MESSAGES[err && err.code] || LOCATION_MESSAGES.unavailable));
  }

  function init() {
    mode = currentMode();

    if (mode === 'ev') {
      renderEvPlaceholder();
    } else {
      setLoading();
      requestPosition();
    }

    document.addEventListener('revlo:location', (e) => start(e.detail));

    // dashboard.js fires this after every render, including after a vehicle switch.
    document.addEventListener('revlo:dashboardRendered', () => {
      const next = currentMode();
      if (next === mode) return;
      mode = next;

      if (activeController) { activeController.abort(); activeController = null; }
      started = false;

      if (mode === 'ev') {
        renderEvPlaceholder();
      } else {
        setLoading();
        if (lastPosition) start(lastPosition); else requestPosition();
      }
    });
  }
  // function init() {
  //   const loc = window.RevloLocation;

  //   if (!loc) {
  //     setEmpty('Location not supported');
  //     return;
  //   }

  //   setLoading();

  //   // Never asks the browser itself. The dashboard owns the one prompt;
  //   // this card uses the cached position or waits for it.
  //   loc.getPosition({ accuracy: 'low' })
  //     .then(start)
  //     .catch((err) => setEmpty(LOCATION_MESSAGES[err && err.code] || LOCATION_MESSAGES.unavailable));

  //   document.addEventListener('revlo:location', (e) => start(e.detail));
  // }

  if (document.readyState === 'complete') {
    init();
  } else {
    window.addEventListener('load', init);
  }
})();