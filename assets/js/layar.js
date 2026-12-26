/* Layar Ucapan & Doa (OBS / videotron) — HUT ke-50 GKKKJ */
(function () {
	'use strict';
	var C = window.GKU_LAYAR || {};
	var stack = document.querySelector('.gl-stack');
	var rise = document.querySelector('.gl-rise');
	var lastX = -1;
	var side = 0; // posisi dua: 0 = kiri, 1 = kanan, bergantian
	var POLL_MS = 5000;          // cek ucapan baru
	var POOL_MS = 2 * 60 * 1000; // segarkan daftar ucapan lama (yang disembunyikan panitia ikut hilang)
	var MAX_POOL = 200;

	var pool = [];       // ucapan yang sudah tampil di undangan, terbaru dulu
	var newQueue = [];   // ucapan baru yang belum tampil di layar
	var maxId = 0;       // id terbesar yang sudah diketahui
	var cursor = 0;      // giliran ucapan lama
	var onScreen = {};   // id → elemen bubble
	var lastShow = 0;
	var ready = false;

	function initial(n) { return (String(n || '?').trim().charAt(0) || '?').toUpperCase(); }

	function fetchPage(page, perPage) {
		return fetch(C.rest + 'ucapan?page=' + page + '&per_page=' + perPage + '&_=' + Date.now(), { credentials: 'omit', cache: 'no-store' })
			.then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); });
	}

	/* Ambil semua ucapan (maks. 200) untuk diputar bergiliran. */
	function loadPool() {
		var items = [];
		function next(page) {
			return fetchPage(page, 20).then(function (res) {
				items = items.concat(res.items || []);
				if (page < res.pages && items.length < MAX_POOL) { return next(page + 1); }
				return items;
			});
		}
		return next(1).then(function (all) {
			var ids = {};
			all.forEach(function (it) { ids[it.id] = true; });
			pool = all;
			// ucapan yang disembunyikan panitia: hapus dari antrean & layar
			newQueue = newQueue.filter(function (it) { return ids[it.id]; });
			Object.keys(onScreen).forEach(function (id) { if (!ids[id]) { removeBubble(onScreen[id]); } });
			if (!ready) {
				all.forEach(function (it) { if (it.id > maxId) { maxId = it.id; } });
				ready = true;
			}
		}).catch(function () {});
	}

	/* Cek ucapan baru: yang id-nya lebih besar dari yang sudah diketahui. */
	function poll() {
		if (!ready) { return; }
		fetchPage(1, 10).then(function (res) {
			var fresh = (res.items || []).filter(function (it) { return it.id > maxId; });
			if (!fresh.length) { return; }
			fresh.sort(function (a, b) { return a.id - b.id; }); // yang lebih dulu dikirim tampil lebih dulu
			fresh.forEach(function (it) {
				maxId = Math.max(maxId, it.id);
				newQueue.push(it);
				pool.unshift(it);
			});
			if (pool.length > MAX_POOL) { pool.length = MAX_POOL; }
			if (Date.now() - lastShow > 2500) { tick(); } // ucapan baru langsung muncul
		}).catch(function () {});
	}

	function bubble(it, isNew) {
		var el = document.createElement('div');
		el.className = 'gl-bubble' + (isNew ? ' is-new' : '');
		var av = document.createElement('div');
		av.className = 'gl-avatar';
		av.textContent = initial(it.nama);
		var body = document.createElement('div');
		body.className = 'gl-body';
		var nm = document.createElement('p');
		nm.className = 'gl-name';
		nm.textContent = it.nama;
		if (isNew) {
			var b = document.createElement('span');
			b.className = 'gl-baru';
			b.textContent = 'BARU';
			nm.appendChild(b);
		}
		var msg = document.createElement('p');
		msg.className = 'gl-msg';
		msg.textContent = it.pesan;
		body.appendChild(nm);
		body.appendChild(msg);
		el.appendChild(av);
		el.appendChild(body);
		el.setAttribute('data-id', it.id);
		return el;
	}

	function removeBubble(el) {
		if (el && el.classList.contains('gl-riser')) { // gaya naik: hilangkan cepat
			delete onScreen[el.getAttribute('data-id') || (el.firstChild && el.firstChild.getAttribute('data-id'))];
			el.style.transition = 'opacity .6s'; el.style.opacity = '0';
			setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 700);
			return;
		}
		if (!el || el.classList.contains('is-out')) { return; }
		delete onScreen[el.getAttribute('data-id')];
		el.classList.add('is-out');
		setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 700);
	}

	/* Gaya NAIK: bubble muncul di bawah pada posisi mendatar acak, naik, lalu hilang. */
	function spawnRise(it, isNew) {
		var riser = document.createElement('div');
		riser.className = 'gl-riser';
		riser.style.visibility = 'hidden';
		riser.appendChild(bubble(it, isNew));
		rise.appendChild(riser);
		var areaW = rise.clientWidth, areaH = rise.clientHeight;
		var w = riser.offsetWidth, h = riser.offsetHeight;
		var x, room;
		if (C.posisi === 'dua') {
			// bergantian kiri & kanan; bagian tengah (±32%) dibiarkan kosong untuk video
			var zone = Math.max(w, areaW * 0.34);
			room = Math.max(0, zone - w);
			x = side ? areaW - w - Math.random() * room : Math.random() * room;
			if (side) { riser.classList.add('ekor-kanan'); }
			side = 1 - side;
		} else {
			room = Math.max(0, areaW - w);
			// posisi mendatar acak, tidak terlalu dekat dengan bubble sebelumnya
			x = Math.random() * room;
			for (var i = 0; i < 8 && lastX >= 0 && room > 0 && Math.abs(x - lastX) < room * 0.3; i++) { x = Math.random() * room; }
			lastX = x;
			if (x > room / 2) { riser.classList.add('ekor-kanan'); }
		}
		riser.style.left = Math.round(x) + 'px';
		riser.style.setProperty('--jarak', Math.round(areaH - h * 0.2) + 'px');
		riser.style.setProperty('--dur', C.durasi + 's');
		riser.style.visibility = '';
		onScreen[it.id] = riser;
		lastShow = Date.now();
		riser.addEventListener('animationend', function (e) {
			if (e.animationName !== 'gl-rise') { return; }
			if (onScreen[it.id] === riser) { delete onScreen[it.id]; }
			if (riser.parentNode) { riser.parentNode.removeChild(riser); }
		});
	}

	function show(it, isNew) {
		if (C.gaya === 'naik') { spawnRise(it, isNew); return; }
		if (onScreen[it.id]) { removeBubble(onScreen[it.id]); }
		var el = bubble(it, isNew);
		onScreen[it.id] = el;
		stack.appendChild(el);
		lastShow = Date.now();
		var live = stack.querySelectorAll('.gl-bubble:not(.is-out)');
		for (var i = 0; i < live.length - C.maks; i++) { removeBubble(live[i]); }
		if (isNew) { setTimeout(function () { el.classList.remove('is-new'); var t = el.querySelector('.gl-baru'); if (t) { t.remove(); } }, 15000); }
	}

	function tick() {
		if (newQueue.length) {
			show(newQueue.shift(), true);
			return;
		}
		if (C.gaya === 'naik' && (!C.ulang || !pool.length)) { return; }
		if (!C.ulang || !pool.length) {
			// tidak ada yang baru: biarkan bubble terakhir pelan-pelan hilang
			var live = stack.querySelectorAll('.gl-bubble:not(.is-out)');
			if (live.length && Date.now() - lastShow > C.jeda * 1000 * C.maks) { removeBubble(live[0]); }
			return;
		}
		// giliran ucapan lama; lewati yang sedang tampil
		for (var tries = 0; tries < pool.length; tries++) {
			var it = pool[cursor % pool.length];
			cursor++;
			if (!onScreen[it.id] || pool.length <= C.maks) { show(it, false); return; }
		}
	}

	/* Kotak QR "Kirim ucapan Anda". */
	function setupQr() {
		var box = document.querySelector('.gl-qr');
		if (!C.qr || !C.qrUrl || !box || typeof window.qrcode !== 'function') { return; }
		var q = window.qrcode(0, 'M');
		q.addData(C.qrUrl);
		q.make();
		var code = document.createElement('div');
		code.className = 'gl-qr-code';
		code.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
		var txt = document.createElement('div');
		txt.className = 'gl-qr-text';
		txt.innerHTML = '<span class="gl-script">Ucapan &amp; Doa</span>';
		txt.appendChild(document.createTextNode(C.qrText));
		var sm = document.createElement('small');
		sm.textContent = 'Pindai dengan kamera HP atau buka:';
		txt.appendChild(sm);
		if (C.qrLink) {
			var ln = document.createElement('span');
			ln.className = 'gl-qr-link';
			ln.textContent = C.qrLink;
			txt.appendChild(ln);
		}
		box.appendChild(code);
		box.appendChild(txt);
		box.hidden = false;
	}

	/* Mode contoh untuk mengatur posisi & ukuran di OBS. */
	function demo() {
		var names = ['Keluarga Bpk. Yohanes', 'Ibu Maria', 'Pemuda GKKK Sentani', 'Sdr. Daniel', 'Komisi Wanita', 'Bpk. & Ibu Simon', 'Anak Sekolah Minggu', 'Pdt. Tamu'];
		var msgs = [
			'Selamat HUT ke-50 GKKKJ! Tuhan Yesus memberkati pelayanan gereja ini sampai generasi berikutnya.',
			'Terima kasih Tuhan untuk 50 tahun penyertaan-Mu. Abide & bear fruit!',
			'Kiranya GKKKJ terus menjadi terang dan garam di tanah Papua. Syalom!',
			'Bangga menjadi bagian dari keluarga besar GKKKJ. Selamat ulang tahun emas!',
			'Doa kami menyertai seluruh jemaat dan hamba Tuhan. Tetap tinggal di dalam Dia dan berbuah lebat.',
			'Lima puluh tahun kasih setia Tuhan tidak pernah berubah. Selamat merayakan!',
			'Selamat Yubelium Emas! Kiranya semakin banyak jiwa dimenangkan.',
			'God bless GKKKJ! Happy 50th anniversary.'
		];
		var id = 0;
		pool = msgs.map(function (m, i) { return { id: ++id, nama: names[i], pesan: m }; });
		maxId = id;
		ready = true;
		// sesekali pura-pura ada ucapan baru
		setInterval(function () {
			var i = Math.floor(Math.random() * msgs.length);
			var it = { id: ++id, nama: names[(i + 3) % names.length], pesan: msgs[i] };
			maxId = id;
			newQueue.push(it);
			pool.unshift(it);
			if (pool.length > 30) { pool.length = 30; }
		}, 20000);
	}

	setupQr();
	if (C.demo) {
		demo();
		tick();
	} else {
		loadPool().then(function () { tick(); });
		setInterval(poll, POLL_MS);
		setInterval(loadPool, POOL_MS);
	}
	setInterval(function () { if (Date.now() - lastShow >= C.jeda * 1000 - 300) { tick(); } }, 1000);
})();
