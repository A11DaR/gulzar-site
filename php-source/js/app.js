// Client-side checks: the user sees mistakes before the form is sent.
// The same rules are checked again in PHP on the server.
document.querySelectorAll('textarea[maxlength]').forEach(function (ta) {
  var c = document.createElement('div'); c.className = 'counter';
  ta.after(c);
  var upd = function () { c.textContent = ta.value.length + ' / ' + ta.maxLength; };
  ta.addEventListener('input', upd); upd();
});
document.querySelectorAll('[data-qty]').forEach(function (box) {
  var inp = box.querySelector('input');
  box.querySelectorAll('button').forEach(function (b) {
    b.addEventListener('click', function (ev) {
      ev.preventDefault();
      var v = parseInt(inp.value || '1', 10) + parseInt(b.dataset.d, 10);
      inp.value = Math.min(10, Math.max(1, v));
    });
  });
});
var phone = document.querySelectorAll('input[type=tel]');
phone.forEach(function (p) {
  p.addEventListener('blur', function () {
    var v = p.value.replace(/[^\d+]/g, '');
    p.setCustomValidity(v === '' || /^\+7\d{10}$/.test(v) ? '' : 'Format: +7XXXXXXXXXX');
  });
});
