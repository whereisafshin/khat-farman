<?php
/**
 * بخش خبرنامه.
 *
 * @package KhatFarman
 */

$kf_status = isset( $_GET['newsletter'] ) && is_string( $_GET['newsletter'] ) ? sanitize_key( wp_unslash( $_GET['newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<section id="newsletter" class="section newsletter" aria-labelledby="kf-newsletter-title">
	<div class="newsletter__box">
		<div class="newsletter__content">
			<h2 id="kf-newsletter-title" class="newsletter__title"><?php echo esc_html( kf_mod( 'kf_newsletter_title' ) ); ?></h2>
			<p class="newsletter__text"><?php echo esc_html( kf_mod( 'kf_newsletter_text' ) ); ?></p>
		</div>
		<div class="newsletter__aside">
			<form class="newsletter__form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" autocomplete="off">
				<input type="hidden" name="action" value="kf_subscribe">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php wp_nonce_field( 'kf_subscribe', 'kf_subscribe_nonce', false ); ?>
				<label class="screen-reader-text" for="kf-newsletter-email"><?php esc_html_e( 'نشانی ایمیل', 'khat-farman' ); ?></label>
				<input id="kf-newsletter-email" type="email" name="kf_email" dir="ltr" maxlength="254" required placeholder="name@example.com" autocomplete="email">
				<input type="text" name="kf_website" class="kf-hp" tabindex="-1" autocomplete="off" aria-hidden="true">
				<button type="submit" class="btn btn--primary"><?php echo esc_html( kf_mod( 'kf_newsletter_button' ) ); ?></button>
			</form>
			<p class="newsletter__note"><?php echo esc_html( kf_mod( 'kf_newsletter_note' ) ); ?></p>
			<?php if ( 'success' === $kf_status ) : ?>
				<p class="newsletter__message newsletter__message--success" role="status"><?php esc_html_e( 'عضویت شما با موفقیت ثبت شد. سپاسگزاریم!', 'khat-farman' ); ?></p>
			<?php elseif ( 'invalid' === $kf_status ) : ?>
				<p class="newsletter__message newsletter__message--error" role="alert"><?php esc_html_e( 'نشانی ایمیل معتبر نیست. لطفاً دوباره وارد کنید.', 'khat-farman' ); ?></p>
			<?php elseif ( 'error' === $kf_status ) : ?>
				<p class="newsletter__message newsletter__message--error" role="alert"><?php esc_html_e( 'خطایی رخ داد. لطفاً صفحه را بازخوانی کرده و دوباره تلاش کنید.', 'khat-farman' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>
