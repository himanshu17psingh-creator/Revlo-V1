/**
 * upi.js — pure helpers for UPI QR strings.
 * No DOM access, no side effects, so it can be unit-tested and reused
 * by any Revlo page (Drive, Fleet, etc.).
 *
 * Handles two QR formats that pumps/merchants actually print:
 *   1. UPI intent:   upi://pay?pa=vpa@bank&pn=Name&mc=5541...
 *   2. EMV / BharatQR merchant string:  000201010212...  (TLV encoded)
 *
 * Launching the UPI app:
 *   - upi:// QR  → the ORIGINAL link is handed to the UPI app untouched
 *                  (pass-through), exactly like a real scan would.
 *   - EMV QR     → there is no link to pass through, so one is built.
 *   buildLaunchUri() makes that decision in one place.
 */

const VPA_RE = /^[A-Za-z0-9._-]{2,256}@[A-Za-z][A-Za-z0-9]{1,63}$/;

export function isValidVpa(vpa) {
  return typeof vpa === "string" && VPA_RE.test(vpa);
}

/** Splits an EMV TLV string into [[tag, value], ...]. Returns null if malformed. */
function parseTlv(str) {
  const out = [];
  let i = 0;
  while (i + 4 <= str.length) {
    const tag = str.slice(i, i + 2);
    const lenStr = str.slice(i + 2, i + 4);
    if (!/^\d{2}$/.test(tag) || !/^\d{2}$/.test(lenStr)) return null;
    const len = parseInt(lenStr, 10);
    if (i + 4 + len > str.length) return null;
    out.push([tag, str.slice(i + 4, i + 4 + len)]);
    i += 4 + len;
  }
  return i === str.length ? out : null;
}

function fromIntent(text) {
  const q = text.indexOf("?");
  if (q === -1) return null;
  const params = new URLSearchParams(text.slice(q + 1));
  const vpa = (params.get("pa") || "").trim();
  if (!isValidVpa(vpa)) return null;

  const qrAmount = Number((params.get("am") || "").trim());

  return {
    vpa,
    name: (params.get("pn") || "").trim() || vpa,
    mc: (params.get("mc") || "").trim() || null,
    qrAmount: qrAmount > 0 ? qrAmount : null, // amount printed in the QR itself, if any
    raw: text,                                // the original QR text, for pass-through
    source: "upi-intent",
  };
}

function fromEmv(text) {
  const top = parseTlv(text);
  if (!top) return null;
  const fields = new Map(top);

  // Merchant account info lives in tags 26–51; the VPA is a sub-field inside one of them.
  let vpa = null;
  for (const [tag, value] of top) {
    const n = Number(tag);
    if (n < 26 || n > 51) continue;
    const inner = parseTlv(value);
    if (!inner) continue;
    for (const [, v] of inner) {
      if (isValidVpa(v)) { vpa = v; break; }
    }
    if (vpa) break;
  }
  if (!vpa) return null;

  return {
    vpa,
    name: (fields.get("59") || "").trim() || vpa, // tag 59 = merchant name
    mc: fields.get("52") || null,                 // tag 52 = merchant category code
    qrAmount: null,
    raw: text,
    source: "emv",
  };
}

/** Returns { vpa, name, mc, qrAmount, raw, source } or null if the text isn't a usable UPI QR. */
export function parseUpiQr(text) {
  const t = (text || "").trim();
  if (/^upi:\/\//i.test(t)) return fromIntent(t);
  if (t.startsWith("000201")) return fromEmv(t);
  return null;
}

/** Builds a upi://pay deep link from scratch. Amount comes from Revlo, never from the QR. */
export function buildUpiUri({ vpa, name, amount, note = "", mc = null }) {
  const amt = Number(amount);
  if (!isValidVpa(vpa) || !(amt > 0)) throw new Error("Invalid UPI payment details");

  const parts = [["pa", vpa], ["pn", name || vpa]];
  if (mc) parts.push(["mc", mc]);
  parts.push(["am", amt.toFixed(2)], ["cu", "INR"]);
  if (note) parts.push(["tn", note]);

  // encodeURIComponent (%20), not URLSearchParams ('+'): some UPI apps mishandle '+'.
  return "upi://pay?" + parts.map(([k, v]) => k + "=" + encodeURIComponent(v)).join("&");
}

/**
 * True when the link handed to the UPI app will be the pump's own QR link,
 * unchanged. Only possible for upi:// QRs.
 */
export function isPassThrough(payee, passThrough = true) {
  return !!(passThrough && payee && payee.source === "upi-intent" && payee.raw);
}



// for the new
/**
 * Takes the pump's original upi:// link and ensures it carries Revlo's
 * amount — injecting `am` if the QR didn't have one (the common case for
 * static pump QRs), or leaving the QR's own `am` alone if it already had
 * one (a dynamic, single-use QR — trust what it says).
 */
 
 
function withAmount(rawUri, amount, note) {
  const q = rawUri.indexOf("?");
  if (q === -1) return rawUri;

  const prefix = rawUri.slice(0, q);
  const params = new URLSearchParams(rawUri.slice(q + 1));

  if (!params.get("am")) {
    const amt = Number(amount);
    if (amt > 0) params.set("am", amt.toFixed(2));
  }
  if (note && !params.get("tn")) {
    params.set("tn", note);
  }

  return prefix + "?" + params.toString().replace(/\+/g, "%20");
}

export function buildLaunchUri(payee, { amount, note = "", passThrough = true } = {}) {
  if (isPassThrough(payee, passThrough)) {
        return payee.raw.replace(/^upi:\/\//i, "upi://");
  }
  return buildUpiUri({ vpa: payee.vpa, name: payee.name, mc: payee.mc, amount, note });
}