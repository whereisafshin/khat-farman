<?php
/**
 * Template Name: مجموعه‌ها
 * Description: فهرست تمام مجموعه‌های مقالات.
 *
 * @package KhatFarman
 */

get_header();

$kf_terms = taxonomy_exists( 'series' )
	? get_terms(
		array(
			'taxonomy'   => 'series',
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
		)
	)
	: array();
?>
<header class="page-head">
	<div class="container">
		<?php kf_breadcrumbs(); ?>
		<h1 class="page-head__title"><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p class="page-head__desc"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</div>
</header>

<div class="container page-content">
	<?php
	while ( have_posts() ) :
		the_post();
		if ( trim( get_the_content() ) ) :
			?>
			<div class="entry-content page-series-intro"><?php the_content(); ?></div>
			<?php
		endif;
	endwhile;
	?>

	<?php if ( ! is_wp_error( $kf_terms ) && ! empty( $kf_terms ) ) : ?>
		<div class="series-grid">
			<?php
			foreach ( $kf_terms as $kf_term ) {
				get_template_part( 'template-parts/series', 'card', array( 'term' => $kf_term ) );
			}
			?>
		</div>
	<?php else : ?>
		<div class="empty-state">
			<h2 class="empty-state__title"><?php esc_html_e( 'هنوز مجموعه‌ای منتشر نشده', 'khat-farman' ); ?></h2>
			<p class="empty-state__text"><?php esc_html_e( 'به‌زودی مجموعه‌های آموزشی در این صفحه قرار می‌گیرند.', 'khat-farman' ); ?></p>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
