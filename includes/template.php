<?php
/**
 * Membangun struktur halaman Elementor (section/column/widget) untuk undangan.
 * Hanya memakai widget Elementor versi GRATIS: Heading, Text Editor, Image,
 * Button, Icon List, Google Maps, Spacer, Shortcode.
 */
defined( 'ABSPATH' ) || exit;

const GKU_BROWN = '#5A3A1F';
const GKU_GOLD  = '#B08A3E';
const GKU_CREAM = '#FBF5E5';
const GKU_SERIF = 'Source Serif 4';

function gku_eid() {
	static $used = array();
	do {
		$id = substr( md5( uniqid( '', true ) . wp_rand() ), 0, 7 );
	} while ( isset( $used[ $id ] ) );
	$used[ $id ] = true;
	return $id;
}

function gku_px( $size, $unit = 'px' ) {
	return array( 'unit' => $unit, 'size' => $size, 'sizes' => array() );
}

function gku_box( $t, $r, $b, $l, $unit = 'px' ) {
	return array( 'unit' => $unit, 'top' => (string) $t, 'right' => (string) $r, 'bottom' => (string) $b, 'left' => (string) $l, 'isLinked' => false );
}

/** Pengaturan tipografi Elementor. */
function gku_typo( $size, $mobile = null, $weight = '400', $extra = array() ) {
	$t = array(
		'typography_typography'       => 'custom',
		'typography_font_family'      => GKU_SERIF,
		'typography_font_size'        => gku_px( $size ),
		'typography_font_size_mobile' => gku_px( null === $mobile ? $size : $mobile ),
		'typography_font_weight'      => $weight,
		'typography_line_height'      => gku_px( 1.45, 'em' ),
	);
	return array_merge( $t, $extra );
}

function gku_w( $type, $settings ) {
	return array(
		'id'         => gku_eid(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
}

function gku_col( $widgets, $size = 100, $settings = array() ) {
	return array(
		'id'       => gku_eid(),
		'elType'   => 'column',
		'settings' => array_merge( array( '_column_size' => $size, '_inline_size' => null ), $settings ),
		'elements' => $widgets,
		'isInner'  => false,
	);
}

function gku_section( $columns, $settings = array(), $inner = false ) {
	$base = array(
		'content_width'         => gku_px( 720 ),
		'background_background' => 'classic',
		'background_color'      => GKU_CREAM,
		'padding'               => gku_box( 56, 20, 56, 20 ),
		'padding_mobile'        => gku_box( 44, 16, 44, 16 ),
	);
	if ( $inner ) {
		$base = array( 'padding' => gku_box( 0, 0, 0, 0 ) );
	}
	$cols = array();
	foreach ( $columns as $c ) {
		$c['isInner'] = $inner;
		$cols[]       = $c;
	}
	return array(
		'id'       => gku_eid(),
		'elType'   => 'section',
		'settings' => array_merge( $base, $settings ),
		'elements' => $cols,
		'isInner'  => $inner,
	);
}

/* ---------- Widget siap pakai ---------- */

function gku_heading( $text, $size, $mobile = null, $weight = '400', $extra = array(), $tag = 'h2' ) {
	return gku_w(
		'heading',
		array_merge(
			array(
				'title'       => $text,
				'header_size' => $tag,
				'align'       => 'center',
				'title_color' => GKU_BROWN,
			),
			gku_typo( $size, $mobile, $weight ),
			$extra
		)
	);
}

function gku_text( $html, $size = 18, $mobile = 16, $extra = array() ) {
	return gku_w(
		'text-editor',
		array_merge(
			array(
				'editor'     => $html,
				'align'      => 'center',
				'text_color' => GKU_BROWN,
			),
			gku_typo( $size, $mobile, '400', array( 'typography_line_height' => gku_px( 1.6, 'em' ) ) ),
			$extra
		)
	);
}

function gku_image( $file, $width, $mobile_width, $alt = '', $extra = array() ) {
	return gku_w(
		'image',
		array_merge(
			array(
				'image'        => array( 'url' => GKU_URL . 'assets/img/' . $file, 'id' => '', 'alt' => $alt, 'source' => 'library' ),
				'image_size'   => 'full',
				'align'        => 'center',
				'width'        => gku_px( $width, '%' ),
				'width_mobile' => gku_px( $mobile_width, '%' ),
			),
			$extra
		)
	);
}

function gku_spacer( $px, $mobile = null ) {
	return gku_w( 'spacer', array( 'space' => gku_px( $px ), 'space_mobile' => gku_px( null === $mobile ? $px : $mobile ) ) );
}

function gku_shortcode( $code ) {
	return gku_w( 'shortcode', array( 'shortcode' => $code ) );
}

function gku_button( $text, $url, $icon, $style = 'solid', $external = true ) {
	$solid = 'solid' === $style;
	return gku_w(
		'button',
		array_merge(
			array(
				'text'                  => $text,
				'link'                  => array( 'url' => $url, 'is_external' => $external ? 'on' : '', 'nofollow' => '' ),
				'align'                 => 'center',
				'align_mobile'          => 'justify',
				'selected_icon'         => array( 'value' => $icon, 'library' => 'fa-solid' ),
				'icon_align'            => 'left',
				'icon_indent'           => gku_px( 8 ),
				'button_text_color'     => $solid ? GKU_CREAM : GKU_BROWN,
				'background_background' => 'classic',
				'background_color'      => $solid ? GKU_BROWN : 'rgba(0,0,0,0)',
				'hover_color'           => GKU_CREAM,
				'button_background_hover_background' => 'classic',
				'button_background_hover_color'      => '#7A5534',
				'border_border'         => 'solid',
				'border_width'          => gku_box( 1.5, 1.5, 1.5, 1.5 ),
				'border_color'          => GKU_BROWN,
				'border_radius'         => gku_box( 999, 999, 999, 999 ),
				'text_padding'          => gku_box( 12, 24, 12, 24 ),
			),
			gku_typo( 15, 14, '600' )
		)
	);
}

function gku_anim( $widget, $anim = 'fadeInUp', $delay = 0 ) {
	$widget['settings']['_animation'] = $anim;
	if ( $delay ) {
		$widget['settings']['_animation_delay'] = $delay;
	}
	return $widget;
}

/* ---------- Isi halaman ---------- */

function gku_template_content() {
	$letter = array( 'typography_letter_spacing' => gku_px( 4 ), 'typography_letter_spacing_mobile' => gku_px( 3 ) );

	/* 1. SAMPUL (halaman 1). Class "gku-cover" membuatnya jadi layar pembuka. */
	$logos = gku_section(
		array(
			gku_col( array( gku_image( 'logo-gkkkj.png', 100, 100, 'Logo GKKK Jayapura' ) ), 22, array( '_inline_size' => 22, '_inline_size_mobile' => 24, 'content_position' => 'center' ) ),
			gku_col(
				array(
					gku_heading( 'UNDANGAN', 26, 18, '400', array( 'typography_letter_spacing' => gku_px( 9 ), 'typography_letter_spacing_mobile' => gku_px( 6 ) ), 'h1' ),
				),
				56,
				array( '_inline_size' => 56, '_inline_size_mobile' => 52, 'content_position' => 'center' )
			),
			gku_col( array( gku_image( 'logo-kalam-kudus.png', 100, 100, 'Logo Kalam Kudus' ) ), 22, array( '_inline_size' => 22, '_inline_size_mobile' => 24, 'content_position' => 'center' ) ),
		),
		array( 'padding' => gku_box( 28, 16, 0, 16 ), 'padding_mobile' => gku_box( 18, 12, 0, 12 ), 'structure' => '30' ),
		true
	);

	$cover = gku_section(
		array(
			gku_col(
				array(
					$logos,
					gku_spacer( 8, 4 ),
					gku_heading( gku_get( 'event_title' ), 22, 17, '700' ),
					gku_image( 'logo-50-tahun.jpg', 46, 50, 'Logo 50 Tahun GKKK Jayapura', array( '_css_classes' => 'gku-cover-logo' ) ),
					gku_heading( 'Abide &amp; Bear Fruit', 36, 28, '400', array( 'typography_line_height' => gku_px( 1.1, 'em' ) ) ),
					gku_heading( '(Yohanes 15:5)', 17, 14, '400', $letter, 'p' ),
					gku_shortcode( '[undangan_sampul]' ),
				)
			),
		),
		array(
			'css_classes'    => 'gku-cover',
			'content_width'  => gku_px( 560 ),
			'gap'            => 'no',
			'height'         => 'min-height',
			'custom_height'  => gku_px( 100, 'vh' ),
			'padding'        => gku_box( 0, 0, 0, 0 ),
			'padding_mobile' => gku_box( 0, 0, 0, 0 ),
		)
	);

	/* 2. SYALOM (halaman 2, bagian atas). */
	$syalom = gku_section(
		array(
			gku_col(
				array(
					gku_anim( gku_heading( 'Syalom', 56, 46, '400', array( 'typography_font_family' => 'Great Vibes', 'typography_line_height' => gku_px( 1.2, 'em' ) ) ) ),
					gku_anim( gku_text( '<p>Puji syukur kepada Tuhan Yesus Kristus atas penyertaan-Nya sehingga Gereja Kristen Kalam Kudus Jayapura merayakan Hari Ulang Tahun ke-50. Sebagai ungkapan syukur, kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara:</p>', 19, 16 ) ),
					gku_anim( gku_heading( gku_get( 'event_title' ), 26, 20, '700' ) ),
					gku_anim( gku_image( 'logo-50-tahun.jpg', 46, 64, 'Logo 50 Tahun GKKK Jayapura' ), 'zoomIn' ),
					gku_heading( 'Abide &amp; Bear Fruit', 40, 30, '400', array( 'typography_line_height' => gku_px( 1.1, 'em' ) ) ),
					gku_heading( '(Yohanes 15:5)', 19, 15, '400', $letter, 'p' ),
				)
			),
		),
		array( '_element_id' => 'gku-isi', 'padding' => gku_box( 64, 20, 24, 20 ) )
	);

	/* 3. WAKTU & TEMPAT. */
	$icon_list = gku_w(
		'icon-list',
		array_merge(
			array(
				'icon_list'     => array(
					array( '_id' => gku_eid(), 'text' => gku_get( 'venue' ), 'selected_icon' => array( 'value' => 'fas fa-map-marker-alt', 'library' => 'fa-solid' ) ),
					array( '_id' => gku_eid(), 'text' => gku_event_label(), 'selected_icon' => array( 'value' => 'fas fa-hourglass-half', 'library' => 'fa-solid' ) ),
				),
				'space_between' => gku_px( 14 ),
				'icon_align'    => 'center',
				'icon_color'    => GKU_GOLD,
				'icon_size'     => gku_px( 22 ),
				'text_indent'   => gku_px( 12 ),
				'text_color'    => GKU_BROWN,
			),
			array(
				'icon_typography_typography'       => 'custom',
				'icon_typography_font_family'      => GKU_SERIF,
				'icon_typography_font_size'        => gku_px( 21 ),
				'icon_typography_font_size_mobile' => gku_px( 15 ),
			)
		)
	);

	$buttons = gku_section(
		array(
			gku_col( array( gku_button( 'Simpan ke Kalender', gku_calendar_link(), 'fas fa-calendar-plus', 'solid' ) ), 50, array( '_inline_size' => 50 ) ),
			gku_col( array( gku_button( 'Petunjuk Lokasi', gku_maps_link(), 'fas fa-map-marked-alt', 'outline' ) ), 50, array( '_inline_size' => 50 ) ),
		),
		array( 'structure' => '20' ),
		true
	);

	$acara = gku_section(
		array(
			gku_col(
				array(
					gku_anim( $icon_list ),
					gku_spacer( 22 ),
					gku_anim( gku_shortcode( '[undangan_countdown]' ) ),
					gku_spacer( 22 ),
					$buttons,
					gku_spacer( 18 ),
					gku_anim(
						gku_w(
							'google_maps',
							array(
								'address'         => gku_get( 'maps_query' ),
								'zoom'            => gku_px( 15 ),
								'height'          => gku_px( 300 ),
								'height_mobile'   => gku_px( 240 ),
								'_border_radius'  => gku_box( 16, 16, 16, 16 ),
								'_css_classes'    => 'gku-map',
							)
						)
					),
				)
			),
		),
		array( 'padding' => gku_box( 24, 20, 40, 20 ) )
	);

	/* 4. PENUTUP + TANDA TANGAN, dengan ilustrasi gereja samar di latar. */
	$sign = function ( $name, $role ) {
		return gku_col(
			array(
				gku_heading( $name, 23, 16, '400', array( '_css_classes' => 'gku-sign-name' ), 'p' ),
				gku_spacer( 6 ),
				gku_heading( $role, 19, 15, '400', array( 'typography_font_style' => 'italic' ), 'p' ),
			),
			50,
			array( '_inline_size' => 50, '_inline_size_mobile' => 50 )
		);
	};

	$penutup = gku_section(
		array(
			gku_col(
				array(
					gku_anim( gku_text( '<p>Demikian undangan ini disampaikan, atas kehadiran Bapak/Ibu/Saudara/i diucapkan terima kasih. Tuhan Yesus Memberkati.</p>', 19, 16 ) ),
					gku_spacer( 6 ),
					gku_anim( gku_heading( 'Panitia HUT Ke-50 GKKKJ', 21, 18, '400', array( 'typography_font_style' => 'italic' ), 'p' ) ),
					gku_spacer( 36, 28 ),
					gku_section(
						array(
							$sign( 'Yoniman Ronting', 'Ketua Panitia' ),
							$sign( 'Pdt. Evi Mutiara', 'Gembala GKKKJ' ),
						),
						array( 'structure' => '20' ),
						true
					),
				)
			),
		),
		array(
			'background_image'            => array( 'url' => GKU_URL . 'assets/img/latar-gereja.jpg', 'id' => '' ),
			'background_position'         => 'bottom center',
			'background_repeat'           => 'no-repeat',
			'background_size'             => 'initial',
			'background_bg_width'         => gku_px( 760 ),
			'background_bg_width_mobile'  => gku_px( 160, '%' ),
			'padding'                     => gku_box( 24, 20, 260, 20 ),
			'padding_mobile'              => gku_box( 20, 12, 150, 12 ),
		)
	);

	/* 5. RSVP. */
	$rsvp = gku_section(
		array(
			gku_col(
				array(
					gku_anim( gku_heading( 'Konfirmasi Kehadiran', 32, 26, '700' ) ),
					gku_text( '<p>Mohon kesediaan Bapak/Ibu/Saudara/i mengisi konfirmasi kehadiran agar panitia dapat mempersiapkan acara dengan baik.</p>', 17, 15 ),
					gku_spacer( 8 ),
					gku_anim( gku_shortcode( '[undangan_rsvp]' ) ),
				)
			),
		),
		array( 'background_color' => '#F6EDD6', 'padding' => gku_box( 56, 20, 56, 20 ) )
	);

	/* 6. UCAPAN & DOA. */
	$ucapan = gku_section(
		array(
			gku_col(
				array(
					gku_anim( gku_heading( 'Ucapan &amp; Doa', 32, 26, '700' ) ),
					gku_text( '<p>Kirimkan ucapan syukur dan doa untuk 50 tahun perjalanan Gereja Kristen Kalam Kudus Jayapura.</p>', 17, 15 ),
					gku_spacer( 8 ),
					gku_shortcode( '[undangan_ucapan]' ),
				)
			),
		)
	);

	/* 7. PENUTUP HALAMAN. */
	$footer = gku_section(
		array(
			gku_col(
				array(
					gku_image( 'logo-50-tahun.jpg', 24, 34, 'Logo 50 Tahun GKKK Jayapura' ),
					gku_heading( 'Tuhan Yesus Memberkati', 34, 28, '400', array( 'typography_font_family' => 'Great Vibes' ) ),
					gku_text( '<p>Panitia HUT Ke-50 Gereja Kristen Kalam Kudus Jayapura<br />1976 – 2026</p>', 15, 14 ),
				)
			),
		),
		array( 'padding' => gku_box( 40, 20, 48, 20 ), 'border_border' => 'solid', 'border_width' => gku_box( 1, 0, 0, 0 ), 'border_color' => '#E7D9B8' )
	);

	return array( $cover, $syalom, $acara, $penutup, $rsvp, $ucapan, $footer );
}

function gku_page_settings() {
	return array(
		'background_background' => 'classic',
		'background_color'      => GKU_CREAM,
		'hide_title'            => 'yes',
	);
}

/** Format file template Elementor untuk Templates → Import. */
function gku_template_export() {
	return array(
		'version'       => '0.4',
		'title'         => 'Undangan HUT ke-50 GKKKJ',
		'type'          => 'page',
		'content'       => gku_template_content(),
		'page_settings' => array_merge( gku_page_settings(), array( 'template' => 'elementor_canvas' ) ),
	);
}

/** Membuat halaman WordPress baru yang langsung berisi desain Elementor. */
function gku_create_page() {
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Undangan HUT ke-50 GKKKJ',
			'post_name'    => 'undangan-hut-50',
			'post_content' => '',
		),
		true
	);
	if ( is_wp_error( $page_id ) ) {
		return $page_id;
	}

	update_post_meta( $page_id, '_wp_page_template', 'elementor_canvas' );
	update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
	if ( defined( 'ELEMENTOR_VERSION' ) ) {
		update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
	}
	update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( gku_template_content() ) ) );
	update_post_meta( $page_id, '_elementor_page_settings', gku_page_settings() );
	update_post_meta( $page_id, '_gku_page', 1 );

	$opts            = gku_get();
	$opts['page_id'] = $page_id;
	update_option( 'gku_settings', $opts );

	return $page_id;
}
