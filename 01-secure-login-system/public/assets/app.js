// LunasCare Patient Portal — small helpers. No security decision is made here; the server checks everything.
(function () {
  'use strict';

  // Show / hide password
  document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-reveal'));
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Hide' : 'Show';
    });
  });

  // Length meter (NIST SP 800-63B-4 counts length, not symbols)
  document.querySelectorAll('[data-length-meter]').forEach(function (input) {
    var min = parseInt(input.getAttribute('data-length-meter'), 10);
    var meter = document.getElementById(input.id + '-meter');
    if (!meter) return;
    var bar = meter.querySelector('.track span');
    var label = document.createElement('b');
    meter.appendChild(label);
    input.addEventListener('input', function () {
      var n = Array.from(input.value).length;          // count characters, not bytes
      var level = n < min ? 0 : n < min + 5 ? 1 : n < min + 10 ? 2 : 3;
      bar.style.width = Math.min(100, Math.round(100 * n / (min + 10))) + '%';
      meter.setAttribute('data-level', String(level));
      label.textContent = n === 0 ? '' : n < min ? (min - n) + ' more character(s) needed'
        : ['', 'Long enough', 'Strong', 'Excellent'][level] + ' · ' + n + ' characters';
    });
  });

  // QR code for 2FA — drawn in the browser, so the secret never goes to an outside QR service
  document.querySelectorAll('[data-qr]').forEach(function (box) {
    if (typeof window.qrcode !== 'function') return;
    var qr = window.qrcode(0, 'M');
    qr.addData(box.getAttribute('data-qr'));
    qr.make();
    var img = new Image();
    img.alt = 'QR code for your authenticator app';
    img.src = qr.createDataURL(5, 2);
    box.textContent = '';
    box.appendChild(img);
  });

  // Account-safety ring on the home page
  document.querySelectorAll('[data-score]').forEach(function (el) {
    var ring = el.querySelector('.ring');
    var score = Math.max(0, Math.min(100, parseInt(el.getAttribute('data-score'), 10)));
    requestAnimationFrame(function () { ring.style.strokeDasharray = score + ' 100'; });
  });
})();
