<?php
/**
 * Halaman layar ucapan untuk OBS / videotron: https://situs.org/?gku_layar=1
 *
 * Halaman berdiri sendiri (tanpa tema), latar transparan, menampilkan ucapan
 * yang sudah tampil sebagai bubble yang bermunculan. Data diambil dari REST
 * gku/v1/ucapan, jadi ucapan yang disembunyikan panitia tidak ikut tampil.
 *
 * Parameter URL (semua opsional):
 *   gaya   = naik (bubble naik dari bawah lalu hilang, separuh layar) | tumpuk (bawaan: naik)
 *   posisi = kanan | kiri | dua | tengah | kanan-atas | kiri-atas (bawaan: kanan; dua = kiri & kanan bergantian, QR di tengah bawah)
 *   durasi = detik bubble naik sampai hilang, 6–60 (gaya naik) (bawaan: 14)
 *   maks   = jumlah bubble sekaligus, 1–8                     (bawaan: 4)
 *   jeda   = detik antar bubble, 1–60                         (bawaan: naik 4, tumpuk 7)
 *   skala  = ukuran, 0.5–3                                    (bawaan: 1)
 *   latar  = transparan | hijau | gelap | krem                (bawaan: transparan)
 *   ulang  = 1 tampilkan ulang ucapan lama bergiliran, 0 hanya yang baru (bawaan: 1)
 *   qr     = 1 tampilkan kotak QR + alamat halaman ucapan     (bawaan: 0)
 *   demo   = 1 contoh ucapan untuk mengatur posisi di OBS
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'gku_layar_render', 0 );

function gku_layar_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'gku_layar' => 1 ), $args ), home_url( '/' ) );
}

function gku_layar_render() {
	if ( empty( $_GET['gku_layar'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // minta plugin cache tidak menyimpan halaman ini
	}
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	$g     = wp_unslash( $_GET ); // phpcs:ignore
	$pick  = function ( $key, $allowed, $default ) use ( $g ) {
		$v = isset( $g[ $key ] ) ? sanitize_key( $g[ $key ] ) : '';
		return in_array( $v, $allowed, true ) ? $v : $default;
	};
	$num   = function ( $key, $min, $max, $default ) use ( $g ) {
		if ( ! isset( $g[ $key ] ) || ! is_numeric( $g[ $key ] ) ) {
			return $default;
		}
		return max( $min, min( $max, (float) $g[ $key ] ) );
	};
	$cfg   = array(
		'rest'   => esc_url_raw( rest_url( 'gku/v1/' ) ),
		'gaya'   => $pick( 'gaya', array( 'naik', 'tumpuk' ), 'naik' ),
		'posisi' => $pick( 'posisi', array( 'kanan', 'kiri', 'dua', 'tengah', 'kanan-atas', 'kiri-atas' ), 'kanan' ),
		'durasi' => (float) $num( 'durasi', 6, 60, 14 ),
		'maks'   => (int) $num( 'maks', 1, 8, 4 ),
		'jeda'   => 0,
		'skala'  => (float) $num( 'skala', 0.5, 3, 1 ),
		'latar'  => $pick( 'latar', array( 'transparan', 'hijau', 'gelap', 'krem' ), 'transparan' ),
		'ulang'  => ! ( isset( $g['ulang'] ) && '0' === (string) $g['ulang'] ),
		'qr'     => ! empty( $g['qr'] ),
		'qrUrl'  => gku_ucapan_page_url(),
		'qrLink' => preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( gku_ucapan_page_url() ) ),
		'qrText' => 'Kirim ucapan & doa Anda',
		'demo'   => ! empty( $g['demo'] ),
		'logo'   => GKU_URL . 'assets/img/logo-50-tahun.jpg',
	);
	$cfg['jeda'] = (float) $num( 'jeda', 1, 60, 'naik' === $cfg['gaya'] ? 4 : 7 );
	$ver         = GKU_VERSION;
	?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Layar Ucapan &amp; Doa — HUT ke-50 GKKKJ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&amp;family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&amp;display=swap">
<link rel="stylesheet" href="<?php echo esc_url( GKU_URL . 'assets/css/layar.css?ver=' . $ver ); ?>">
</head>
<body class="gku-layar gaya-<?php echo esc_attr( $cfg['gaya'] ); ?> latar-<?php echo esc_attr( $cfg['latar'] ); ?> posisi-<?php echo esc_attr( $cfg['posisi'] ); ?>" style="--skala: <?php echo esc_attr( $cfg['skala'] ); ?>">
<div class="gl-stack" aria-live="polite"></div>
<div class="gl-rise" aria-live="polite"></div>
<div class="gl-qr" hidden></div>
<script>window.GKU_LAYAR = <?php echo wp_json_encode( $cfg ); ?>;</script>
<?php if ( $cfg['qr'] ) : ?>
<script src="<?php echo esc_url( GKU_URL . 'assets/js/vendor/qrcode.js?ver=' . $ver ); ?>"></script>
<?php endif; ?>
<script src="<?php echo esc_url( GKU_URL . 'assets/js/layar.js?ver=' . $ver ); ?>"></script>
</body>
</html>
	<?php
	exit;
}
