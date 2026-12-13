/* AffFast click capture. It sends the click value of the URL to the REST route of the plugin. A visit from another
   paid channel (a parameter of otherParams: "name" or "name=value") clears the click value. */
(function (w, d) {
  "use strict";
  var c = w.afffastClick;
  var sent = false;
  function other(q) {
    for (var i = 0; i < c.otherParams.length; i++) {
      var p = c.otherParams[i].split("=");
      var all = q.getAll(p[0]);
      if (all.length && p.length === 1) return true;
      for (var j = 0; j < all.length; j++) {
        if (all[j].toLowerCase() === p.slice(1).join("=").toLowerCase()) return true;
      }
    }
    return false;
  }
  function find() {
    var q = new URLSearchParams(w.location.search);
    var all = q.getAll(c.param);
    for (var i = 0; i < all.length; i++) {
      if (/^[0-9A-Za-z]{8}-[0-9A-Za-z]{12}$/.test(all[i])) return { value: all[i] };
    }
    return other(q) ? { channel: "other" } : null;
  }
  function send(body) {
    if (sent) return;
    sent = true;
    fetch(c.restUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body),
    }).catch(function () {});
  }
  try {
    var body = c && c.restUrl && c.param && c.otherParams ? find() : null;
    if (!body) return;
    if (typeof w.wp_has_consent !== "function" || w.wp_has_consent("marketing")) {
      send(body);
    } else {
      d.addEventListener("wp_listen_for_consent_change", function (e) {
        if (e.detail && e.detail.marketing === "allow") send(body);
      });
    }
  } catch (e) {}
})(window, document);
