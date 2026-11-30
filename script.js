// Traceroute reveal on the home page: lines appear one by one, like hops returning.
(function () {
  var lines = document.querySelectorAll('#trace .ln');
  if (!lines.length) return;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) {
    lines.forEach(function (l) { l.classList.add('on'); });
    return;
  }
  var started = false;
  function start() {
    if (started) return;
    started = true;
    lines.forEach(function (line, i) {
      var delay = i < 2 ? i * 350 : 700 + (i - 1) * 420;
      setTimeout(function () { line.classList.add('on'); }, delay);
    });
  }
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      if (entries[0].isIntersecting) { start(); io.disconnect(); }
    }, { threshold: 0.4 });
    io.observe(document.getElementById('trace'));
  } else {
    start();
  }
})();
