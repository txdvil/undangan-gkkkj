# Undangan Digital HUT ke-50 GKKKJ

Plugin WordPress (Elementor gratis) untuk undangan digital **Perayaan Yubelium Emas ke-50 Gereja Kristen Kalam Kudus Jayapura**, Minggu 27 Desember 2026, 15.00 WIT, Gedung GKKKJ Polimak. Tema: *Abide & Bear Fruit* (Yohanes 15:5).

## Fitur
- Sampul (section ber-class `gku-cover`) sebagai layar pembuka + tombol **Buka Undangan** + musik latar opsional.
- Nama tamu dari link `?to=Nama` (diisi lewat JS, aman dari cache).
- Hitung mundur, Simpan ke Kalender, Petunjuk Lokasi, Google Maps.
- RSVP Hadir / Masih ragu / Tidak hadir + jumlah orang; bisa diubah. Disimpan per nama tamu di browser.
- Ucapan & Doa: langsung tampil atau ditinjau panitia.
- Admin **Undangan HUT 50**: RSVP, Ucapan & Doa, Link Nama Tamu (generator link + pesan WA + log dikirim/dibuka/RSVP), Pengaturan.
- **Layar ucapan (OBS / videotron)**: `/?gku_layar=1` menampilkan ucapan sebagai bubble yang bermunculan (latar transparan). Parameter: `gaya` (naik/tumpuk), `durasi`, `posisi`, `maks`, `jeda`, `skala`, `latar`, `ulang`, `qr`, `demo`. Alamatnya bisa dibuat di Pengaturan.
- Anti-spam: honeypot, jeda waktu, batas kiriman per IP (mendukung Cloudflare).
- **Update dari GitHub**: tombol *Cek update* di halaman Plugin dan di Pengaturan; mendukung pembaruan otomatis WordPress.

Shortcode: `[undangan_sampul]` `[undangan_tamu]` `[undangan_countdown]` `[undangan_rsvp]` `[undangan_ucapan]`

## Cara merilis versi baru
1. Ubah kode.
2. Naikkan versi di `undangan-gkkkj.php` — **dua tempat**: header `Version:` dan `define( 'GKU_VERSION', ... )`.
3. Push ke `main`. GitHub Actions membuat rilis `vX.Y.Z` berisi `undangan-gkkkj.zip`.
4. Di WordPress: Plugin → **Cek update** → *Perbarui sekarang* (atau tunggu, dicek otomatis tiap ~6–12 jam).

Push tanpa menaikkan versi tidak membuat rilis.

## Filter
- `gku_capability` — hak akses menu (bawaan `edit_pages`).
- `gku_rate_limits` — batas kiriman per IP per 10 menit (`rsvp` 30, `rsvpu` 40, `ucapan` 40, `buka` 120).
- `gku_client_ip` — ubah cara membaca IP pengunjung.

## Struktur
- `undangan-gkkkj.php` — file utama
- `includes/settings.php` — pengaturan, helper tanggal/kalender/maps
- `includes/db.php` — tabel `wp_gku_rsvp`, `wp_gku_ucapan`, `wp_gku_tamu`
- `includes/rest.php` — REST `gku/v1` (rsvp, ucapan, buka)
- `includes/shortcodes.php`, `includes/template.php` — shortcode & desain Elementor
- `includes/admin.php`, `includes/admin-tamu.php` — menu admin & log link tamu
- `includes/layar.php` — halaman layar ucapan untuk OBS / videotron
- `includes/updater.php` — pembaruan dari GitHub Releases
- `assets/` — CSS, JS, gambar (`assets/js/vendor/qrcode.js`: qrcode-generator, MIT, © Kazuhiko Arase)

## Catatan
- Jangan klik "Buat Halaman Undangan Otomatis" lagi setelah halaman diedit (membuat halaman baru).
- Plugin cache: kecualikan `/wp-json/gku/`.
