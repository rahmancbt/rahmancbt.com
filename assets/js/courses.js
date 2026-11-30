// Filter buttons on the courses page.
(function () {
  var buttons = document.querySelectorAll('.filter');
  var groups = document.querySelectorAll('.course-group');

  function apply(key) {
    buttons.forEach(function (b) {
      var on = b.dataset.filter === key;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    groups.forEach(function (g) {
      g.hidden = key !== 'all' && g.dataset.group !== key;
      if (!g.hidden) g.querySelectorAll('.reveal').forEach(function (r) { r.classList.add('is-in'); });
    });
  }

  buttons.forEach(function (b) {
    b.addEventListener('click', function () {
      apply(b.dataset.filter);
      history.replaceState(null, '', b.dataset.filter === 'all' ? location.pathname : '#' + b.dataset.filter);
    });
  });

  var hash = location.hash.slice(1);
  if (hash && document.querySelector('.filter[data-filter="' + hash + '"]')) apply(hash);
})();
