<?php
/**
 * پابرگ قالب.
 *
 * @package KhatFarman
 */

?>
</main><!-- #main-content -->

<footer id="colophon" class="site-footer">
	<div class="container footer-inner">
		<div class="footer-brand">
			<?php kf_site_branding(); ?>
			<p><?php esc_html_e( 'مقالات و راهنماهای کاربردی برای توسعه‌دهندگان.', 'khat-farman' ); ?></p>
		</div>
		<div class="footer-links">
			<h2 class="footer-heading"><?php esc_html_e( 'دسترسی سریع', 'khat-farman' ); ?></h2>
			<nav class="kf-footer-shortcuts" aria-label="<?php esc_attr_e( 'پیوندهای کاربردی', 'khat-farman' ); ?>">
				<a href="<?php echo esc_url( kf_blog_url() ); ?>"><?php esc_html_e( 'مقالات', 'khat-farman' ); ?></a>
				<?php
				foreach ( array(
					'about' => __( 'دربارهٔ ما', 'khat-farman' ),
					'terms' => __( 'قوانین سایت', 'khat-farman' ),
					'series' => __( 'مجموعه‌ها', 'khat-farman' ),
				) as $slug => $label ) :
					$page = get_page_by_path( $slug );
					if ( $page && 'publish' === $page->post_status ) :
						?>
						<a href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( kf_account_url() ); ?>"><?php esc_html_e( 'حساب کاربری', 'khat-farman' ); ?></a>
				<a class="kf-to-top-fallback" href="#masthead"><?php esc_html_e( 'بازگشت به بالای صفحه', 'khat-farman' ); ?></a>
			</nav>
		</div>
		<?php
		$kf_social_urls = array();
		foreach ( kf_social_networks() as $key => $network ) {
			$url = kf_sanitize_social_url( get_theme_mod( 'kf_social_' . $key, '' ) );
			if ( $url ) {
				$kf_social_urls[] = array_merge( $network, array( 'url' => $url ) );
			}
		}
		if ( $kf_social_urls ) :
			?>
			<div class="footer-social">
				<h2 class="footer-heading"><?php esc_html_e( 'شبکه‌های اجتماعی', 'khat-farman' ); ?></h2>
				<nav class="kf-footer-social" aria-label="<?php esc_attr_e( 'شبکه‌های اجتماعی', 'khat-farman' ); ?>">
					<?php foreach ( $kf_social_urls as $network ) : ?>
						<a class="icon-btn" href="<?php echo esc_url( $network['url'] ); ?>" aria-label="<?php echo esc_attr( $network['label'] ); ?>">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?php echo esc_attr( $network['path'] ); ?>"/></svg>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>
		<?php endif; ?>
		<div class="footer-bottom">
			<div class="footer-copy">
				<?php echo wp_kses_post( kf_mod( 'kf_footer_text' ) ); ?>
			</div>
			<?php if ( has_nav_menu( 'footer' ) ) : ?>
				<nav class="footer-nav" aria-label="<?php esc_attr_e( 'منوی پابرگ', 'khat-farman' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_id'        => 'footer-menu',
							'menu_class'     => 'footer-menu',
							'depth'          => 1,
							'fallback_cb'    => false,
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>
	</div>
</footer>

<button type="button" class="kf-to-top" hidden aria-label="<?php esc_attr_e( 'بازگشت به بالای صفحه', 'khat-farman' ); ?>" title="<?php esc_attr_e( 'بازگشت به بالای صفحه', 'khat-farman' ); ?>">
	<?php kf_solar_icon( 'arrow-up-linear' ); ?>
</button>

<?php wp_footer(); ?>

</body>
</html>
