<?php
defined( 'ABSPATH' ) || exit;

/**
 * Pengaturan bawaan. Bisa diubah di menu Undangan HUT 50 → Pengaturan.
 */
function gku_defaults() {
	return array(
		'event_title'     => 'Perayaan Yubelium Emas Ke-50 GKKKJ',
		'event_start'     => '2026-12-27T15:00',
		'event_end'       => '2026-12-27T18:00',
		'tz_offset'       => '+09:00',
		'tz_label'        => 'WIT',
		'venue'           => 'Gedung GKKKJ Polimak',
		'maps_query'      => 'Gereja Kristen Kalam Kudus Polimak Jayapura',
		'maps_url'        => '',
		'music_url'       => '',
		'guest_default'   => 'Tamu Undangan',
		'ucapan_moderasi' => 'auto',
		'rsvp_max'        => 5,
		'rsvp_deadline'   => '',
		'page_id'         => 0,
		'wa_template'     => "Syalom Bpk/Ibu/Sdr/i *{nama}*,\n\nDengan sukacita kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada *Perayaan Yubelium Emas Ke-50 GKKKJ*.\n\nHari/Tanggal: Minggu, 27 Desember 2026\nWaktu: 15.00 WIT\nTempat: Gedung GKKKJ Polimak\n\nUndangan lengkap dan konfirmasi kehadiran:\n{link}\n\nTuhan Yesus memberkati.\nPanitia HUT Ke-50 GKKKJ",
	);
}

function gku_get( $key = null ) {
	$opts = wp_parse_args( (array) get_option( 'gku_settings', array() ), gku_defaults() );
	if ( null === $key ) {
		return $opts;
	}
	return isset( $opts[ $key ] ) ? $opts[ $key ] : null;
}

/** ISO 8601 lengkap dengan zona waktu, mis. 2026-12-27T15:00:00+09:00 */
function gku_event_iso( $which = 'start' ) {
	$val = gku_get( 'start' === $which ? 'event_start' : 'event_end' );
	return $val . ':00' . gku_get( 'tz_offset' );
}

function gku_event_datetime( $which = 'start' ) {
	try {
		return new DateTimeImmutable( gku_event_iso( $which ) );
	} catch ( Exception $e ) {
		return new DateTimeImmutable( 'now' );
	}
}

/** "Minggu, 27 Desember 2026 | 15.00 WIT" */
function gku_event_label() {
	$d      = gku_event_datetime( 'start' );
	$hari   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
	$bulan  = array( 1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
	return sprintf(
		'%s, %d %s %s | %s %s',
		$hari[ (int) $d->format( 'w' ) ],
		(int) $d->format( 'j' ),
		$bulan[ (int) $d->format( 'n' ) ],
		$d->format( 'Y' ),
		$d->format( 'H.i' ),
		gku_get( 'tz_label' )
	);
}

function gku_maps_link() {
	$url = trim( (string) gku_get( 'maps_url' ) );
	if ( $url ) {
		return $url;
	}
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( gku_get( 'maps_query' ) );
}

function gku_calendar_link() {
	$utc   = new DateTimeZone( 'UTC' );
	$start = gku_event_datetime( 'start' )->setTimezone( $utc )->format( 'Ymd\THis\Z' );
	$end   = gku_event_datetime( 'end' )->setTimezone( $utc )->format( 'Ymd\THis\Z' );
	return add_query_arg(
		array(
			'action'   => 'TEMPLATE',
			'text'     => rawurlencode( gku_get( 'event_title' ) ),
			'dates'    => $start . '/' . $end,
			'location' => rawurlencode( gku_get( 'venue' ) ),
			'details'  => rawurlencode( 'Abide & Bear Fruit (Yohanes 15:5)' ),
		),
		'https://calendar.google.com/calendar/render'
	);
}

function gku_page_url() {
	$id = (int) gku_get( 'page_id' );
	return $id && get_post( $id ) ? get_permalink( $id ) : '';
}
