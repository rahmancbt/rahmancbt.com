// Terminal windows on blog posts: commands are typed out as if someone is
// entering them live; output lines appear after each command.
(function () {
  var terms = document.querySelectorAll('.term');
  if (!terms.length) return;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function setup(term) {
    var lines = Array.prototype.slice.call(term.querySelectorAll('.tl'));
    lines.forEach(function (l) {
      var tx = l.querySelector('.tx');
      if (tx) tx.setAttribute('data-full', tx.textContent);
    });
    term._lines = lines;
    term._run = 0;
  }

  function showAll(term) {
    term._run++;
    term._lines.forEach(function (l) {
      var tx = l.querySelector('.tx');
      if (tx) tx.textContent = tx.getAttribute('data-full');
      l.classList.remove('is-hidden');
      l.classList.remove('is-typing');
    });
    term.classList.add('is-done');
  }

  function play(term) {
    var run = ++term._run;
    term.classList.remove('is-done');
    var body = term.querySelector('.term-body');
    term._lines.forEach(function (l) {
      l.classList.add('is-hidden');
      l.classList.remove('is-typing');
      var tx = l.querySelector('.tx');
      if (tx) tx.textContent = '';
    });
    if (body) body.scrollTop = 0;
    var i = 0;

    function next() {
      if (run !== term._run) return;
      if (i >= term._lines.length) { term.classList.add('is-done'); return; }
      var line = term._lines[i++];
      line.classList.remove('is-hidden');
      keepInView(body, line);
      var tx = line.querySelector('.tx');
      if (!tx) { setTimeout(next, 45); return; }
      var full = tx.getAttribute('data-full');
      var speed = full.length > 70 ? 14 : full.length > 40 ? 22 : 34;
      var c = 0;
      line.classList.add('is-typing');
      (function type() {
        if (run !== term._run) return;
        tx.textContent = full.slice(0, ++c);
        if (c < full.length) {
          setTimeout(type, speed + Math.random() * speed);
        } else {
          setTimeout(function () { line.classList.remove('is-typing'); next(); }, 320);
        }
      })();
    }
    setTimeout(next, 300);
  }

  function keepInView(body, line) {
    if (!body) return;
    var bottom = line.offsetTop + line.offsetHeight;
    if (bottom > body.scrollTop + body.clientHeight) body.scrollTop = bottom - body.clientHeight + 8;
  }

  Array.prototype.forEach.call(terms, function (term) {
    setup(term);
    var replay = term.querySelector('.t-replay');
    var copy = term.querySelector('.t-copy');
    if (replay) replay.addEventListener('click', function () { reduce ? showAll(term) : play(term); });
    if (copy) copy.addEventListener('click', function () {
      var cmds = term._lines.filter(function (l) { return l.querySelector('.tx'); })
        .map(function (l) { return l.querySelector('.tx').getAttribute('data-full'); })
        .filter(function (s) { return s.trim() !== ''; }).join('\n');
      var done = function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy commands'; }, 1600); };
      if (navigator.clipboard) navigator.clipboard.writeText(cmds).then(done, function () {});
    });
    // Click inside a running terminal to show everything at once.
    term.querySelector('.term-body').addEventListener('click', function () { if (!term.classList.contains('is-done')) showAll(term); });
  });

  if (reduce || !('IntersectionObserver' in window)) {
    Array.prototype.forEach.call(terms, showAll);
    return;
  }
  Array.prototype.forEach.call(terms, function (t) { t._lines.forEach(function (l) { l.classList.add('is-hidden'); }); });
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { io.unobserve(en.target); play(en.target); }
    });
  }, { threshold: 0.35 });
  Array.prototype.forEach.call(terms, function (t) { io.observe(t); });
})();
