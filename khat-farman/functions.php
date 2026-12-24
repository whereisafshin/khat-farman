<?php
/**
 * قالب خط فرمان - فایل توابع اصلی
 *
 * @package KhatFarman
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KHAT_FARMAN_VERSION', '1.0.0' );
define( 'KHAT_FARMAN_DIR', get_template_directory() );
define( 'KHAT_FARMAN_URI', get_template_directory_uri() );

require_once KHAT_FARMAN_DIR . '/inc/template-tags.php';
require_once KHAT_FARMAN_DIR . '/inc/customizer.php';
require_once KHAT_FARMAN_DIR . '/inc/ajax-search.php';
require_once KHAT_FARMAN_DIR . '/inc/subscribers.php';
require_once KHAT_FARMAN_DIR . '/inc/engagement.php';
require_once KHAT_FARMAN_DIR . '/inc/pageviews.php';
require_once KHAT_FARMAN_DIR . '/inc/author-metrics.php';
require_once KHAT_FARMAN_DIR . '/inc/profile-media.php';
require_once KHAT_FARMAN_DIR . '/inc/account.php';

/**
 * راه‌اندازی اولیه قالب.
 */
function kf_setup() {
	load_theme_textdomain( 'khat-farman', KHAT_FARMAN_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 220,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_image_size( 'kf-card', 768, 432, true );
	add_image_size( 'kf-list-thumb', 360, 203, true );
	add_image_size( 'kf-featured', 1200, 675, true );
	set_post_thumbnail_size( 768, 432, true );

	register_nav_menus(
		array(
			'primary' => __( 'منوی اصلی', 'khat-farman' ),
			'footer'  => __( 'منوی پابرگ', 'khat-farman' ),
		)
	);

	if ( ! isset( $GLOBALS['content_width'] ) ) {
		$GLOBALS['content_width'] = 780;
	}
}
add_action( 'after_setup_theme', 'kf_setup' );

/**
 * ثبت نوع‌بندی (تاکسونومی) مجموعه مقالات.
 */
function kf_register_taxonomies() {
	register_taxonomy(
		'series',
		array( 'post' ),
		array(
			'labels'            => array(
				'name'                       => __( 'مجموعه‌ها', 'khat-farman' ),
				'singular_name'              => __( 'مجموعه', 'khat-farman' ),
				'menu_name'                  => __( 'مجموعه‌ها', 'khat-farman' ),
				'all_items'                  => __( 'همه مجموعه‌ها', 'khat-farman' ),
				'new_item_name'              => __( 'نام مجموعه جدید', 'khat-farman' ),
				'add_new_item'               => __( 'افزودن مجموعه جدید', 'khat-farman' ),
				'edit_item'                  => __( 'ویرایش مجموعه', 'khat-farman' ),
				'update_item'                => __( 'به‌روزرسانی مجموعه', 'khat-farman' ),
				'view_item'                  => __( 'مشاهده مجموعه', 'khat-farman' ),
				'search_items'               => __( 'جستجوی مجموعه', 'khat-farman' ),
				'not_found'                  => __( 'مجموعه‌ای یافت نشد.', 'khat-farman' ),
				'no_terms'                   => __( 'مجموعه‌ای وجود ندارد', 'khat-farman' ),
				'items_list_navigation'      => __( 'پیمایش مجموعه‌ها', 'khat-farman' ),
				'items_list'                 => __( 'فهرست مجموعه‌ها', 'khat-farman' ),
				'back_to_items'              => __( 'بازگشت به مجموعه‌ها', 'khat-farman' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array(
				'slug'       => 'series-topic',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'kf_register_taxonomies' );

/**
 * بارگذاری استایل‌ها و اسکریپت‌ها.
 */
function kf_enqueue_assets() {
	$theme_css = '/assets/css/theme.css';
	$theme_js  = '/assets/js/theme.js';

	wp_enqueue_style(
		'kf-theme',
		KHAT_FARMAN_URI . $theme_css,
		array(),
		file_exists( KHAT_FARMAN_DIR . $theme_css ) ? (string) filemtime( KHAT_FARMAN_DIR . $theme_css ) : KHAT_FARMAN_VERSION
	);

	wp_enqueue_script(
		'kf-theme',
		KHAT_FARMAN_URI . $theme_js,
		array(),
		file_exists( KHAT_FARMAN_DIR . $theme_js ) ? (string) filemtime( KHAT_FARMAN_DIR . $theme_js ) : KHAT_FARMAN_VERSION,
		true
	);

	wp_localize_script(
		'kf-theme',
		'kfData',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'kf_search' ),
			'i18n'        => array(
				'noResults'  => __( 'نتیجه‌ای پیدا نشد.', 'khat-farman' ),
				'searching'  => __( 'در حال جستجو…', 'khat-farman' ),
				'allSearchResults' => __( 'مشاهدهٔ همهٔ نتایج', 'khat-farman' ),
				'error'      => __( 'خطا در جستجو. دوباره تلاش کنید.', 'khat-farman' ),
				'copy'       => __( 'کپی', 'khat-farman' ),
				'copied'     => __( 'کپی شد', 'khat-farman' ),
				'copyFailed' => __( 'کپی نشد', 'khat-farman' ),
				'code'       => __( 'کد', 'khat-farman' ),
				'wrapCode'   => __( 'شکستن خطوط', 'khat-farman' ),
				'articleTable' => __( 'جدول مقاله', 'khat-farman' ),
				'articleLinkCopied' => __( 'پیوند مقاله کپی شد.', 'khat-farman' ),
				'articleLinkFailed' => __( 'کپی پیوند انجام نشد.', 'khat-farman' ),
				'articleStorageFailed' => __( 'ذخیره در این مرورگر در دسترس نیست.', 'khat-farman' ),
				'minutes'    => __( 'دقیقه مطالعه', 'khat-farman' ),
				'openMenu'   => __( 'باز کردن منو', 'khat-farman' ),
				'closeMenu'  => __( 'بستن منو', 'khat-farman' ),
				'darkMode'   => __( 'تغییر حالت روشن/تیره', 'khat-farman' ),
				'goToSlide'  => __( 'رفتن به اسلاید %1$d', 'khat-farman' ),
				'slideOf'    => __( 'اسلاید %1$d از %2$d', 'khat-farman' ),
			),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'kf_enqueue_assets' );

/**
 * پیش‌بارگذاری فونت‌های محلی.
 */
function kf_preload_fonts() {
	$fonts = array(
		'Vazirmatn-Regular.woff2',
		'Vazirmatn-Bold.woff2',
	);
	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( KHAT_FARMAN_URI . '/assets/fonts/' . $font )
		);
	}
	printf( '<meta name="theme-color" content="%s">' . "\n", '#2563eb' );
}
add_action( 'wp_head', 'kf_preload_fonts', 2 );

/**
 * اعمال حالت تیره پیش از رندر صفحه (جلوگیری از پرش رنگ).
 */
function kf_dark_mode_script() {
	?>
	<script>
	(function () {
		try {
			var stored = null;
			try { stored = localStorage.getItem('kf-dark-mode'); } catch (e) {}
			var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
			var dark = stored === null ? prefersDark : (stored === '1' || stored === 'dark' || stored === 'true');
			if (dark) {
				document.documentElement.classList.add('dark');
			}
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'kf_dark_mode_script', 1 );

/**
 * اطمینان از راست‌به‌چپ بودن قالب در فرانت‌اند.
 *
 * @param string $output خروجی language_attributes.
 * @return string
 */
function kf_language_attributes( $output ) {
	if ( is_admin() ) {
		return $output;
	}
	$output = preg_replace( '/\s*(dir|lang)="[^"]*"/', '', $output );
	return trim( $output ) . ' dir="rtl" lang="fa-IR"';
}
add_filter( 'language_attributes', 'kf_language_attributes' );

/**
 * تعداد مقالات در صفحات آرشیو.
 *
 * @param WP_Query $query پرسمان.
 */
function kf_posts_per_page( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_home() || $query->is_archive() || $query->is_search() ) {
		$query->set( 'posts_per_page', 10 );
	}
}
add_action( 'pre_get_posts', 'kf_posts_per_page' );
