<?php
/**
 * Halaman khusus Ucapan & Doa: https://situs.org/ucapan/ (atau ?gku_ucapan=1).
 *
 * Halaman ringan tanpa tema, untuk jemaat yang memindai QR di layar acara
 * dan ingin langsung mengirim ucapan tanpa membuka undangan lengkap.
 */

defined( 'ABSPATH' ) || exit;

/** Slug alamat pendek. Ubah lewat filter 'gku_ucapan_slug'. */
function gku_ucapan_slug() {
	return trim( (string) apply_filters( 'gku_ucapan_slug', 'ucapan' ), '/' );
}

/** Alamat pendek hanya dipakai bila tidak bentrok dengan halaman/pos yang sudah ada. */
function gku_ucapan_pretty_ok() {
	static $ok = null;
	if ( null === $ok ) {
		$slug = gku_ucapan_slug();
		$ok   = $slug && get_option( 'permalink_structure' ) && ! get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );
	}
	return $ok;
}

function gku_ucapan_page_url( $args = array() ) {
	$url = gku_ucapan_pretty_ok() ? home_url( '/' . gku_ucapan_slug() . '/' ) : add_query_arg( 'gku_ucapan', 1, home_url( '/' ) );
	return $args ? add_query_arg( $args, $url ) : $url;
}

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'gku_ucapan';
		return $vars;
	}
);

add_action( 'init', 'gku_ucapan_rewrite' );
function gku_ucapan_rewrite() {
	if ( ! gku_ucapan_pretty_ok() ) {
		return;
	}
	add_rewrite_rule( '^' . preg_quote( gku_ucapan_slug(), '#' ) . '/?$', 'index.php?gku_ucapan=1', 'top' );
	// Daftarkan aturan sekali setiap versi plugin / slug berubah.
	$sig = GKU_VERSION . '|' . gku_ucapan_slug();
	if ( get_option( 'gku_rewrite_sig' ) !== $sig ) {
		flush_rewrite_rules( false );
		update_option( 'gku_rewrite_sig', $sig );
	}
}

add_action( 'template_redirect', 'gku_ucapan_render', 0 );
function gku_ucapan_render() {
	if ( ! get_query_var( 'gku_ucapan' ) && empty( $_GET['gku_ucapan'] ) ) { // phpcs:ignore
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	status_header( 200 );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );

	gku_register_assets();
	$undangan = gku_page_url();
	$title    = gku_get( 'event_title' );
	?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#5A3A1F">
<title>Ucapan &amp; Doa — <?php echo esc_html( $title ); ?></title>
<meta name="description" content="Kirim ucapan syukur dan doa untuk 50 tahun Gereja Kristen Kalam Kudus Jayapura.">
<meta property="og:title" content="Ucapan &amp; Doa — HUT ke-50 GKKKJ">
<meta property="og:description" content="Kirim ucapan syukur dan doa untuk 50 tahun Gereja Kristen Kalam Kudus Jayapura.">
<meta property="og:image" content="<?php echo esc_url( GKU_URL . 'assets/img/logo-50-tahun.jpg' ); ?>">
<?php wp_print_styles( array( 'gku' ) ); ?>
<style>
	html, body { margin: 0; background: #FBF5E5; }
	body { font-family: 'Source Serif 4', Georgia, serif; color: #5A3A1F; min-height: 100vh;
		background: #FBF5E5 url('<?php echo esc_url( GKU_URL . 'assets/img/latar-gereja.jpg' ); ?>') center bottom / 900px auto no-repeat fixed; }
	.gu-wrap { max-width: 560px; margin: 0 auto; padding: 28px 16px 120px; }
	.gu-head { text-align: center; margin-bottom: 18px; }
	.gu-head img { width: 120px; height: auto; border-radius: 12px; }
	.gu-head h1 { font-family: 'Great Vibes', cursive; font-weight: 400; font-size: 52px; line-height: 1.1; margin: 8px 0 2px; color: #5A3A1F; }
	.gu-head p { margin: 4px 0; font-size: 17px; line-height: 1.5; }
	.gu-head .gu-tema { font-style: italic; color: #8a6a3e; font-size: 15px; }
	.gu-foot { text-align: center; margin-top: 28px; font-size: 15px; }
	.gu-foot a { color: #5A3A1F; font-weight: 600; }
</style>
</head>
<body class="gku-halaman-ucapan">
<main class="gu-wrap">
	<header class="gu-head">
		<img src="<?php echo esc_url( GKU_URL . 'assets/img/logo-50-tahun.jpg' ); ?>" alt="Logo 50 Tahun GKKK Jayapura" width="240" height="240">
		<h1>Ucapan &amp; Doa</h1>
		<p><?php echo esc_html( $title ); ?></p>
		<p class="gu-tema">Abide &amp; Bear Fruit (Yohanes 15:5)</p>
		<p>Kirimkan ucapan syukur dan doa Anda. Ucapan akan tampil di layar acara.</p>
	</header>
	<?php echo gku_sc_ucapan(); // phpcs:ignore -- output shortcode sudah di-escape ?>
	<?php if ( $undangan ) : ?>
		<p class="gu-foot"><a href="<?php echo esc_url( $undangan ); ?>">Lihat undangan lengkap &rarr;</a></p>
	<?php endif; ?>
</main>
<?php wp_print_scripts( array( 'gku' ) ); ?>
</body>
</html>
	<?php
	exit;
}
