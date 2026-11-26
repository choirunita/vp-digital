// Halaman masuk: tampilkan/sembunyikan kata sandi dan efek latar mengikuti kursor (tampilan saja).
(function () {
  'use strict';
  var b = document.querySelector('.ifield .eye'), p = document.getElementById('password');
  if (b && p) {
    b.addEventListener('click', function () {
      var show = p.type === 'password';
      p.type = show ? 'text' : 'password';
      p.classList.toggle('pw', show);
      b.classList.toggle('on', show);
      b.setAttribute('aria-pressed', show ? 'true' : 'false');
      b.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      p.focus();
    });
  }
  var lx = document.querySelector('.lx');
  if (!lx || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var raf = 0, x = 0, y = 0;
  lx.addEventListener('pointermove', function (e) {
    x = e.clientX; y = e.clientY;
    if (raf) return;
    raf = requestAnimationFrame(function () { lx.style.setProperty('--mx', x + 'px'); lx.style.setProperty('--my', y + 'px'); lx.classList.add('lit'); raf = 0; });
  });
  lx.addEventListener('pointerleave', function () { lx.classList.remove('lit'); });
})();
