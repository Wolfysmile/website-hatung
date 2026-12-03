(function () {
  var EN = document.documentElement.lang === 'en';
  var reduceMQ = window.matchMedia ? matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  // Mobile menu: toggle, close on link, Esc (focus back to Menu) or tap outside
  var btn = document.querySelector('.menu-btn'), nav = document.getElementById('site-nav');
  if (btn && nav) {
    var setMenu = function (open) { nav.classList.toggle('open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); };
    btn.addEventListener('click', function () { setMenu(!nav.classList.contains('open')); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('open')) { setMenu(false); btn.focus(); } });
    document.addEventListener('click', function (e) { if (nav.classList.contains('open') && !nav.contains(e.target) && !btn.contains(e.target)) setMenu(false); });
  }

  // Copy buttons
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    if (!b.hasAttribute('data-label')) b.setAttribute('data-label', b.textContent);
    var tid = null;
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () {
        b.textContent = EN ? 'Copied' : 'Đã sao chép';
        clearTimeout(tid); tid = setTimeout(function () { b.textContent = b.getAttribute('data-label'); }, 1600);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { selectText(b.previousElementSibling); });
      } else { selectText(b.previousElementSibling); }
    });
  });
  function selectText(el) { if (!el) return; var r = document.createRange(); r.selectNodeContents(el); var s = getSelection(); s.removeAllRanges(); s.addRange(r); }

  // Contact form: opens the visitor's email app with the message filled in
  var form = document.getElementById('contact-form');
  var fields = form ? Array.prototype.slice.call(form.querySelectorAll('[data-msg]')) : [];
  if (form) form.noValidate = true; // the browser checks required fields only when JS is off
  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var PHONE_OK = function (v) { var d = v.replace(/\D/g, ''); return /^\+?[\d\s().-]+$/.test(v) && d.length >= 9 && d.length <= 15; };
  function check(f) {
    var v = f.value.trim(), ok = (v === '' && f.hasAttribute('data-optional')) || (v !== '' && f.checkValidity() && (f.type !== 'email' || EMAIL_RE.test(v)) && (f.type !== 'tel' || PHONE_OK(v)));
    var err = document.getElementById(f.getAttribute('aria-describedby').split(' ').pop());
    f.setAttribute('aria-invalid', ok ? 'false' : 'true'); if (err) err.textContent = ok ? '' : f.getAttribute('data-msg');
    return ok;
  }
  fields.forEach(function (f) {
    f.addEventListener('blur', function () { if (f.value) check(f); });
    if (f.type === 'checkbox') f.addEventListener('change', function () { check(f); });
    f.addEventListener('input', function () { if (f.getAttribute('aria-invalid') === 'true') check(f); });
  });
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var note = document.getElementById('cf-note'), first = null;
      fields.forEach(function (f) { if (!check(f) && !first) first = f; });
      if (first) { note.textContent = ''; first.focus(); return; }
      var to = form.getAttribute('data-email'), btn = form.querySelector('button[type=submit]'), el = form.elements;
      el['lang'].value = EN ? 'en' : 'vi';
      el['page'].value = location.pathname;
      var fail = function (msg) { note.textContent = msg || ((EN ? 'Could not send. Please email me directly at ' : 'Chưa gửi được. Bạn gửi email trực tiếp tới ') + to + '.'); };
      // Local preview has no server: open the visitor's email app instead
      if (location.protocol.indexOf('http') !== 0 || !window.fetch) {
        var subject = (EN ? 'Project enquiry from ' : 'Liên hệ hợp tác từ ') + el['name'].value;
        var body = el['message'].value + '\n\n' + el['name'].value + ' · ' + el['email'].value + (el['phone'].value ? ' · ' + el['phone'].value : '') + '\n\n' + el['consent_text'].value;
        location.href = 'mailto:' + to + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
        note.textContent = (EN ? 'If your email app did not open, write directly to ' : 'Nếu ứng dụng email chưa mở, hãy gửi trực tiếp tới ') + to + '.';
        return;
      }
      btn.disabled = true; note.textContent = EN ? 'Sending…' : 'Đang gửi…';
      fetch(form.getAttribute('action'), { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' }, body: new URLSearchParams(new FormData(form)).toString(), credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (d) {
          if (!d.ok) return fail(d.message);
          form.reset(); fields.forEach(function (f) { f.removeAttribute('aria-invalid'); });
          note.textContent = d.message;
        }, function () { fail(); })
        .then(function () { btn.disabled = false; });
    });
  }

  // Photo slideshow: transform-based, auto-advance every 3s (not with reduced motion), prev/next, dots, swipe, pause button
  Array.prototype.forEach.call(document.querySelectorAll('.slideshow'), function (ss) {
    var track = ss.querySelector('.slides'), slides = ss.querySelectorAll('.slide'), dots = ss.querySelectorAll('.dot');
    var toggle = ss.querySelector('.s-toggle'), view = ss.querySelector('.slides-view');
    var n = slides.length, cur = 0, startX = null, tid = null;
    var userPaused = reduceMQ.matches, hover = false, focused = false;
    if (!n) return;
    function go(i) {
      cur = ((i % n) + n) % n;
      track.style.transform = 'translateX(' + (-cur * 100) + '%)';
      for (var k = 0; k < n; k++) {
        slides[k].setAttribute('aria-hidden', k === cur ? 'false' : 'true');
        if (dots[k]) dots[k].setAttribute('aria-current', k === cur ? 'true' : 'false');
      }
    }
    function schedule() {
      clearTimeout(tid);
      tid = setTimeout(function () {
        if (!document.documentElement.contains(ss)) return;
        if (!userPaused && !hover && !focused && !document.hidden) go(cur + 1);
        schedule();
      }, 3000);
    }
    function userGo(i) { go(i); schedule(); }
    function setPaused(p) {
      userPaused = p;
      if (toggle) {
        toggle.setAttribute('aria-label', p ? (EN ? 'Play slideshow' : 'Phát trình chiếu ảnh') : (EN ? 'Pause slideshow' : 'Tạm dừng trình chiếu ảnh'));
        toggle.querySelector('.i-pause').style.display = p ? 'none' : '';
        toggle.querySelector('.i-play').style.display = p ? '' : 'none';
      }
      schedule();
    }
    ss.querySelector('.s-prev').addEventListener('click', function () { userGo(cur - 1); });
    ss.querySelector('.s-next').addEventListener('click', function () { userGo(cur + 1); });
    Array.prototype.forEach.call(dots, function (d, k) { d.addEventListener('click', function () { userGo(k); }); });
    if (toggle) toggle.addEventListener('click', function () { setPaused(!userPaused); });
    ss.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') userGo(cur - 1); if (e.key === 'ArrowRight') userGo(cur + 1); });
    // keyboard focus inside pauses rotation (mouse clicks on the buttons do not)
    ss.addEventListener('focusin', function (e) { var kb = true; try { kb = e.target.matches(':focus-visible'); } catch (_) {} focused = kb; });
    ss.addEventListener('focusout', function (e) { if (!e.relatedTarget || !ss.contains(e.relatedTarget)) focused = false; });
    // swipe / mouse drag
    view.addEventListener('dragstart', function (e) { e.preventDefault(); });
    view.addEventListener('pointerdown', function (e) {
      startX = e.clientX;
      if (e.pointerType === 'mouse' && view.setPointerCapture) { try { view.setPointerCapture(e.pointerId); } catch (_) {} }
    });
    view.addEventListener('pointerup', function (e) { if (startX === null) return; var dx = e.clientX - startX; startX = null; if (Math.abs(dx) > 40) userGo(cur + (dx < 0 ? 1 : -1)); });
    view.addEventListener('pointercancel', function () { startX = null; });
    // hover pauses for a real mouse only (a tap on touch screens must not leave it paused)
    view.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') hover = true; });
    view.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') hover = false; });
    go(0); setPaused(userPaused);
  });

  // Lightbox for project galleries
  var lb = document.getElementById('lightbox');
  if (lb && lb.showModal) {
    var zs = Array.prototype.slice.call(document.querySelectorAll('.zoom')), idx = 0, set = [], tx = null;
    var img = document.getElementById('lb-img'), cnt = document.getElementById('lb-count');
    var show = function (k) { idx = (k + set.length) % set.length; var z = set[idx]; img.src = z.getAttribute('data-full'); img.alt = z.querySelector('img').alt; cnt.textContent = (idx + 1) + ' / ' + set.length; };
    zs.forEach(function (z) { z.addEventListener('click', function () { set = Array.prototype.slice.call(z.parentNode.querySelectorAll('.zoom')); show(set.indexOf(z)); lb.showModal(); document.documentElement.classList.add('lb-lock'); }); });
    lb.addEventListener('close', function () { document.documentElement.classList.remove('lb-lock'); });
    document.getElementById('lb-prev').addEventListener('click', function () { show(idx - 1); });
    document.getElementById('lb-next').addEventListener('click', function () { show(idx + 1); });
    document.getElementById('lb-close').addEventListener('click', function () { lb.close(); });
    lb.addEventListener('click', function (e) { if (e.target === lb) lb.close(); });
    lb.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(idx - 1); if (e.key === 'ArrowRight') show(idx + 1); });
    // swipe left / right on touch screens
    lb.addEventListener('touchstart', function (e) { tx = e.touches.length === 1 ? { x: e.touches[0].clientX, y: e.touches[0].clientY } : null; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (!tx) return; var t = e.changedTouches[0], dx = t.clientX - tx.x, dy = t.clientY - tx.y; tx = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) show(idx + (dx < 0 ? 1 : -1));
    });
  }

  // Music player
  var audio = document.getElementById('audio');
  if (audio) {
    var tracks = Array.prototype.slice.call(document.querySelectorAll('.track'));
    var playBtn = document.getElementById('play-btn'), title = document.getElementById('now-title');
    var time = document.getElementById('time'), prog = document.getElementById('progress'), bar = prog.querySelector('span');
    var note = document.getElementById('player-note'), current = 0, loaded = -1;
    var fmt = function (s) { s = Math.max(0, Math.floor(s || 0)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); };
    var listed = function (i) { var p = tracks[i].querySelector('.dur').textContent.split(':'); return (+p[0]) * 60 + (+p[1]); };
    // total length: the real duration rounded (169.9s -> 2:50), the listed one until metadata is in
    var total = function () { return (loaded === current && audio.duration && isFinite(audio.duration)) ? Math.round(audio.duration) : listed(current); };
    var pos = function () { return loaded === current ? audio.currentTime : 0; };
    var render = function () {
      var d = total(), t = Math.min(pos(), d);
      bar.style.width = (d ? t / d * 100 : 0) + '%';
      time.textContent = fmt(t) + ' / ' + fmt(d);
      prog.setAttribute('aria-valuemax', String(d)); prog.setAttribute('aria-valuenow', String(Math.floor(t)));
      prog.setAttribute('aria-valuetext', fmt(t) + (EN ? ' of ' : ' trên ') + fmt(d));
    };
    var setIcon = function (playing) {
      playBtn.querySelector('.i-play').style.display = playing ? 'none' : '';
      playBtn.querySelector('.i-pause').style.display = playing ? '' : 'none';
      playBtn.setAttribute('aria-label', playing ? (EN ? 'Pause' : 'Tạm dừng') : (EN ? 'Play' : 'Phát'));
    };
    var select = function (i) {
      current = i;
      tracks.forEach(function (t, k) { t.classList.toggle('is-active', k === i); });
      title.textContent = tracks[i].getAttribute('data-title');
      var di = document.getElementById('disc-img');
      var dk = document.getElementById('disc'); if (dk) { dk.style.setProperty('animation', 'none', 'important'); void dk.offsetWidth; dk.style.removeProperty('animation'); }
      if (di) { di.src = tracks[i].getAttribute('data-cover'); di.alt = (EN ? 'Cover of ' : 'Bìa ca khúc ') + tracks[i].getAttribute('data-title'); }
      render();
    };
    var load = function (i) { if (i !== loaded) { select(i); audio.src = tracks[i].getAttribute('data-src'); loaded = i; render(); } };
    var play = function (i) {
      load(i);
      note.textContent = '';
      var p = audio.play();
      if (p && p.catch) p.catch(function () { setIcon(false); note.textContent = EN ? 'This song has no audio file yet. You can listen on the platforms below.' : 'Bài này chưa có file nhạc. Bạn có thể nghe trên các nền tảng bên dưới.'; });
    };
    var seek = function (t) {
      load(current);
      var d = total(); t = Math.max(0, Math.min(d, t));
      var apply = function () { audio.currentTime = Math.min(t, audio.duration || t); render(); };
      if (audio.readyState >= 1) apply(); else audio.addEventListener('loadedmetadata', apply, { once: true });
      bar.style.width = (d ? t / d * 100 : 0) + '%';
    };
    tracks.forEach(function (t, i) { t.querySelector('button').addEventListener('click', function () { play(i); }); });
    playBtn.addEventListener('click', function () { if (!audio.paused) audio.pause(); else play(current); });
    var stage = document.querySelector('.music-player'), list = document.querySelector('.tracks');
    var spin = function (on) { [stage, list].forEach(function (el) { if (!el) return; el.classList.toggle('is-playing', on); if (on) el.classList.add('has-played'); }); };
    audio.addEventListener('play', function () { setIcon(true); spin(true); });
    audio.addEventListener('pause', function () { setIcon(false); spin(false); });
    audio.addEventListener('error', function () { setIcon(false); note.textContent = EN ? 'This song has no audio file yet. You can listen on the platforms below.' : 'Bài này chưa có file nhạc. Bạn có thể nghe trên các nền tảng bên dưới.'; });
    audio.addEventListener('timeupdate', render);
    audio.addEventListener('loadedmetadata', render);
    audio.addEventListener('ended', function () { if (current < tracks.length - 1) play(current + 1); });
    // Seek bar: slider for keyboard (arrows +-5s, PageUp/Down +-30s, Home/End), click and drag for pointer
    prog.addEventListener('keydown', function (e) {
      var t = pos(), step = { ArrowRight: 5, ArrowUp: 5, ArrowLeft: -5, ArrowDown: -5, PageUp: 30, PageDown: -30 }[e.key];
      if (step) seek(t + step); else if (e.key === 'Home') seek(0); else if (e.key === 'End') seek(total()); else return;
      e.preventDefault();
    });
    var dragging = false;
    var seekAt = function (e) { var r = prog.getBoundingClientRect(); seek(Math.max(0, Math.min(1, (e.clientX - r.left) / r.width)) * total()); };
    prog.addEventListener('pointerdown', function (e) {
      if (e.button) return; dragging = true; seekAt(e);
      try { prog.setPointerCapture(e.pointerId); } catch (_) {}
    });
    prog.addEventListener('pointermove', function (e) { if (dragging) seekAt(e); });
    prog.addEventListener('pointerup', function () { dragging = false; });
    prog.addEventListener('pointercancel', function () { dragging = false; });
    select(0);
  }
  // TikTok videos: click a poster -> it zooms to a full-screen player; when the video ends it shrinks back
  var vbtns = Array.prototype.slice.call(document.querySelectorAll('.vplay')), modal = null;
  var TT_ORIGIN = /^https:\/\/([a-z0-9-]+\.)*tiktok\.com$/;
  var place = function (el, r) { el.style.left = r.left + 'px'; el.style.top = r.top + 'px'; el.style.width = r.width + 'px'; el.style.height = r.height + 'px'; };
  var bigRect = function () {
    var h = Math.min(innerHeight - 48, (innerWidth - 32) * 16 / 9), w = h * 9 / 16;
    return { left: (innerWidth - w) / 2, top: (innerHeight - h) / 2, width: w, height: h };
  };
  // FLIP: the stage always sits at its final rect; the card position is a transform (GPU only, no layout per frame)
  var RADIUS = 4;
  var shrinkTo = function (stage, r) {
    var b = { left: parseFloat(stage.style.left), top: parseFloat(stage.style.top), width: parseFloat(stage.style.width), height: parseFloat(stage.style.height) };
    var sx = r.width / b.width || 1, sy = r.height / b.height || 1;
    stage.style.transform = 'translate(' + (r.left - b.left) + 'px,' + (r.top - b.top) + 'px) scale(' + sx + ',' + sy + ')';
    stage.style.borderRadius = (RADIUS / sx) + 'px / ' + (RADIUS / sy) + 'px';
  };
  var grow = function (stage) { stage.style.transform = 'none'; stage.style.borderRadius = RADIUS + 'px'; };
  var setInert = function (except) { Array.prototype.forEach.call(document.body.children, function (c) { if (c !== except && c.tagName !== 'SCRIPT' && c.tagName !== 'TEMPLATE') c.inert = true; }); };
  var clearInert = function () { Array.prototype.forEach.call(document.body.children, function (c) { if (c.inert) c.inert = false; }); };
  var closeVideo = function () {
    if (!modal || modal.closing) return; var m = modal; m.closing = true;
    removeEventListener('message', m.onMsg); removeEventListener('keydown', m.onKey); removeEventListener('resize', m.onResize);
    var v = m.stage.querySelector('video'); if (v) v.pause();
    m.el.classList.remove('is-open'); m.el.style.pointerEvents = 'none';
    shrinkTo(m.stage, m.btn.getBoundingClientRect());
    modal = null;
    clearInert();
    var done = function () {
      m.el.remove();
      if (!modal) { document.documentElement.classList.remove('vmodal-lock'); m.btn.focus({ preventScroll: true }); }
    };
    if (reduceMQ.matches) done(); else setTimeout(done, 560);
  };
  var openVideo = function (btn) {
    if (modal) return;
    var a = document.getElementById('audio'); if (a && !a.paused) a.pause();
    var el = document.createElement('div'); el.className = 'vmodal';
    el.setAttribute('role', 'dialog'); el.setAttribute('aria-modal', 'true'); el.setAttribute('aria-label', btn.getAttribute('aria-label'));
    el.innerHTML = '<div class="vmodal-bg"></div><div class="vstage"><img alt=""></div><button class="vclose" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
    var stage = el.querySelector('.vstage'), close = el.querySelector('.vclose'), local = btn.getAttribute('data-src');
    var link = btn.closest('.vcard').querySelector('figcaption a').href;
    stage.querySelector('img').src = btn.querySelector('img').currentSrc || btn.querySelector('img').src;
    close.setAttribute('aria-label', EN ? 'Close video' : 'Đóng video');
    var me = { el: el, stage: stage, btn: btn, playing: false, ready: false };
    var f;
    if (local) {
      // self-hosted file (used by the preview): plays inside the page, 'ended' shrinks it back
      f = document.createElement('video'); f.src = local; f.controls = true; f.autoplay = true; f.playsInline = true;
      f.addEventListener('playing', function () { stage.classList.add('is-loaded'); });
      f.addEventListener('ended', function () { setTimeout(function () { if (modal === me) closeVideo(); }, 400); });
    } else {
      f = document.createElement('iframe'); f.allowFullscreen = true; f.title = btn.getAttribute('aria-label');
      f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; fullscreen; gyroscope; picture-in-picture; web-share';
      f.src = 'https://www.tiktok.com/player/v1/' + btn.getAttribute('data-id') + '?embed_from=webapp_share&music_info=1&description=1&autoplay=1';
      f.addEventListener('load', function () { stage.classList.add('is-loaded'); });
    }
    stage.appendChild(f);
    place(stage, bigRect()); shrinkTo(stage, btn.getBoundingClientRect());
    document.body.appendChild(el); document.documentElement.classList.add('vmodal-lock');
    setInert(el);
    modal = me;
    if (!local) setTimeout(function () {
      // TikTok player never answered (blocked here): offer to watch on TikTok instead
      if (modal !== me || me.ready) return;
      var fb = document.createElement('div'); fb.className = 'vfallback';
      fb.innerHTML = '<p></p><a class="btn" target="_blank" rel="noopener"></a>';
      fb.querySelector('p').textContent = EN ? "The TikTok player can't load here." : 'Trình phát TikTok không tải được ở đây.';
      var fa = fb.querySelector('a'); fa.href = link; fa.textContent = EN ? 'Watch on TikTok' : 'Xem trên TikTok';
      f.remove(); stage.appendChild(fb);
    }, 6000);
    me.onMsg = function (e) {
      if (modal !== me || !f.contentWindow || e.source !== f.contentWindow || !TT_ORIGIN.test(e.origin)) return;
      var d = e.data; if (typeof d === 'string') { try { d = JSON.parse(d); } catch (_) { return; } }
      if (!d || !d['x-tiktok-player']) return;
      me.ready = true;
      if (d.type === 'onPlayerReady') setTimeout(function () {
        if (modal === me && !me.playing && f.contentWindow) f.contentWindow.postMessage({ type: 'play', 'x-tiktok-player': true }, 'https://www.tiktok.com');
      }, 2500);
      if (d.type === 'onStateChange' && d.value === 1) me.playing = true;
      if (d.type === 'onStateChange' && d.value === 0) setTimeout(function () { if (modal === me) closeVideo(); }, 400);
    };
    me.onKey = function (e) {
      if (e.key === 'Escape') closeVideo();
      // keep Tab inside the dialog: cycle between the player and the close button (the rest of the page is inert)
      if (e.key === 'Tab' && modal === me) {
        var fs = Array.prototype.slice.call(el.querySelectorAll('iframe, video, a[href], button')), i = fs.indexOf(document.activeElement);
        if (i < 0 || (!e.shiftKey && i === fs.length - 1) || (e.shiftKey && i === 0)) { e.preventDefault(); fs[e.shiftKey ? fs.length - 1 : 0].focus(); }
      }
    };
    me.onResize = function () { if (modal === me) place(stage, bigRect()); };
    addEventListener('message', me.onMsg); addEventListener('keydown', me.onKey); addEventListener('resize', me.onResize);
    close.addEventListener('click', closeVideo); el.querySelector('.vmodal-bg').addEventListener('click', closeVideo);
    void stage.offsetWidth;
    el.classList.add('is-open'); grow(stage);
    close.focus({ preventScroll: true });
  };
  vbtns.forEach(function (btn) { btn.addEventListener('click', function () { openVideo(btn); }); });
  var au = document.getElementById('audio'); if (au) au.addEventListener('play', closeVideo);
})();
