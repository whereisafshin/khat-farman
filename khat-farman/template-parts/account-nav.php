<?php
/**
 * Shared dashboard navigation for desktop and mobile disclosure.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;

$groups = array(
	array( __( 'حساب کاربر', 'khat-farman' ), array( 'overview', 'saved', 'likes', 'replies', 'profile' ) ),
	array( __( 'ابزار نویسنده', 'khat-farman' ), kf_account_author_tabs() ),
);
?>
<nav class="kf-account__nav" aria-label="<?php esc_attr_e( 'بخش‌های حساب', 'khat-farman' ); ?>">
	<?php foreach ( $groups as list( $group, $keys ) ) : ?>
		<?php if ( ! isset( $args['pages'][ $keys[0] ] ) ) { continue; } ?>
		<div class="kf-account__nav-group">
			<p><?php echo esc_html( $group ); ?></p>
			<?php foreach ( $keys as $key ) : ?>
				<?php list( $label, $icon ) = $args['pages'][ $key ]; ?>
				<a href="<?php echo esc_url( kf_account_url( $key ) ); ?>"<?php if ( $args['tab'] === $key ) : ?> aria-current="page"<?php endif; ?>>
					<?php kf_solar_icon( $icon ); ?>
					<span><?php echo esc_html( $label ); ?></span>
					<?php if ( 'replies' === $key && $args['unread'] ) : ?>
						<span class="kf-account__badge" aria-label="<?php echo esc_attr( sprintf( __( '%s پاسخ خوانده‌نشده', 'khat-farman' ), number_format_i18n( $args['unread'] ) ) ); ?>"><?php echo esc_html( number_format_i18n( $args['unread'] ) ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endforeach; ?>
	<a class="kf-account__logout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'خروج از حساب', 'khat-farman' ); ?></a>
</nav>

