<?php
/**
 * توابع کمکی قالب.
 *
 * @package KhatFarman
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collect the article headings and give unanchored headings stable fragment IDs.
 *
 * @param string $html Filtered article content.
 * @return array{html: string, headings: array}
 */
function kf_article_outline( $html ) {
	$result = array( 'html' => $html, 'headings' => array() );
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) || ! method_exists( 'WP_HTML_Tag_Processor', 'next_token' ) ) {
		return $result;
	}

	$ids  = array();
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		$id = $tags->get_attribute( 'id' );
		if ( is_string( $id ) && '' !== $id ) {
			$ids[ $id ] = true;
		}
	}

	$tags    = new WP_HTML_Tag_Processor( $html );
	$heading = null;
	$index   = 0;
	while ( $tags->next_token() ) {
		$tag = $tags->get_tag();
		if ( 'H2' === $tag || 'H3' === $tag ) {
			if ( $tags->is_tag_closer() ) {
				if ( $heading && $heading['tag'] === $tag && '' !== trim( $heading['title'] ) ) {
					$heading['title']     = trim( $heading['title'] );
					$result['headings'][] = $heading;
				}
				$heading = null;
				continue;
			}

			++$index;
			$id = $tags->get_attribute( 'id' );
			if ( ! is_string( $id ) || '' === $id ) {
				$base = 'kf-article-section-' . $index;
				$id   = $base;
				for ( $suffix = 2; isset( $ids[ $id ] ); ++$suffix ) {
					$id = $base . '-' . $suffix;
				}
				$tags->set_attribute( 'id', $id );
				$ids[ $id ] = true;
			}
			if ( null === $tags->get_attribute( 'tabindex' ) ) {
				$tags->set_attribute( 'tabindex', '-1' );
			}
			$heading = array( 'tag' => $tag, 'id' => $id, 'title' => '' );
		} elseif ( $heading && '#text' === $tags->get_token_type() ) {
			$heading['title'] .= $tags->get_modifiable_text();
		} elseif ( $heading && 'BR' === $tag ) {
			$heading['title'] .= ' ';
		}
	}

	$result['html'] = $tags->get_updated_html();
	return $result;
}

/**
 * زمان تقریبی مطالعه بر حسب دقیقه.
 *
 * @param int|null $post_id شناسه نوشته.
 * @return int
 */
function kf_get_reading_time( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return 1;
	}
	$text  = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$words = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$count = is_array( $words ) ? count( $words ) : 0;
	return max( 1, (int) ceil( $count / 200 ) );
}

/**
 * نمایش زمان مطالعه به حروف/اعداد محلی.
 *
 * @param int|null $post_id شناسه نوشته.
 */
function kf_reading_time( $post_id = null ) {
	$minutes = kf_get_reading_time( $post_id );
	printf(
		/* translators: %s: number of minutes */
		esc_html__( '%s دقیقه مطالعه', 'khat-farman' ),
		esc_html( number_format_i18n( $minutes ) )
	);
}

/**
 * تاریخ انتشار با تگ time.
 *
 * @param int|null $post_id شناسه نوشته.
 */
function kf_posted_on( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}
	printf(
		'<time class="entry-date" datetime="%1$s"><bdi dir="auto">%2$s</bdi></time>',
		esc_attr( get_the_date( DATE_W3C, $post ) ),
		esc_html( get_the_date( '', $post ) )
	);
}

/**
 * آیکون ساعت (SVG درون‌خطی).
 */
function kf_icon_clock() {
	echo '<svg class="icon icon--clock" aria-hidden="true" focusable="false" viewBox="0 0 22 22" width="13" height="13"><path fill="currentColor" d="M11 22A11 11 0 1 1 22 11 11 11 0 0 1 11 22zM11 2a9 9 0 1 0 9 9A9 9 0 0 0 11 2z"/><path fill="currentColor" d="M15 14a.93.93 0 0 1-.45-.11l-4-2A1 1 0 0 1 10 11V5a1 1 0 0 1 2 0v5.38l3.45 1.73a1 1 0 0 1 .44 1.34A1 1 0 0 1 15 14z"/></svg>';
}

/**
 * آیکون تقویم.
 */
function kf_icon_calendar() {
	echo '<svg class="icon icon--calendar" aria-hidden="true" viewBox="0 0 24 24" width="14" height="14"><path fill="currentColor" d="M7 2a1 1 0 0 1 1 1v1h8V3a1 1 0 1 1 2 0v1h1a3 3 0 0 1 3 3v11a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h1V3a1 1 0 0 1 1-1zM4 10v8a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-8H4zm4 3a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm4 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm4 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>';
}

/**
 * آیکون ذره‌بین.
 */
function kf_icon_search( $size = 18 ) {
	printf(
		'<svg class="icon icon--search" aria-hidden="true" viewBox="0 0 24 24" width="%1$d" height="%1$d"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14z"/></svg>',
		(int) $size
	);
}

/**
 * آیکون فلش (برای لینک‌ها) - در RTL به صورت خودکار برمی‌گردد.
 */
function kf_icon_arrow() {
	echo '<svg class="icon icon--arrow" aria-hidden="true" viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M8.59 16.59 13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>';
}

/**
 * برچسب‌های «جدید» و «مجموعه» برای یک نوشته.
 *
 * @param int|null $post_id شناسه نوشته.
 */
function kf_post_badges( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return;
	}

	$is_new = ( time() - (int) get_post_time( 'U', true, $post ) ) < 14 * DAY_IN_SECONDS;
	$series = get_the_terms( $post, 'series' );

	if ( $is_new ) {
		echo '<span class="badge badge--new">' . esc_html__( 'جدید', 'khat-farman' ) . '</span>';
	}
	if ( ! empty( $series ) && ! is_wp_error( $series ) ) {
		echo '<span class="badge badge--series">' . esc_html__( 'مجموعه', 'khat-farman' ) . '</span>';
	}
}

/**
 * ردیف اطلاعات نوشته: تاریخ • زمان مطالعه • برچسب‌ها.
 *
 * @param bool $show_badges نمایش برچسب جدید/مجموعه.
 */
function kf_post_meta( $show_badges = false ) {
	echo '<div class="post-meta">';
	kf_posted_on();
	kf_reading_duration();
	if ( $show_badges ) {
		kf_post_badges();
	}
	echo '</div>';
}

/**
 * Keep the clock and its localized reading duration in one bidi-isolated group.
 */
function kf_reading_duration( $post_id = null ) {
	echo '<span class="post-meta__item post-meta__duration" dir="rtl">';
	kf_icon_clock();
	echo '<span>';
	kf_reading_time( $post_id );
	echo '</span></span>';
}

/**
 * بازه‌ای از متن برای خلاصه.
 *
 * @param int $words تعداد کلمات.
 * @return string
 */
function kf_get_excerpt( $words = 26 ) {
	$text = get_the_excerpt();
	$text = wp_strip_all_tags( $text );
	return wp_trim_words( $text, (int) $words, '…' );
}

/**
 * تصویر شاخص نوشته با جایگزین گرافیکی.
 *
 * @param string $size اندازه تصویر.
 * @param array  $attr ویژگی‌های اضافه.
 * @param int|null $post_id شناسه نوشته.
 */
function kf_post_thumbnail( $size = 'kf-card', $attr = array(), $post_id = null ) {
	$post_id = null === $post_id ? get_the_ID() : $post_id;
	if ( $post_id && has_post_thumbnail( $post_id ) ) {
		$defaults = array(
			'class'   => 'post-thumb',
			'loading' => 'lazy',
			'alt'     => the_title_attribute( array( 'echo' => false, 'post' => $post_id ) ),
		);
		$attrs    = wp_parse_args( $attr, $defaults );
		echo get_the_post_thumbnail( $post_id, $size, $attrs );
		return;
	}
	?>
	<span class="post-thumb post-thumb--fallback" aria-hidden="true">
		<svg viewBox="0 0 32 32" width="46" height="46"><rect x="2" y="4" width="28" height="24" rx="6" fill="currentColor" opacity=".16"/><path d="M9 12l5 4-5 4M16.5 21H23" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>
	</span>
	<?php
}

/**
 * پیوند فهرست نوشته‌ها (صفحه مقالات یا آرشیو اصلی).
 *
 * @return string
 */
function kf_blog_url() {
	$page_for_posts = (int) get_option( 'page_for_posts' );
	if ( $page_for_posts && 'publish' === get_post_status( $page_for_posts ) ) {
		$url = get_permalink( $page_for_posts );
		if ( $url ) {
			return $url;
		}
	}
	return home_url( '/' );
}

/**
 * پیوند صفحه مجموعه‌ها.
 *
 * @return string
 */
function kf_series_page_url() {
	$page = get_page_by_path( 'series' );
	if ( $page && 'publish' === $page->post_status ) {
		return get_permalink( $page );
	}
	return '';
}

/**
 * نشان تجاری سایت (لوگو یا نام قالب).
 */
function kf_site_branding() {
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	$name = get_bloginfo( 'name' );
	if ( ! $name ) {
		$name = __( 'خط فرمان', 'khat-farman' );
	}
	?>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( $name ); ?>">
		<svg class="brand__icon" aria-hidden="true" viewBox="0 0 32 32" width="32" height="32"><rect x="2" y="4" width="28" height="24" rx="6" fill="currentColor" opacity=".14"/><path d="M9 12l5 4-5 4M16.5 21H23" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>
		<span class="brand__name"><?php echo esc_html( $name ); ?></span>
	</a>
	<?php
}

/**
 * منوی جایگزین زمانی که هیچ منویی انتخاب نشده است.
 */
function kf_menu_fallback() {
	echo '<ul class="nav-menu">';
	printf(
		'<li class="menu-item"><a href="%1$s">%2$s</a></li>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'خانه', 'khat-farman' )
	);
	$cats = get_categories(
		array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 4,
			'hide_empty' => true,
		)
	);
	foreach ( $cats as $cat ) {
		printf(
			'<li class="menu-item"><a href="%1$s">%2$s</a></li>',
			esc_url( get_category_link( $cat ) ),
			esc_html( $cat->name )
		);
	}
	$series_page = kf_series_page_url();
	if ( $series_page ) {
		printf(
			'<li class="menu-item"><a href="%1$s">%2$s</a></li>',
			esc_url( $series_page ),
			esc_html__( 'مجموعه‌ها', 'khat-farman' )
		);
	}
	echo '</ul>';
}

/**
 * مسیر راهنما (Breadcrumb).
 */
function kf_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	echo '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'مسیر صفحه', 'khat-farman' ) . '">';
	printf(
		'<a href="%1$s">%2$s</a>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'خانه', 'khat-farman' )
	);

	$sep = '<span class="breadcrumbs__sep" aria-hidden="true">/</span>';

	if ( is_singular( 'post' ) ) {
		$cats = get_the_category();
		if ( ! empty( $cats ) ) {
			echo $sep . '<a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_page() ) {
		$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
		foreach ( $ancestors as $ancestor ) {
			echo $sep . '<a href="' . esc_url( get_permalink( $ancestor ) ) . '">' . esc_html( get_the_title( $ancestor ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_category() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( single_cat_title( '', false ) ) . '</span>';
	} elseif ( is_tag() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( single_tag_title( '', false ) ) . '</span>';
	} elseif ( is_tax() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( single_term_title( '', false ) ) . '</span>';
	} elseif ( is_search() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html__( 'جستجو', 'khat-farman' ) . '</span>';
	} elseif ( is_404() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html__( 'یافت نشد', 'khat-farman' ) . '</span>';
	} elseif ( is_home() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html__( 'مقالات', 'khat-farman' ) . '</span>';
	} elseif ( is_archive() ) {
		echo $sep . '<span class="breadcrumbs__current" aria-current="page">' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</span>';
	}

	echo '</nav>';
}

/**
 * عنوان و توضیح صفحه‌های آرشیو.
 */
function kf_archive_header() {
	$title = '';
	$desc  = '';

	if ( is_category() ) {
		$title = single_cat_title( '', false );
		$desc  = category_description();
	} elseif ( is_tag() ) {
		$title = single_tag_title( '', false );
		$desc  = tag_description();
	} elseif ( is_tax() ) {
		$title = single_term_title( '', false );
		$desc  = term_description();
	} elseif ( is_home() ) {
		$page_for_posts = (int) get_option( 'page_for_posts' );
		$title          = $page_for_posts && 'publish' === get_post_status( $page_for_posts ) ? get_the_title( $page_for_posts ) : __( 'مقالات', 'khat-farman' );
		if ( $page_for_posts && 'publish' === get_post_status( $page_for_posts ) ) {
			$desc = get_the_excerpt( $page_for_posts );
		}
	} elseif ( is_author() ) {
		$title = get_the_author();
	} elseif ( is_archive() ) {
		$title = wp_strip_all_tags( get_the_archive_title() );
	}
	?>
	<header class="page-head">
		<div class="container">
			<?php kf_breadcrumbs(); ?>
			<h1 class="page-head__title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $desc ) : ?>
				<div class="page-head__desc"><?php echo wp_kses_post( wp_strip_all_tags( $desc ) ); ?></div>
			<?php endif; ?>
		</div>
	</header>
	<?php
}

/**
 * صفحه‌بندی.
 */
function kf_pagination() {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => esc_html__( 'قبلی', 'khat-farman' ),
			'next_text'          => esc_html__( 'بعدی', 'khat-farman' ),
			'screen_reader_text' => __( 'پیمایش نوشته‌ها', 'khat-farman' ),
			'class'              => 'pagination',
		)
	);
}

/**
 * Ordered series membership for the article header, index and navigation.
 *
 * @param int|null $post_id شناسه نوشته.
 * @return array|null
 */
function kf_get_article_series( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return null;
	}
	$terms = get_the_terms( $post, 'series' );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}
	$term = $terms[0];
	$list = get_posts(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => -1,
			'orderby'             => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'series',
					'field'    => 'term_id',
					'terms'    => $term->term_id,
				),
			),
		)
	);
	$index = array_search( (int) $post->ID, array_map( 'intval', wp_list_pluck( $list, 'ID' ) ), true );
	if ( false === $index ) {
		return null;
	}
	return array( 'term' => $term, 'posts' => $list, 'index' => $index );
}

/**
 * جعبه مجموعه در برگه نوشته.
 *
 * @param array $series ترتیب قسمت‌های مجموعه.
 */
function kf_series_box( $series ) {
	$term       = $series['term'];
	$list       = $series['posts'];
	$heading_id = wp_unique_id( 'kf-series-heading-' );
	$series_url = get_term_link( $term );
	?>
	<aside id="kf-series-parts" class="series-box" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<div class="series-box__header">
			<div>
				<p class="series-box__eyebrow"><?php esc_html_e( 'مجموعهٔ آموزشی', 'khat-farman' ); ?></p>
				<h2 id="<?php echo esc_attr( $heading_id ); ?>" class="series-box__title"><?php echo esc_html( $term->name ); ?></h2>
				<span class="series-box__count"><?php echo esc_html( sprintf( '%s قسمت', number_format_i18n( count( $list ) ) ) ); ?></span>
			</div>
			<?php if ( ! is_wp_error( $series_url ) ) : ?>
				<a class="series-box__all" href="<?php echo esc_url( $series_url ); ?>"><?php esc_html_e( 'همهٔ قسمت‌ها', 'khat-farman' ); ?> <?php kf_icon_arrow(); ?></a>
			<?php endif; ?>
		</div>
		<ol class="series-box__list" role="list">
			<?php foreach ( $list as $index => $item ) : ?>
				<li>
					<?php if ( $index === $series['index'] ) : ?>
						<span class="series-box__row series-box__current" aria-current="page">
							<bdi class="series-box__part-title"><?php echo esc_html( get_the_title( $item ) ); ?></bdi>
							<span class="series-box__current-label"><?php esc_html_e( 'در حال مطالعه', 'khat-farman' ); ?></span>
						</span>
					<?php else : ?>
						<a class="series-box__row" href="<?php echo esc_url( get_permalink( $item ) ); ?>">
							<bdi class="series-box__part-title"><?php echo esc_html( get_the_title( $item ) ); ?></bdi>
							<?php kf_icon_arrow(); ?>
						</a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</aside>
	<?php
}
function kf_toc_label( $title ) {
	return preg_replace( '/(?<![\p{L}\p{N}])(?:[A-Za-z][A-Za-z0-9_-]*[ \t]+)?(-{1,2}[A-Za-z0-9][A-Za-z0-9_-]*)/u', '<bdi dir="ltr">$0</bdi>', esc_html( $title ) );
}

function kf_solar_icon( $name ) {
	$allowed = array(
		'heart-linear', 'heart-bold', 'bookmark-linear', 'bookmark-bold',
		'chat-round-dots-linear', 'share-linear', 'bell-linear', 'copy-linear',
		'user-rounded-linear', 'moon-linear', 'sun-linear', 'hamburger-menu-linear', 'arrow-up-linear',
	);
	if ( in_array( $name, $allowed, true ) ) {
		readfile( KHAT_FARMAN_DIR . '/assets/icons/' . $name . '.svg' );
	}
}
