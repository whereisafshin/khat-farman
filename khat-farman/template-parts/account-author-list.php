<?php
/**
 * Published articles by the signed-in author.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;
$metrics = kf_author_metrics( $args['items'] );
$labels = kf_author_metrics_labels();
$hide_views = ! get_option( 'kf_views_started' );
if ( $hide_views ) {
	unset( $labels['views'] );
}
if ( '1' !== get_option( 'kf_activity_schema' ) ) {
	unset( $labels['likes'], $labels['saves'] );
}
?>
<ul class="kf-author-grid">
	<?php foreach ( $args['items'] as $article ) : ?>
		<?php
		$id = $article->ID;
		if ( ! isset( $metrics[ $id ] ) || 'publish' !== $article->post_status ) {
			continue;
		}
		$title = get_the_title( $id ) ?: __( 'بدون عنوان', 'khat-farman' );
		$category = get_the_category( $id );
		$edit_url = current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id, 'raw' ) : '';
		?>
		<li class="kf-author-card kf-account__row<?php if ( $id === $args['featured'] ) { echo ' kf-author-card--featured'; } ?>">
			<div class="kf-author-card__media" aria-hidden="true">
				<?php if ( has_post_thumbnail( $id ) ) : ?>
					<?php echo get_the_post_thumbnail( $id, 'kf-card', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
				<?php else : ?>
					<?php kf_solar_icon( 'copy-linear' ); ?>
				<?php endif; ?>
			</div>
			<div class="kf-author-card__body">
				<div class="kf-account__row-meta">
					<span class="kf-account__badge"><?php esc_html_e( 'منتشرشده', 'khat-farman' ); ?></span>
					<?php if ( $id === $args['featured'] ) : ?><span class="kf-account__badge kf-author-card__top"><?php esc_html_e( 'پربازدیدترین', 'khat-farman' ); ?></span><?php endif; ?>
					<?php if ( $category ) : ?><span><?php echo esc_html( $category[0]->name ); ?></span><?php endif; ?>
				</div>
				<h3><a class="kf-account__row-title" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( $title ); ?></a></h3>
				<div class="kf-account__row-meta">
					<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $id ) ); ?>"><bdi dir="auto"><?php echo esc_html( get_the_date( '', $id ) ); ?></bdi></time>
					<span><?php printf( esc_html__( '%s دقیقه مطالعه', 'khat-farman' ), esc_html( number_format_i18n( kf_get_reading_time( $id ) ) ) ); ?></span>
				</div>
				<ul class="kf-author-metrics">
					<?php foreach ( $labels as $key => $label ) : ?>
						<li><?php printf( esc_html__( '%1$s %2$s', 'khat-farman' ), esc_html( number_format_i18n( $metrics[ $id ][ $key ] ) ), esc_html( $label ) ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $edit_url ) : ?>
					<a class="kf-account__button" href="<?php echo esc_url( $edit_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'ویرایش %s', 'khat-farman' ), $title ) ); ?>"><?php esc_html_e( 'ویرایش', 'khat-farman' ); ?></a>
				<?php endif; ?>
			</div>
		</li>
	<?php endforeach; ?>
</ul>

