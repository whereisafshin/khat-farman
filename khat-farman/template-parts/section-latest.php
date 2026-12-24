<?php
/**
 * بخش آخرین مقالات.
 *
 * @package KhatFarman
 */

$kf_latest_topics = array(
	'all'            => __( 'همه', 'khat-farman' ),
	'linux-commands' => __( 'لینوکس', 'khat-farman' ),
	'bash'           => __( 'باش', 'khat-farman' ),
	'ubuntu'         => __( 'اوبونتو', 'khat-farman' ),
);

$kf_topic = isset( $_GET['kf_topic'] ) && is_string( $_GET['kf_topic'] )
	? sanitize_key( wp_unslash( $_GET['kf_topic'] ) )
	: 'all';
if ( ! isset( $kf_latest_topics[ $kf_topic ] ) ) {
	$kf_topic = 'all';
}

$kf_latest_args = array(
	'post_type'           => 'post',
	'posts_per_page'      => 8,
	'orderby'             => 'date',
	'order'               => 'DESC',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);
if ( 'all' !== $kf_topic ) {
	$kf_latest_args['category_name'] = $kf_topic;
}

$kf_latest_query = new WP_Query( $kf_latest_args );

if ( 'all' === $kf_topic && ! $kf_latest_query->have_posts() ) {
	return;
}
?>
<section id="kf-latest" class="section section-latest" aria-labelledby="kf-latest-title">
	<div class="section-head">
		<div class="section-tab">
			<h2 id="kf-latest-title"><?php esc_html_e( 'آخرین مقالات', 'khat-farman' ); ?></h2>
		</div>
		<a class="view-all" href="<?php echo esc_url( kf_blog_url() ); ?>"><?php esc_html_e( 'مشاهده همه مقالات', 'khat-farman' ); ?></a>
	</div>
	<nav class="latest-topics" aria-label="<?php esc_attr_e( 'موضوع مقالات اخیر', 'khat-farman' ); ?>">
		<?php foreach ( $kf_latest_topics as $kf_slug => $kf_label ) : ?>
			<?php $kf_topic_url = 'all' === $kf_slug ? home_url( '/' ) : add_query_arg( 'kf_topic', $kf_slug, home_url( '/' ) ); ?>
			<a href="<?php echo esc_url( $kf_topic_url . '#kf-latest' ); ?>"<?php if ( $kf_topic === $kf_slug ) : ?> aria-current="true"<?php endif; ?>><?php echo esc_html( $kf_label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<p class="latest-status screen-reader-text" role="status"
		data-success="<?php esc_attr_e( 'فهرست مقالات به‌روز شد.', 'khat-farman' ); ?>"
		data-error="<?php esc_attr_e( 'بارگذاری مقالات انجام نشد. دوباره تلاش کنید.', 'khat-farman' ); ?>"></p>
	<div class="latest-results" data-latest-results>
		<?php if ( ! $kf_latest_query->have_posts() ) : ?>
			<p class="latest-empty"><?php esc_html_e( 'هنوز مقاله‌ای در این موضوع منتشر نشده است.', 'khat-farman' ); ?></p>
		<?php endif; ?>
		<div class="post-list compact-post-list">
			<?php
			while ( $kf_latest_query->have_posts() ) :
				$kf_latest_query->the_post();
				get_template_part( 'template-parts/content', 'list' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
