// Halaman Buat/Ubah VP:
// - peringatan saat meninggalkan halaman dengan data pembayaran yang belum disimpan;
// - draf yang baru dibuka dan belum pernah disimpan dibuang saat ditinggalkan, agar tidak menumpuk.
(function () {
  var form = document.getElementById('payment-form');
  var dialog = document.getElementById('leave-dialog');
  if (!form || !dialog) return;

  var discardUrl = form.dataset.fresh || ''; // terisi hanya untuk draf yang belum pernah disimpan
  var token = form.querySelector('input[name=_token]').value;

  function snapshot() {
    var parts = [];
    new FormData(form).forEach(function (v, k) { if (k !== '_token' && k !== 'next') parts.push(k + '=' + v); });
    return parts.sort().join('&');
  }
  var initial = snapshot();
  var forced = form.dataset.dirty === '1'; // ada input lama dari validasi yang gagal
  var leaving = false;
  var pending = null; // { href } | { form, submitter, away }

  var msg = dialog.querySelector('[data-msg-fresh]');
  function changed() { return forced || snapshot() !== initial; }
  // Meninggalkan halaman: peringatkan bila ada perubahan, atau draf belum pernah disimpan sama sekali.
  function leaveDirty() { return changed() || !!discardUrl; }
  function ask(p) {
    msg.textContent = changed() ? msg.dataset.msgChanged : msg.dataset.msgFresh;
    pending = p; dialog.showModal();
  }
  function isLogout(f) { return /\/logout$/.test(new URL(f.action, location.href).pathname); }

  function discardThen(go) {
    if (!discardUrl) { go(); return; }
    var body = new FormData(); body.append('_token', token); body.append('silent', '1');
    fetch(discardUrl, { method: 'POST', body: body, credentials: 'same-origin', redirect: 'manual', keepalive: true })
      .catch(function () {}).then(go);
  }
  function proceed(p) {
    leaving = true;
    if (p.href) { window.location.href = p.href; return; }
    var s = p.submitter;
    if (s && s.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = s.name; h.value = s.value; p.form.appendChild(h); }
    p.form.submit();
  }

  form.addEventListener('submit', function () { leaving = true; });

  window.addEventListener('beforeunload', function (e) {
    if (leaving || !leaveDirty()) return;
    e.preventDefault();
    e.returnValue = '';
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    if (a.target === '_blank' || a.hasAttribute('download') || a.getAttribute('href').charAt(0) === '#') return;
    if (!leaveDirty()) return;
    e.preventDefault();
    ask({ href: a.href, away: true });
  });

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f === form || f.hasAttribute('data-no-guard') || e.defaultPrevented) return;
    var p = { form: f, submitter: e.submitter || null, away: isLogout(f) };
    // Tombol di halaman ini (tambah penerima, lampiran, ajukan): cukup periksa perubahan data pembayaran.
    if (p.away ? !leaveDirty() : !changed()) return;
    e.preventDefault();
    ask(p);
  }, true);

  dialog.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-leave]');
    if (!btn) return;
    var act = btn.dataset.leave, p = pending;
    dialog.close(); pending = null;
    if (act === 'cancel' || !p) return;
    if (act === 'discard') {
      leaving = true;
      if (p.away) discardThen(function () { proceed(p); }); else proceed(p);
      return;
    }
    // Simpan draf, lalu lanjut ke tautan tujuan; untuk tombol lain di halaman ini, kembali ke halaman ini.
    var next = '';
    if (p.href) { var u = new URL(p.href, location.href); if (u.origin === location.origin) next = u.pathname + u.search; }
    form.querySelector('input[name=next]').value = next;
    form.requestSubmit();
  });
})();
