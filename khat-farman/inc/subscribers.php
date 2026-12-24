<?php
/**
 * مدیریت خبرنامه (ذخیره ایمیل‌ها در تنظیمات وردپرس).
 *
 * @package KhatFarman
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نام گزینه ذخیره مشترکان.
 */
const KF_SUBSCRIBERS_OPTION = 'kf_newsletter_subscribers';

/**
 * پردازش فرم خبرنامه.
 */
function kf_handle_subscribe() {
	$redirect = $_POST['redirect_to'] ?? home_url( '/' );
	$redirect = is_string( $redirect ) && '' !== $redirect ? wp_validate_redirect( esc_url_raw( wp_unslash( $redirect ) ), home_url( '/' ) ) : home_url( '/' );
	$nonce = $_POST['kf_subscribe_nonce'] ?? '';
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 'cross-site' === ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' )
		|| ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'kf_subscribe' ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'error', $redirect ) . '#newsletter', 303 );
		exit;
	}

	if ( ! empty( $_POST['kf_website'] ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'success', $redirect ) . '#newsletter', 303 );
		exit;
	}

	$address = $_POST['kf_email'] ?? '';
	$email = is_string( $address ) && strlen( $address ) <= 254 ? sanitize_email( wp_unslash( $address ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'invalid', $redirect ) . '#newsletter', 303 );
		exit;
	}

	// Short-lived abuse control, using a keyed digest of the direct client address.
	$bucket = 'kf_subscribe_' . wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' );
	$attempts = (int) get_transient( $bucket );
	if ( $attempts >= 10 ) {
		wp_safe_redirect( add_query_arg( 'newsletter', 'error', $redirect ) . '#newsletter', 303 );
		exit;
	}
	set_transient( $bucket, $attempts + 1, 10 * MINUTE_IN_SECONDS );

	$subscribers = get_option( KF_SUBSCRIBERS_OPTION, array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}
	$result = 'success';
	if ( ! in_array( $email, $subscribers, true ) ) {
		$subscribers[] = $email;
		if ( ! update_option( KF_SUBSCRIBERS_OPTION, $subscribers, false ) ) {
			$result = 'error';
		}
	}

	wp_safe_redirect( add_query_arg( 'newsletter', $result, $redirect ) . '#newsletter', 303 );
	exit;
}
add_action( 'admin_post_kf_subscribe', 'kf_handle_subscribe' );
add_action( 'admin_post_nopriv_kf_subscribe', 'kf_handle_subscribe' );

/**
 * افزودن صفحه مدیریت مشترکان به منوی تنظیمات.
 */
function kf_newsletter_admin_menu() {
	add_options_page(
		__( 'مشترکان خبرنامه', 'khat-farman' ),
		__( 'خبرنامه خط فرمان', 'khat-farman' ),
		'manage_options',
		'kf-newsletter',
		'kf_newsletter_admin_page'
	);
}
add_action( 'admin_menu', 'kf_newsletter_admin_menu' );

/**
 * نمایش صفحه مدیریت مشترکان.
 */
function kf_newsletter_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$subscribers = get_option( KF_SUBSCRIBERS_OPTION, array() );
	if ( ! is_array( $subscribers ) ) {
		$subscribers = array();
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'مشترکان خبرنامه خط فرمان', 'khat-farman' ); ?></h1>
		<p>
			<?php
			printf(
				/* translators: %s: number of subscribers */
				esc_html__( 'تعداد مشترکان: %s', 'khat-farman' ),
				esc_html( number_format_i18n( count( $subscribers ) ) )
			);
			?>
		</p>
		<?php if ( empty( $subscribers ) ) : ?>
			<p><?php esc_html_e( 'هنوز کسی در خبرنامه عضو نشده است.', 'khat-farman' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:640px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ایمیل', 'khat-farman' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $subscribers as $email ) : ?>
						<tr><td><?php echo esc_html( $email ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1rem">
				<input type="hidden" name="action" value="kf_export_subscribers">
				<?php wp_nonce_field( 'kf_export_subscribers', 'kf_export_nonce' ); ?>
				<button type="submit" name="kf_export_csv" class="button"><?php esc_html_e( 'دریافت فایل CSV', 'khat-farman' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/** Export before the admin page starts rendering, with spreadsheet-safe cells. */
function kf_newsletter_csv_cell( $email ) {
	return preg_match( '/^[=+@\-\t\r\n]/', $email ) ? "'" . $email : $email;
}

function kf_export_subscribers() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'kf_export_subscribers', 'kf_export_nonce' );
	$subscribers = get_option( KF_SUBSCRIBERS_OPTION, array() );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=khat-farman-subscribers.csv' );
	$stream = fopen( 'php://output', 'w' );
	fwrite( $stream, "\xEF\xBB\xBF" );
	fputcsv( $stream, array( 'email' ), ',', '"', '' );
	foreach ( (array) $subscribers as $email ) {
		if ( is_string( $email ) && is_email( $email ) ) {
			fputcsv( $stream, array( kf_newsletter_csv_cell( $email ) ), ',', '"', '' );
		}
	}
	fclose( $stream );
	exit;
}
add_action( 'admin_post_kf_export_subscribers', 'kf_export_subscribers' );
