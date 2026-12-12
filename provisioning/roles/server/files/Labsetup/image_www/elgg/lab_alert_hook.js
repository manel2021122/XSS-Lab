/* Task 1 evidence hook.
 * Loaded synchronously from <head>, so it wraps window.alert BEFORE any
 * script stored in a profile runs. When an alert fires on Samy's profile it
 * reports the message to /alert-log.php, which decides server-side (session
 * user, page, marker, stored payload) whether Task 1 is proven.
 * Contains no flag values. */
(function () {
  "use strict";
  if (window.__labAlertHooked) return;
  if (!/samy/i.test(window.location.pathname) && !/samy/i.test(window.location.search)) {
    return;
  }
  window.__labAlertHooked = true;

  var originalAlert = window.alert;

  function report(msg) {
    var payload = JSON.stringify({
      page: window.location.href,
      message: String(msg),
      at: new Date().toISOString()
    });

    if (window.fetch) {
      fetch("/alert-log.php", {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: { "Content-Type": "application/json" },
        body: payload
      }).then(function () {
        /* Ask lab_flags.js to re-check so the flag appears without a refresh. */
        window.dispatchEvent(new Event("lab:recheck"));
      }).catch(function () {});
    } else if (navigator.sendBeacon) {
      navigator.sendBeacon("/alert-log.php", payload);
    }
  }

  window.alert = function (msg) {
    try { report(msg); } catch (e) { /* never break the page */ }
    /* The request is queued before the blocking dialog opens. */
    return originalAlert.apply(window, arguments);
  };
})();
