(function () {
  var year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();

  var lines = document.querySelectorAll('#trace .ln');
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (reduce) {
    lines.forEach(function (l) { l.classList.add('on'); });
    return;
  }

  lines.forEach(function (line, i) {
    var delay = i < 2 ? i * 350 : 700 + (i - 1) * 420;
    setTimeout(function () { line.classList.add('on'); }, delay);
  });
})();
