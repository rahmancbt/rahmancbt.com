// Loads photos from /gallery-list.php. Add photos by uploading them to the gallery folder.
(function () {
  var grid = document.getElementById('gallery-grid');
  var empty = document.getElementById('gallery-empty');
  if (!grid || !empty) return;

  fetch('/gallery-list.php', { cache: 'no-store' })
    .then(function (r) { return r.ok ? r.json() : []; })
    .then(function (photos) {
      if (!photos.length) return;
      empty.hidden = true;
      grid.hidden = false;
      photos.forEach(function (p) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        var img = document.createElement('img');
        a.href = p.src;
        a.target = '_blank';
        a.rel = 'noopener';
        img.src = p.src;
        img.alt = p.alt || '';
        img.loading = 'lazy';
        a.appendChild(img);
        li.appendChild(a);
        grid.appendChild(li);
      });
    })
    .catch(function () {});
})();
