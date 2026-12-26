(function () {
	'use strict';
	var btn = document.getElementById('gku-generate');
	if (!btn) { return; }

	var A = window.GKUA || {};
	var table = document.getElementById('gku-links');
	var tbody = table.querySelector('tbody');
	var copyAll = document.getElementById('gku-copy-all');
	var note = document.getElementById('gku-gen-note');
	var logBox = document.getElementById('gku-log');
	var logQ = document.getElementById('gku-log-q');
	var logStatus = document.getElementById('gku-log-status');
	var baseInput = document.getElementById('gku-base');
	var tplInput = document.getElementById('gku-template');
	var rows = [];

	/* ---------- Helper ---------- */
	function ajax(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', A.nonce);
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
		return fetch(A.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || !j.success) { throw new Error((j && j.data && j.data.message) || 'Gagal menyimpan.'); }
				return j.data;
			});
	}
	function waNumber(p) {
		var n = String(p || '').replace(/\D/g, '');
		if (n.charAt(0) === '0') { n = '62' + n.slice(1); }
		return n;
	}
	function linkFor(name) {
		var base = baseInput.value.trim();
		try {
			var u = new URL(base);
			u.searchParams.set('to', name);
			return u.toString();
		} catch (e) {
			return base + (base.indexOf('?') > -1 ? '&' : '?') + 'to=' + encodeURIComponent(name);
		}
	}
	function messageFor(name, url) {
		return tplInput.value.split('{nama}').join(name).split('{link}').join(url);
	}
	function waUrl(phone, msg) {
		return 'https://wa.me/' + (phone ? waNumber(phone) : '') + '?text=' + encodeURIComponent(msg);
	}
	function copy(text, el) {
		var done = function () {
			if (!el) { return; }
			var old = el.textContent;
			el.textContent = 'Tersalin!';
			setTimeout(function () { el.textContent = old; }, 1500);
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(done);
		} else {
			var ta = document.createElement('textarea');
			ta.value = text;
			document.body.appendChild(ta);
			ta.select();
			document.execCommand('copy');
			ta.remove();
			done();
		}
	}
	function makeBtn(label, cls) {
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'button ' + (cls || '');
		b.textContent = label;
		return b;
	}
	function markSent(id) {
		if (id) { ajax('gku_mark_sent', { id: id }).then(function () { setTimeout(refreshLog, 400); }).catch(function () {}); }
	}

	/* ---------- Buat link + simpan ke log ---------- */
	btn.addEventListener('click', function () {
		if (!baseInput.value.trim()) { alert('Isi dulu alamat halaman undangan.'); return; }
		var items = [];
		document.getElementById('gku-names').value.split(/\r?\n/).forEach(function (line) {
			line = line.trim();
			if (!line) { return; }
			var m = line.match(/^(.*?)[,;\t]\s*(\+?[\d\s\-]{8,})$/);
			items.push({ nama: (m ? m[1] : line).trim(), telepon: m ? m[2] : '' });
		});
		if (!items.length) { alert('Daftar tamu masih kosong.'); return; }

		btn.disabled = true;
		btn.textContent = 'Menyimpan...';
		ajax('gku_save_links', { items: JSON.stringify(items) }).then(function (res) {
			var saved = res.items || [];
			var baru = saved.filter(function (s) { return s.status === 'baru'; }).length;
			render(items, saved);
			note.hidden = false;
			note.textContent = baru + ' nama baru disimpan ke log' + (saved.length - baru ? ', ' + (saved.length - baru) + ' nama sudah pernah dibuat sebelumnya.' : '.');
			refreshLog();
		}).catch(function (err) {
			alert(err.message);
		}).then(function () {
			btn.disabled = false;
			btn.textContent = 'Buat Link';
		});
	});

	function render(items, saved) {
		rows = [];
		tbody.innerHTML = '';
		items.forEach(function (it, i) {
			var info = saved[i] || {};
			if (info.nama) { it.nama = info.nama; } // pakai ejaan yang sudah tersimpan agar link sama
			var url = linkFor(it.nama);
			var msg = messageFor(it.nama, url);
			rows.push([it.nama, it.telepon, url]);

			var tr = document.createElement('tr');
			var td1 = document.createElement('td');
			td1.textContent = it.nama + (it.telepon ? ' (' + it.telepon + ')' : '');
			var tdS = document.createElement('td');
			var badge = document.createElement('span');
			badge.className = 'gku-badge ' + (info.status === 'ada' ? 'gku-ragu' : 'gku-hadir');
			badge.textContent = info.status === 'ada' ? 'Sudah ada' : 'Baru';
			tdS.appendChild(badge);
			if (info.status === 'ada') {
				var sm = document.createElement('small');
				sm.textContent = info.info;
				tdS.appendChild(document.createElement('br'));
				tdS.appendChild(sm);
			}
			var td2 = document.createElement('td');
			var a = document.createElement('a');
			a.href = url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = url;
			td2.appendChild(a);
			var td3 = document.createElement('td');
			var b1 = makeBtn('Salin link');
			b1.addEventListener('click', function () { copy(url, b1); });
			var b2 = makeBtn('Salin pesan');
			b2.addEventListener('click', function () { copy(msg, b2); markSent(info.id); });
			var wa = document.createElement('a');
			wa.className = 'button button-primary';
			wa.target = '_blank';
			wa.rel = 'noopener';
			wa.textContent = 'Kirim WA';
			wa.href = waUrl(it.telepon, msg);
			wa.addEventListener('click', function () { markSent(info.id); });
			td3.appendChild(b1); td3.appendChild(b2); td3.appendChild(wa);
			tr.appendChild(td1); tr.appendChild(tdS); tr.appendChild(td2); tr.appendChild(td3);
			tbody.appendChild(tr);
		});
		table.hidden = !rows.length;
		copyAll.disabled = !rows.length;
	}

	copyAll.addEventListener('click', function () {
		var text = 'Nama\tWhatsApp\tLink\n' + rows.map(function (r) { return r.join('\t'); }).join('\n');
		copy(text, copyAll);
	});

	/* ---------- Log ---------- */
	var timer = null;
	function refreshLog() {
		return ajax('gku_log_html', { q: logQ.value, status: logStatus.value })
			.then(function (res) { logBox.innerHTML = res.html; })
			.catch(function () {});
	}
	logQ.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refreshLog, 300); });
	logStatus.addEventListener('change', refreshLog);

	logBox.addEventListener('click', function (e) {
		var tr = e.target.closest('tr[data-id]');
		if (!tr) { return; }
		var id = tr.getAttribute('data-id');
		var nama = tr.getAttribute('data-nama');
		var tel = tr.getAttribute('data-tel');
		var url = linkFor(nama);

		if (e.target.classList.contains('gku-log-copy')) {
			copy(url, e.target);
		} else if (e.target.classList.contains('gku-log-wa')) {
			e.target.href = waUrl(tel, messageFor(nama, url));
			markSent(id);
		} else if (e.target.classList.contains('gku-log-del')) {
			if (!confirm('Hapus "' + nama + '" dari log? Link yang sudah dikirim tetap bisa dibuka.')) { return; }
			ajax('gku_delete_tamu', { id: id }).then(refreshLog).catch(function (err) { alert(err.message); });
		}
	});
})();

/* Pembuat alamat layar ucapan (Pengaturan). */
(function () {
	'use strict';
	var url = document.getElementById('gl-url');
	if (!url) { return; }
	var ids = ['gaya', 'durasi', 'posisi', 'maks', 'jeda', 'skala', 'latar', 'qr', 'ulang'];
	var defaults = { gaya: 'naik', durasi: '14', posisi: 'kanan', maks: '4', jeda: '4', skala: '1', latar: 'transparan' };
	// jeda bawaan beda per gaya: tulis jeda ke URL bila gaya tumpuk agar tidak memakai 7 detik bawaan halaman
	document.getElementById('gl-gaya').addEventListener('change', function () {
		var j = document.getElementById('gl-jeda');
		if (this.value === 'tumpuk' && j.value === '4') { j.value = '7'; }
		if (this.value === 'naik' && j.value === '7') { j.value = '4'; }
	});
	function build(demo) {
		var u = new URL(url.getAttribute('data-base'));
		ids.forEach(function (k) {
			var el = document.getElementById('gl-' + k);
			if (k === 'qr') { if (el.checked) { u.searchParams.set('qr', '1'); } return; }
			if (k === 'ulang') { if (!el.checked) { u.searchParams.set('ulang', '0'); } return; }
			var gaya = document.getElementById('gl-gaya').value;
			if (k === 'jeda') { if (el.value !== (gaya === 'naik' ? '4' : '7')) { u.searchParams.set('jeda', el.value); } return; }
			if (String(el.value) !== defaults[k]) { u.searchParams.set(k, el.value); }
		});
		if (demo) { u.searchParams.set('demo', '1'); }
		return u.toString();
	}
	function update() {
		url.value = build(false);
		document.getElementById('gl-open').href = url.value;
		document.getElementById('gl-demo').href = build(true);
	}
	ids.forEach(function (k) {
		var el = document.getElementById('gl-' + k);
		el.addEventListener('change', update);
		el.addEventListener('input', update);
	});
	document.getElementById('gl-copy').addEventListener('click', function () {
		var b = this;
		url.select();
		var done = function () { b.textContent = 'Tersalin!'; setTimeout(function () { b.textContent = 'Salin alamat'; }, 1500); };
		if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url.value).then(done); } else { document.execCommand('copy'); done(); }
	});
	update();
})();
