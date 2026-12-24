<?php
/**
 * جستجوی زنده (AJAX) برای کادرهای جستجو.
 *
 * @package KhatFarman
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پاسخ JSON جستجو.
 */
function kf_ajax_search() {
	check_ajax_referer( 'kf_search', 'nonce' );

	$term = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$term = wp_html_excerpt( $term, 100 );
	if ( function_exists( 'mb_strlen' ) ) {
		$length = mb_strlen( $term );
	} else {
		$length = strlen( $term );
	}

	if ( $length < 2 ) {
		wp_send_json_success( array( 'results' => array() ) );
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'has_password'        => false,
			's'                   => $term,
			'posts_per_page'      => 6,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);

	$results = array();
	foreach ( $query->posts as $item ) {
		$results[] = array(
			'title'    => get_the_title( $item ),
			'url'      => get_permalink( $item ),
			'date'     => get_the_date( '', $item ),
			'minutes'  => kf_get_reading_time( $item->ID ),
			'category' => kf_get_primary_category_name( $item->ID ),
		);
	}

	wp_send_json_success( array( 'results' => $results ) );
}
add_action( 'wp_ajax_kf_search', 'kf_ajax_search' );
add_action( 'wp_ajax_nopriv_kf_search', 'kf_ajax_search' );

/**
 * نام دسته اصلی نوشته.
 *
 * @param int $post_id شناسه نوشته.
 * @return string
 */
function kf_get_primary_category_name( $post_id ) {
	$cats = get_the_category( $post_id );
	if ( ! empty( $cats ) ) {
		return $cats[0]->name;
	}
	return '';
}
