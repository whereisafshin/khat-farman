<?php
/**
 * Front-end account route and private actions.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

function kf_account_url( $tab = 'overview' ) {
	return add_query_arg( 'kf_account', $tab, home_url( '/' ) );
}

function kf_account_tab() {
	$tab = $_GET['kf_account'] ?? '';
	return in_array( $tab, array_merge( array( 'overview', 'saved', 'likes', 'replies', 'profile' ), kf_account_author_tabs() ), true ) ? $tab : '';
}

function kf_account_route() {
	if ( ! kf_account_tab() ) {
		return;
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex', true );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( kf_account_url( kf_account_tab() ) ) );
		exit;
	}
	if ( ! current_user_can( 'read' ) || ( in_array( kf_account_tab(), kf_account_author_tabs(), true ) && ! current_user_can( 'edit_posts' ) ) ) {
		wp_die( esc_html__( 'دسترسی به حساب کاربری ممکن نیست.', 'khat-farman' ), '', array( 'response' => 403 ) );
	}
}
add_action( 'template_redirect', 'kf_account_route', 0 );

function kf_account_template( $template ) {
	return kf_account_tab() ? KHAT_FARMAN_DIR . '/template-parts/account.php' : $template;
}
add_filter( 'template_include', 'kf_account_template' );

function kf_account_title( $title ) {
	return kf_account_tab() ? __( 'حساب کاربری', 'khat-farman' ) . ' | ' . get_bloginfo( 'name' ) : $title;
}
add_filter( 'pre_get_document_title', 'kf_account_title' );

function kf_account_replies( $comment_id = 0, $offset = 0, $limit = 21, $unread_only = false ) {
	return kf_account_reply_query( $comment_id, $offset, $limit, false, $unread_only );
}

function kf_account_reply_query( $comment_id, $offset, $limit, $count_unread, $unread_only = false ) {
	global $wpdb;
	$user_id = get_current_user_id();
	if ( ! $user_id || ! current_user_can( 'read' ) ) {
		return $count_unread ? 0 : array();
	}
	$has_table = '1' === get_option( 'kf_activity_schema' );
	$table = kf_activity_table();
	$read_join = ( $count_unread || $unread_only ) && $has_table
		? "LEFT JOIN $table AS seen ON seen.user_id = parent.user_id AND seen.kind = 'reply_read' AND seen.object_id = reply.comment_ID"
		: '';
	$unread = $read_join ? 'AND seen.object_id IS NULL' : '';
	$joins = "FROM $wpdb->comments AS parent
		JOIN $wpdb->comments AS reply ON reply.comment_parent = parent.comment_ID
			AND reply.comment_post_ID = parent.comment_post_ID
		JOIN $wpdb->posts AS article ON article.ID = reply.comment_post_ID
		$read_join
		WHERE parent.user_id = %d AND reply.user_id <> %d
			AND parent.comment_approved = '1' AND reply.comment_approved = '1'
			AND article.post_type = 'post' AND article.post_status = 'publish' AND article.post_password = ''
			$unread";
	if ( $count_unread ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) $joins", $user_id, $user_id ) );
	}

	return $wpdb->get_col( $wpdb->prepare(
		"SELECT reply.comment_ID $joins AND (%d = 0 OR reply.comment_ID = %d)
		ORDER BY reply.comment_ID DESC LIMIT %d OFFSET %d",
		$user_id, $user_id, $comment_id, $comment_id, $limit, $offset
	) );
}

function kf_account_saved( $offset, $limit = 21, $search = '' ) {
	return kf_account_articles( 'bookmark', $offset, $limit, $search );
}

function kf_account_articles( $kind, $offset, $limit, $search = '' ) {
	if ( ! is_user_logged_in() || ! current_user_can( 'read' ) || '1' !== get_option( 'kf_activity_schema' ) ) {
		return array();
	}
	global $wpdb;
	$table = kf_activity_table();
	return $wpdb->get_col( $wpdb->prepare(
		"SELECT activity.object_id FROM $table AS activity
		JOIN $wpdb->posts AS article ON article.ID = activity.object_id
		WHERE activity.kind = %s AND activity.user_id = %d
			AND article.post_type = 'post' AND article.post_status = 'publish' AND article.post_password = ''
			AND (%s = '' OR article.post_title LIKE %s)
		ORDER BY activity.recorded_at DESC, activity.object_id DESC LIMIT %d OFFSET %d",
		$kind, get_current_user_id(), $search, '%' . $wpdb->esc_like( $search ) . '%', $limit, $offset
	) );
}

function kf_account_totals() {
	$totals = array( 'saved' => 0, 'likes' => 0, 'replies' => kf_account_reply_query( 0, 0, 0, true ) );
	if ( '1' !== get_option( 'kf_activity_schema' ) ) {
		return $totals;
	}
	global $wpdb;
	$table = kf_activity_table();
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT activity.kind, COUNT(*) AS total FROM $table AS activity
		JOIN $wpdb->posts AS article ON article.ID = activity.object_id
		WHERE activity.user_id = %d AND activity.kind IN ('bookmark', 'like')
			AND article.post_type = 'post' AND article.post_status = 'publish' AND article.post_password = ''
		GROUP BY activity.kind",
		get_current_user_id()
	) );
	foreach ( $rows as $row ) {
		$totals[ 'bookmark' === $row->kind ? 'saved' : 'likes' ] = (int) $row->total;
	}
	return $totals;
}

/**
 * Fetch only the signed-in author's own published posts.
 */
function kf_account_author_posts( $offset ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return array();
	}
	return get_posts( array(
		'post_type'        => 'post',
		'post_status'      => 'publish',
		'author'           => get_current_user_id(),
		'posts_per_page'   => 21,
		'offset'           => $offset,
		'orderby'          => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'no_found_rows'    => true,
	) );
}

function kf_account_articles_url() {
	$page = (int) get_option( 'page_for_posts' );
	return $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
}

function kf_account_save_profile() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'read' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'kf_account_profile' );

	$name = $_POST['display_name'] ?? '';
	$name = is_string( $name ) ? sanitize_text_field( wp_unslash( $name ) ) : '';
	$length = preg_match_all( '/./us', $name );
	$result = 'name-invalid';
	if ( $length > 0 && $length <= 60 ) {
		$updated = wp_update_user( array( 'ID' => get_current_user_id(), 'display_name' => $name ) );
		$result = is_wp_error( $updated ) ? 'error' : 'name-saved';
	}
	wp_safe_redirect( add_query_arg( 'kf_result', $result, kf_account_url( 'profile' ) ), 303 );
	exit;
}
add_action( 'admin_post_kf_account_save_profile', 'kf_account_save_profile' );

function kf_enqueue_account_style() {
	if ( kf_account_tab() && is_user_logged_in() ) {
		$path = '/assets/css/account.css';
		wp_enqueue_style( 'kf-account', KHAT_FARMAN_URI . $path, array( 'kf-theme' ), (string) filemtime( KHAT_FARMAN_DIR . $path ) );
	}
}
add_action( 'wp_enqueue_scripts', 'kf_enqueue_account_style', 20 );

add_filter( 'show_admin_bar', static function ( $show ) {
	return kf_account_tab() && ! current_user_can( 'edit_posts' ) && ! current_user_can( 'manage_options' ) ? false : $show;
} );

function kf_account_action() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'read' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	$id   = filter_input( INPUT_POST, 'object_id', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$kind = $_POST['kind'] ?? '';
	if ( ! $id || ! in_array( $kind, array( 'bookmark', 'like', 'reply_read', 'reply_unread' ), true ) ) {
		wp_die( '', '', array( 'response' => 400 ) );
	}
	check_admin_referer( 'kf_account_' . $kind . '_' . $id );
	$tab = array( 'bookmark' => 'saved', 'like' => 'likes' )[ $kind ] ?? 'replies';
	if ( 'replies' === $tab && ! kf_account_replies( $id ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	$success = kf_activity_write( get_current_user_id(), 'replies' === $tab ? 'reply_read' : $kind, $id, 'reply_read' === $kind );
	$notice = array( 'bookmark' => 'bookmark-removed', 'like' => 'like-removed', 'reply_read' => 'reply-read', 'reply_unread' => 'reply-unread' );
	wp_safe_redirect( add_query_arg( 'kf_result', $success ? $notice[ $kind ] : 'error', kf_account_url( $tab ) ), 303 );
	exit;
}
add_action( 'admin_post_kf_account_action', 'kf_account_action' );

function kf_account_action_form( $kind, $id, $label ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="kf_account_action">
		<input type="hidden" name="kind" value="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="object_id" value="<?php echo esc_attr( $id ); ?>">
		<?php wp_nonce_field( 'kf_account_' . $kind . '_' . $id ); ?>
		<button type="submit" class="btn"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

function kf_login_brand() {
	wp_enqueue_style( 'kf-login', KHAT_FARMAN_URI . '/assets/css/login.css', array(), KHAT_FARMAN_VERSION );
}
add_action( 'login_enqueue_scripts', 'kf_login_brand' );
add_filter( 'login_headerurl', static function () { return home_url( '/' ); } );
add_filter( 'login_headertext', static function () { return get_bloginfo( 'name' ); } );

function kf_login_account_redirect( $redirect, $requested, $user ) {
	$is_default = ! $requested || untrailingslashit( $requested ) === untrailingslashit( admin_url() );
	if ( $user instanceof WP_User && $is_default && ! user_can( $user, 'edit_posts' ) && ! user_can( $user, 'manage_options' ) ) {
		return kf_account_url();
	}
	return $redirect;
}
add_filter( 'login_redirect', 'kf_login_account_redirect', 10, 3 );

function kf_comment_rules() {
	$page = get_page_by_path( 'terms' );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return;
	}
	printf(
		'<p class="comment-notes">%s</p>',
		wp_kses(
			sprintf(
				/* translators: %s: link to the site rules. */
				__( 'پیش از ارسال دیدگاه، %s را بخوانید.', 'khat-farman' ),
				'<a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'قوانین سایت', 'khat-farman' ) . '</a>'
			),
			array( 'a' => array( 'href' => true ) )
		)
	);
}
add_action( 'comment_form_before_fields', 'kf_comment_rules' );
add_action( 'comment_form_logged_in_after', 'kf_comment_rules' );




