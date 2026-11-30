// Add photos here. Put image files in the /gallery folder, then list them:
// { src: "/gallery/class-1.jpg", alt: "Students configuring switches in a lab" }
var photos = [];

(function () {
  var grid = document.getElementById('gallery-grid');
  var empty = document.getElementById('gallery-empty');
  if (!grid || !photos.length) return;
  empty.hidden = true;
  grid.hidden = false;
  photos.forEach(function (p) {
    var li = document.createElement('li');
    var img = document.createElement('img');
    img.src = p.src;
    img.alt = p.alt || '';
    img.loading = 'lazy';
    li.appendChild(img);
    grid.appendChild(li);
  });
})();
