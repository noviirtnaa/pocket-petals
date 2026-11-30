/* =========================================================
   Pocket Petals — Welcome Page (JavaScript vanilla)
   ========================================================= */
(function () {
  'use strict';

  document.documentElement.classList.add('js');

  var navbar = document.getElementById('navbar');
  var nav = document.getElementById('nav');
  var burger = document.getElementById('burger');
  var toast = document.getElementById('toast');
  var toastTimer = null;

  /* ---------- Toast ---------- */
  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 2600);
  }

  /* ---------- Mobile menu ---------- */
  function setMenu(open) {
    if (!nav || !burger) return;
    nav.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    document.body.style.overflow = open ? 'hidden' : '';
  }
  if (burger) {
    burger.addEventListener('click', function () {
      setMenu(burger.getAttribute('aria-expanded') !== 'true');
    });
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  window.addEventListener('resize', function () { if (window.innerWidth > 820) setMenu(false); });

  /* ---------- Link menuju halaman yang belum dibuat (katalog) ---------- */
  document.querySelectorAll('[data-coming-soon]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      e.preventDefault();
      setMenu(false);
      showToast('Halaman katalog segera hadir ✿');
    });
  });

  /* Tutup menu setelah klik link anchor */
  document.querySelectorAll('a[href^="#"]').forEach(function (a) {
    a.addEventListener('click', function () { setMenu(false); });
  });

  /* ---------- Navbar berubah saat scroll ---------- */
  function onScroll() {
    if (navbar) navbar.classList.toggle('is-scrolled', window.scrollY > 24);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ---------- Scroll reveal ---------- */
  var reveals = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Nav aktif sesuai section ---------- */
  var spyLinks = document.querySelectorAll('.nav__link[href^="#"]');
  var spyTargets = [];
  spyLinks.forEach(function (link) {
    var t = document.querySelector(link.getAttribute('href'));
    if (t) spyTargets.push({ link: link, el: t });
  });
  function spy() {
    var y = window.scrollY + 140;
    var current = spyTargets[0];
    spyTargets.forEach(function (item) { if (item.el.offsetTop <= y) current = item; });
    spyLinks.forEach(function (l) { l.classList.remove('is-active'); });
    if (current) current.link.classList.add('is-active');
  }
  window.addEventListener('scroll', spy, { passive: true });
  spy();


  /* ---------- Animasi latar lucu ---------- */
  var fx = document.getElementById('fx');
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (fx && !calm) {
    var rand = function (a, b) { return a + Math.random() * (b - a); };
    var pick = function (arr) { return arr[Math.floor(Math.random() * arr.length)]; };
    var pinks = ['#f9ccd7', '#f2aebd', '#fde4ea', '#ffffff', '#f6b8c8'];
    var isSmall = window.innerWidth < 600;

    /* Kelopak & hati jatuh */
    var petalCount = isSmall ? 9 : 16;
    for (var i = 0; i < petalCount; i++) {
      var p = document.createElement('div');
      var heart = i % 4 === 0;
      p.className = 'petal' + (heart ? ' petal--heart' : '');
      var x0 = rand(-5, 100);
      p.style.setProperty('--x0', x0 + 'vw');
      p.style.setProperty('--x1', (x0 + rand(-18, 18)) + 'vw');
      p.style.setProperty('--s', rand(heart ? 12 : 12, heart ? 20 : 24) + 'px');
      p.style.setProperty('--t', rand(13, 24) + 's');
      p.style.setProperty('--w', (-rand(0, 24)) + 's');
      p.style.setProperty('--sw', rand(2.8, 5) + 's');
      p.style.setProperty('--o', rand(.55, .9));
      p.style.setProperty('--c', pick(pinks));
      p.innerHTML = heart ? '<i>\u2665</i>' : '<i></i>';
      fx.appendChild(p);
    }

    /* Hati kecil melayang naik */
    var floatCount = isSmall ? 4 : 7;
    var glyphs = ['\u2661', '\u2665', '\u273F', '\u2740'];
    for (var j = 0; j < floatCount; j++) {
      var f = document.createElement('span');
      f.className = 'floaty';
      f.textContent = pick(glyphs);
      f.style.setProperty('--x', rand(4, 94) + '%');
      f.style.setProperty('--s', rand(14, 26) + 'px');
      f.style.setProperty('--t', rand(8, 14) + 's');
      f.style.setProperty('--w', (-rand(0, 12)) + 's');
      f.style.setProperty('--c', pick(['#f2aebd', '#e98fa6', '#f9ccd7']));
      fx.appendChild(f);
    }

    /* Kupu-kupu */
    var butterflySVG = function (c1, c2) {
      return '<div class="butterfly__bob"><svg viewBox="0 0 48 40"><g class="wing wing--l"><path d="M24 20C16 4 3 6 5 17c1 7 12 8 19 3z" fill="' + c1 + '"/><path d="M24 21C17 24 8 24 9 31c2 6 12 3 15-10z" fill="' + c2 + '"/></g>' +
        '<g class="wing wing--r"><path d="M24 20C32 4 45 6 43 17c-1 7-12 8-19 3z" fill="' + c1 + '"/><path d="M24 21C31 24 40 24 39 31c-2 6-12 3-15-10z" fill="' + c2 + '"/></g>' +
        '<rect x="23" y="12" width="2.2" height="17" rx="1.1" fill="#7a1c33"/><path d="M24 12c-2-5-4-6-5-6M24 12c2-5 4-6 5-6" stroke="#7a1c33" stroke-width="1" fill="none" stroke-linecap="round"/></svg></div>';
    };
    [['#f2aebd', '#fde4ea', '24%', 0, 28], ['#cfd8f6', '#f1f4ff', '58%', -13, 34]].forEach(function (b) {
      var el = document.createElement('div');
      el.className = 'butterfly';
      el.style.setProperty('--y', b[2]);
      el.style.setProperty('--w', b[3] + 's');
      el.style.setProperty('--t', b[4] + 's');
      el.innerHTML = butterflySVG(b[0], b[1]);
      fx.appendChild(el);
    });

    /* Klik / tap = hujan hati kecil */
    document.addEventListener('pointerdown', function (e) {
      if (e.target.closest && e.target.closest('input, textarea, select')) return;
      var chars = ['\u2665', '\u2661', '\u273F', '\u2740'];
      for (var k = 0; k < 7; k++) {
        var h = document.createElement('span');
        var ang = (Math.PI * 2 * k) / 7 + rand(-.3, .3);
        var dist = rand(36, 80);
        h.className = 'pop';
        h.textContent = pick(chars);
        h.style.left = e.clientX + 'px';
        h.style.top = e.clientY + 'px';
        h.style.setProperty('--dx', Math.cos(ang) * dist + 'px');
        h.style.setProperty('--dy', Math.sin(ang) * dist - 20 + 'px');
        h.style.setProperty('--r', rand(-40, 40) + 'deg');
        h.style.setProperty('--s', rand(12, 22) + 'px');
        h.style.setProperty('--c', pick(['#e98fa6', '#f2aebd', '#7a1c33', '#f9ccd7']));
        fx.appendChild(h);
        setTimeout(function (n) { n.remove(); }.bind(null, h), 950);
      }
    }, { passive: true });

    /* Jejak kilau mengikuti kursor (hanya perangkat dengan mouse) */
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
      var lastT = 0;
      window.addEventListener('pointermove', function (e) {
        var now = performance.now();
        if (now - lastT < 70) return;
        lastT = now;
        var t = document.createElement('span');
        t.className = 'trail';
        t.style.left = e.clientX + rand(-6, 6) + 'px';
        t.style.top = e.clientY + rand(-6, 6) + 'px';
        t.style.setProperty('--c', pick(pinks.slice(1, 4)));
        fx.appendChild(t);
        setTimeout(function () { t.remove(); }, 820);
      }, { passive: true });
    }
  }

  /* ---------- Katalog: pilih ukuran -> kisaran harga & jumlah tangkai ---------- */
  var cards = document.querySelectorAll('.pcard');
  if (cards.length) {
    var fmt = function (n) { return 'Rp ' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    var names = ['Mini', 'Sedang', 'Jumbo'];
    var prompt = 'Pilih ukuran untuk melihat kisaran harga & jumlah tangkai.';
    var setSize = function (card, i) {
      var pills = card.querySelectorAll('.pill'), out = card.querySelector('.js-out');
      pills.forEach(function (p, k) { p.classList.toggle('is-on', k === i); p.setAttribute('aria-pressed', String(k === i)); });
      if (i < 0) { out.textContent = prompt; return; }
      var d = JSON.parse(card.dataset.info)[i];
      var st = d.s[0] === d.s[1] ? d.s[0] : d.s[0] + '–' + d.s[1];
      out.innerHTML = '<strong>' + fmt(d.p[0]) + ' – ' + fmt(d.p[1]) + '</strong><span>' + names[i] + ' · sekitar ' + d.m + ' tangkai (kisaran ' + st + ')</span>';
    };
    cards.forEach(function (card) {
      card.querySelectorAll('.pill').forEach(function (p) {
        p.addEventListener('click', function () { setSize(card, parseInt(p.dataset.i, 10)); });
      });
    });
    var segBtns = document.querySelectorAll('.seg__btn');
    segBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var i = parseInt(btn.getAttribute('data-size'), 10);
        segBtns.forEach(function (b) { b.classList.toggle('is-on', b === btn); });
        cards.forEach(function (c) { setSize(c, i); });
      });
    });
  }

  /* ---------- Tahun footer ---------- */
  var year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();
})();
