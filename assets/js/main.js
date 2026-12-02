(function () {
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Mobile menu
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  // Header shadow on scroll. Read scroll position once per frame inside rAF and
  // only write the class when the threshold is actually crossed, so a style
  // invalidation is never followed by a geometric read (avoids forced reflow).
  var head = document.querySelector('.site-head');
  if (head) {
    var ticking = false, scrolled = false;
    var update = function () {
      ticking = false;
      var next = window.scrollY > 10;
      if (next !== scrolled) {
        scrolled = next;
        head.classList.toggle('is-scrolled', next);
      }
    };
    var onScroll = function () {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(update);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    update();
  }

  // Reveal on scroll
  var items = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-in'); });
  }

  // Count-up stats (animate the leading number of each stat when it scrolls in)
  var statList = document.querySelector('.stats');
  if (statList && 'IntersectionObserver' in window && !reduce) {
    var runCount = function () {
      statList.classList.add('is-counting');
      statList.querySelectorAll('strong').forEach(function (el) {
        var m = /^(\d[\d,]*)(.*)$/.exec(el.textContent.trim());
        if (!m) return;
        var target = parseInt(m[1].replace(/,/g, ''), 10);
        var suffix = m[2], t0 = null, dur = 1100;
        var step = function (ts) {
          if (t0 === null) t0 = ts;
          var p = Math.min(1, (ts - t0) / dur);
          var val = Math.round((1 - Math.pow(1 - p, 3)) * target);
          el.textContent = val + suffix;
          if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      });
      setTimeout(function () { statList.classList.remove('is-counting'); }, 1400);
    };
    var sio = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) { if (en.isIntersecting) { runCount(); sio.disconnect(); } });
    }, { threshold: 0.4 });
    sio.observe(statList);
  }

  // Home slider
  var slider = document.querySelector('.slider');
  if (!slider) return;
  var slides = slider.querySelectorAll('.slide');
  var dots = slider.querySelectorAll('.dots button');
  var pauseBtn = slider.querySelector('.pause');
  var DURATION = 6000;
  var current = 0, timer = null, startedAt = 0, remaining = DURATION;
  var userPaused = reduce, hoverPaused = false;
  slider.style.setProperty('--slide-time', DURATION + 'ms');

  function show(n) {
    n = (n + slides.length) % slides.length;
    slides.forEach(function (s, i) {
      var on = i === n;
      s.classList.toggle('is-active', on);
      s.setAttribute('aria-hidden', on ? 'false' : 'true');
      s.querySelectorAll('a').forEach(function (a) { a.tabIndex = on ? 0 : -1; });
      var img = s.querySelector('img[loading="lazy"]');
      if (img && on) img.loading = 'eager';
    });
    dots.forEach(function (d, i) { d.setAttribute('aria-selected', i === n ? 'true' : 'false'); });
    current = n;
    remaining = DURATION;
    schedule();
  }
  function schedule() {
    clearTimeout(timer);
    var paused = userPaused || hoverPaused;
    slider.classList.toggle('is-paused', paused);
    if (paused) return;
    startedAt = Date.now();
    timer = setTimeout(function () { show(current + 1); }, remaining);
  }
  function hold(on) {
    if (on && !(userPaused || hoverPaused)) remaining = Math.max(0, remaining - (Date.now() - startedAt));
    hoverPaused = on;
    schedule();
  }

  slider.querySelector('.next').addEventListener('click', function () { show(current + 1); });
  slider.querySelector('.prev').addEventListener('click', function () { show(current - 1); });
  dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); }); });
  if (pauseBtn) {
    var setPauseUi = function () {
      pauseBtn.setAttribute('aria-label', userPaused ? 'Play slider' : 'Pause slider');
      pauseBtn.innerHTML = userPaused
        ? '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l13 8-13 8z"/></svg>'
        : '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 5v14M16 5v14"/></svg>';
    };
    pauseBtn.addEventListener('click', function () {
      if (!userPaused && !hoverPaused) remaining = Math.max(0, remaining - (Date.now() - startedAt));
      userPaused = !userPaused;
      setPauseUi();
      schedule();
    });
    setPauseUi();
  }
  slider.addEventListener('mouseenter', function () { hold(true); });
  slider.addEventListener('mouseleave', function () { hold(false); });
  slider.addEventListener('focusin', function () { hold(true); });
  slider.addEventListener('focusout', function (e) { if (!slider.contains(e.relatedTarget)) hold(false); });
  slider.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') show(current + 1);
    if (e.key === 'ArrowLeft') show(current - 1);
  });
  document.addEventListener('visibilitychange', function () { hold(document.hidden); });

  // Swipe on touch screens
  var x0 = null;
  slider.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  slider.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
    x0 = null;
  });

  show(0);
})();

// Top IT skills — auto-rotating showcase
(function () {
  var stage = document.getElementById('skillStage');
  var tabsWrap = document.getElementById('skillTabs');
  if (!stage || !tabsWrap) return;
  var skills;
  try { skills = JSON.parse(stage.getAttribute('data-skills')); } catch (e) { return; }
  if (!skills || !skills.length) return;

  var card = stage.querySelector('.skill-card');
  var tabs = Array.prototype.slice.call(tabsWrap.querySelectorAll('.skill-tab'));
  var cur = 0, timer = null, hovered = false;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var DWELL = 4000;

  var elName = card.querySelector('.skill-name');
  var elJobs = card.querySelector('.s-jobs');
  var elSal = card.querySelector('.s-salary');
  var elFut = card.querySelector('.s-future');
  var elBars = card.querySelector('.trend-bars');
  var bars = elBars ? Array.prototype.slice.call(elBars.querySelectorAll('.tbar i')) : [];
  var elDem = card.querySelector('.s-demand');
  var elPeak = card.querySelector('.s-peak');
  var elLink = card.querySelector('.s-link');

  function render(i) {
    var s = skills[i];
    card.style.setProperty('--sc', s.color);
    elName.textContent = s.name;
    elJobs.textContent = s.jobs;
    elSal.textContent = s.salary;
    elFut.textContent = s.future;
    elLink.setAttribute('href', s.link);
    if (elPeak && s.peak) elPeak.textContent = s.peak;
    // replay the growing-bars animation with the new year-by-year heights
    var trend = s.trend || [];
    if (elBars) {
      elBars.classList.remove('is-in');
      bars.forEach(function (b, k) {
        var v = trend[k] || 0;
        var h = Math.max(10, Math.min(100, Math.round((v - 60) * 100 / 40)));
        b.parentNode.style.setProperty('--h', h + '%');
      });
      void elBars.offsetWidth;
      requestAnimationFrame(function () { elBars.classList.add('is-in'); });
    }
    animateNumber(elDem, s.demand);
    card.classList.remove('swap'); void card.offsetWidth; card.classList.add('swap');
    tabs.forEach(function (t, k) {
      var on = k === i;
      t.classList.toggle('is-on', on);
      t.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    cur = i;
  }

  function animateNumber(el, target) {
    if (reduceMotion) { el.textContent = target + '%'; return; }
    var t0 = null, dur = 700;
    function step(ts) {
      if (t0 === null) t0 = ts;
      var p = Math.min(1, (ts - t0) / dur);
      el.textContent = Math.round((1 - Math.pow(1 - p, 3)) * target) + '%';
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  function nextIndex() {
    if (skills.length < 2) return cur;
    var n; do { n = Math.floor(Math.random() * skills.length); } while (n === cur);
    return n;
  }

  function schedule() {
    clearTimeout(timer);
    if (reduceMotion || hovered) return;
    timer = setTimeout(function () { render(nextIndex()); schedule(); }, DWELL);
  }

  tabs.forEach(function (t) {
    t.addEventListener('click', function () { render(parseInt(t.getAttribute('data-i'), 10) || 0); schedule(); });
  });
  stage.addEventListener('mouseenter', function () { hovered = true; clearTimeout(timer); });
  stage.addEventListener('mouseleave', function () { hovered = false; schedule(); });

  // Start only when the section is in view (and animate the first meter)
  if ('IntersectionObserver' in window && !reduceMotion) {
    var io = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) { if (en.isIntersecting) { render(0); schedule(); io.disconnect(); } });
    }, { threshold: 0.3 });
    io.observe(stage);
  } else {
    if (elBars) elBars.classList.add('is-in');
    render(0);
    schedule();
  }
})();
