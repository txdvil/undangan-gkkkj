<?php
defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------- Aset */

add_action( 'wp_enqueue_scripts', 'gku_register_assets' );

function gku_register_assets() {
	wp_register_style(
		'gku-fonts',
		'https://fonts.googleapis.com/css2?family=Great+Vibes&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap',
		array(),
		null
	);
	wp_register_style( 'gku', GKU_URL . 'assets/css/undangan.css', array( 'gku-fonts' ), GKU_VERSION );
	wp_register_script( 'gku', GKU_URL . 'assets/js/undangan.js', array(), GKU_VERSION, true );
	wp_localize_script(
		'gku',
		'GKU',
		array(
			'rest'         => esc_url_raw( rest_url( 'gku/v1/' ) ),
			'music'        => esc_url_raw( (string) gku_get( 'music_url' ) ),
			'guestDefault' => gku_get( 'guest_default' ),
			'rsvpMax'      => max( 1, (int) gku_get( 'rsvp_max' ) ),
		)
	);

	// Muat lebih awal di halaman undangan agar sampul tidak "berkedip".
	if ( is_singular() ) {
		$id   = get_queried_object_id();
		$data = (string) get_post_meta( $id, '_elementor_data', true );
		$post = get_post( $id );
		if ( get_post_meta( $id, '_gku_page', true ) || false !== strpos( $data, 'undangan_' ) || ( $post && has_shortcode( $post->post_content, 'undangan_rsvp' ) ) ) {
			gku_enqueue();
		}
	}
}

function gku_enqueue() {
	if ( ! wp_style_is( 'gku', 'registered' ) ) {
		gku_register_assets();
	}
	wp_enqueue_style( 'gku' );
	wp_enqueue_script( 'gku' );
}

/* ------------------------------------------------------- Shortcodes */

add_shortcode( 'undangan_tamu', 'gku_sc_tamu' );
add_shortcode( 'undangan_sampul', 'gku_sc_sampul' );
add_shortcode( 'undangan_countdown', 'gku_sc_countdown' );
add_shortcode( 'undangan_rsvp', 'gku_sc_rsvp' );
add_shortcode( 'undangan_ucapan', 'gku_sc_ucapan' );

/** Nama tamu dari link (?to=Nama). Diisi oleh JavaScript agar aman dari cache. */
function gku_sc_tamu() {
	gku_enqueue();
	return '<span class="gku-tamu">' . esc_html( gku_get( 'guest_default' ) ) . '</span>';
}

/** Ilustrasi gereja + kotak "Kepada Yth" + tombol Buka Undangan (halaman 1). */
function gku_sc_sampul( $atts ) {
	gku_enqueue();
	$a = shortcode_atts(
		array(
			'tombol'  => 'Buka Undangan',
			'kepada'  => 'Kepada Yth|Bpk/Ibu/Sdr/Sdri.',
			'catatan' => 'Mohon maaf jika ada kesalahan dalam penulisan nama',
			'gambar'  => GKU_URL . 'assets/img/sampul-gereja.jpg',
		),
		$atts,
		'undangan_sampul'
	);
	$kepada = implode( '<br>', array_map( 'esc_html', explode( '|', $a['kepada'] ) ) );

	ob_start();
	?>
	<div class="gku-sampul">
		<div class="gku-sampul-inner">
			<img src="<?php echo esc_url( $a['gambar'] ); ?>" alt="Ilustrasi gedung Gereja Kristen Kalam Kudus Jayapura" width="1600" height="945">
			<div class="gku-sampul-box">
				<p class="gku-kepada"><?php echo $kepada; // phpcs:ignore -- sudah di-escape ?></p>
				<p class="gku-nama"><?php echo gku_sc_tamu(); // phpcs:ignore ?></p>
				<button type="button" class="gku-btn gku-open-btn">
					<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2Zm0 4.2-8 5-8-5V6l8 5 8-5v2.2Z"/></svg>
					<span><?php echo esc_html( $a['tombol'] ); ?></span>
				</button>
				<p class="gku-maaf"><?php echo esc_html( $a['catatan'] ); ?></p>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function gku_sc_countdown() {
	gku_enqueue();
	$units = array(
		'd' => 'Hari',
		'h' => 'Jam',
		'm' => 'Menit',
		's' => 'Detik',
	);
	$html = '<div class="gku-countdown" data-start="' . esc_attr( gku_event_iso( 'start' ) ) . '" data-end="' . esc_attr( gku_event_iso( 'end' ) ) . '"><div class="gku-cd-grid">';
	foreach ( $units as $k => $label ) {
		$html .= '<div class="gku-cd-item"><span class="gku-cd-num" data-u="' . $k . '">00</span><span class="gku-cd-label">' . $label . '</span></div>';
	}
	$html .= '</div><p class="gku-cd-done" hidden></p></div>';
	return $html;
}

function gku_sc_rsvp() {
	gku_enqueue();
	$max = max( 1, (int) gku_get( 'rsvp_max' ) );
	ob_start();
	?>
	<div class="gku-card gku-rsvp">
		<div class="gku-rsvp-done" hidden>
			<div class="gku-check" aria-hidden="true">&#10003;</div>
			<p class="gku-rsvp-summary"></p>
			<button type="button" class="gku-link gku-rsvp-edit">Ubah konfirmasi</button>
		</div>
		<form class="gku-form gku-rsvp-form" novalidate>
			<label class="gku-field">
				<span>Nama</span>
				<input type="text" name="nama" maxlength="100" required data-gku-prefill autocomplete="name" placeholder="Nama lengkap">
			</label>
			<label class="gku-field">
				<span>No. WhatsApp <em>(opsional)</em></span>
				<input type="tel" name="telepon" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="08xx xxxx xxxx">
			</label>
			<label class="gku-field">
				<span>Asal Jemaat / Instansi <em>(opsional)</em></span>
				<input type="text" name="asal" maxlength="100" placeholder="Contoh: GKKK Sentani">
			</label>
			<fieldset class="gku-field">
				<legend>Kehadiran</legend>
				<div class="gku-pills">
					<label><input type="radio" name="kehadiran" value="hadir" required><span>Hadir</span></label>
					<label><input type="radio" name="kehadiran" value="ragu"><span>Masih ragu</span></label>
					<label><input type="radio" name="kehadiran" value="tidak"><span>Tidak hadir</span></label>
				</div>
			</fieldset>
			<label class="gku-field gku-jumlah" hidden>
				<span>Jumlah orang (termasuk Anda)</span>
				<select name="jumlah">
					<?php for ( $i = 1; $i <= $max; $i++ ) : ?>
						<option value="<?php echo (int) $i; ?>"><?php echo (int) $i; ?> orang</option>
					<?php endfor; ?>
				</select>
			</label>
			<input type="text" name="website" class="gku-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<button type="submit" class="gku-btn gku-btn-block">Kirim Konfirmasi</button>
			<p class="gku-msg" role="status" aria-live="polite"></p>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

function gku_sc_ucapan() {
	gku_enqueue();
	ob_start();
	?>
	<div class="gku-ucapan">
		<form class="gku-card gku-form gku-ucapan-form" novalidate>
			<label class="gku-field">
				<span>Nama</span>
				<input type="text" name="nama" maxlength="100" required data-gku-prefill autocomplete="name" placeholder="Nama Anda">
			</label>
			<label class="gku-field">
				<span>Ucapan &amp; Doa</span>
				<textarea name="pesan" rows="4" maxlength="500" required placeholder="Tuliskan ucapan syukur dan doa Anda..."></textarea>
				<small class="gku-counter">0/500</small>
			</label>
			<input type="text" name="website" class="gku-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
			<button type="submit" class="gku-btn gku-btn-block">Kirim Ucapan</button>
			<p class="gku-msg" role="status" aria-live="polite"></p>
		</form>
		<div class="gku-ucapan-head"><span class="gku-ucapan-total">0</span> ucapan &amp; doa</div>
		<ul class="gku-ucapan-list" aria-live="polite"></ul>
		<button type="button" class="gku-btn gku-btn-ghost gku-ucapan-more" hidden>Lihat ucapan lainnya</button>
	</div>
	<?php
	return ob_get_clean();
}
