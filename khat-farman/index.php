<?php
/**
 * قالب پیش‌فرض (آرشیوها و حالت‌های جایگزین).
 *
 * @package KhatFarman
 */

get_header();

if ( is_home() || is_archive() ) {
	kf_archive_header();
}
?>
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
