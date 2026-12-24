<?php
/**
 * کارت مجموعه.
 *
 * @package KhatFarman
 */

$kf_term = isset( $args['term'] ) ? $args['term'] : null;
if ( ! $kf_term || is_wp_error( $kf_term ) ) {
	return;
}

$kf_latest       = get_posts(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 1,
		'orderby'             => 'date',
		'order'               => 'DESC',
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'series',
				'field'    => 'term_id',
				'terms'    => $kf_term->term_id,
			),
		),
	)
);
$kf_latest_id    = ! empty( $kf_latest ) ? (int) $kf_latest[0] : 0;
$kf_description  = wp_strip_all_tags( term_description( $kf_term ) );
$kf_link         = get_term_link( $kf_term );
$kf_as_row       = ! empty( $args['as_row'] );
if ( is_wp_error( $kf_link ) ) {
	return;
}
?>
<article class="<?php echo $kf_as_row ? 'post-row' : 'series-card'; ?>">
	<?php if ( $kf_as_row ) : ?>
		<div class="post-row__media" aria-hidden="true">
			<?php kf_post_thumbnail( 'kf-list-thumb', array( 'alt' => '' ), $kf_latest_id ); ?>
		</div>
		<div class="post-row__content">
	<?php endif; ?>
	<div class="post-meta">
		<span class="post-meta__item">
			<?php kf_icon_calendar(); ?>
			<?php if ( $kf_latest_id ) : ?>
				<?php kf_posted_on( $kf_latest_id ); ?>
			<?php else : ?>
				<span><?php echo esc_html__( 'بدون تاریخ', 'khat-farman' ); ?></span>
			<?php endif; ?>
		</span>
		<span class="post-meta__item"><?php echo esc_html( sprintf( '%s قسمت', number_format_i18n( $kf_term->count ) ) ); ?></span>
	</div>
	<h3 class="<?php echo $kf_as_row ? 'post-row__title' : 'series-card__title'; ?>">
		<a href="<?php echo esc_url( $kf_link ); ?>"><?php echo esc_html( $kf_term->name ); ?></a>
	</h3>
	<?php if ( $kf_description ) : ?>
		<p class="<?php echo $kf_as_row ? 'post-row__excerpt' : 'series-card__desc'; ?>"><?php echo esc_html( wp_trim_words( $kf_description, 24, '…' ) ); ?></p>
	<?php endif; ?>
	<?php if ( $kf_as_row ) : ?>
		</div>
	<?php else : ?>
		<a class="link-more" href="<?php echo esc_url( $kf_link ); ?>">
			<?php esc_html_e( 'شروع مجموعه', 'khat-farman' ); ?>
			<?php kf_icon_arrow(); ?>
		</a>
	<?php endif; ?>
</article>
