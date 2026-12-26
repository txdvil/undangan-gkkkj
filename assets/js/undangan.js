/* Undangan Digital HUT ke-50 GKKKJ */
(function () {
	'use strict';

	var C = window.GKU || {};
	var doc = document;
	var root = doc.documentElement;
	var $ = function (s, r) { return (r || doc).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || doc).querySelectorAll(s)); };

	var isEditor = doc.body.classList.contains('elementor-editor-active') ||
		/[?&]elementor-preview=/.test(location.search);

	/* ---------- Nama tamu dari link: ?to=Nama ---------- */
	var params = new URLSearchParams(location.search);
	var guest = (params.get('to') || params.get('kepada') || '').replace(/\s+/g, ' ').trim().slice(0, 100);
	var nameKey = function (n) { return String(n || '').replace(/\s+/g, ' ').trim().toLowerCase(); };

	$$('.gku-tamu').forEach(function (el) { if (guest) { el.textContent = guest; } });
	$$('[data-gku-prefill]').forEach(function (i) { if (guest && !i.value) { i.value = guest; } });

	/* Catat bahwa link pribadi dibuka (tidak dicatat untuk panitia yang sedang login). */
	if (guest && !isEditor && !doc.body.classList.contains('logged-in') && C.rest) {
		try {
			var seenKey = 'gku_buka_' + guest.toLowerCase();
			if (!sessionStorage.getItem(seenKey)) {
				sessionStorage.setItem(seenKey, '1');
				fetch(C.rest + 'buka', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					credentials: 'omit',
					keepalive: true,
					body: JSON.stringify({ tamu: guest })
				}).catch(function () {});
			}
		} catch (e) {}
	}

	/* ---------- Musik ---------- */
	var audio = null, musicBtn = null, wasPlaying = false;
	if (C.music) {
		audio = new Audio(C.music);
		audio.loop = true;
		audio.preload = 'none';
		musicBtn = doc.createElement('button');
		musicBtn.type = 'button';
		musicBtn.className = 'gku-music';
		musicBtn.setAttribute('aria-label', 'Putar / jeda musik');
		musicBtn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 3v10.55A4 4 0 1 0 14 17V7h4V3h-6Z"/></svg>';
		musicBtn.hidden = true;
		doc.body.appendChild(musicBtn);
		musicBtn.addEventListener('click', function () { audio.paused ? playMusic() : pauseMusic(); });
		doc.addEventListener('visibilitychange', function () {
			if (doc.hidden) { wasPlaying = !audio.paused; audio.pause(); }
			else if (wasPlaying) { playMusic(); }
		});
	}
	function playMusic() {
		if (!audio) { return; }
		var p = audio.play();
		musicBtn.hidden = false;
		musicBtn.classList.add('is-playing');
		if (p && p.catch) { p.catch(function () { musicBtn.classList.remove('is-playing'); }); }
	}
	function pauseMusic() {
		if (!audio) { return; }
		audio.pause();
		musicBtn.classList.remove('is-playing');
	}

	/* ---------- Sampul (section Elementor dengan class gku-cover) ---------- */
	var cover = $('.gku-cover');
	var keUcapan = params.get('ke') === 'ucapan'; // dari QR di layar acara
	if (cover && !isEditor && keUcapan) {
		cover.style.display = 'none';
	} else if (cover && !isEditor) {
		root.classList.add('gku-locked');
		cover.classList.add('gku-cover-active');
		if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }
		window.scrollTo(0, 0);
	}

	/* Petunjuk "geser ke bawah" jika tombol Buka Undangan belum terlihat di layar. */
	var hint = null;
	var openBtn = cover ? $('.gku-open-btn', cover) : null;
	if (cover && openBtn && !isEditor && 'IntersectionObserver' in window) {
		hint = doc.createElement('button');
		hint.type = 'button';
		hint.className = 'gku-scroll-hint';
		hint.hidden = true;
		hint.innerHTML = '<span>Geser ke bawah</span><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M12 16.5 4.5 9l1.4-1.4L12 13.7l6.1-6.1L19.5 9z"/></svg>';
		doc.body.appendChild(hint);
		hint.addEventListener('click', function () { openBtn.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
		var io = new IntersectionObserver(function (entries) {
			if (!hint) { io.disconnect(); return; }
			hint.hidden = entries[0].isIntersecting || !cover.classList.contains('gku-cover-active');
		}, { root: cover, threshold: 0.9 });
		io.observe(openBtn);
	}

	function openInvitation() {
		if (hint) { hint.remove(); hint = null; }
		playMusic();
		if (cover && cover.classList.contains('gku-cover-active')) {
			cover.classList.add('gku-opened');
			root.classList.remove('gku-locked');
			window.scrollTo(0, 0);
			setTimeout(function () {
				cover.classList.remove('gku-cover-active', 'gku-opened');
				cover.style.display = 'none';
				window.dispatchEvent(new Event('resize')); // memicu animasi Elementor
			}, 1000);
		} else {
			var target = $('#gku-isi');
			if (target) { target.scrollIntoView({ behavior: 'smooth' }); }
		}
	}
	$$('.gku-open-btn').forEach(function (b) { b.addEventListener('click', openInvitation); });

	if (keUcapan && !isEditor) {
		window.addEventListener('load', function () {
			var u = $('.gku-ucapan');
			if (u) { setTimeout(function () { u.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 300); }
		});
	}

	/* ---------- Hitung mundur ---------- */
	$$('.gku-countdown').forEach(function (el) {
		var start = new Date(el.getAttribute('data-start')).getTime();
		var end = new Date(el.getAttribute('data-end')).getTime();
		var nums = {};
		$$('[data-u]', el).forEach(function (n) { nums[n.getAttribute('data-u')] = n; });
		var done = $('.gku-cd-done', el), grid = $('.gku-cd-grid', el);
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };
		function tick() {
			var now = Date.now(), diff = start - now;
			if (diff <= 0) {
				grid.hidden = true;
				done.hidden = false;
				done.textContent = now < end ? 'Acara sedang berlangsung. Selamat beribadah!' : 'Terima kasih atas doa dan kehadiran Bapak/Ibu/Saudara/i. Tuhan Yesus memberkati.';
				return false;
			}
			var s = Math.floor(diff / 1000);
			nums.d.textContent = pad(Math.floor(s / 86400));
			nums.h.textContent = pad(Math.floor(s % 86400 / 3600));
			nums.m.textContent = pad(Math.floor(s % 3600 / 60));
			nums.s.textContent = pad(s % 60);
			return true;
		}
		if (tick()) {
			var t = setInterval(function () { if (!tick()) { clearInterval(t); } }, 1000);
		}
	});

	/* ---------- Helper formulir ---------- */
	function formData(form) {
		var out = {};
		$$('input, select, textarea', form).forEach(function (f) {
			if (!f.name) { return; }
			if ((f.type === 'radio' || f.type === 'checkbox') && !f.checked) { return; }
			out[f.name] = f.value;
		});
		out.elapsed = Date.now() - (form._gkuT || 0);
		return out;
	}
	function post(path, data) {
		return fetch(C.rest + path, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'omit',
			body: JSON.stringify(data)
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) { throw new Error(j.message || 'Terjadi kesalahan. Silakan coba lagi.'); }
				return j;
			});
		});
	}
	function setMsg(form, text, type) {
		var m = $('.gku-msg', form);
		m.textContent = text || '';
		m.className = 'gku-msg' + (type ? ' is-' + type : '');
	}
	function busy(form, on) {
		var b = $('button[type=submit]', form);
		b.disabled = on;
		b.classList.toggle('is-busy', on);
	}
	var store = {
		get: function (k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	};

	/* ---------- RSVP ---------- */
	$$('.gku-rsvp').forEach(function (box) {
		var form = $('.gku-rsvp-form', box);
		var doneBox = $('.gku-rsvp-done', box);
		var jumlah = $('.gku-jumlah', form);
		// Simpan per nama tamu: dua link berbeda di satu HP tidak saling menimpa.
		var KEY = guest ? 'gku_rsvp_' + nameKey(guest) : 'gku_rsvp';
		form._gkuT = Date.now();
		if (guest && !store.get(KEY)) {
			// Data dari versi lama (satu kunci untuk semua): pakai hanya jika namanya sama.
			var old = store.get('gku_rsvp');
			if (old && old.token && !old.tamu && nameKey(old.nama) === nameKey(guest)) {
				old.tamu = guest;
				store.set(KEY, old);
			}
		}

		function toggleJumlah() {
			var v = (form.querySelector('input[name=kehadiran]:checked') || {}).value;
			jumlah.hidden = !(v === 'hadir' || v === 'ragu');
		}
		$$('input[name=kehadiran]', form).forEach(function (r) { r.addEventListener('change', toggleJumlah); });

		function showDone(d) {
			var label = { hadir: 'Hadir', ragu: 'Masih ragu', tidak: 'Tidak hadir' }[d.kehadiran] || '';
			var extra = d.kehadiran !== 'tidak' && d.jumlah ? ' (' + d.jumlah + ' orang)' : '';
			$('.gku-rsvp-summary', doneBox).textContent = 'Terima kasih, ' + d.nama + '. Konfirmasi Anda: ' + label + extra + '.';
			doneBox.hidden = false;
			form.hidden = true;
		}

		var saved = store.get(KEY);
		if (saved && saved.token) { showDone(saved); }

		$('.gku-rsvp-edit', box).addEventListener('click', function () {
			var s = store.get(KEY) || {};
			if (s.nama) { form.nama.value = s.nama; }
			if (s.telepon) { form.telepon.value = s.telepon; }
			if (s.asal) { form.asal.value = s.asal; }
			var r = form.querySelector('input[name=kehadiran][value="' + s.kehadiran + '"]');
			if (r) { r.checked = true; }
			if (s.jumlah) { form.jumlah.value = s.jumlah; }
			toggleJumlah();
			doneBox.hidden = true;
			form.hidden = false;
			form._gkuT = Date.now() - 5000;
			setMsg(form, '');
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var d = formData(form);
			if (!d.nama || d.nama.trim().length < 2) { setMsg(form, 'Mohon isi nama Anda.', 'error'); form.nama.focus(); return; }
			if (!d.kehadiran) { setMsg(form, 'Mohon pilih status kehadiran.', 'error'); return; }
			var s = store.get(KEY);
			if (s && s.token) { d.token = s.token; }
			if (guest) { d.tamu = guest; }
			busy(form, true);
			setMsg(form, 'Mengirim...');
			post('rsvp', d).then(function (res) {
				store.set(KEY, { token: res.token, nama: res.nama, kehadiran: res.kehadiran, jumlah: res.jumlah, telepon: d.telepon, asal: d.asal, tamu: guest || '' });
				showDone(res);
				$('.gku-rsvp-summary', doneBox).textContent += ' ' + res.message;
			}).catch(function (err) {
				setMsg(form, err.message, 'error');
			}).then(function () { busy(form, false); });
		});
	});

	/* ---------- Ucapan & Doa ---------- */
	function timeAgo(iso) {
		var t = new Date(iso).getTime();
		if (!t) { return ''; }
		var s = Math.max(0, Math.floor((Date.now() - t) / 1000));
		if (s < 60) { return 'baru saja'; }
		if (s < 3600) { return Math.floor(s / 60) + ' menit lalu'; }
		if (s < 86400) { return Math.floor(s / 3600) + ' jam lalu'; }
		if (s < 86400 * 7) { return Math.floor(s / 86400) + ' hari lalu'; }
		return new Date(t).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
	}
	function ucapanItem(it) {
		var li = doc.createElement('li');
		li.className = 'gku-ucapan-item';
		var av = doc.createElement('span');
		av.className = 'gku-avatar';
		av.textContent = (it.nama || '?').trim().charAt(0).toUpperCase();
		var body = doc.createElement('div');
		body.className = 'gku-ucapan-body';
		var head = doc.createElement('div');
		head.className = 'gku-ucapan-meta';
		var nm = doc.createElement('strong');
		nm.textContent = it.nama;
		var tm = doc.createElement('time');
		tm.dateTime = it.waktu;
		tm.textContent = timeAgo(it.waktu);
		head.appendChild(nm);
		head.appendChild(tm);
		var p = doc.createElement('p');
		p.textContent = it.pesan;
		body.appendChild(head);
		body.appendChild(p);
		li.appendChild(av);
		li.appendChild(body);
		return li;
	}

	$$('.gku-ucapan').forEach(function (wrap) {
		var form = $('.gku-ucapan-form', wrap);
		var list = $('.gku-ucapan-list', wrap);
		var more = $('.gku-ucapan-more', wrap);
		var totalEl = $('.gku-ucapan-total', wrap);
		var counter = $('.gku-counter', form);
		var page = 0, total = 0, seen = {};
		form._gkuT = Date.now();

		form.pesan.addEventListener('input', function () { counter.textContent = form.pesan.value.length + '/500'; });

		function load() {
			more.disabled = true;
			fetch(C.rest + 'ucapan?page=' + (page + 1) + '&per_page=6', { credentials: 'omit' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					page = res.page;
					total = res.total;
					totalEl.textContent = total;
					(res.items || []).forEach(function (it) {
						if (seen[it.id]) { return; } // sudah tampil (mis. baru dikirim)
						seen[it.id] = true;
						list.appendChild(ucapanItem(it));
					});
					more.hidden = page >= res.pages;
					if (!total) {
						list.innerHTML = '<li class="gku-ucapan-empty">Belum ada ucapan. Jadilah yang pertama mengirimkan doa!</li>';
					}
				})
				.catch(function () {})
				.then(function () { more.disabled = false; });
		}
		more.addEventListener('click', load);
		load();

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var d = formData(form);
			if (!d.nama || d.nama.trim().length < 2) { setMsg(form, 'Mohon isi nama Anda.', 'error'); form.nama.focus(); return; }
			if (!d.pesan || d.pesan.trim().length < 3) { setMsg(form, 'Mohon tulis ucapan Anda.', 'error'); form.pesan.focus(); return; }
			busy(form, true);
			setMsg(form, 'Mengirim...');
			post('ucapan', d).then(function (res) {
				setMsg(form, res.message, 'ok');
				form.pesan.value = '';
				counter.textContent = '0/500';
				form._gkuT = Date.now();
				if (res.approved && res.item) {
					var empty = $('.gku-ucapan-empty', list);
					if (empty) { empty.remove(); }
					seen[res.item.id] = true;
					var li = ucapanItem(res.item);
					li.classList.add('is-new');
					list.insertBefore(li, list.firstChild);
					totalEl.textContent = ++total;
				}
			}).catch(function (err) {
				setMsg(form, err.message, 'error');
			}).then(function () { busy(form, false); });
		});
	});
})();
