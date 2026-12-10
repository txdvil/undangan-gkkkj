<?php
/**
 * Log link nama tamu: menyimpan nama yang sudah dibuatkan link,
 * status terkirim via WhatsApp, kapan link dibuka, dan status RSVP.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_gku_save_links', 'gku_ajax_save_links' );
add_action( 'wp_ajax_gku_mark_sent', 'gku_ajax_mark_sent' );
add_action( 'wp_ajax_gku_delete_tamu', 'gku_ajax_delete_tamu' );
add_action( 'wp_ajax_gku_log_html', 'gku_ajax_log_html' );
add_action( 'admin_post_gku_export_tamu', 'gku_action_export_tamu' );

function gku_ajax_guard() {
	if ( ! current_user_can( gku_cap() ) ) {
		wp_send_json_error( array( 'message' => 'Tidak diizinkan.' ), 403 );
	}
	check_ajax_referer( 'gku_tamu', 'nonce' );
}

/** Simpan daftar nama hasil "Buat Link". Nama yang sudah ada tidak digandakan. */
function gku_ajax_save_links() {
	gku_ajax_guard();
	global $wpdb;
	$t     = gku_table( 'tamu' );
	$items = json_decode( wp_unslash( isset( $_POST['items'] ) ? $_POST['items'] : '[]' ), true ); // phpcs:ignore
	$now   = current_time( 'mysql', true );
	$out   = array();

	foreach ( array_slice( (array) $items, 0, 1000 ) as $it ) {
		$nama = gku_clean_line( isset( $it['nama'] ) ? $it['nama'] : '', 100 );
		$key  = gku_name_key( $nama );
		if ( '' === $key ) {
			continue;
		}
		$tel = mb_substr( preg_replace( '/[^0-9+]/', '', (string) ( isset( $it['telepon'] ) ? $it['telepon'] : '' ) ), 0, 20 );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE nama_key = %s", $key ), ARRAY_A ); // phpcs:ignore

		if ( $row ) {
			if ( $tel && $tel !== $row['telepon'] ) {
				$wpdb->update( $t, array( 'telepon' => $tel, 'updated_at' => $now ), array( 'id' => $row['id'] ) );
			}
			$out[] = array(
				'id'      => (int) $row['id'],
				'nama'    => $row['nama'],
				'status'  => 'ada',
				'info'    => 'Sudah ada sejak ' . gku_local_time( $row['created_at'] ) . ( (int) $row['created_by'] ? ' oleh ' . gku_user_name( (int) $row['created_by'] ) : '' ),
			);
		} else {
			$wpdb->insert(
				$t,
				array(
					'nama'       => $nama,
					'nama_key'   => $key,
					'telepon'    => $tel,
					'created_by' => get_current_user_id(),
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
			$out[] = array(
				'id'     => (int) $wpdb->insert_id,
				'nama'   => $nama,
				'status' => 'baru',
				'info'   => 'Baru',
			);
		}
	}
	wp_send_json_success( array( 'items' => $out ) );
}

function gku_ajax_mark_sent() {
	gku_ajax_guard();
	global $wpdb;
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore
	if ( $id ) {
		$t   = gku_table( 'tamu' );
		$now = current_time( 'mysql', true );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET sent_count = sent_count + 1, sent_at = %s WHERE id = %d", $now, $id ) ); // phpcs:ignore
	}
	wp_send_json_success();
}

function gku_ajax_delete_tamu() {
	gku_ajax_guard();
	global $wpdb;
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore
	if ( $id ) {
		$wpdb->delete( gku_table( 'tamu' ), array( 'id' => $id ) );
	}
	wp_send_json_success();
}

function gku_ajax_log_html() {
	gku_ajax_guard();
	ob_start();
	gku_render_tamu_log( wp_unslash( $_POST ) ); // phpcs:ignore
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}

function gku_user_name( $id ) {
	static $cache = array();
	if ( ! isset( $cache[ $id ] ) ) {
		$u            = get_userdata( $id );
		$cache[ $id ] = $u ? $u->display_name : '—';
	}
	return $cache[ $id ];
}

/** Ambil RSVP terbaru untuk sekumpulan kunci nama (cocok lewat nama di link atau nama yang diisi). */
function gku_rsvp_for_keys( $keys ) {
	global $wpdb;
	if ( ! $keys ) {
		return array();
	}
	$t     = gku_table( 'rsvp' );
	$place = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
	$args  = array_merge( $keys, $keys );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT tamu_key, LOWER(nama) AS nk, kehadiran, jumlah FROM {$t} WHERE tamu_key IN ({$place}) OR LOWER(nama) IN ({$place}) ORDER BY id ASC", $args ), ARRAY_A ); // phpcs:ignore
	$map   = array();
	foreach ( (array) $rows as $r ) {
		$k = ( $r['tamu_key'] && in_array( $r['tamu_key'], $keys, true ) ) ? $r['tamu_key'] : gku_name_key( $r['nk'] );
		$map[ $k ] = $r; // yang terbaru menimpa.
	}
	return $map;
}

function gku_tamu_query( $args ) {
	global $wpdb;
	$t      = gku_table( 'tamu' );
	$where  = array( '1=1' );
	$params = array();
	$search = isset( $args['q'] ) ? sanitize_text_field( $args['q'] ) : '';
	$status = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';

	if ( $search ) {
		$where[]  = '(nama LIKE %s OR telepon LIKE %s)';
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$params[] = $like;
		$params[] = $like;
	}
	if ( 'belum_kirim' === $status ) {
		$where[] = 'sent_count = 0';
	} elseif ( 'sudah_kirim' === $status ) {
		$where[] = 'sent_count > 0';
	} elseif ( 'belum_buka' === $status ) {
		$where[] = 'open_count = 0';
	} elseif ( 'sudah_buka' === $status ) {
		$where[] = 'open_count > 0';
	}
	$sql = "SELECT * FROM {$t} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC';
	return $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore
}

function gku_tamu_counts() {
	global $wpdb;
	$t = gku_table( 'tamu' );
	return $wpdb->get_row( "SELECT COUNT(*) AS total, SUM(sent_count > 0) AS kirim, SUM(open_count > 0) AS buka FROM {$t}", ARRAY_A ); // phpcs:ignore
}

/** Tabel log. Dipakai saat halaman dimuat dan saat diperbarui lewat AJAX. */
function gku_render_tamu_log( $args = array() ) {
	$rows   = (array) gku_tamu_query( $args );
	$keys   = array_map( function ( $r ) { return $r['nama_key']; }, $rows );
	$rsvp   = gku_rsvp_for_keys( $keys );
	$labels = array( 'hadir' => 'Hadir', 'ragu' => 'Masih ragu', 'tidak' => 'Tidak hadir' );
	$c      = gku_tamu_counts();
	$status = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
	$rsvp_n = 0;
	foreach ( $keys as $k ) {
		if ( isset( $rsvp[ $k ] ) ) {
			$rsvp_n++;
		}
	}
	if ( 'sudah_rsvp' === $status || 'belum_rsvp' === $status ) {
		$want = 'sudah_rsvp' === $status;
		$rows = array_values(
			array_filter(
				$rows,
				function ( $r ) use ( $rsvp, $want ) {
					return isset( $rsvp[ $r['nama_key'] ] ) === $want;
				}
			)
		);
	}
	?>
	<div class="gku-log-summary">
		<span><strong><?php echo (int) $c['total']; ?></strong> nama</span>
		<span><strong><?php echo (int) $c['kirim']; ?></strong> sudah dikirim</span>
		<span><strong><?php echo (int) $c['buka']; ?></strong> sudah membuka</span>
		<?php if ( empty( $args['status'] ) && empty( $args['q'] ) ) : ?>
			<span><strong><?php echo (int) $rsvp_n; ?></strong> sudah RSVP</span>
		<?php endif; ?>
	</div>
	<table class="widefat striped gku-table gku-log-table">
		<thead><tr>
			<th style="width:20%">Nama</th><th>WhatsApp</th><th>Dibuat</th><th>Dikirim</th><th>Dibuka</th><th>RSVP</th><th style="width:22%">Aksi</th>
		</tr></thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="7">Belum ada data<?php echo ( $status || ! empty( $args['q'] ) ) ? ' untuk saringan ini' : ''; ?>.</td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : $rv = isset( $rsvp[ $r['nama_key'] ] ) ? $rsvp[ $r['nama_key'] ] : null; ?>
			<tr data-id="<?php echo (int) $r['id']; ?>" data-nama="<?php echo esc_attr( $r['nama'] ); ?>" data-tel="<?php echo esc_attr( $r['telepon'] ); ?>">
				<td><strong><?php echo esc_html( $r['nama'] ); ?></strong></td>
				<td><?php echo esc_html( $r['telepon'] ); ?></td>
				<td><?php echo esc_html( gku_local_time( $r['created_at'] ) ); ?><br><small><?php echo esc_html( gku_user_name( (int) $r['created_by'] ) ); ?></small></td>
				<td class="gku-sent-cell">
					<?php if ( (int) $r['sent_count'] ) : ?>
						<span class="gku-badge gku-hadir">Terkirim<?php echo (int) $r['sent_count'] > 1 ? ' ' . (int) $r['sent_count'] . '×' : ''; ?></span><br><small><?php echo esc_html( gku_local_time( $r['sent_at'] ) ); ?></small>
					<?php else : ?>
						<span class="gku-badge gku-ragu">Belum</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( (int) $r['open_count'] ) : ?>
						<span class="gku-badge gku-hadir">Dibuka<?php echo (int) $r['open_count'] > 1 ? ' ' . (int) $r['open_count'] . '×' : ''; ?></span><br><small>terakhir <?php echo esc_html( gku_local_time( $r['last_opened_at'] ) ); ?></small>
					<?php else : ?>
						<span class="gku-badge gku-muted">Belum</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( $rv ) : ?>
						<span class="gku-badge gku-<?php echo esc_attr( $rv['kehadiran'] ); ?>"><?php echo esc_html( $labels[ $rv['kehadiran'] ] ?? $rv['kehadiran'] ); ?></span>
						<?php if ( 'tidak' !== $rv['kehadiran'] ) : ?><small><?php echo (int) $rv['jumlah']; ?> org</small><?php endif; ?>
					<?php else : ?>
						<span class="gku-badge gku-muted">Belum</span>
					<?php endif; ?>
				</td>
				<td class="gku-actions">
					<button type="button" class="button button-small gku-log-copy">Salin link</button>
					<a class="button button-small button-primary gku-log-wa" target="_blank" rel="noopener" href="#">Kirim WA</a>
					<button type="button" class="button-link gku-log-del">Hapus</button>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function gku_action_export_tamu() {
	if ( ! current_user_can( gku_cap() ) ) {
		wp_die( 'Tidak diizinkan.' );
	}
	check_admin_referer( 'gku_export_tamu' );
	$rows   = (array) gku_tamu_query( array() );
	$rsvp   = gku_rsvp_for_keys( array_map( function ( $r ) { return $r['nama_key']; }, $rows ) );
	$base   = gku_page_url();
	$labels = array( 'hadir' => 'Hadir', 'ragu' => 'Masih ragu', 'tidak' => 'Tidak hadir' );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=log-link-tamu-hut50-' . gmdate( 'Ymd-His' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	$safe = function ( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
	};
	fputcsv( $out, array( 'No', 'Nama', 'WhatsApp', 'Link', 'Dibuat', 'Dibuat oleh', 'Dikirim', 'Dibuka (kali)', 'Terakhir dibuka', 'RSVP', 'Jumlah' ), ';' );
	foreach ( array_reverse( $rows ) as $i => $r ) {
		$rv = isset( $rsvp[ $r['nama_key'] ] ) ? $rsvp[ $r['nama_key'] ] : null;
		fputcsv(
			$out,
			array(
				$i + 1,
				$safe( $r['nama'] ),
				$safe( $r['telepon'] ),
				$base ? add_query_arg( 'to', rawurlencode( $r['nama'] ), $base ) : '',
				gku_local_time( $r['created_at'] ),
				gku_user_name( (int) $r['created_by'] ),
				(int) $r['sent_count'] ? 'Ya (' . gku_local_time( $r['sent_at'] ) . ')' : 'Belum',
				(int) $r['open_count'],
				gku_local_time( $r['last_opened_at'] ),
				$rv ? ( $labels[ $rv['kehadiran'] ] ?? $rv['kehadiran'] ) : 'Belum',
				$rv ? (int) $rv['jumlah'] : '',
			),
			';'
		);
	}
	fclose( $out );
	exit;
}
