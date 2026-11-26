// Interaksi kecil: pilih semua, total terpilih, konfirmasi, format nominal.
(function () {
  'use strict';
  var fmt = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };

  document.querySelectorAll('[data-checkall]').forEach(function (all) {
    var form = all.closest('form');
    var boxes = function () { return form.querySelectorAll('input[type=checkbox][name="ids[]"]'); };
    var bar = form.querySelector('[data-selbar]');
    var update = function () {
      var n = 0, t = 0;
      boxes().forEach(function (b) { if (b.checked) { n++; t += Number(b.dataset.amount || 0); } });
      if (bar) {
        bar.hidden = n === 0;
        bar.querySelector('[data-selcount]').textContent = n;
        bar.querySelector('[data-seltotal]').textContent = fmt(t);
      }
    };
    all.addEventListener('change', function () { boxes().forEach(function (b) { b.checked = all.checked; }); update(); });
    form.addEventListener('change', function (e) { if (e.target.name === 'ids[]') update(); });
    update();
  });

  document.addEventListener('submit', function (e) {
    var btn = e.submitter;
    var msg = (btn && btn.dataset.confirm) || e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  document.querySelectorAll('input[data-rupiah]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '');
      inp.value = d ? Number(d).toLocaleString('id-ID') : '';
    });
  });

  // Cari rekening terdaftar: menyaring pilihan pada daftar rekening.
  document.querySelectorAll('input[data-filter-for]').forEach(function (inp) {
    var sel = document.getElementById(inp.dataset.filterFor);
    if (!sel) return;
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase().replace(/\s+/g, ' ').trim(), first = null, n = 0;
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value) return;
        var hit = !q || o.textContent.toLowerCase().indexOf(q) >= 0 || o.textContent.replace(/\D/g, '').indexOf(q.replace(/\D/g, '') || '#') >= 0;
        o.hidden = !hit; o.disabled = !hit;
        if (hit) { n++; if (!first) first = o; }
      });
      if (sel.selectedOptions[0] && sel.selectedOptions[0].hidden) sel.value = '';
      if (n === 1 && first) sel.value = first.value;
      sel.options[0].textContent = q ? (n ? n + ' rekening cocok, pilih salah satu' : 'Tidak ada rekening yang cocok') : 'Pilih rekening aktif';
    });
  });

  // Pratinjau lampiran: dimuat saat dibuka agar halaman tetap ringan.
  document.querySelectorAll('details.preview').forEach(function (d) {
    d.addEventListener('toggle', function () {
      var body = d.querySelector('.preview-body');
      if (!d.open || body.firstChild) return;
      var el;
      if (d.dataset.kind === 'pdf') { el = document.createElement('iframe'); el.title = 'Pratinjau lampiran'; }
      else { el = document.createElement('img'); el.alt = 'Pratinjau lampiran'; }
      el.src = d.dataset.src;
      body.appendChild(el);
    });
  });

  // Rincian penerima VP massal di daftar persetujuan.
  document.querySelectorAll('[data-peek]').forEach(function (btn) {
    var row = document.getElementById(btn.dataset.peek);
    if (!row) return;
    btn.addEventListener('click', function () {
      row.hidden = !row.hidden;
      btn.setAttribute('aria-expanded', String(!row.hidden));
      btn.lastChild.textContent = row.hidden ? ' · lihat rincian' : ' · tutup rincian';
    });
  });
})();
