<?php
/**
 * قالب برگه‌ها.
 *
 * @package KhatFarman
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'page' ); ?>>
		<header class="page-head">
			<div class="container">
				<?php kf_breadcrumbs(); ?>
				<h1 class="page-head__title"><?php the_title(); ?></h1>
			</div>
		</header>
		<div class="container narrow page-content">
			<div class="entry-content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<div class="page-links">' . esc_html__( 'صفحه‌ها:', 'khat-farman' ),
						'after'  => '</div>',
					)
				);
				?>
			</div>
		</div>
	</article>
	<?php
	if ( comments_open() || get_comments_number() ) {
		echo '<div class="container narrow">';
		comments_template();
		echo '</div>';
	}
endwhile;

get_footer();
