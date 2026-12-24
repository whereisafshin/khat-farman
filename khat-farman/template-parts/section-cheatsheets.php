<?php
/**
 * بخش برگه‌های تقلب (Cheatsheets).
 *
 * @package KhatFarman
 */

$kf_cs_slug = kf_mod( 'kf_cheatsheet_category' );
if ( ! $kf_cs_slug ) {
	return;
}
$kf_cs_cat = get_category_by_slug( $kf_cs_slug );
if ( ! $kf_cs_cat || ! $kf_cs_cat->count ) {
	return;
}

$kf_cs_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'cat'                 => (int) $kf_cs_cat->term_id,
		'posts_per_page'      => 4,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

if ( ! $kf_cs_query->have_posts() ) {
	return;
}
?>
<section class="section section-cheatsheets" aria-labelledby="kf-cheatsheets-title">
	<div class="section-head">
		<div class="section-tab">
			<h2 id="kf-cheatsheets-title"><?php esc_html_e( 'برگه‌های تقلب', 'khat-farman' ); ?></h2>
		</div>
		<a class="view-all" href="<?php echo esc_url( get_category_link( $kf_cs_cat ) ); ?>"><?php esc_html_e( 'مشاهده همه برگه‌های تقلب', 'khat-farman' ); ?></a>
	</div>
	<div class="home-reference-grid compact-post-list">
		<?php
		while ( $kf_cs_query->have_posts() ) :
			$kf_cs_query->the_post();
			get_template_part( 'template-parts/content', 'list' );
		endwhile;
		wp_reset_postdata();
		?>
	</div>
</section>
