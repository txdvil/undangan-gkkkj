<?php
defined( 'ABSPATH' ) || exit;

function gku_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'gku_' . $name;
}

function gku_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();

	$rsvp   = gku_table( 'rsvp' );
	$ucapan = gku_table( 'ucapan' );

	dbDelta(
		"CREATE TABLE {$rsvp} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		token varchar(40) NOT NULL DEFAULT '',
		nama varchar(100) NOT NULL DEFAULT '',
		telepon varchar(30) NOT NULL DEFAULT '',
		asal varchar(100) NOT NULL DEFAULT '',
		kehadiran varchar(10) NOT NULL DEFAULT '',
		tamu_key varchar(100) NOT NULL DEFAULT '',
		jumlah tinyint(3) unsigned NOT NULL DEFAULT 0,
		ip_hash varchar(64) NOT NULL DEFAULT '',
		created_at datetime DEFAULT NULL,
		updated_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY token (token),
		KEY kehadiran (kehadiran),
		KEY tamu_key (tamu_key)
		) {$charset};"
	);

	$tamu = gku_table( 'tamu' );
	dbDelta(
		"CREATE TABLE {$tamu} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nama varchar(100) NOT NULL DEFAULT '',
		nama_key varchar(100) NOT NULL DEFAULT '',
		telepon varchar(30) NOT NULL DEFAULT '',
		created_by bigint(20) unsigned NOT NULL DEFAULT 0,
		created_at datetime DEFAULT NULL,
		updated_at datetime DEFAULT NULL,
		sent_at datetime DEFAULT NULL,
		sent_count int(10) unsigned NOT NULL DEFAULT 0,
		opened_at datetime DEFAULT NULL,
		last_opened_at datetime DEFAULT NULL,
		open_count int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY nama_key (nama_key)
		) {$charset};"
	);

	dbDelta(
		"CREATE TABLE {$ucapan} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nama varchar(100) NOT NULL DEFAULT '',
		pesan text NOT NULL,
		approved tinyint(1) NOT NULL DEFAULT 1,
		ip_hash varchar(64) NOT NULL DEFAULT '',
		created_at datetime DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY approved (approved)
		) {$charset};"
	);

	update_option( 'gku_db_version', GKU_DB_VERSION );
	if ( false === get_option( 'gku_settings' ) ) {
		add_option( 'gku_settings', gku_defaults() );
	}
}

function gku_maybe_upgrade() {
	if ( get_option( 'gku_db_version' ) !== GKU_DB_VERSION ) {
		gku_install();
	}
}

function gku_rsvp_stats() {
	global $wpdb;
	$t    = gku_table( 'rsvp' );
	$rows = $wpdb->get_results( "SELECT kehadiran, COUNT(*) AS n, COALESCE(SUM(jumlah),0) AS orang FROM {$t} GROUP BY kehadiran", ARRAY_A ); // phpcs:ignore
	$out  = array(
		'hadir' => array( 'n' => 0, 'orang' => 0 ),
		'tidak' => array( 'n' => 0, 'orang' => 0 ),
		'ragu'  => array( 'n' => 0, 'orang' => 0 ),
	);
	foreach ( (array) $rows as $r ) {
		if ( isset( $out[ $r['kehadiran'] ] ) ) {
			$out[ $r['kehadiran'] ] = array( 'n' => (int) $r['n'], 'orang' => (int) $r['orang'] );
		}
	}
	return $out;
}

/** Kunci pencocokan nama: huruf kecil, spasi dirapikan. */
function gku_name_key( $name ) {
	$name = preg_replace( '/\s+/u', ' ', trim( (string) $name ) );
	return mb_substr( mb_strtolower( $name ), 0, 100 );
}
