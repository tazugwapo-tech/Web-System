// LunasCare Clinic — fills the sign-in form from the demo buttons. No access decisions are made in the browser.
(function () {
  'use strict';
  document.querySelectorAll('[data-email]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('email').value = btn.getAttribute('data-email');
      document.getElementById('password').value = btn.getAttribute('data-password');
    });
  });
})();
