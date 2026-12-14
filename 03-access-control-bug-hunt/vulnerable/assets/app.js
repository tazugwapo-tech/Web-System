// LunasCare Booking — page helpers. Nothing here is a security check: the server must make every decision.
(function () {
  'use strict';

  // Sign-in page: the demo-account buttons fill in the form.
  document.querySelectorAll('[data-email]').forEach(function (button) {
    button.addEventListener('click', function () {
      document.getElementById('email').value = button.getAttribute('data-email');
      document.getElementById('password').value = button.getAttribute('data-password');
    });
  });

  // My appointments: grey out "Cancel" for visits less than 24 hours away.
  var DAY = 24 * 60 * 60 * 1000;
  document.querySelectorAll('form[data-starts]').forEach(function (form) {
    if (new Date(form.getAttribute('data-starts')).getTime() - Date.now() < DAY) {
      form.querySelector('button').disabled = true;
      var note = form.querySelector('.late');
      if (note) { note.hidden = false; }
    }
  });

  // My appointments: "Details" loads the visit from the JSON API into a dialog.
  var dialog = document.getElementById('details');
  var problem = document.getElementById('details-error');
  if (!dialog) { return; }

  function show(visit) {
    dialog.querySelectorAll('[data-field]').forEach(function (cell) {
      var value = visit[cell.getAttribute('data-field')];
      cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);   // text, never HTML
    });
    dialog.showModal();
  }

  document.querySelectorAll('[data-appointment]').forEach(function (button) {
    button.addEventListener('click', function () {
      problem.hidden = true;
      fetch('api/appointment.php?id=' + encodeURIComponent(button.getAttribute('data-appointment')), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      })
        .then(function (response) {
          return response.json().then(function (body) {
            if (!response.ok) { throw new Error(body.error || 'Could not load this visit.'); }
            return body;
          });
        })
        .then(show)
        .catch(function (error) {
          problem.textContent = error.message;
          problem.hidden = false;
        });
    });
  });

  dialog.querySelector('[data-close]').addEventListener('click', function () { dialog.close(); });
})();
