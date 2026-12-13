// Tests of the capture script. The script runs in a small fake browser (no dependency).
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import vm from "node:vm";

const SOURCE = readFileSync(new URL("../afffast/assets/afffast-click.js", import.meta.url), "utf8");
// A click value with the key of a membership. The script does not know the keys: it checks the shape only.
const GOOD = "Mb7Pq2Wn-0VxQm3a8KfZ2";
const OTHER = { channel: "other" };
const CONFIG = {
  restUrl: "https://shop.test/wp-json/afffast/v1/click",
  param: "afclick",
  otherParams: ["gclid", "utm_medium=affiliate"],
};

/** Run the script on a page. `consent` is undefined (no WP Consent API), true or false. */
function run({ search, consent, config = CONFIG }) {
  const calls = [];
  const listeners = {};
  const window = {
    location: { search },
    afffastClick: config,
    fetch: (url, init) => {
      calls.push({ url, init });
      return Promise.reject(new Error("offline"));
    },
  };
  if (consent !== undefined) window.wp_has_consent = (type) => type === "marketing" && consent;
  const document = {
    addEventListener: (name, handler) => (listeners[name] = handler),
  };
  vm.runInNewContext(SOURCE, { window, document, URLSearchParams, fetch: window.fetch });
  return { calls, listeners };
}

const bodyOf = (call) => JSON.parse(call.init.body);

test("a good value is sent with the right request", () => {
  const { calls } = run({ search: `?utm=1&afclick=${GOOD}` });
  assert.equal(calls.length, 1);
  assert.equal(calls[0].url, CONFIG.restUrl);
  assert.equal(calls[0].init.method, "POST");
  assert.equal(calls[0].init.credentials, "same-origin");
  assert.deepEqual({ ...calls[0].init.headers }, { "Content-Type": "application/json" });
  assert.deepEqual(bodyOf(calls[0]), { value: GOOD });
});

test("the first value with a good shape wins", () => {
  const { calls } = run({ search: `?afclick=bad&afclick=${GOOD}&afclick=Zzzz9999-AAAABBBBCCCC` });
  assert.deepEqual(bodyOf(calls[0]), { value: GOOD });
});

test("a visit from another paid channel clears the click value", () => {
  for (const search of [
    "?gclid=abc",
    "?gclid=",
    "?utm_source=x&utm_medium=affiliate",
    "?utm_medium=Affiliate",
  ]) {
    const { calls } = run({ search });
    assert.equal(calls.length, 1, search);
    assert.deepEqual(bodyOf(calls[0]), OTHER, search);
  }
});

test("a parameter with another value, or a value of the click parameter, is no other channel", () => {
  for (const search of ["?utm_medium=email", "?fbclid=x", "?gclidx=1"]) {
    assert.equal(run({ search }).calls.length, 0, search);
  }
  // The AffFast link itself can carry a parameter of the list: the click value wins.
  const { calls } = run({ search: `?gclid=abc&afclick=${GOOD}` });
  assert.deepEqual(bodyOf(calls[0]), { value: GOOD });
});

test("a wrong shape or no parameter sends nothing and never throws", () => {
  for (const search of [
    "?afclick=K3fQ9xZ-0VxQm3a8KfZ2",
    "?afclick=K3fQ9xZa-short",
    "?afclick=",
    "",
  ]) {
    assert.equal(run({ search }).calls.length, 0, search);
  }
  assert.equal(run({ search: `?afclick=${GOOD}`, config: null }).calls.length, 0);
  assert.equal(run({ search: `?gclid=1`, config: { restUrl: "x" } }).calls.length, 0);
});

test("with the Consent API, it waits for marketing consent and sends one time", () => {
  const denied = run({ search: `?afclick=${GOOD}`, consent: false });
  assert.equal(denied.calls.length, 0);
  const listener = denied.listeners["wp_listen_for_consent_change"];
  listener({ detail: { statistics: "allow" } });
  listener({ detail: { marketing: "deny" } });
  assert.equal(denied.calls.length, 0);
  listener({ detail: { marketing: "allow" } });
  listener({ detail: { marketing: "allow" } });
  assert.equal(denied.calls.length, 1);

  const given = run({ search: `?gclid=1`, consent: true });
  assert.deepEqual(bodyOf(given.calls[0]), OTHER);
});

test("the script is smaller than 2 KB after minification of the comments", () => {
  const compact = SOURCE.replace(/\/\*[\s\S]*?\*\//g, "").replace(/\s+/g, " ");
  assert.ok(compact.length < 2048, `${compact.length} bytes`);
});
