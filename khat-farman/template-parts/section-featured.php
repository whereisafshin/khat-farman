<?php
/**
 * بخش مقالات ویژه (نوشته‌های سنجاق‌شده یا جدیدترین‌ها).
 *
 * @package KhatFarman
 */

$kf_featured_ids = array();
$kf_featured_max = 6;

$kf_sticky = get_option( 'sticky_posts' );
if ( ! empty( $kf_sticky ) && is_array( $kf_sticky ) ) {
	$kf_sticky_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post__in'            => $kf_sticky,
			'posts_per_page'      => $kf_featured_max,
			'orderby'             => 'post__in',
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	$kf_featured_ids = array_map( 'intval', $kf_sticky_query->posts );
}

if ( count( $kf_featured_ids ) < $kf_featured_max ) {
	$kf_recent = get_posts(
		array(
			'post_type'           => 'post',
			'numberposts'         => $kf_featured_max - count( $kf_featured_ids ),
			'post__not_in'        => $kf_featured_ids,
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	$kf_featured_ids = array_merge( $kf_featured_ids, array_map( 'intval', $kf_recent ) );
}

if ( empty( $kf_featured_ids ) ) {
	return;
}

$kf_featured_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post__in'            => $kf_featured_ids,
		'posts_per_page'      => $kf_featured_max,
		'orderby'             => 'post__in',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

if ( ! $kf_featured_query->have_posts() ) {
	return;
}

$kf_featured_count = (int) $kf_featured_query->post_count;
?>
<section class="section section-featured" aria-labelledby="kf-featured-title">
	<div class="featured-carousel" dir="rtl" data-kf-carousel>
		<div class="section-head">
			<div class="section-tab">
				<h2 id="kf-featured-title"><?php esc_html_e( 'مقالات ویژه', 'khat-farman' ); ?></h2>
			</div>
			<?php if ( $kf_featured_count > 1 ) : ?>
				<div class="featured-carousel__controls">
					<span class="featured-carousel__counter" data-carousel-counter aria-hidden="true">1 / <?php echo esc_html( (string) $kf_featured_count ); ?></span>
					<button type="button" class="carousel-btn" data-carousel-prev aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'khat-farman' ); ?>">
						<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
					</button>
					<button type="button" class="carousel-btn" data-carousel-next aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'khat-farman' ); ?>">
						<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M15.41 16.59 10.83 12l4.58-4.59L14 6l-6 6 6 6z"/></svg>
					</button>
				</div>
			<?php endif; ?>
		</div>
		<div class="featured-carousel__viewport" data-carousel-viewport tabindex="0" role="group" aria-roledescription="<?php esc_attr_e( 'اسلایدر', 'khat-farman' ); ?>" aria-label="<?php esc_attr_e( 'مقالات ویژه', 'khat-farman' ); ?>">
			<div class="featured-carousel__track card-grid" data-carousel-track>
				<?php
				$kf_featured_index = 0;
				while ( $kf_featured_query->have_posts() ) :
					$kf_featured_query->the_post();
					++$kf_featured_index;
					?>
					<div class="featured-carousel__item" data-carousel-item role="group" aria-roledescription="<?php esc_attr_e( 'اسلاید', 'khat-farman' ); ?>" aria-label="<?php echo esc_attr( sprintf( '%1$d از %2$d', $kf_featured_index, $kf_featured_count ) ); ?>">
						<?php get_template_part( 'template-parts/content', 'card' ); ?>
					</div>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</div>
		<?php if ( $kf_featured_count > 1 ) : ?>
			<div class="featured-carousel__dots" data-carousel-dots role="group" aria-label="<?php esc_attr_e( 'انتخاب اسلاید', 'khat-farman' ); ?>"></div>
			<p class="screen-reader-text" data-carousel-status aria-live="polite"></p>
		<?php endif; ?>
	</div>
</section>
