<?php
/**
 * قالب نتایج جستجو.
 *
 * @package KhatFarman
 */

get_header();

global $wp_query;
$kf_total = (int) $wp_query->found_posts;
?>
<header class="page-head">
	<div class="container">
		<?php kf_breadcrumbs(); ?>
		<h1 class="page-head__title">
			<?php
			printf(
				/* translators: %s: search term */
				esc_html__( 'نتایج جستجو برای: «%s»', 'khat-farman' ),
				esc_html( get_search_query() )
			);
			?>
		</h1>
		<p class="page-head__desc">
			<?php
			printf(
				/* translators: %s: number of results */
				esc_html__( '%s مقاله پیدا شد.', 'khat-farman' ),
				esc_html( number_format_i18n( $kf_total ) )
			);
			?>
		</p>
	</div>
</header>

<div class="container archive-content">
	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'list' );
			endwhile;
			?>
		</div>
		<?php kf_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>
<?php
get_footer();
