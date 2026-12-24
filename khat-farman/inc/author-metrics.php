<?php
/**
 * Private article management and metrics.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

function kf_account_author_tabs() {
	return array( 'articles', 'manage', 'stats' );
}

function kf_author_metrics_labels() {
	return array(
		'views'    => __( 'بازدید', 'khat-farman' ),
		'likes'    => __( 'پسند', 'khat-farman' ),
		'saves'    => __( 'ذخیره', 'khat-farman' ),
		'comments' => __( 'دیدگاه', 'khat-farman' ),
	);
}

function kf_author_metrics( $posts ) {
	global $wpdb;
	$metrics = array();
	foreach ( $posts as $post ) {
		if ( 'post' === $post->post_type && get_current_user_id() === (int) $post->post_author && current_user_can( 'read_post', $post->ID ) ) {
			$metrics[ $post->ID ] = array( 'views' => 0, 'likes' => 0, 'saves' => 0, 'comments' => (int) get_comments_number( $post->ID ) );
		}
	}
	if ( ! $metrics || ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	$ids = implode( ',', array_map( 'intval', array_keys( $metrics ) ) );

	if ( get_option( 'kf_views_started' ) ) {
		$table = kf_views_table();
		foreach ( $wpdb->get_results( "SELECT post_id, total FROM $table WHERE post_id IN ($ids)" ) as $row ) {
			$metrics[ $row->post_id ]['views'] = (int) $row->total;
		}
	}
	if ( '1' === get_option( 'kf_activity_schema' ) ) {
		$table = kf_activity_table();
		foreach ( $wpdb->get_results( "SELECT object_id, kind, COUNT(*) AS total FROM $table WHERE object_id IN ($ids) AND kind IN ('like', 'bookmark') GROUP BY object_id, kind" ) as $row ) {
			$metrics[ $row->object_id ][ 'like' === $row->kind ? 'likes' : 'saves' ] = (int) $row->total;
		}
	}
	return $metrics;
}

function kf_author_statuses() {
	return array( 'publish', 'draft', 'pending', 'future', 'private' );
}

function kf_author_order() {
	$options = array(
		'date-desc'  => array( __( 'تازه‌ترین', 'khat-farman' ), 'date', 'DESC' ),
		'date-asc'   => array( __( 'قدیمی‌ترین', 'khat-farman' ), 'date', 'ASC' ),
		'title-asc'  => array( __( 'عنوان از الف تا ی', 'khat-farman' ), 'title', 'ASC' ),
		'title-desc' => array( __( 'عنوان از ی تا الف', 'khat-farman' ), 'title', 'DESC' ),
		'comments-desc' => array( __( 'بیشترین دیدگاه', 'khat-farman' ), 'comment_count', 'DESC' ),
		'comments-asc'  => array( __( 'کمترین دیدگاه', 'khat-farman' ), 'comment_count', 'ASC' ),
	);
	return $options;
}

function kf_author_filters() {
	$filters = array();
	foreach ( array( 'search', 'status', 'order', 'metric', 'category' ) as $key ) {
		$value = $_GET[ 'kf_' . $key ] ?? '';
		$filters[ $key ] = is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}
	$filters['search']   = wp_html_excerpt( $filters['search'], 100 );
	$filters['status']   = in_array( $filters['status'], kf_author_statuses(), true ) ? $filters['status'] : '';
	$filters['order']    = isset( kf_author_order()[ $filters['order'] ] ) ? $filters['order'] : 'date-desc';
	$filters['metric']   = in_array( $filters['metric'], array_keys( kf_author_metrics_labels() ), true ) ? $filters['metric'] : 'views';
	$filters['category'] = ctype_digit( $filters['category'] ) ? (int) $filters['category'] : 0;
	return $filters;
}

function kf_author_managed_posts( $offset, $filters ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	list( , $column, $direction ) = kf_author_order()[ $filters['order'] ];
	return get_posts( array(
		'post_type'        => 'post',
		'post_status'      => $filters['status'] ?: kf_author_statuses(),
		'author'           => get_current_user_id(),
		'posts_per_page'   => 21,
		'offset'           => $offset,
		'orderby'          => array( $column => $direction, 'ID' => 'DESC' ),
		'category'         => $filters['category'],
		's'                => $filters['search'],
		'no_found_rows'    => true,
	) );
}

function kf_author_ranked_posts( $metric ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	global $wpdb;
	$score = 'comments' === $metric ? 'p.comment_count' : '0';
	if ( 'views' === $metric && get_option( 'kf_views_started' ) ) {
		$table = kf_views_table();
		$score = "COALESCE((SELECT total FROM $table WHERE post_id = p.ID), 0)";
	} elseif ( in_array( $metric, array( 'likes', 'saves' ), true ) && '1' === get_option( 'kf_activity_schema' ) ) {
		$table = kf_activity_table();
		$kind  = 'likes' === $metric ? 'like' : 'bookmark';
		$score = $wpdb->prepare( "(SELECT COUNT(*) FROM $table WHERE object_id = p.ID AND kind = %s)", $kind );
	}
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT p.ID, p.post_title, $score AS total FROM $wpdb->posts p
		WHERE p.post_author = %d AND p.post_type = 'post' AND p.post_status = 'publish'
		ORDER BY total DESC, p.post_date DESC, p.ID DESC LIMIT 10",
		get_current_user_id()
	) );
}

function kf_author_filter_url( $tab, $filters, $extra = array() ) {
	$args = array();
	foreach ( array( 'search', 'status', 'category', 'order', 'metric' ) as $key ) {
		if ( ! empty( $filters[ $key ] ) ) {
			$args[ 'kf_' . $key ] = rawurlencode( (string) $filters[ $key ] );
		}
	}
	return add_query_arg( array_merge( $args, $extra ), kf_account_url( $tab ) );
}

