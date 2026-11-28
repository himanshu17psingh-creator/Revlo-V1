/**
 * qr-scanner.js — reusable camera QR scanner (ES module).
 *
 * Owns ONLY: camera lifecycle + frame decoding.
 * Knows nothing about UPI, refuel, or your page markup — the page passes in a
 * <video> element and callbacks. Reuse it on any Revlo page that needs a scan.
 *
 * Why it is built this way (each point fixes a real failure on mid-range phones):
 *  - Native BarcodeDetector when the browser has it (fast, hardware-assisted),
 *    jsQR (self-hosted, lazy-loaded) otherwise.
 *  - Frames are cropped to the centre square (exactly what the user sees with
 *    object-fit: cover) and downscaled, and scanned ~7x/second, not 60x/second.
 *  - Never assumes video.readyState === 4 (some devices never reach it).
 *  - Every camera failure is classified so the UI can say something useful.
 *  - Camera is released on stop() and whenever the tab/app goes to background.
 *  - A "switch camera" escape hatch for multi-lens phones that open the wrong lens.
 */

const DEFAULTS = {
  scanIntervalMs: 150,   // ~7 decodes/second
  maxScanSize: 640,      // px, longest side of the analysed square
  slowAfterMs: 8000,     // call onSlow() if nothing decoded by then
  rejectCooldownMs: 700, // pause after onResult() returns false
  jsQrSrc: "",           // path to self-hosted jsQR (only loaded if needed)
};

/* ---------- decoder selection ---------- */

let jsQrPromise = null;
function loadJsQr(src) {
  if (window.jsQR) return Promise.resolve(window.jsQR);
  if (!src) return Promise.reject(Object.assign(new Error("No jsQR path configured"), { name: "DecoderError" }));
  if (!jsQrPromise) {
    jsQrPromise = new Promise((resolve, reject) => {
      const s = document.createElement("script");
      s.src = src;
      s.onload = () => (window.jsQR ? resolve(window.jsQR) : reject(Object.assign(new Error("jsQR missing after load"), { name: "DecoderError" })));
      s.onerror = () => { jsQrPromise = null; reject(Object.assign(new Error("jsQR failed to load"), { name: "DecoderError" })); };
      document.head.appendChild(s);
    });
  }
  return jsQrPromise;
}

async function createDecoder(jsQrSrc) {
  if ("BarcodeDetector" in window) {
    try {
      const formats = await window.BarcodeDetector.getSupportedFormats();
      if (formats.includes("qr_code")) {
        const detector = new window.BarcodeDetector({ formats: ["qr_code"] });
        return {
          name: "native",
          async decode(canvas) {
            const found = await detector.detect(canvas);
            return found.length ? found[0].rawValue : null;
          },
        };
      }
    } catch (_) { /* fall through to jsQR */ }
  }

  const jsQR = await loadJsQr(jsQrSrc);
  return {
    name: "jsqr",
    async decode(canvas, ctx) {
      const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
      const code = jsQR(img.data, img.width, img.height, { inversionAttempts: "attemptBoth" });
      return code && code.data ? code.data : null;
    },
  };
}

/* ---------- error classification ---------- */

function classifyError(err) {
  switch (err && err.name) {
    case "NotAllowedError":
    case "SecurityError":
      return { code: "denied", message: "Camera permission is blocked. Allow camera access for this site in your browser settings." };
    case "NotFoundError":
    case "OverconstrainedError":
      return { code: "no-camera", message: "No usable camera was found on this device." };
    case "NotReadableError":
    case "AbortError":
      return { code: "in-use", message: "The camera is being used by another app. Close it and try again." };
    case "NoFramesError":
      return { code: "no-video", message: "The camera opened but isn't sending video. Try switching camera." };
    case "DecoderError":
      return { code: "no-decoder", message: "The QR reader couldn't load. Check your connection and try again." };
    case "UnsupportedError":
      return { code: "unsupported", message: err.message };
    default:
      return { code: "unknown", message: "Couldn't start the camera." };
  }
}

/* ---------- scanner ---------- */

export class QrScanner {
  /**
   * @param {HTMLVideoElement} video
   * @param {object}   opts
   * @param {(text:string)=>boolean|void|Promise<boolean|void>} opts.onResult
   *        Return false to reject the code and keep scanning; anything else accepts it and stops.
   * @param {(e:{code:string,message:string})=>void} [opts.onError]
   * @param {()=>void}  [opts.onSlow]   nothing decoded after slowAfterMs
   * @param {(stats:object)=>void} [opts.onDebug]
   */
  constructor(video, opts = {}) {
    this.video = video;
    this.opts = { ...DEFAULTS, ...opts };
    this.onResult = opts.onResult || (() => {});
    this.onError = opts.onError || (() => {});
    this.onSlow = opts.onSlow || (() => {});
    this.onDebug = opts.onDebug || null;

    this.canvas = document.createElement("canvas");
    this.ctx = this.canvas.getContext("2d", { willReadFrequently: true });

    this.stream = null;
    this.decoder = null;
    this.running = false;
    this.token = 0;          // bumps on every start/stop so stale async work can bail out
    this.timer = null;
    this.slowTimer = null;
    this.deviceIds = [];
    this.deviceIndex = -1;
    this.stats = { decoder: "", width: 0, height: 0, frames: 0, camera: "" };

    this._onVisibility = () => {
      if (document.hidden && this.running) {
        this.stop();
        this.onError({ code: "interrupted", message: "Camera paused because you left the page. Tap to try again." });
      }
    };
  }

  get canSwitchCamera() { return this.deviceIds.length > 1; }

  async start() {
    if (this.running) return;

    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return this._fail(Object.assign(new Error(
        "Camera scanning needs a secure (https) page in a browser that supports it. Try opening this page in Chrome or Safari."
      ), { name: "UnsupportedError" }));
    }

    this.running = true;
    const token = ++this.token;
    document.addEventListener("visibilitychange", this._onVisibility);

    try {
      if (!this.decoder) this.decoder = await createDecoder(this.opts.jsQrSrc);
      this.stats.decoder = this.decoder.name;
      if (token !== this.token) return;

      await this._openStream(null, token);
      if (token !== this.token) return;

      this.slowTimer = setTimeout(() => { if (this.running) this.onSlow(); }, this.opts.slowAfterMs);
      this._schedule(this.opts.scanIntervalMs);
    } catch (err) {
      if (token === this.token) this._fail(err);
    }
  }

  stop() {
    this.running = false;
    this.token++;
    clearTimeout(this.timer);
    clearTimeout(this.slowTimer);
    this.timer = this.slowTimer = null;
    this._release();
    document.removeEventListener("visibilitychange", this._onVisibility);
  }

  /** Cycles to the next camera. Escape hatch for phones that open an ultra-wide/macro lens. */
  async switchCamera() {
    if (!this.running || !this.canSwitchCamera) return;
    const token = ++this.token;
    clearTimeout(this.timer);
    const next = (this.deviceIndex + 1) % this.deviceIds.length;
    try {
      await this._openStream(this.deviceIds[next], token);
      if (token !== this.token) return;
      this._schedule(this.opts.scanIntervalMs);
    } catch (err) {
      if (token === this.token) this._fail(err);
    }
  }

  /* ----- internals ----- */

  async _openStream(deviceId, token) {
    this._release();

    const video = deviceId
      ? { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
      : { facingMode: { ideal: "environment" }, width: { ideal: 1280 }, height: { ideal: 720 } };

    const stream = await navigator.mediaDevices.getUserMedia({ audio: false, video });

    // The user may have cancelled while the permission prompt was open.
    if (token !== this.token) { stream.getTracks().forEach(t => t.stop()); return; }
    this.stream = stream;

    const track = stream.getVideoTracks()[0];
    try {
      const caps = track.getCapabilities ? track.getCapabilities() : {};
      if (caps.focusMode && caps.focusMode.includes("continuous")) {
        await track.applyConstraints({ advanced: [{ focusMode: "continuous" }] });
      }
    } catch (_) { /* focus control is best-effort */ }

    this.video.muted = true;
    this.video.setAttribute("playsinline", "");
    this.video.srcObject = stream;
    await this.video.play();
    await this._waitForFrames();

    // Device labels/ids are only reliable after permission has been granted.
    try {
      const all = await navigator.mediaDevices.enumerateDevices();
      this.deviceIds = all.filter(d => d.kind === "videoinput").map(d => d.deviceId);
      const settings = track.getSettings ? track.getSettings() : {};
      this.deviceIndex = this.deviceIds.indexOf(settings.deviceId);
      this.stats.camera = track.label || "";
    } catch (_) {}
  }

  _waitForFrames(timeoutMs = 3000) {
    return new Promise((resolve, reject) => {
      const t0 = performance.now();
      const check = () => {
        // readyState >= 2 (HAVE_CURRENT_DATA) is enough; some devices never reach 4.
        if (this.video.videoWidth > 0 && this.video.readyState >= 2) return resolve();
        if (performance.now() - t0 > timeoutMs) return reject(Object.assign(new Error("No video frames"), { name: "NoFramesError" }));
        requestAnimationFrame(check);
      };
      check();
    });
  }

  _release() {
    if (this.stream) {
      this.stream.getTracks().forEach(t => t.stop());
      this.stream = null;
    }
    this.video.srcObject = null;
  }

  _schedule(delay) {
    clearTimeout(this.timer);
    this.timer = setTimeout(() => this._tick(), delay);
  }

  async _tick() {
    if (!this.running || !this.stream) return;
    const token = this.token;

    let text = null;
    try { text = await this._decodeFrame(); } catch (_) { /* a bad frame is not fatal */ }

    if (!this.running || token !== this.token) return;

    if (text) {
      const accepted = await this.onResult(text);
      if (accepted === false) {
        if (this.running && token === this.token) this._schedule(this.opts.rejectCooldownMs);
      } else {
        this.stop();
      }
      return;
    }
    this._schedule(this.opts.scanIntervalMs);
  }

  async _decodeFrame() {
    const v = this.video;
    const vw = v.videoWidth, vh = v.videoHeight;
    if (!vw || !vh) return null;

    // Centre square = what the user sees when the video is object-fit: cover inside a square frame.
    const side = Math.min(vw, vh);
    const sx = (vw - side) / 2, sy = (vh - side) / 2;
    const out = Math.min(side, this.opts.maxScanSize);
    if (this.canvas.width !== out) { this.canvas.width = out; this.canvas.height = out; }

    this.ctx.drawImage(v, sx, sy, side, side, 0, 0, out, out);

    this.stats.width = vw; this.stats.height = vh; this.stats.frames++;
    if (this.onDebug && this.stats.frames % 5 === 0) this.onDebug(this.stats);

    return this.decoder.decode(this.canvas, this.ctx);
  }

  _fail(err) {
    this.stop();
    this.onError(classifyError(err));
  }
}