<?php
defined( 'ABSPATH' ) || exit;

/**
 * Hak akses menu undangan. Bawaan: 'edit_pages', jadi Administrator dan Editor
 * bisa membuka semua menu (RSVP, Ucapan, Link Tamu, Pengaturan).
 * Ubah lewat filter 'gku_capability' bila perlu, mis. 'manage_options' untuk admin saja.
 */
function gku_cap() {
	return apply_filters( 'gku_capability', 'edit_pages' );
}

require_once __DIR__ . '/admin-tamu.php';

add_action( 'admin_menu', 'gku_admin_menu' );
add_action( 'admin_enqueue_scripts', 'gku_admin_assets' );
add_action( 'admin_post_gku_create_page', 'gku_action_create_page' );
add_action( 'admin_post_gku_download_template', 'gku_action_download_template' );
add_action( 'admin_post_gku_export', 'gku_action_export' );
add_action( 'admin_post_gku_delete', 'gku_action_delete' );
add_action( 'admin_post_gku_toggle', 'gku_action_toggle' );
add_action( 'admin_post_gku_save_settings', 'gku_action_save_settings' );
add_action( 'admin_notices', 'gku_admin_notices' );

function gku_admin_menu() {
	add_menu_page( 'Undangan HUT 50', 'Undangan HUT 50', gku_cap(), 'gku', 'gku_page_rsvp', 'dashicons-email-alt', 26 );
	add_submenu_page( 'gku', 'Konfirmasi Kehadiran', 'RSVP', gku_cap(), 'gku', 'gku_page_rsvp' );
	add_submenu_page( 'gku', 'Ucapan & Doa', 'Ucapan & Doa', gku_cap(), 'gku-ucapan', 'gku_page_ucapan' );
	add_submenu_page( 'gku', 'Link Nama Tamu', 'Link Nama Tamu', gku_cap(), 'gku-link', 'gku_page_link' );
	add_submenu_page( 'gku', 'Pengaturan Undangan', 'Pengaturan', gku_cap(), 'gku-settings', 'gku_page_settings_screen' );
}

function gku_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'gku' ) ) {
		return;
	}
	wp_enqueue_style( 'gku-admin', GKU_URL . 'assets/css/admin.css', array(), GKU_VERSION );
	wp_enqueue_script( 'gku-admin', GKU_URL . 'assets/js/admin.js', array(), GKU_VERSION, true );
	wp_localize_script(
		'gku-admin',
		'GKUA',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'gku_tamu' ),
		)
	);
}

function gku_admin_url( $page, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

function gku_action_url( $action, $args = array() ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
}

function gku_check( $action ) {
	if ( ! current_user_can( gku_cap() ) ) {
		wp_die( 'Tidak diizinkan.' );
	}
	check_admin_referer( $action );
}

function gku_admin_notices() {
	if ( empty( $_GET['page'] ) || 0 !== strpos( sanitize_key( $_GET['page'] ), 'gku' ) || empty( $_GET['gku_msg'] ) ) { // phpcs:ignore
		return;
	}
	$msgs = array(
		'page_created' => array( 'success', 'Halaman undangan berhasil dibuat.' ),
		'page_error'   => array( 'error', 'Gagal membuat halaman.' ),
		'no_elementor' => array( 'error', 'Elementor belum aktif. Aktifkan plugin Elementor terlebih dahulu.' ),
		'deleted'      => array( 'success', 'Data dihapus.' ),
		'updated'      => array( 'success', 'Perubahan disimpan.' ),
		'saved'        => array( 'success', 'Pengaturan disimpan.' ),
	);
	$key = sanitize_key( $_GET['gku_msg'] ); // phpcs:ignore
	if ( isset( $msgs[ $key ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $msgs[ $key ][0] ), esc_html( $msgs[ $key ][1] ) );
	}
}

/* ================================================================ RSVP */

function gku_page_rsvp() {
	global $wpdb;
	$t      = gku_table( 'rsvp' );
	$stats  = gku_rsvp_stats();
	$filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore
	$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
	$paged  = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ); // phpcs:ignore
	$per    = 50;

	$where = array( '1=1' );
	$args  = array();
	if ( in_array( $filter, array( 'hadir', 'tidak', 'ragu' ), true ) ) {
		$where[] = 'kehadiran = %s';
		$args[]  = $filter;
	}
	if ( $search ) {
		$where[] = '(nama LIKE %s OR asal LIKE %s OR telepon LIKE %s)';
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		array_push( $args, $like, $like, $like );
	}
	$sql_where = implode( ' AND ', $where );
	$count_sql = "SELECT COUNT(*) FROM {$t} WHERE {$sql_where}";
	$total     = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore
	$list_args = array_merge( $args, array( $per, ( $paged - 1 ) * $per ) );
	$rows      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$sql_where} ORDER BY id DESC LIMIT %d OFFSET %d", $list_args ), ARRAY_A ); // phpcs:ignore
	$labels    = array( 'hadir' => 'Hadir', 'ragu' => 'Masih ragu', 'tidak' => 'Tidak hadir' );
	?>
	<div class="wrap gku-wrap">
		<h1 class="wp-heading-inline">Konfirmasi Kehadiran (RSVP)</h1>
		<a class="page-title-action" href="<?php echo esc_url( gku_action_url( 'gku_export', array( 'type' => 'rsvp' ) ) ); ?>">Unduh CSV / Excel</a>
		<hr class="wp-header-end">

		<div class="gku-stats">
			<div class="gku-stat gku-stat-main"><span><?php echo (int) ( $stats['hadir']['orang'] + $stats['ragu']['orang'] ); ?></span>Perkiraan jumlah tamu<small>hadir + masih ragu</small></div>
			<div class="gku-stat"><span><?php echo (int) $stats['hadir']['orang']; ?></span>Orang pasti hadir<small><?php echo (int) $stats['hadir']['n']; ?> konfirmasi</small></div>
			<div class="gku-stat"><span><?php echo (int) $stats['ragu']['orang']; ?></span>Orang masih ragu<small><?php echo (int) $stats['ragu']['n']; ?> konfirmasi</small></div>
			<div class="gku-stat"><span><?php echo (int) $stats['tidak']['n']; ?></span>Tidak hadir<small>konfirmasi</small></div>
		</div>

		<form method="get" class="gku-filter">
			<input type="hidden" name="page" value="gku">
			<select name="status">
				<option value="">Semua status</option>
				<?php foreach ( $labels as $k => $l ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $filter, $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Cari nama / asal / nomor">
			<button class="button">Saring</button>
		</form>

		<table class="widefat striped gku-table">
			<thead><tr><th>Nama</th><th>Kehadiran</th><th>Jumlah</th><th>Asal</th><th>WhatsApp</th><th>Waktu</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7">Belum ada data.</td></tr>
			<?php endif; ?>
			<?php foreach ( (array) $rows as $r ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $r['nama'] ); ?></strong></td>
					<td><span class="gku-badge gku-<?php echo esc_attr( $r['kehadiran'] ); ?>"><?php echo esc_html( isset( $labels[ $r['kehadiran'] ] ) ? $labels[ $r['kehadiran'] ] : $r['kehadiran'] ); ?></span></td>
					<td><?php echo (int) $r['jumlah']; ?></td>
					<td><?php echo esc_html( $r['asal'] ); ?></td>
					<td>
						<?php if ( $r['telepon'] ) : ?>
							<a href="<?php echo esc_url( 'https://wa.me/' . gku_wa_number( $r['telepon'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r['telepon'] ); ?></a>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( gku_local_time( $r['updated_at'] ? $r['updated_at'] : $r['created_at'] ) ); ?></td>
					<td><a class="gku-del" href="<?php echo esc_url( gku_action_url( 'gku_delete', array( 'type' => 'rsvp', 'id' => (int) $r['id'] ) ) ); ?>" onclick="return confirm('Hapus konfirmasi ini?')">Hapus</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php gku_pagination( $total, $per, $paged ); ?>
	</div>
	<?php
}

/* ============================================================== UCAPAN */

function gku_page_ucapan() {
	global $wpdb;
	$t      = gku_table( 'ucapan' );
	$filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore
	$paged  = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ); // phpcs:ignore
	$per    = 50;
	$where  = '1=1';
	if ( 'tampil' === $filter ) {
		$where = 'approved = 1';
	} elseif ( 'tersembunyi' === $filter ) {
		$where = 'approved = 0';
	}
	$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE {$where}" ); // phpcs:ignore
	$pending = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE approved = 0" ); // phpcs:ignore
	$rows    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $per, ( $paged - 1 ) * $per ), ARRAY_A ); // phpcs:ignore
	?>
	<div class="wrap gku-wrap">
		<h1 class="wp-heading-inline">Ucapan &amp; Doa</h1>
		<a class="page-title-action" href="<?php echo esc_url( gku_action_url( 'gku_export', array( 'type' => 'ucapan' ) ) ); ?>">Unduh CSV / Excel</a>
		<hr class="wp-header-end">
		<p>
			Mode tampil: <strong><?php echo 'manual' === gku_get( 'ucapan_moderasi' ) ? 'Ditinjau dulu oleh panitia' : 'Langsung tampil'; ?></strong>
			(<a href="<?php echo esc_url( gku_admin_url( 'gku-settings' ) ); ?>">ubah</a>).
			<?php if ( $pending ) : ?>
				<strong class="gku-pending"><?php echo (int) $pending; ?> ucapan menunggu ditampilkan.</strong>
			<?php endif; ?>
		</p>
		<ul class="subsubsub">
			<li><a href="<?php echo esc_url( gku_admin_url( 'gku-ucapan' ) ); ?>" class="<?php echo '' === $filter ? 'current' : ''; ?>">Semua</a> |</li>
			<li><a href="<?php echo esc_url( gku_admin_url( 'gku-ucapan', array( 'status' => 'tampil' ) ) ); ?>" class="<?php echo 'tampil' === $filter ? 'current' : ''; ?>">Tampil</a> |</li>
			<li><a href="<?php echo esc_url( gku_admin_url( 'gku-ucapan', array( 'status' => 'tersembunyi' ) ) ); ?>" class="<?php echo 'tersembunyi' === $filter ? 'current' : ''; ?>">Tersembunyi (<?php echo (int) $pending; ?>)</a></li>
		</ul>
		<table class="widefat striped gku-table">
			<thead><tr><th style="width:18%">Nama</th><th>Ucapan</th><th style="width:12%">Status</th><th style="width:14%">Waktu</th><th style="width:16%"></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="5">Belum ada ucapan.</td></tr>
			<?php endif; ?>
			<?php foreach ( (array) $rows as $r ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $r['nama'] ); ?></strong></td>
					<td><?php echo nl2br( esc_html( $r['pesan'] ) ); ?></td>
					<td><?php echo $r['approved'] ? '<span class="gku-badge gku-hadir">Tampil</span>' : '<span class="gku-badge gku-ragu">Tersembunyi</span>'; ?></td>
					<td><?php echo esc_html( gku_local_time( $r['created_at'] ) ); ?></td>
					<td>
						<a href="<?php echo esc_url( gku_action_url( 'gku_toggle', array( 'id' => (int) $r['id'] ) ) ); ?>"><?php echo $r['approved'] ? 'Sembunyikan' : 'Tampilkan'; ?></a> |
						<a class="gku-del" href="<?php echo esc_url( gku_action_url( 'gku_delete', array( 'type' => 'ucapan', 'id' => (int) $r['id'] ) ) ); ?>" onclick="return confirm('Hapus ucapan ini?')">Hapus</a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php gku_pagination( $total, $per, $paged ); ?>
	</div>
	<?php
}

/* =========================================================== LINK TAMU */

function gku_page_link() {
	$url = gku_page_url();
	?>
	<div class="wrap gku-wrap">
		<h1>Link Nama Tamu</h1>
		<p>Tulis daftar tamu, satu nama per baris. Bisa ditambah nomor WhatsApp setelah koma, contoh: <code>Bpk. Yohanes Wenda, 081234567890</code>. Nama tamu akan muncul otomatis di kotak "Kepada Yth" pada sampul undangan.</p>

		<?php if ( ! $url ) : ?>
			<div class="notice notice-warning inline"><p>Halaman undangan belum dipilih. Buat atau pilih halamannya di <a href="<?php echo esc_url( gku_admin_url( 'gku-settings' ) ); ?>">Pengaturan</a>, atau isi alamatnya di bawah.</p></div>
		<?php endif; ?>

		<div class="gku-link-grid">
			<div>
				<label class="gku-label" for="gku-base">Alamat halaman undangan</label>
				<input type="url" id="gku-base" class="large-text" value="<?php echo esc_attr( $url ); ?>" placeholder="https://contoh.com/undangan-hut-50/">

				<label class="gku-label" for="gku-names">Daftar tamu</label>
				<textarea id="gku-names" rows="10" class="large-text" placeholder="Bpk. Yohanes Wenda, 081234567890&#10;Ibu Maria Kambu&#10;Keluarga Bpk. Daniel Rumbiak"></textarea>

				<label class="gku-label" for="gku-template">Teks pesan WhatsApp <small>({nama} dan {link} akan diganti otomatis)</small></label>
				<textarea id="gku-template" rows="10" class="large-text"><?php echo esc_textarea( gku_get( 'wa_template' ) ); ?></textarea>
				<p><button type="button" class="button button-primary" id="gku-generate">Buat Link</button> <button type="button" class="button" id="gku-copy-all" disabled>Salin semua (untuk Excel)</button></p>
			</div>
		</div>

		<p class="gku-gen-note" id="gku-gen-note" hidden></p>
		<table class="widefat striped gku-table" id="gku-links" hidden>
			<thead><tr><th style="width:22%">Nama</th><th style="width:16%">Status</th><th>Link</th><th style="width:28%">Aksi</th></tr></thead>
			<tbody></tbody>
		</table>

		<h2 class="gku-log-title">Log link yang sudah dibuat</h2>
		<p class="description">Semua nama yang pernah dibuatkan link tersimpan di sini. Status <em>Dikirim</em> tercatat saat tombol Kirim WA diklik, <em>Dibuka</em> saat tamu membuka linknya, dan <em>RSVP</em> saat tamu mengisi konfirmasi kehadiran.</p>
		<div class="gku-filter gku-log-filter">
			<input type="search" id="gku-log-q" placeholder="Cari nama / nomor">
			<select id="gku-log-status">
				<option value="">Semua</option>
				<option value="belum_kirim">Belum dikirim</option>
				<option value="sudah_kirim">Sudah dikirim</option>
				<option value="belum_buka">Belum dibuka</option>
				<option value="sudah_buka">Sudah dibuka</option>
				<option value="belum_rsvp">Belum RSVP</option>
				<option value="sudah_rsvp">Sudah RSVP</option>
			</select>
			<a class="button" href="<?php echo esc_url( gku_action_url( 'gku_export_tamu' ) ); ?>">Unduh CSV / Excel</a>
		</div>
		<div id="gku-log"><?php gku_render_tamu_log(); ?></div>
	</div>
	<?php
}

/* ========================================================= PENGATURAN */

function gku_page_settings_screen() {
	$o       = gku_get();
	$page    = (int) $o['page_id'] && get_post( (int) $o['page_id'] ) ? get_post( (int) $o['page_id'] ) : null;
	$has_el  = defined( 'ELEMENTOR_VERSION' );
	$pages   = get_pages( array( 'post_status' => 'publish,draft,private' ) );
	?>
	<div class="wrap gku-wrap">
		<h1>Pengaturan Undangan</h1>

		<div class="gku-panel">
			<h2>1. Halaman undangan (Elementor)</h2>
			<?php if ( ! $has_el ) : ?>
				<div class="notice notice-error inline"><p>Plugin <strong>Elementor</strong> belum aktif. Pasang dan aktifkan Elementor (versi gratis cukup) terlebih dahulu.</p></div>
			<?php endif; ?>
			<?php if ( $page ) : ?>
				<p>Halaman aktif: <strong><?php echo esc_html( get_the_title( $page ) ); ?></strong> &mdash;
					<a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank">Lihat</a> |
					<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $page->ID . '&action=elementor' ) ); ?>">Edit dengan Elementor</a></p>
			<?php endif; ?>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( gku_action_url( 'gku_create_page' ) ); ?>" <?php echo $has_el ? '' : 'aria-disabled="true"'; ?>
					onclick="return <?php echo $page ? "confirm('Halaman undangan sudah ada. Buat satu halaman baru lagi?')" : 'true'; ?>">Buat Halaman Undangan Otomatis</a>
				<a class="button" href="<?php echo esc_url( gku_action_url( 'gku_download_template' ) ); ?>">Unduh Template Elementor (.json)</a>
			</p>
			<p class="description">Tombol pertama langsung membuat halaman berisi desain lengkap. Atau unduh file .json lalu impor lewat <em>Templates → Saved Templates → Import Templates</em> di Elementor, kemudian sisipkan ke halaman dengan layout <em>Elementor Canvas</em>.</p>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gku-panel">
			<?php wp_nonce_field( 'gku_save_settings' ); ?>
			<input type="hidden" name="action" value="gku_save_settings">
			<h2>2. Detail acara &amp; fitur</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="page_id">Halaman undangan</label></th><td>
					<select name="page_id" id="page_id">
						<option value="0">— Pilih halaman —</option>
						<?php foreach ( $pages as $p ) : ?>
							<option value="<?php echo (int) $p->ID; ?>" <?php selected( (int) $o['page_id'], $p->ID ); ?>><?php echo esc_html( $p->post_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">Dipakai untuk membuat link nama tamu.</p></td></tr>
				<tr><th><label for="event_start">Mulai acara</label></th><td><input type="datetime-local" name="event_start" id="event_start" value="<?php echo esc_attr( $o['event_start'] ); ?>"></td></tr>
				<tr><th><label for="event_end">Selesai acara</label></th><td><input type="datetime-local" name="event_end" id="event_end" value="<?php echo esc_attr( $o['event_end'] ); ?>">
					<p class="description">Untuk hitung mundur dan tombol "Simpan ke Kalender".</p></td></tr>
				<tr><th>Zona waktu</th><td>
					<select name="tz_offset">
						<?php foreach ( array( '+07:00' => 'WIB (UTC+7)', '+08:00' => 'WITA (UTC+8)', '+09:00' => 'WIT (UTC+9)' ) as $k => $l ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['tz_offset'], $k ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select></td></tr>
				<tr><th><label for="venue">Nama tempat</label></th><td><input type="text" class="regular-text" name="venue" id="venue" value="<?php echo esc_attr( $o['venue'] ); ?>"></td></tr>
				<tr><th><label for="maps_url">Link Google Maps</label></th><td><input type="url" class="large-text" name="maps_url" id="maps_url" value="<?php echo esc_attr( $o['maps_url'] ); ?>" placeholder="https://maps.app.goo.gl/...">
					<p class="description">Tempel link "Bagikan" dari Google Maps agar tombol Petunjuk Lokasi tepat. Kosongkan untuk memakai pencarian nama tempat.</p></td></tr>
				<tr><th><label for="maps_query">Alamat untuk peta</label></th><td><input type="text" class="large-text" name="maps_query" id="maps_query" value="<?php echo esc_attr( $o['maps_query'] ); ?>">
					<p class="description">Dipakai saat membuat halaman. Peta yang sudah ada diubah langsung di widget Google Maps di Elementor (bisa juga diisi koordinat, mis. <code>-2.5650, 140.7000</code>).</p></td></tr>
				<tr><th><label for="music_url">Musik latar (URL .mp3)</label></th><td><input type="url" class="large-text" name="music_url" id="music_url" value="<?php echo esc_attr( $o['music_url'] ); ?>">
					<p class="description">Unggah file .mp3 ke <em>Media → Tambah Baru</em>, salin URL-nya ke sini. Musik mulai saat tamu menekan "Buka Undangan". Kosongkan jika tidak memakai musik.</p></td></tr>
				<tr><th><label for="guest_default">Nama tamu bawaan</label></th><td><input type="text" class="regular-text" name="guest_default" id="guest_default" value="<?php echo esc_attr( $o['guest_default'] ); ?>">
					<p class="description">Tampil jika link dibuka tanpa nama tamu.</p></td></tr>
				<tr><th>Tampilan ucapan</th><td>
					<label><input type="radio" name="ucapan_moderasi" value="auto" <?php checked( $o['ucapan_moderasi'], 'auto' ); ?>> Langsung tampil</label><br>
					<label><input type="radio" name="ucapan_moderasi" value="manual" <?php checked( $o['ucapan_moderasi'], 'manual' ); ?>> Ditinjau panitia dulu sebelum tampil</label></td></tr>
				<tr><th><label for="rsvp_max">Maks. orang per konfirmasi</label></th><td><input type="number" min="1" max="20" name="rsvp_max" id="rsvp_max" value="<?php echo (int) $o['rsvp_max']; ?>" class="small-text"></td></tr>
				<tr><th><label for="rsvp_deadline">Batas konfirmasi</label></th><td><input type="date" name="rsvp_deadline" id="rsvp_deadline" value="<?php echo esc_attr( $o['rsvp_deadline'] ); ?>">
					<p class="description">Opsional. Setelah tanggal ini formulir RSVP menolak kiriman baru.</p></td></tr>
				<tr><th><label for="wa_template">Teks pesan WhatsApp</label></th><td><textarea name="wa_template" id="wa_template" rows="10" class="large-text"><?php echo esc_textarea( $o['wa_template'] ); ?></textarea></td></tr>
			</table>
			<?php submit_button( 'Simpan Pengaturan' ); ?>
		</form>

		<div class="gku-panel" id="gku-layar">
			<h2>Layar ucapan (OBS / videotron)</h2>
			<p>Halaman khusus yang menampilkan Ucapan &amp; Doa sebagai bubble yang bermunculan. Ucapan baru muncul dalam ±5 detik; jika tidak ada yang baru, ucapan lama ditampilkan bergiliran. Hanya ucapan berstatus <em>Tampil</em> yang muncul.</p>
			<table class="form-table" role="presentation">
				<tr><th>Halaman ucapan</th><td>
					<a href="<?php echo esc_url( gku_ucapan_page_url() ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( gku_ucapan_page_url() ); ?></strong></a>
					<p class="description">Halaman ringan khusus kirim ucapan (untuk QR di layar acara). Ucapan dari sini sama dengan ucapan di undangan.</p></td></tr>
				<tr><th>Gaya</th><td>
					<select id="gl-gaya">
						<option value="naik">Naik — bubble muncul di bawah, naik pelan lalu hilang (separuh layar)</option>
						<option value="tumpuk">Tumpuk — bubble bertumpuk di sudut</option>
					</select></td></tr>
				<tr><th>Lama naik</th><td><input type="number" id="gl-durasi" value="14" min="6" max="60" class="small-text"> detik <span class="description">(gaya Naik)</span></td></tr>
				<tr><th>Posisi</th><td>
					<select id="gl-posisi">
						<option value="kanan">Kanan (QR di kiri)</option>
						<option value="kiri">Kiri (QR di kanan)</option>
						<option value="dua">Kiri &amp; kanan bergantian (QR di tengah bawah)</option>
						<option value="tengah">Tengah</option>
						<option value="kanan-atas">Kanan atas</option>
						<option value="kiri-atas">Kiri atas</option>
					</select></td></tr>
				<tr><th>Bubble sekaligus</th><td><input type="number" id="gl-maks" value="4" min="1" max="8" class="small-text"> <span class="description">(gaya Tumpuk)</span></td></tr>
				<tr><th>Jeda antar bubble</th><td><input type="number" id="gl-jeda" value="4" min="1" max="60" class="small-text"> detik</td></tr>
				<tr><th>Ukuran</th><td><input type="number" id="gl-skala" value="1" min="0.5" max="3" step="0.1" class="small-text"> &times; <span class="description">(videotron kecil/jauh: 1.5–2)</span></td></tr>
				<tr><th>Latar</th><td>
					<select id="gl-latar">
						<option value="transparan">Transparan (OBS, di atas video kamera)</option>
						<option value="krem">Krem + ilustrasi gereja (layar penuh / videotron)</option>
						<option value="gelap">Gelap</option>
						<option value="hijau">Hijau (chroma key)</option>
					</select></td></tr>
				<tr><th>Lainnya</th><td>
					<label><input type="checkbox" id="gl-qr" checked> Tampilkan QR + alamat halaman ucapan</label><br>
					<label><input type="checkbox" id="gl-ulang" checked> Putar ulang ucapan lama saat tidak ada yang baru</label></td></tr>
				<tr><th>Alamat untuk OBS</th><td>
					<input type="text" id="gl-url" class="large-text code" readonly data-base="<?php echo esc_attr( gku_layar_url() ); ?>">
					<p><button type="button" class="button" id="gl-copy">Salin alamat</button>
						<a class="button" id="gl-open" href="#" target="_blank" rel="noopener">Buka</a>
						<a class="button" id="gl-demo" href="#" target="_blank" rel="noopener">Coba dengan contoh ucapan</a></p></td></tr>
			</table>
			<p class="description"><strong>Di OBS:</strong> Sources → + → <em>Browser</em> → tempel alamat di kolom URL, Width 1920, Height 1080 (samakan dengan Canvas OBS). Latar sudah transparan. Klik kanan source → <em>Refresh</em> bila mengubah pengaturan.<br>
			<strong>Saran saat acara:</strong> ubah <em>Tampilan ucapan</em> menjadi <em>Ditinjau panitia</em> agar ucapan dicek dulu sebelum muncul di layar besar. Ucapan yang disembunyikan akan hilang dari layar dalam ±2 menit.</p>
		</div>

		<div class="gku-panel">
			<h2>Versi plugin</h2>
			<p>Terpasang: <strong><?php echo esc_html( GKU_VERSION ); ?></strong>. Pembaruan diambil dari <a href="https://github.com/<?php echo esc_attr( GKU_GH_REPO ); ?>/releases" target="_blank" rel="noopener">GitHub</a>.</p>
			<?php if ( current_user_can( 'update_plugins' ) ) : ?>
				<p><a class="button" href="<?php echo esc_url( gku_check_update_url() ); ?>">Cek update</a></p>
			<?php else : ?>
				<p class="description">Hanya Administrator yang bisa memperbarui plugin.</p>
			<?php endif; ?>
		</div>

		<div class="gku-panel">
			<h2>Shortcode yang tersedia</h2>
			<p>Bisa dipakai di widget <em>Shortcode</em> Elementor jika ingin menyusun ulang halaman:</p>
			<ul class="gku-codes">
				<li><code>[undangan_sampul]</code> ilustrasi gereja + kotak nama tamu + tombol Buka Undangan</li>
				<li><code>[undangan_tamu]</code> nama tamu dari link</li>
				<li><code>[undangan_countdown]</code> hitung mundur</li>
				<li><code>[undangan_rsvp]</code> formulir konfirmasi kehadiran</li>
				<li><code>[undangan_ucapan]</code> formulir + daftar ucapan &amp; doa</li>
			</ul>
			<p class="description">Section yang diberi CSS class <code>gku-cover</code> (Advanced → CSS Classes) otomatis menjadi layar pembuka.</p>
		</div>
	</div>
	<?php
}

/* ============================================================ Actions */

function gku_action_save_settings() {
	gku_check( 'gku_save_settings' );
	$o  = gku_get();
	$in = wp_unslash( $_POST ); // phpcs:ignore

	$dt = function ( $v, $fallback ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $v ) ? $v : $fallback;
	};
	$o['page_id']         = isset( $in['page_id'] ) ? absint( $in['page_id'] ) : 0;
	$o['event_start']     = $dt( isset( $in['event_start'] ) ? substr( $in['event_start'], 0, 16 ) : '', $o['event_start'] );
	$o['event_end']       = $dt( isset( $in['event_end'] ) ? substr( $in['event_end'], 0, 16 ) : '', $o['event_end'] );
	$tz                   = array( '+07:00' => 'WIB', '+08:00' => 'WITA', '+09:00' => 'WIT' );
	$o['tz_offset']       = isset( $in['tz_offset'], $tz[ $in['tz_offset'] ] ) ? $in['tz_offset'] : '+09:00';
	$o['tz_label']        = $tz[ $o['tz_offset'] ];
	$o['venue']           = sanitize_text_field( isset( $in['venue'] ) ? $in['venue'] : '' );
	$o['maps_url']        = esc_url_raw( isset( $in['maps_url'] ) ? $in['maps_url'] : '' );
	$o['maps_query']      = sanitize_text_field( isset( $in['maps_query'] ) ? $in['maps_query'] : '' );
	$o['music_url']       = esc_url_raw( isset( $in['music_url'] ) ? $in['music_url'] : '' );
	$o['guest_default']   = sanitize_text_field( isset( $in['guest_default'] ) ? $in['guest_default'] : '' );
	$o['ucapan_moderasi'] = ( isset( $in['ucapan_moderasi'] ) && 'manual' === $in['ucapan_moderasi'] ) ? 'manual' : 'auto';
	$o['rsvp_max']        = min( 20, max( 1, isset( $in['rsvp_max'] ) ? (int) $in['rsvp_max'] : 5 ) );
	$o['rsvp_deadline']   = ( isset( $in['rsvp_deadline'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['rsvp_deadline'] ) ) ? $in['rsvp_deadline'] : '';
	$o['wa_template']     = sanitize_textarea_field( isset( $in['wa_template'] ) ? $in['wa_template'] : '' );

	update_option( 'gku_settings', $o );
	wp_safe_redirect( gku_admin_url( 'gku-settings', array( 'gku_msg' => 'saved' ) ) );
	exit;
}

function gku_action_create_page() {
	gku_check( 'gku_create_page' );
	if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
		wp_safe_redirect( gku_admin_url( 'gku-settings', array( 'gku_msg' => 'no_elementor' ) ) );
		exit;
	}
	$id = gku_create_page();
	if ( is_wp_error( $id ) ) {
		wp_safe_redirect( gku_admin_url( 'gku-settings', array( 'gku_msg' => 'page_error' ) ) );
		exit;
	}
	wp_safe_redirect( gku_admin_url( 'gku-settings', array( 'gku_msg' => 'page_created' ) ) );
	exit;
}

function gku_action_download_template() {
	gku_check( 'gku_download_template' );
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=elementor-undangan-hut50-gkkkj.json' );
	echo wp_json_encode( gku_template_export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

function gku_action_export() {
	gku_check( 'gku_export' );
	global $wpdb;
	$type = isset( $_GET['type'] ) && 'ucapan' === $_GET['type'] ? 'ucapan' : 'rsvp'; // phpcs:ignore
	$t    = gku_table( $type );
	$rows = $wpdb->get_results( "SELECT * FROM {$t} ORDER BY id ASC", ARRAY_A ); // phpcs:ignore

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $type . '-hut50-gkkkj-' . gmdate( 'Ymd-His' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM agar Excel membaca huruf dengan benar.

	$safe = function ( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // cegah formula injection di Excel.
	};

	if ( 'rsvp' === $type ) {
		$labels = array( 'hadir' => 'Hadir', 'ragu' => 'Masih ragu', 'tidak' => 'Tidak hadir' );
		fputcsv( $out, array( 'No', 'Nama', 'Kehadiran', 'Jumlah Orang', 'Asal', 'WhatsApp', 'Waktu Konfirmasi' ), ';' );
		foreach ( (array) $rows as $i => $r ) {
			fputcsv( $out, array( $i + 1, $safe( $r['nama'] ), isset( $labels[ $r['kehadiran'] ] ) ? $labels[ $r['kehadiran'] ] : $r['kehadiran'], (int) $r['jumlah'], $safe( $r['asal'] ), $safe( $r['telepon'] ), gku_local_time( $r['updated_at'] ? $r['updated_at'] : $r['created_at'] ) ), ';' );
		}
	} else {
		fputcsv( $out, array( 'No', 'Nama', 'Ucapan', 'Status', 'Waktu' ), ';' );
		foreach ( (array) $rows as $i => $r ) {
			fputcsv( $out, array( $i + 1, $safe( $r['nama'] ), $safe( $r['pesan'] ), $r['approved'] ? 'Tampil' : 'Tersembunyi', gku_local_time( $r['created_at'] ) ), ';' );
		}
	}
	fclose( $out );
	exit;
}

function gku_action_delete() {
	gku_check( 'gku_delete' );
	global $wpdb;
	$type = isset( $_GET['type'] ) && 'ucapan' === $_GET['type'] ? 'ucapan' : 'rsvp'; // phpcs:ignore
	$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
	if ( $id ) {
		$wpdb->delete( gku_table( $type ), array( 'id' => $id ) );
	}
	wp_safe_redirect( gku_admin_url( 'ucapan' === $type ? 'gku-ucapan' : 'gku', array( 'gku_msg' => 'deleted' ) ) );
	exit;
}

function gku_action_toggle() {
	gku_check( 'gku_toggle' );
	global $wpdb;
	$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
	if ( $id ) {
		$t = gku_table( 'ucapan' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET approved = 1 - approved WHERE id = %d", $id ) ); // phpcs:ignore
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : gku_admin_url( 'gku-ucapan' ) );
	exit;
}

/* ============================================================ Helpers */

function gku_local_time( $utc ) {
	if ( ! $utc ) {
		return '';
	}
	try {
		$d = new DateTime( $utc, new DateTimeZone( 'UTC' ) );
		$d->setTimezone( new DateTimeZone( gku_get( 'tz_offset' ) ) );
		return $d->format( 'd/m/Y H:i' ) . ' ' . gku_get( 'tz_label' );
	} catch ( Exception $e ) {
		return $utc;
	}
}

function gku_wa_number( $phone ) {
	$n = preg_replace( '/\D/', '', (string) $phone );
	if ( 0 === strpos( $n, '0' ) ) {
		$n = '62' . substr( $n, 1 );
	}
	return $n;
}

function gku_pagination( $total, $per, $paged ) {
	$pages = (int) ceil( $total / $per );
	if ( $pages < 2 ) {
		return;
	}
	echo '<div class="tablenav"><div class="tablenav-pages">';
	echo paginate_links( // phpcs:ignore
		array(
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $paged,
			'total'   => $pages,
		)
	);
	echo '</div></div>';
}
