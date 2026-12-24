<?php
/**
 * Article share destinations and local sharing actions.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

$article_url   = get_permalink();
$article_title = get_the_title();
$encoded_url   = rawurlencode( $article_url );
$encoded_title = rawurlencode( $article_title );
$destinations  = array(
	'telegram' => array(
		'label' => __( 'تلگرام', 'khat-farman' ),
		'url'   => add_query_arg( array( 'url' => $encoded_url, 'text' => $encoded_title ), 'https://t.me/share/url' ),
	),
	'twitter-x' => array(
		'label' => __( 'ایکس', 'khat-farman' ),
		'url'   => add_query_arg( array( 'url' => $encoded_url, 'text' => $encoded_title ), 'https://twitter.com/intent/tweet' ),
	),
	'linkedin' => array(
		'label' => __( 'لینکدین', 'khat-farman' ),
		'url'   => add_query_arg( 'url', $encoded_url, 'https://www.linkedin.com/sharing/share-offsite/' ),
	),
	'whatsapp' => array(
		'label' => __( 'واتس‌اپ', 'khat-farman' ),
		'url'   => add_query_arg( 'text', rawurlencode( $article_title . ' ' . $article_url ), 'https://wa.me/' ),
	),
);
?>
<div class="reading-share">
	<button type="button" class="reading-tools__action" data-reading-share aria-expanded="false" aria-controls="kf-share-options">
		<?php kf_solar_icon( 'share-linear' ); ?>
		<span><?php esc_html_e( 'اشتراک‌گذاری', 'khat-farman' ); ?></span>
	</button>
	<div class="reading-share__backdrop" data-share-backdrop hidden></div>
	<section class="reading-share__options" id="kf-share-options" aria-labelledby="kf-share-title" hidden>
		<header class="reading-share__header">
			<h2 id="kf-share-title" tabindex="-1"><?php esc_html_e( 'اشتراک‌گذاری', 'khat-farman' ); ?></h2>
			<button class="icon-btn reading-share__close" type="button" data-share-close aria-label="<?php esc_attr_e( 'بستن اشتراک‌گذاری', 'khat-farman' ); ?>">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
			</button>
		</header>
		<ul class="reading-share__destinations">
			<?php foreach ( $destinations as $icon => $destination ) : ?>
				<li>
					<a href="<?php echo esc_url( $destination['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="reading-share__brand reading-share__brand--<?php echo esc_attr( $icon ); ?>">
							<?php readfile( KHAT_FARMAN_DIR . '/assets/icons/brands/' . $icon . '.svg' ); ?>
						</span>
						<span><?php echo esc_html( $destination['label'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="reading-share__actions">
			<button class="reading-share__copy" type="button" data-share-copy data-copy-label="<?php esc_attr_e( 'کپی پیوند', 'khat-farman' ); ?>" data-copied-label="<?php esc_attr_e( 'پیوند کپی شد', 'khat-farman' ); ?>">
				<?php kf_solar_icon( 'copy-linear' ); ?>
				<svg class="reading-share__check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
				<span data-copy-label-text><?php esc_html_e( 'کپی پیوند', 'khat-farman' ); ?></span>
			</button>
			<button type="button" data-share-native hidden>
				<?php kf_solar_icon( 'share-linear' ); ?>
				<span><?php esc_html_e( 'اشتراک با برنامه‌ها', 'khat-farman' ); ?></span>
			</button>
			<button type="button" data-share-card>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="3" width="12" height="18" rx="2"/><path d="m8.5 15 2.5-3 2 2 2.5-3M10 7h4"/></svg>
				<span><?php esc_html_e( 'پیش‌نمایش کارت استوری', 'khat-farman' ); ?></span>
			</button>
			<span class="screen-reader-text" data-share-feedback role="status"></span>
		</div>
	</section>
</div>

