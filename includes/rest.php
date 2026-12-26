<?php
defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'gku_register_routes' );

function gku_register_routes() {
	register_rest_route(
		'gku/v1',
		'/rsvp',
		array(
			'methods'             => 'POST',
			'callback'            => 'gku_rest_rsvp',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'gku/v1',
		'/buka',
		array(
			'methods'             => 'POST',
			'callback'            => 'gku_rest_buka',
			'permission_callback' => '__return_true',
		)
	);
	register_rest_route(
		'gku/v1',
		'/ucapan',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'gku_rest_ucapan_list',
				'permission_callback' => '__return_true',
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'gku_rest_ucapan_add',
				'permission_callback' => '__return_true',
			),
		)
	);
}

/** Rentang IP Cloudflare (https://www.cloudflare.com/ips/). */
function gku_cloudflare_ranges() {
	return array(
		'173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
		'108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
		'162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
		'2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
		'2a06:98c0::/29', '2c0f:f248::/32',
	);
}

function gku_ip_in_range( $ip, $cidr ) {
	list( $net, $bits ) = array_pad( explode( '/', $cidr, 2 ), 2, null );
	$ip_bin  = @inet_pton( $ip );  // phpcs:ignore
	$net_bin = @inet_pton( $net ); // phpcs:ignore
	if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
		return false;
	}
	$bits  = null === $bits ? strlen( $ip_bin ) * 8 : (int) $bits;
	$bytes = intdiv( $bits, 8 );
	if ( substr( $ip_bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) {
		return false;
	}
	$rem = $bits % 8;
	if ( ! $rem ) {
		return true;
	}
	$mask = chr( 0xFF << ( 8 - $rem ) & 0xFF );
	return ( $ip_bin[ $bytes ] & $mask ) === ( $net_bin[ $bytes ] & $mask );
}

/**
 * IP asli pengunjung. Header CF-Connecting-IP hanya dipercaya bila permintaan
 * benar-benar datang dari server Cloudflare (tidak bisa dipalsukan pengunjung).
 * Bisa diubah lewat filter 'gku_client_ip'.
 */
function gku_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( $ip && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
		foreach ( gku_cloudflare_ranges() as $range ) {
			if ( gku_ip_in_range( $ip, $range ) ) {
				$cf = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
				if ( filter_var( $cf, FILTER_VALIDATE_IP ) ) {
					$ip = $cf;
				}
				break;
			}
		}
	}
	return (string) apply_filters( 'gku_client_ip', $ip );
}

function gku_ip_hash() {
	return hash_hmac( 'sha256', gku_client_ip(), wp_salt( 'nonce' ) );
}

/**
 * Batas kiriman per IP tiap 10 menit. Dibuat longgar karena banyak tamu bisa
 * berbagi satu IP (jaringan seluler, WiFi gereja). Ubah lewat filter 'gku_rate_limits'.
 */
function gku_rate_limit( $bucket ) {
	$limits = apply_filters(
		'gku_rate_limits',
		array(
			'rsvp'   => 30,  // RSVP baru
			'rsvpu'  => 40,  // mengubah RSVP
			'ucapan' => 40,  // ucapan & doa (banyak jemaat bisa memakai WiFi gereja yang sama)
			'buka'   => 120, // catatan link dibuka
		)
	);
	return isset( $limits[ $bucket ] ) ? max( 1, (int) $limits[ $bucket ] ) : 10;
}

/** Batasi jumlah kiriman per IP agar tidak dibanjiri spam. */
function gku_rate_ok( $bucket, $max, $window = 600 ) {
	$key = 'gku_rl_' . $bucket . '_' . substr( gku_ip_hash(), 0, 24 );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $key, $n + 1, $window );
	return true;
}

function gku_err( $msg, $status = 400 ) {
	return new WP_Error( 'gku_error', $msg, array( 'status' => $status ) );
}

/** Honeypot + jeda waktu minimal pengisian formulir. */
function gku_spam_check( WP_REST_Request $req ) {
	if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
		return gku_err( 'Kiriman ditolak.' );
	}
	$elapsed = (int) $req->get_param( 'elapsed' );
	if ( $elapsed > 0 && $elapsed < 1500 ) {
		return gku_err( 'Terlalu cepat. Silakan coba lagi.' );
	}
	return true;
}

function gku_clean_line( $val, $max ) {
	$val = sanitize_text_field( (string) $val );
	return trim( mb_substr( $val, 0, $max ) );
}

function gku_no_cache( $response ) {
	$response = rest_ensure_response( $response );
	$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
	return $response;
}

/* ---------------------------------------------------------------- RSVP */

function gku_rest_rsvp( WP_REST_Request $req ) {
	global $wpdb;

	$spam = gku_spam_check( $req );
	if ( is_wp_error( $spam ) ) {
		return $spam;
	}

	$deadline = trim( (string) gku_get( 'rsvp_deadline' ) );
	if ( $deadline ) {
		$tz  = new DateTimeZone( gku_get( 'tz_offset' ) );
		$end = new DateTimeImmutable( $deadline . ' 23:59:59', $tz );
		if ( new DateTimeImmutable( 'now', $tz ) > $end ) {
			return gku_err( 'Mohon maaf, konfirmasi kehadiran sudah ditutup.' );
		}
	}

	$nama      = gku_clean_line( $req->get_param( 'nama' ), 100 );
	$telepon   = preg_replace( '/[^0-9+]/', '', (string) $req->get_param( 'telepon' ) );
	$telepon   = mb_substr( $telepon, 0, 20 );
	$asal      = gku_clean_line( $req->get_param( 'asal' ), 100 );
	$kehadiran = (string) $req->get_param( 'kehadiran' );
	$jumlah    = (int) $req->get_param( 'jumlah' );
	$token     = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $req->get_param( 'token' ) );
	$max       = max( 1, (int) gku_get( 'rsvp_max' ) );

	if ( mb_strlen( $nama ) < 2 ) {
		return gku_err( 'Mohon isi nama Anda.' );
	}
	if ( ! in_array( $kehadiran, array( 'hadir', 'tidak', 'ragu' ), true ) ) {
		return gku_err( 'Mohon pilih status kehadiran.' );
	}
	$jumlah = ( 'tidak' === $kehadiran ) ? 0 : min( $max, max( 1, $jumlah ) );

	$table = gku_table( 'rsvp' );
	$now   = current_time( 'mysql', true );
	$data  = array(
		'nama'       => $nama,
		'telepon'    => $telepon,
		'asal'       => $asal,
		'kehadiran'  => $kehadiran,
		'jumlah'     => $jumlah,
		'updated_at' => $now,
	);
	$tamu_key = gku_name_key( gku_clean_line( $req->get_param( 'tamu' ), 100 ) );
	if ( '' !== $tamu_key ) {
		$data['tamu_key'] = $tamu_key;
	}

	$existing = $token ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE token = %s", $token ) ) : 0; // phpcs:ignore

	if ( $existing ) {
		if ( ! gku_rate_ok( 'rsvpu', gku_rate_limit( 'rsvpu' ) ) ) {
			return gku_err( 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.', 429 );
		}
		$wpdb->update( $table, $data, array( 'id' => $existing ) );
	} else {
		if ( ! gku_rate_ok( 'rsvp', gku_rate_limit( 'rsvp' ) ) ) {
			return gku_err( 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.', 429 );
		}
		$token              = wp_generate_password( 32, false, false );
		$data['token']      = $token;
		$data['ip_hash']    = gku_ip_hash();
		$data['created_at'] = $now;
		if ( false === $wpdb->insert( $table, $data ) ) {
			return gku_err( 'Gagal menyimpan. Silakan coba lagi.', 500 );
		}
	}

	$labels = array(
		'hadir' => 'Kami menantikan kehadiran Anda.',
		'ragu'  => 'Silakan ubah konfirmasi jika sudah pasti, ya.',
		'tidak' => 'Doa Anda sangat berarti bagi kami.',
	);

	return gku_no_cache(
		array(
			'ok'        => true,
			'token'     => $token,
			'nama'      => $nama,
			'kehadiran' => $kehadiran,
			'jumlah'    => $jumlah,
			'message'   => $labels[ $kehadiran ],
		)
	);
}

/* ------------------------------------------------- LINK DIBUKA TAMU */

/** Mencatat saat link pribadi (?to=Nama) dibuka. Hanya untuk nama yang ada di log. */
function gku_rest_buka( WP_REST_Request $req ) {
	global $wpdb;
	$key = gku_name_key( gku_clean_line( $req->get_param( 'tamu' ), 100 ) );
	if ( '' === $key || ! gku_rate_ok( 'buka', gku_rate_limit( 'buka' ) ) ) {
		return gku_no_cache( array( 'ok' => false ) );
	}
	$t   = gku_table( 'tamu' );
	$now = current_time( 'mysql', true );
	$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET open_count = open_count + 1, last_opened_at = %s, opened_at = COALESCE(opened_at, %s) WHERE nama_key = %s", $now, $now, $key ) ); // phpcs:ignore
	return gku_no_cache( array( 'ok' => true ) );
}

/* -------------------------------------------------------------- UCAPAN */

function gku_format_ucapan( $row ) {
	return array(
		'id'    => (int) $row['id'],
		'nama'  => $row['nama'],
		'pesan' => $row['pesan'],
		'waktu' => $row['created_at'] ? str_replace( ' ', 'T', $row['created_at'] ) . 'Z' : '',
	);
}

function gku_rest_ucapan_list( WP_REST_Request $req ) {
	global $wpdb;
	$table    = gku_table( 'ucapan' );
	$per_page = min( 20, max( 1, (int) ( $req->get_param( 'per_page' ) ? $req->get_param( 'per_page' ) : 6 ) ) );
	$page     = max( 1, (int) $req->get_param( 'page' ) );
	$offset   = ( $page - 1 ) * $per_page;

	$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE approved = 1" ); // phpcs:ignore
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, nama, pesan, created_at FROM {$table} WHERE approved = 1 ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset ), ARRAY_A ); // phpcs:ignore

	return gku_no_cache(
		array(
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
			'page'  => $page,
			'items' => array_map( 'gku_format_ucapan', (array) $rows ),
		)
	);
}

function gku_rest_ucapan_add( WP_REST_Request $req ) {
	global $wpdb;

	$spam = gku_spam_check( $req );
	if ( is_wp_error( $spam ) ) {
		return $spam;
	}

	$nama  = gku_clean_line( $req->get_param( 'nama' ), 100 );
	$pesan = trim( mb_substr( sanitize_textarea_field( (string) $req->get_param( 'pesan' ) ), 0, 500 ) );

	if ( mb_strlen( $nama ) < 2 ) {
		return gku_err( 'Mohon isi nama Anda.' );
	}
	if ( mb_strlen( $pesan ) < 3 ) {
		return gku_err( 'Mohon tulis ucapan Anda.' );
	}
	if ( ! gku_rate_ok( 'ucapan', gku_rate_limit( 'ucapan' ) ) ) {
		return gku_err( 'Terlalu banyak kiriman. Coba lagi beberapa menit lagi.', 429 );
	}

	$approved = ( 'manual' === gku_get( 'ucapan_moderasi' ) ) ? 0 : 1;
	$row      = array(
		'nama'       => $nama,
		'pesan'      => $pesan,
		'approved'   => $approved,
		'ip_hash'    => gku_ip_hash(),
		'created_at' => current_time( 'mysql', true ),
	);
	if ( false === $wpdb->insert( gku_table( 'ucapan' ), $row ) ) {
		return gku_err( 'Gagal menyimpan. Silakan coba lagi.', 500 );
	}
	$row['id'] = $wpdb->insert_id;

	return gku_no_cache(
		array(
			'ok'       => true,
			'approved' => (bool) $approved,
			'item'     => gku_format_ucapan( $row ),
			'message'  => $approved ? 'Terima kasih atas ucapan dan doanya!' : 'Terima kasih! Ucapan Anda akan tampil setelah ditinjau panitia.',
		)
	);
}
