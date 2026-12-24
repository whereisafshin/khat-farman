<?php
/**
 * بخش مجموعه‌ها (سری مقالات).
 *
 * @package KhatFarman
 */

if ( ! taxonomy_exists( 'series' ) ) {
	return;
}

$kf_series_terms = get_terms(
	array(
		'taxonomy'   => 'series',
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 3,
		'hide_empty' => true,
	)
);

if ( is_wp_error( $kf_series_terms ) || empty( $kf_series_terms ) ) {
	return;
}

$kf_series_page = kf_series_page_url();
?>
<section class="section section-series" aria-labelledby="kf-series-title">
	<div class="section-head">
		<div class="section-tab">
			<h2 id="kf-series-title"><?php esc_html_e( 'مجموعه‌ها', 'khat-farman' ); ?></h2>
		</div>
		<?php if ( $kf_series_page ) : ?>
			<a class="view-all" href="<?php echo esc_url( $kf_series_page ); ?>"><?php esc_html_e( 'مشاهده همه مجموعه‌ها', 'khat-farman' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="home-series-grid compact-post-list">
		<?php
		foreach ( $kf_series_terms as $kf_term ) {
			get_template_part( 'template-parts/series', 'card', array( 'term' => $kf_term, 'as_row' => true ) );
		}
		?>
	</div>
</section>
