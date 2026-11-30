// Lightbox for the gallery page.
(function () {
  var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
  var box = document.querySelector('.lightbox');
  if (!links.length || !box) return;
  var img = box.querySelector('img');
  var cap = box.querySelector('figcaption');
  var idx = 0, opener = null;

  function show(i) {
    idx = (i + links.length) % links.length;
    var a = links[idx], im = a.querySelector('img');
    img.src = a.href;
    img.alt = im ? im.alt : '';
    cap.textContent = im ? im.alt : '';
  }
  function open(i) { opener = document.activeElement; show(i); box.hidden = false; document.body.style.overflow = 'hidden'; box.querySelector('.lb-close').focus(); }
  function close() { box.hidden = true; document.body.style.overflow = ''; if (opener) opener.focus(); }

  links.forEach(function (a, i) {
    a.addEventListener('click', function (e) { e.preventDefault(); open(i); });
  });
  box.querySelector('.lb-close').addEventListener('click', close);
  box.querySelector('.lb-prev').addEventListener('click', function () { show(idx - 1); });
  box.querySelector('.lb-next').addEventListener('click', function () { show(idx + 1); });
  box.addEventListener('click', function (e) { if (e.target === box) close(); });
  document.addEventListener('keydown', function (e) {
    if (box.hidden) return;
    if (e.key === 'Escape') close();
    if (e.key === 'ArrowRight') show(idx + 1);
    if (e.key === 'ArrowLeft') show(idx - 1);
  });
})();
