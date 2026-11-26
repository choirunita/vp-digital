(function () {
  var form = document.getElementById('draft-bulk');
  if (!form) return;
  var all = form.querySelector('[data-all]');
  var bar = form.querySelector('.bulkbar');
  var count = form.querySelector('[data-count]');
  var picks = function () { return Array.prototype.slice.call(form.querySelectorAll('[data-pick]')); };

  function sync() {
    var list = picks(), n = 0;
    list.forEach(function (cb) { if (cb.checked) n++; var tr = cb.closest('tr'); if (tr) tr.classList.toggle('picked', cb.checked); });
    count.textContent = n;
    bar.hidden = n === 0;
    if (all) { all.checked = n > 0 && n === list.length; all.indeterminate = n > 0 && n < list.length; }
  }

  form.addEventListener('change', function (e) {
    if (e.target === all) picks().forEach(function (cb) { cb.checked = all.checked; });
    sync();
  });
  form.querySelector('[data-clear]').addEventListener('click', function () {
    picks().forEach(function (cb) { cb.checked = false; });
    sync();
  });
  form.addEventListener('submit', function (e) {
    var n = picks().filter(function (cb) { return cb.checked; }).length;
    if (!n || !window.confirm(form.dataset.confirm.replace(':n', n))) e.preventDefault();
  });
  sync();
})();
