<?php
/**
 * Article reactions and private account activity.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

function kf_activity_table() {
	global $wpdb;
	return $wpdb->prefix . 'kf_activity';
}

function kf_install_activity_table() {
	if ( '1' === get_option( 'kf_activity_schema' ) ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = kf_activity_table();
	$collate = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE $table (
		user_id bigint(20) unsigned NOT NULL,
		object_id bigint(20) unsigned NOT NULL,
		kind varchar(16) NOT NULL,
		recorded_at datetime NOT NULL,
		PRIMARY KEY  (user_id,kind,object_id),
		KEY tally (kind,object_id)
	) $collate;" );

	if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
		update_option( 'kf_activity_schema', '1' );
	}
}
add_action( 'admin_init', 'kf_install_activity_table' );
add_action( 'after_switch_theme', 'kf_install_activity_table' );

function kf_public_article( $post_id ) {
	$post = get_post( $post_id );
	return $post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password;
}

function kf_activity_has( $user_id, $kind, $object_id ) {
	if ( ! $user_id || '1' !== get_option( 'kf_activity_schema' ) ) {
		return false;
	}

	global $wpdb;
	$table = kf_activity_table();
	return (bool) $wpdb->get_var( $wpdb->prepare(
		"SELECT 1 FROM $table WHERE user_id = %d AND kind = %s AND object_id = %d",
		$user_id, $kind, $object_id
	) );
}

function kf_like_count( $post_id ) {
	if ( '1' !== get_option( 'kf_activity_schema' ) ) {
		return 0;
	}

	global $wpdb;
	$table = kf_activity_table();
	return (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM $table WHERE kind = 'like' AND object_id = %d",
		$post_id
	) );
}

function kf_activity_write( $user_id, $kind, $object_id, $active ) {
	if ( ! $user_id || '1' !== get_option( 'kf_activity_schema' ) ) {
		return false;
	}

	global $wpdb;
	$table = kf_activity_table();
	if ( ! $active ) {
		return false !== $wpdb->delete( $table, array( 'user_id' => $user_id, 'kind' => $kind, 'object_id' => $object_id ) );
	}

	return false !== $wpdb->query( $wpdb->prepare(
		"INSERT INTO $table (user_id,kind,object_id,recorded_at) VALUES (%d,%s,%d,%s)
		 ON DUPLICATE KEY UPDATE object_id = VALUES(object_id)",
		$user_id, $kind, $object_id, current_time( 'mysql', true )
	) );
}

function kf_activity_guest() {
	wp_send_json_error( null, 401 );
}
add_action( 'wp_ajax_nopriv_kf_article_reaction', 'kf_activity_guest' );

function kf_article_reaction() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'read' )
		|| ! check_ajax_referer( 'kf_article_reaction', 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}

	$post_id = filter_input( INPUT_POST, 'post_id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$kind    = $_POST['kind'] ?? '';
	$active  = $_POST['active'] ?? '';
	if ( ! $post_id || ! in_array( $kind, array( 'like', 'bookmark' ), true )
		|| ! in_array( $active, array( '0', '1' ), true ) || ! kf_public_article( $post_id ) ) {
		wp_send_json_error( null, 400 );
	}

	$user_id = get_current_user_id();
	if ( ! kf_activity_write( $user_id, $kind, $post_id, '1' === $active ) ) {
		wp_send_json_error( null, 503 );
	}

	wp_send_json_success( array(
		'active' => kf_activity_has( $user_id, $kind, $post_id ),
		'likes'  => kf_like_count( $post_id ),
	) );
}
add_action( 'wp_ajax_kf_article_reaction', 'kf_article_reaction' );

function kf_delete_user_activity( $user_id ) {
	if ( '1' !== get_option( 'kf_activity_schema' ) ) {
		return;
	}
	global $wpdb;
	$wpdb->delete( kf_activity_table(), array( 'user_id' => $user_id ) );
}
add_action( 'deleted_user', 'kf_delete_user_activity' );

function kf_delete_article_activity( $post_id, $post ) {
	if ( 'post' !== $post->post_type || '1' !== get_option( 'kf_activity_schema' ) ) {
		return;
	}
	global $wpdb;
	foreach ( array( 'like', 'bookmark' ) as $kind ) {
		$wpdb->delete( kf_activity_table(), array( 'object_id' => $post_id, 'kind' => $kind ) );
	}
}
add_action( 'deleted_post', 'kf_delete_article_activity', 10, 2 );

function kf_delete_reply_activity( $comment_id ) {
	if ( '1' === get_option( 'kf_activity_schema' ) ) {
		global $wpdb;
		$wpdb->delete( kf_activity_table(), array( 'object_id' => $comment_id, 'kind' => 'reply_read' ) );
	}
}
add_action( 'deleted_comment', 'kf_delete_reply_activity' );

function kf_export_activity( $email, $page ) {
	$user = get_user_by( 'email', $email );
	if ( ! $user || '1' !== get_option( 'kf_activity_schema' ) ) {
		return array( 'data' => array(), 'done' => true );
	}
	global $wpdb;
	$table = kf_activity_table();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT kind, object_id, recorded_at FROM $table WHERE user_id = %d
		 ORDER BY kind, object_id LIMIT 101 OFFSET %d",
		$user->ID, ( max( 1, (int) $page ) - 1 ) * 100
	) );
	$labels = array(
		'like'       => __( 'پسندیدن', 'khat-farman' ),
		'bookmark'   => __( 'ذخیرهٔ مقاله', 'khat-farman' ),
		'reply_read' => __( 'خواندن پاسخ', 'khat-farman' ),
	);
	$items = array();
	foreach ( array_slice( $rows, 0, 100 ) as $row ) {
		$items[] = array(
			'group_id'    => 'kf-activity',
			'group_label' => __( 'فعالیت حساب خط فرمان', 'khat-farman' ),
			'item_id'     => 'kf-' . $row->kind . '-' . $row->object_id,
			'data'        => array(
				array( 'name' => __( 'فعالیت', 'khat-farman' ), 'value' => $labels[ $row->kind ] ),
				array( 'name' => __( 'شناسهٔ محتوا', 'khat-farman' ), 'value' => $row->object_id ),
				array( 'name' => __( 'زمان ثبت (UTC)', 'khat-farman' ), 'value' => $row->recorded_at ),
			),
		);
	}
	return array( 'data' => $items, 'done' => count( $rows ) <= 100 );
}

function kf_erase_activity( $email ) {
	$result = array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
	$user = get_user_by( 'email', $email );
	if ( $user && '1' === get_option( 'kf_activity_schema' ) ) {
		global $wpdb;
		$removed = $wpdb->delete( kf_activity_table(), array( 'user_id' => $user->ID ) );
		$result['items_removed'] = $removed > 0;
		$result['items_retained'] = false === $removed;
	}
	return $result;
}

add_filter( 'wp_privacy_personal_data_exporters', static function ( $exporters ) {
	$exporters['kf-activity'] = array( 'exporter_friendly_name' => __( 'فعالیت حساب خط فرمان', 'khat-farman' ), 'callback' => 'kf_export_activity' );
	return $exporters;
} );
add_filter( 'wp_privacy_personal_data_erasers', static function ( $erasers ) {
	$erasers['kf-activity'] = array( 'eraser_friendly_name' => __( 'فعالیت حساب خط فرمان', 'khat-farman' ), 'callback' => 'kf_erase_activity' );
	return $erasers;
} );

add_action( 'template_redirect', static function () {
	if ( is_singular( 'post' ) && is_user_logged_in() ) {
		nocache_headers();
	}
} );

