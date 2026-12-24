<?php
/**
 * First-party aggregate article pageviews.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

function kf_views_table() {
	global $wpdb;
	return $wpdb->prefix . 'kf_post_views';
}

function kf_install_views_table() {
	if ( get_option( 'kf_views_started' ) ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = kf_views_table();
	$collate = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $table (
		post_id bigint(20) unsigned NOT NULL,
		total bigint(20) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (post_id)
	) $collate;" );
	if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		add_option( 'kf_views_started', gmdate( 'Y-m-d' ) );
	}
}
add_action( 'after_switch_theme', 'kf_install_views_table' );
add_action( 'admin_init', 'kf_install_views_table' );

function kf_record_article_view() {
	$id = filter_input( INPUT_POST, 'post_id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$site = wp_parse_url( home_url() );
	$origin = $site['scheme'] . '://' . $site['host'] . ( isset( $site['port'] ) ? ':' . $site['port'] : '' );
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || $origin !== ( $_SERVER['HTTP_ORIGIN'] ?? '' )
		|| ! $id || ! check_ajax_referer( 'kf_view_' . $id, 'nonce', false ) || ! kf_public_article( $id ) ) {
		wp_send_json_error( null, 403 );
	}
	if ( ! get_option( 'kf_views_started' ) ) {
		wp_send_json_error( null, 503 );
	}

	$cookie = 'kf_view_' . $id;
	if ( isset( $_COOKIE[ $cookie ] ) ) {
		wp_send_json_success();
	}

	global $wpdb;
	$table = kf_views_table();
	$recorded = $wpdb->query( $wpdb->prepare(
		"INSERT INTO $table (post_id, total) VALUES (%d, 1)
		 ON DUPLICATE KEY UPDATE total = total + 1",
		$id
	) );
	if ( false === $recorded ) {
		wp_send_json_error( null, 503 );
	}

	setcookie( $cookie, '1', array(
		'expires'  => time() + 30 * MINUTE_IN_SECONDS,
		'path'     => wp_parse_url( admin_url( 'admin-ajax.php' ), PHP_URL_PATH ),
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Strict',
	) );
	wp_send_json_success();
}
add_action( 'wp_ajax_kf_article_view', 'kf_record_article_view' );
add_action( 'wp_ajax_nopriv_kf_article_view', 'kf_record_article_view' );

add_action( 'deleted_post', static function ( $id, $post ) {
	if ( 'post' === $post->post_type && get_option( 'kf_views_started' ) ) {
		global $wpdb;
		$wpdb->delete( kf_views_table(), array( 'post_id' => $id ), array( '%d' ) );
	}
}, 10, 2 );

