(function () {
  var root = document.getElementById('slider');
  if (!root) return;
  var track = document.getElementById('slides');
  var slides = Array.prototype.slice.call(track.children);
  var dotsBox = document.getElementById('dots');
  var prev = document.getElementById('prev');
  var next = document.getElementById('next');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var index = 0, timer = null, paused = false;

  var dots = slides.map(function (s, i) {
    var b = document.createElement('button');
    b.type = 'button';
    b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
    b.addEventListener('click', function () { go(i); restart(); });
    dotsBox.appendChild(b);
    return b;
  });

  function go(i) {
    index = (i + slides.length) % slides.length;
    track.style.transform = 'translateX(' + (-index * 100) + '%)';
    slides.forEach(function (s, n) {
      var on = n === index;
      if (on) { s.removeAttribute('inert'); s.removeAttribute('aria-hidden'); }
      else { s.setAttribute('inert', ''); s.setAttribute('aria-hidden', 'true'); }
    });
    dots.forEach(function (d, n) {
      if (n === index) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
    });
  }

  function tick() { if (!paused && !document.hidden) go(index + 1); }
  function restart() {
    if (timer) clearInterval(timer);
    if (!reduce) timer = setInterval(tick, 6500);
  }

  prev.addEventListener('click', function () { go(index - 1); restart(); });
  next.addEventListener('click', function () { go(index + 1); restart(); });
  root.addEventListener('mouseenter', function () { paused = true; });
  root.addEventListener('mouseleave', function () { paused = false; });
  root.addEventListener('focusin', function () { paused = true; });
  root.addEventListener('focusout', function () { paused = false; });

  // Swipe on touch screens
  var startX = null;
  track.addEventListener('pointerdown', function (e) { startX = e.clientX; });
  track.addEventListener('pointerup', function (e) {
    if (startX === null) return;
    var dx = e.clientX - startX;
    startX = null;
    if (Math.abs(dx) > 50) { go(index + (dx < 0 ? 1 : -1)); restart(); }
  });
  root.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') { go(index - 1); restart(); }
    if (e.key === 'ArrowRight') { go(index + 1); restart(); }
  });

  go(0);
  restart();
})();
