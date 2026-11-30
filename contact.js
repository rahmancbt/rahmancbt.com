(function () {
  var params = new URLSearchParams(window.location.search);

  var course = params.get('course');
  var select = document.getElementById('course');
  if (course && select) {
    for (var i = 0; i < select.options.length; i++) {
      if (select.options[i].value === course) { select.selectedIndex = i; break; }
    }
  }

  var messages = {
    name: 'Please enter your full name.',
    phone: 'Please enter a valid phone or WhatsApp number.',
    email: 'The email address does not look right. Check it or leave it empty.',
    wait: 'You just sent a form. Please wait half a minute and try again.',
    server: 'The form could not be sent. Please try again in a few minutes.'
  };
  var err = params.get('error');
  var box = document.getElementById('form-error');
  if (err && box && messages[err]) {
    box.textContent = messages[err];
    box.hidden = false;
  }
})();
