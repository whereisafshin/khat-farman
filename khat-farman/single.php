<?php
/**
 * قالب نمایش یک نوشته.
 *
 * @package KhatFarman
 */

get_header();

while ( have_posts() ) :
	the_post();
	$kf_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
	$kf_outline = kf_article_outline( $kf_content );
	$kf_summary = post_password_required() ? '' : kf_get_excerpt( 38 );
	$kf_series  = kf_get_article_series();
$kf_public  = kf_public_article( get_the_ID() );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'single' ); ?>>
		<div class="container narrow">
			<?php kf_breadcrumbs(); ?>

			<header class="entry-header">
				<?php
				$kf_cats = get_the_category();
				if ( ! empty( $kf_cats ) ) :
					?>
					<div class="entry-cats">
						<a class="chip chip--accent" href="<?php echo esc_url( get_category_link( $kf_cats[0] ) ); ?>"><?php echo esc_html( $kf_cats[0]->name ); ?></a>
						<?php kf_post_badges(); ?>
					</div>
				<?php endif; ?>

				<h1 class="entry-title"><?php the_title(); ?></h1>

				<?php if ( '' !== $kf_summary ) : ?>
					<p class="entry-summary"><?php echo esc_html( $kf_summary ); ?></p>
				<?php endif; ?>

				<div class="entry-meta">
					<span class="post-meta__item"><?php kf_icon_calendar(); ?><?php kf_posted_on(); ?></span>
					<?php kf_reading_duration(); ?>
					<span class="post-meta__item">
						<?php
						echo get_avatar( get_the_author_meta( 'ID' ), 24, '', '', array( 'class' => 'entry-meta__avatar' ) );
						the_author_posts_link();
						?>
					</span>
					<?php if ( $kf_series ) : ?>
						<a class="entry-series-position" href="#kf-series-parts">
							<?php
							printf(
								/* translators: 1: current part number, 2: total parts. */
								esc_html__( 'قسمت %1$s از %2$s', 'khat-farman' ),
								esc_html( number_format_i18n( $kf_series['index'] + 1 ) ),
								esc_html( number_format_i18n( count( $kf_series['posts'] ) ) )
							);
							?>
						</a>
					<?php endif; ?>
				</div>
			</header>

			<div class="reading-tools" data-reading-tools data-article-url="<?php echo esc_url( get_permalink() ); ?>"
				data-capture="<?php echo esc_url( KHAT_FARMAN_URI . '/assets/vendor/html2canvas/html2canvas.min.js' ); ?>" data-site="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" data-post="<?php the_ID(); ?>" data-endpoint="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
				data-login="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"
				data-view-nonce="<?php echo esc_attr( $kf_public && get_option( 'kf_views_started' ) ? wp_create_nonce( 'kf_view_' . get_the_ID() ) : '' ); ?>"
				data-nonce="<?php echo esc_attr( is_user_logged_in() ? wp_create_nonce( 'kf_article_reaction' ) : '' ); ?>" hidden>
				<div class="reading-tools__panel">
					<div class="reading-tools__actions" role="group" aria-label="<?php esc_attr_e( 'ابزارهای مطالعه', 'khat-farman' ); ?>">
						<?php if ( ! post_password_required() && ( comments_open() || get_comments_number() ) ) : ?>
							<a href="#comments" class="reading-tools__action">
								<?php kf_solar_icon( 'chat-round-dots-linear' ); ?>
								<span><?php esc_html_e( 'دیدگاه‌ها', 'khat-farman' ); ?></span>
								<span><?php echo esc_html( number_format_i18n( get_comments_number() ) ); ?></span>
							</a>
						<?php endif; ?>
						<?php if ( $kf_public ) : ?>
							<button type="button" class="reading-tools__action" data-reading-toggle="like" aria-pressed="<?php echo kf_activity_has( get_current_user_id(), 'like', get_the_ID() ) ? 'true' : 'false'; ?>">
								<?php kf_solar_icon( 'heart-linear' ); kf_solar_icon( 'heart-bold' ); ?>
								<span><?php esc_html_e( 'پسندیدن', 'khat-farman' ); ?></span>
								<span data-like-count><?php echo esc_html( number_format_i18n( kf_like_count( get_the_ID() ) ) ); ?></span>
							</button>
							<button type="button" class="reading-tools__action" data-reading-toggle="bookmark" aria-pressed="<?php echo kf_activity_has( get_current_user_id(), 'bookmark', get_the_ID() ) ? 'true' : 'false'; ?>">
								<?php kf_solar_icon( 'bookmark-linear' ); kf_solar_icon( 'bookmark-bold' ); ?>
								<span><?php esc_html_e( 'ذخیره', 'khat-farman' ); ?></span>
							</button>
						<?php endif; ?>
						<?php
						if ( $kf_public ) {
							get_template_part( 'template-parts/article-share' );
						}
						?>
					</div>
					<div class="reading-tools__progress">
						<progress max="100" value="0" aria-label="<?php esc_attr_e( 'پیشرفت مطالعه', 'khat-farman' ); ?>"></progress>
						<span dir="ltr" aria-hidden="true">0%</span>
					</div>
					<p class="reading-tools__status screen-reader-text" role="status"></p>
				</div>
			</div>

			<?php if ( $kf_public ) : ?>
				<dialog class="kf-story" data-story-dialog aria-labelledby="kf-story-title">
					<h2 id="kf-story-title"><?php esc_html_e( 'کارت استوری مقاله', 'khat-farman' ); ?></h2>
					<img alt="<?php esc_attr_e( 'پیش‌نمایش کارت استوری', 'khat-farman' ); ?>" width="1080" height="1920">
					<div class="kf-story__actions">
						<a class="btn btn--primary" data-story-download download="khat-farman-story.png"><?php esc_html_e( 'دریافت تصویر', 'khat-farman' ); ?></a>
						<button type="button" class="btn" data-story-send hidden><?php esc_html_e( 'اشتراک تصویر', 'khat-farman' ); ?></button>
						<form method="dialog"><button type="submit" class="btn"><?php esc_html_e( 'بستن', 'khat-farman' ); ?></button></form>
					</div>
					<p data-story-status role="status"></p>
				</dialog>
			<?php endif; ?>

			<div class="entry-reading">
				<?php if ( count( $kf_outline['headings'] ) >= 2 ) : ?>
					<details class="entry-toc">
						<summary><?php esc_html_e( 'فهرست مطالب', 'khat-farman' ); ?></summary>
						<nav aria-label="<?php esc_attr_e( 'بخش‌های مقاله', 'khat-farman' ); ?>">
							<ul>
								<?php foreach ( $kf_outline['headings'] as $kf_heading ) : ?>
									<li<?php if ( 'H3' === $kf_heading['tag'] ) : ?> class="entry-toc__subheading"<?php endif; ?>>
										<a href="#<?php echo esc_attr( rawurlencode( $kf_heading['id'] ) ); ?>"><?php echo wp_kses( kf_toc_label( $kf_heading['title'] ), array( 'bdi' => array( 'dir' => true ) ) ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						</nav>
					</details>
				<?php endif; ?>

				<div class="entry-reading__body">
					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="entry-media">
							<?php the_post_thumbnail( 'kf-featured', array( 'class' => 'entry-media__img' ) ); ?>
						</figure>
					<?php endif; ?>

					<div class="entry-content">
						<?php
						echo $kf_outline['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already filtered through the_content.
						wp_link_pages(
							array(
								'before' => '<div class="page-links">' . esc_html__( 'صفحه‌ها:', 'khat-farman' ),
								'after'  => '</div>',
							)
						);
						?>
					</div>
				</div>
			</div>

			<?php the_tags( '<div class="entry-tags"><span class="entry-tags__label">' . esc_html__( 'برچسب‌ها:', 'khat-farman' ) . '</span>', '', '</div>' ); ?>

			<?php if ( $kf_series ) : ?>
				<?php kf_series_box( $kf_series ); ?>
			<?php endif; ?>

			<?php if ( get_the_author_meta( 'description' ) ) : ?>
				<div class="author-box">
					<?php echo get_avatar( get_the_author_meta( 'ID' ), 56, '', '', array( 'class' => 'author-box__avatar' ) ); ?>
					<div class="author-box__body">
						<p class="author-box__eyebrow"><?php esc_html_e( 'نویسنده', 'khat-farman' ); ?></p>
						<h2 class="author-box__name"><?php the_author(); ?></h2>
						<p class="author-box__bio"><?php echo esc_html( get_the_author_meta( 'description' ) ); ?></p>
					</div>
				</div>
			<?php endif; ?>

			<?php
			$kf_prev = $kf_series ? ( $kf_series['posts'][ $kf_series['index'] - 1 ] ?? null ) : get_previous_post();
			$kf_next = $kf_series ? ( $kf_series['posts'][ $kf_series['index'] + 1 ] ?? null ) : get_next_post();
			if ( $kf_prev || $kf_next ) :
				?>
				<nav class="post-nav" aria-label="<?php echo $kf_series ? esc_attr__( 'پیمایش قسمت‌های مجموعه', 'khat-farman' ) : esc_attr__( 'پیمایش نوشته‌ها', 'khat-farman' ); ?>">
					<?php if ( $kf_prev ) : ?>
						<a class="post-nav__item" href="<?php echo esc_url( get_permalink( $kf_prev ) ); ?>">
							<span class="post-nav__label"><?php echo $kf_series ? esc_html__( 'قسمت قبلی', 'khat-farman' ) : esc_html__( 'مقالهٔ قبلی', 'khat-farman' ); ?></span>
							<span class="post-nav__title"><?php echo esc_html( get_the_title( $kf_prev ) ); ?></span>
						</a>
					<?php endif; ?>
					<?php if ( $kf_next ) : ?>
						<a class="post-nav__item post-nav__item--next" href="<?php echo esc_url( get_permalink( $kf_next ) ); ?>">
							<span class="post-nav__label"><?php echo $kf_series ? esc_html__( 'قسمت بعدی', 'khat-farman' ) : esc_html__( 'مقالهٔ بعدی', 'khat-farman' ); ?></span>
							<span class="post-nav__title"><?php echo esc_html( get_the_title( $kf_next ) ); ?></span>
						</a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
