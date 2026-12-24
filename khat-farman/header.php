<?php
/**
 * سربرگ قالب.
 *
 * @package KhatFarman
 */

?><!doctype html>
<html <?php language_attributes(); ?> data-palette="<?php echo esc_attr( kf_sanitize_palette( get_theme_mod( 'kf_palette', 'slate' ) ) ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">
<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if ( kf_sanitize_toggle( get_theme_mod( 'kf_initial_loader', true ) ) ) : ?>
	<div id="kf-initial-loader" class="kf-initial-loader<?php echo is_customize_preview() ? ' kf-initial-loader--preview' : ''; ?>" <?php if ( ! is_customize_preview() ) : ?>hidden aria-hidden="true"<?php endif; ?>>
		<div class="kf-loader-mark" dir="ltr">&gt;_</div>
		<strong>خط فرمان</strong>
		<span><?php esc_html_e( 'مقالات و راهنماهای توسعه‌دهندگان', 'khat-farman' ); ?></span>
		<div class="kf-loader-track"></div>
	</div>
	<?php if ( ! is_customize_preview() ) : ?>
	<script>
	(function () {
		var loader = document.getElementById('kf-initial-loader');
		var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
		var navigation = window.performance.getEntriesByType && window.performance.getEntriesByType('navigation')[0];

		// Fail open if session storage cannot reliably prevent repeated intros.
		try {
			if (window.sessionStorage.getItem('kf-entry-intro')) return;
			window.sessionStorage.setItem('kf-entry-intro', '1');
		} catch (error) {
			return;
		}

		if (motion.matches || (navigation && navigation.type === 'back_forward') ||
			(window.performance.navigation && window.performance.navigation.type === 2)) return;

		var minimum = 780;
		var fade = 220;
		var deadline = 2500;
		var started = window.performance.now();
		var ready = document.readyState !== 'loading';
		var timer;
		var finished = false;
		var finishing = false;
		var interruptions = ['focusin', 'keydown', 'pointerdown', 'click', 'wheel', 'touchstart'];

		function dismiss() {
			finished = true;
			clearTimeout(timer);
			loader.hidden = true;
			interruptions.forEach(function (event) {
				document.removeEventListener(event, dismiss, true);
			});
			document.removeEventListener('DOMContentLoaded', onReady);
			window.removeEventListener('pagehide', dismiss);
			window.removeEventListener('pageshow', onPageShow);
			if (motion.removeEventListener) motion.removeEventListener('change', onMotion);
			else if (motion.removeListener) motion.removeListener(onMotion);
		}
		function onMotion(event) {
			if (event.matches) dismiss();
		}
		function onPageShow(event) {
			if (event.persisted) dismiss();
		}
		function finish() {
			if (finished || finishing) return;
			clearTimeout(timer);
			var remaining = deadline - (window.performance.now() - started);
			if (remaining < fade) {
				dismiss();
				return;
			}
			finishing = true;
			loader.classList.add('kf-initial-loader--finishing');
			timer = setTimeout(dismiss, fade);
		}
		function onReady() {
			ready = true;
			if (window.performance.now() - started >= minimum) finish();
		}
		function afterMinimum() {
			if (ready) finish();
			else timer = setTimeout(finish, Math.max(0, deadline - fade - (window.performance.now() - started)));
		}
		interruptions.forEach(function (event) {
			document.addEventListener(event, dismiss, { capture: true, passive: true });
		});
		document.addEventListener('DOMContentLoaded', onReady);
		window.addEventListener('pagehide', dismiss);
		window.addEventListener('pageshow', onPageShow);
		if (motion.addEventListener) motion.addEventListener('change', onMotion);
		else if (motion.addListener) motion.addListener(onMotion);
		timer = setTimeout(afterMinimum, minimum);
		loader.hidden = false;
	})();
	</script>
	<?php endif; ?>
<?php endif; ?>

<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e( 'پرش به محتوا', 'khat-farman' ); ?></a>

<header id="masthead" class="site-header" tabindex="-1">
	<div class="container header-inner">
		<div class="site-branding">
			<?php kf_site_branding(); ?>
		</div>

		<nav class="primary-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'khat-farman' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_id'        => 'primary-menu',
					'menu_class'     => 'nav-menu',
					'fallback_cb'    => 'kf_menu_fallback',
					'depth'          => 1,
				)
			);
			?>
		</nav>

		<div class="header-actions">
			<button type="button" id="kf-search-open" class="header-search-btn" aria-label="<?php esc_attr_e( 'جستجو در مقالات', 'khat-farman' ); ?>" aria-controls="kf-header-search" aria-expanded="false">
				<?php kf_icon_search( 16 ); ?>
				<span class="header-search-btn__text"><?php esc_html_e( 'جستجو در مقالات', 'khat-farman' ); ?></span>
				<kbd class="header-search-btn__kbd" aria-hidden="true">/</kbd>
			</button>

			<button type="button" id="kf-theme-toggle" class="icon-btn theme-toggle" aria-label="<?php esc_attr_e( 'تغییر حالت روشن/تیره', 'khat-farman' ); ?>" aria-pressed="false">
				<span class="theme-toggle__moon" aria-hidden="true">
					<?php kf_solar_icon( 'moon-linear' ); ?>
				</span>
				<span class="theme-toggle__sun" aria-hidden="true">
					<?php kf_solar_icon( 'sun-linear' ); ?>
				</span>
			</button>

			<a class="icon-btn kf-account-link" href="<?php echo esc_url( kf_account_url() ); ?>" aria-label="<?php echo esc_attr( is_user_logged_in() ? __( 'حساب کاربری', 'khat-farman' ) : __( 'ورود به حساب کاربری', 'khat-farman' ) ); ?>">
				<?php kf_solar_icon( 'user-rounded-linear' ); ?>
			</a>
			<button type="button" id="kf-mobile-toggle" class="icon-btn mobile-toggle" aria-label="<?php esc_attr_e( 'باز کردن منو', 'khat-farman' ); ?>" aria-expanded="false" aria-controls="kf-mobile-menu">
				<?php kf_solar_icon( 'hamburger-menu-linear' ); ?>
			</button>
		</div>
	</div>

	<div id="kf-header-search" class="header-search" role="region" aria-label="<?php esc_attr_e( 'جستجوی سربرگ', 'khat-farman' ); ?>" hidden>
		<div class="container header-search__inner">
			<form class="header-search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php kf_icon_search( 16 ); ?>
				<label class="screen-reader-text" for="kf-header-search-input"><?php esc_html_e( 'جستجو در مقالات', 'khat-farman' ); ?></label>
				<input id="kf-header-search-input" type="search" name="s" dir="auto" placeholder="<?php echo esc_attr( kf_mod( 'kf_search_placeholder' ) ); ?>" autocomplete="off" aria-controls="kf-header-search-results">
				<button type="button" id="kf-search-close" class="icon-btn" aria-label="<?php esc_attr_e( 'بستن جستجو', 'khat-farman' ); ?>">
					<svg viewBox="0 0 32 32" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M16 3C8.83 3 3 8.83 3 16s5.83 13 13 13 13-5.83 13-13S23.17 3 16 3zm0 2c6.09 0 11 4.91 11 11s-4.91 11-11 11S5 22.09 5 16 9.91 5 16 5zm-3.78 5.78-1.44 1.44L14.56 16l-3.78 3.78 1.44 1.44L16 17.44l3.78 3.78 1.44-1.44L17.44 16l3.78-3.78-1.44-1.44L16 14.56z"/></svg>
				</button>
			</form>
			<div id="kf-header-search-results" class="search-results" aria-live="polite" hidden></div>
		</div>
	</div>
</header>

<div id="kf-mobile-menu" class="mobile-menu" hidden>
	<div class="mobile-menu__backdrop" data-kf-close-menu></div>
	<div class="mobile-menu__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'منوی موبایل', 'khat-farman' ); ?>">
		<div class="mobile-menu__header">
			<?php kf_site_branding(); ?>
			<button type="button" id="kf-mobile-close" class="icon-btn" aria-label="<?php esc_attr_e( 'بستن منو', 'khat-farman' ); ?>">
				<svg viewBox="0 0 32 32" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M16 3C8.83 3 3 8.83 3 16s5.83 13 13 13 13-5.83 13-13S23.17 3 16 3zm0 2c6.09 0 11 4.91 11 11s-4.91 11-11 11S5 22.09 5 16 9.91 5 16 5zm-3.78 5.78-1.44 1.44L14.56 16l-3.78 3.78 1.44 1.44L16 17.44l3.78 3.78 1.44-1.44L17.44 16l3.78-3.78-1.44-1.44L16 14.56z"/></svg>
			</button>
		</div>
		<nav class="mobile-nav" aria-label="<?php esc_attr_e( 'منوی موبایل', 'khat-farman' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_id'        => 'primary-menu-mobile',
					'menu_class'     => 'nav-menu',
					'fallback_cb'    => 'kf_menu_fallback',
					'depth'          => 1,
				)
			);
			?>
		</nav>
	</div>
</div>

<main id="main-content" class="site-main">
