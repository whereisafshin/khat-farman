<?php
/**
 * قالب صفحه ۴۰۴.
 *
 * @package KhatFarman
 */

get_header();
?>
<section class="not-found">
	<div class="container narrow">
		<?php kf_breadcrumbs(); ?>
		<div class="not-found__box">
			<p class="not-found__code" aria-hidden="true">404</p>
			<h1 class="not-found__title"><?php esc_html_e( 'صفحه‌ای که دنبال آن بودید پیدا نشد', 'khat-farman' ); ?></h1>
			<p class="not-found__text"><?php esc_html_e( 'ممکن است نشانی تغییر کرده یا صفحه حذف شده باشد. عبارت مورد نظر خود را جستجو کنید.', 'khat-farman' ); ?></p>
			<?php get_search_form(); ?>
		</div>

		<?php
		$kf_recent = new WP_Query(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => 4,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( $kf_recent->have_posts() ) :
			?>
			<div class="not-found__recent">
				<h2 class="section-tab__inline"><?php esc_html_e( 'آخرین مقالات', 'khat-farman' ); ?></h2>
				<div class="post-list">
					<?php
					while ( $kf_recent->have_posts() ) :
						$kf_recent->the_post();
						get_template_part( 'template-parts/content', 'list' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
