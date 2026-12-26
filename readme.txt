=== Undangan Digital HUT ke-50 GKKKJ ===

Plugin WordPress untuk undangan digital Perayaan Yubelium Emas ke-50
Gereja Kristen Kalam Kudus Jayapura. Butuh Elementor (versi gratis cukup).

== Cara pasang ==
1. Pastikan plugin Elementor sudah terpasang dan aktif.
2. Plugins > Add New > Upload Plugin > pilih undangan-gkkkj.zip > Install > Activate.
3. Buka menu "Undangan HUT 50" > Pengaturan > klik "Buat Halaman Undangan Otomatis".
4. Isi Link Google Maps dan URL musik (opsional), lalu Simpan.
5. Buka menu "Link Nama Tamu" untuk membuat link per tamu dan mengirimnya via WhatsApp.

== Fitur ==
- Sampul (halaman 1) menjadi layar pembuka dengan nama tamu dari link (?to=Nama).
- Tombol "Buka Undangan" + musik latar (opsional).
- Isi undangan (halaman 2), hitung mundur, Simpan ke Kalender, peta lokasi.
- RSVP: Hadir / Masih ragu / Tidak hadir + jumlah orang. Tamu bisa mengubah jawabannya.
- Ucapan & Doa: tampil langsung atau ditinjau panitia dulu.
- Dashboard admin: rekap jumlah tamu, daftar RSVP & ucapan, unduh CSV (Excel).
- Log link nama tamu: nama yang sudah dibuatkan link, status terkirim, dibuka, dan RSVP.
- Perlindungan spam: honeypot, jeda waktu, dan batas kiriman per IP (mendukung Cloudflare).
- Layar ucapan untuk OBS / videotron (Pengaturan > Layar ucapan).
- Update dari GitHub: tombol "Cek update" di halaman Plugin dan di Pengaturan.

== Catatan ==
- Tanggal, tempat, dan tombol Kalender/Lokasi di halaman ditulis saat halaman dibuat.
  Jika diubah di Pengaturan setelahnya, ubah juga teksnya di Elementor
  (atau buat ulang halaman). Hitung mundur, musik, dan RSVP selalu mengikuti Pengaturan.
- Jika memakai plugin cache, kecualikan /wp-json/gku/ dari cache.
- Shortcode: [undangan_sampul] [undangan_tamu] [undangan_countdown] [undangan_rsvp] [undangan_ucapan]

== Changelog ==
= 1.4.0 =
- Posisi layar baru "Kiri & kanan" (&posisi=dua): bubble naik bergantian di sisi kiri dan kanan, bagian tengah video tetap bersih, QR di tengah bawah.

= 1.3.0 =
- Halaman khusus Ucapan & Doa di alamat pendek /ucapan/ (ringan, untuk HP), tanpa perlu membuka undangan lengkap.
- QR di layar OBS sekarang mengarah ke halaman ucapan dan alamatnya ikut ditulis di bawah QR.
- QR tampil secara bawaan di pembuat alamat layar.
- Gaya layar baru "Naik" (bawaan): bubble muncul di separuh layar, mulai dari bawah, naik pelan lalu memudar dan hilang. Gaya lama tetap ada sebagai "Tumpuk" (&gaya=tumpuk).
- Batas kiriman ucapan per IP dinaikkan menjadi 40 per 10 menit (jemaat di WiFi gereja yang sama).

= 1.2.0 =
- Layar ucapan untuk OBS / videotron: halaman khusus (?gku_layar=1) yang menampilkan Ucapan & Doa sebagai bubble yang bermunculan. Latar transparan untuk OBS Browser Source, atau krem/gelap/hijau.
- Ucapan baru muncul dalam ±5 detik dengan label BARU; saat sepi, ucapan lama diputar bergiliran.
- Pilihan posisi, jumlah bubble, jeda, ukuran, dan kotak QR "Kirim ucapan & doa Anda".
- Link dari QR (?ke=ucapan) langsung membuka bagian Ucapan & Doa di undangan, tanpa sampul.
- Pembuat alamat layar + tombol "Coba dengan contoh ucapan" di menu Pengaturan.

= 1.1.1 =
- RSVP disimpan per nama tamu: dua link berbeda di satu HP tidak saling menimpa.
- Batas kiriman per IP dilonggarkan (jaringan seluler/WiFi bersama) dan IP asli dibaca di belakang Cloudflare.
- Ucapan tidak tampil dobel saat menekan "Lihat ucapan lainnya".
- Nama tamu di link dicocokkan sampai 100 karakter.
- Update otomatis dari GitHub + tombol "Cek update".
