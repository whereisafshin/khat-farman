<?php
/**
 * Reader dashboard.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

$tab = kf_account_tab();
$user = wp_get_current_user();
$avatar = 'overview' === $tab ? kf_profile_image_source( 'avatar' ) : '';
$cover = 'overview' === $tab ? kf_profile_image_source( 'cover' ) : '';
$name = $user->display_name ?: $user->user_login;
preg_match( '/^\X/u', trim( $name ), $initial );
$appearance = kf_account_url( 'profile' ) . '#kf-profile-images';
$page = filter_var( $_GET['kf_page'] ?? 1, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 10000 ) ) ) ?: 1;
$search = isset( $_GET['kf_search'] ) && is_string( $_GET['kf_search'] ) ? sanitize_text_field( wp_unslash( $_GET['kf_search'] ) ) : '';
$search = wp_html_excerpt( $search, 100 );
$offset = ( $page - 1 ) * 20;
$unread_only = 'unread' === ( $_GET['kf_reply'] ?? '' );
$totals = kf_account_totals();
$articles = kf_account_articles_url();
$pages = array(
	'overview' => array( __( 'نمای کلی', 'khat-farman' ), 'user-rounded-linear' ),
	'saved'    => array( __( 'ذخیره‌ها', 'khat-farman' ), 'bookmark-linear' ),
	'likes'    => array( __( 'پسندها', 'khat-farman' ), 'heart-linear' ),
	'replies'  => array( __( 'اعلان پاسخ‌ها', 'khat-farman' ), 'bell-linear' ),
	'profile'  => array( __( 'حساب و امنیت', 'khat-farman' ), 'user-rounded-linear' ),
);
if ( current_user_can( 'edit_posts' ) ) {
	$pages['articles'] = array( __( 'مقالات من', 'khat-farman' ), 'copy-linear' );
	$pages['manage']   = array( __( 'مدیریت مقالات', 'khat-farman' ), 'copy-linear' );
	$pages['stats']    = array( __( 'آمار مقالات', 'khat-farman' ), 'heart-linear' );
}
$panels = array(
	'overview' => __( 'ذخیره‌ها، پسندها و پاسخ‌های تازه‌ات را یک‌جا ببین.', 'khat-farman' ),
	'saved'    => __( 'مقاله‌هایی که برای مطالعهٔ بعدی ذخیره کرده‌ای.', 'khat-farman' ),
	'likes'    => __( 'مقاله‌هایی که در خط فرمان پسندیده‌ای.', 'khat-farman' ),
	'replies'  => __( 'پاسخ‌های تأییدشده به دیدگاه‌هایت در «خط فرمان».', 'khat-farman' ),
	'profile'  => __( 'نام نمایشی و تنظیمات ورود به حساب.', 'khat-farman' ),
	'articles' => __( 'مقاله‌های منتشرشده‌ای که نویسندهٔ آن‌ها هستی.', 'khat-farman' ),
	'manage'   => __( 'پیدا کردن و ویرایش نوشته‌های خودت در وردپرس.', 'khat-farman' ),
	'stats'    => __( 'مقایسهٔ نوشته‌های منتشرشده بر اساس بازدید، پسند، ذخیره یا دیدگاه.', 'khat-farman' ),
);
$author_filters = in_array( $tab, kf_account_author_tabs(), true ) ? kf_author_filters() : array();
$items = array();
if ( 'saved' === $tab ) {
	$items = kf_account_saved( $offset, 21, $search );
} elseif ( 'likes' === $tab ) {
	$items = kf_account_articles( 'like', $offset, 21, $search );
} elseif ( 'replies' === $tab ) {
	$items = kf_account_replies( 0, $offset, 21, $unread_only );
} elseif ( 'articles' === $tab ) {
	$items = kf_account_author_posts( $offset );
} elseif ( 'manage' === $tab ) {
	$items = kf_author_managed_posts( $offset, $author_filters );
}
$stats = array(
	'saved'   => array( __( 'مقالهٔ ذخیره‌شده', 'khat-farman' ), 'bookmark-linear', kf_account_url( 'saved' ) ),
	'replies' => array( __( 'پاسخ خوانده‌نشده', 'khat-farman' ), 'bell-linear', add_query_arg( 'kf_reply', 'unread', kf_account_url( 'replies' ) ) ),
	'likes'   => array( __( 'مقالهٔ پسندیده‌شده', 'khat-farman' ), 'heart-linear', kf_account_url( 'likes' ) ),
);
$feedback = array(
	'media-missing'    => __( 'ابتدا یک تصویر انتخاب کن.', 'khat-farman' ),
	'media-format'     => __( 'فایل قابل خواندن نیست. یک تصویر JPG، PNG یا WebP با پسوند درست انتخاب کن.', 'khat-farman' ),
	'media-size'       => __( 'حجم تصویر بیش از حد مجاز است. تصویر کوچک‌تری انتخاب کن.', 'khat-farman' ),
	'media-dimensions' => __( 'ابعاد تصویر مناسب نیست. تصویری با ابعاد معمول انتخاب کن.', 'khat-farman' ),
	'media-failed'     => __( 'تصویر ذخیره نشد. دوباره تلاش کن.', 'khat-farman' ),
	'media-rate'       => __( 'تعداد تلاش‌ها زیاد است. حدود ۱۰ دقیقه دیگر دوباره تلاش کن.', 'khat-farman' ),
	'media-saved'      => __( 'تصویر ذخیره شد.', 'khat-farman' ),
	'media-reset'      => __( 'تصویر به حالت پیش‌فرض برگشت.', 'khat-farman' ),
	'like-removed'     => __( 'پسند مقاله برداشته شد.', 'khat-farman' ),
	'bookmark-removed' => __( 'مقاله از ذخیره‌ها برداشته شد.', 'khat-farman' ),
	'reply-read'       => __( 'پاسخ به‌عنوان خوانده‌شده علامت خورد.', 'khat-farman' ),
	'reply-unread'     => __( 'پاسخ به‌عنوان خوانده‌نشده علامت خورد.', 'khat-farman' ),
	'error'        => __( 'تغییر ثبت نشد. دوباره تلاش کن.', 'khat-farman' ),
	'name-saved'   => __( 'نام نمایشی ذخیره شد.', 'khat-farman' ),
	'name-invalid' => __( 'نام نمایشی باید بین ۱ تا ۶۰ نویسه باشد.', 'khat-farman' ),
);
$result = isset( $_GET['kf_result'] ) && is_string( $_GET['kf_result'] ) ? sanitize_key( $_GET['kf_result'] ) : '';

$navigation = array( 'pages' => $pages, 'tab' => $tab, 'unread' => $totals['replies'] );
get_header();
?>
<section class="container kf-account">
	<div class="kf-account__layout">
		<aside class="kf-account__sidebar">
			<div class="kf-account__nav-desktop">
				<?php get_template_part( 'template-parts/account-nav', null, $navigation ); ?>
			</div>
			<details class="kf-account__nav-mobile">
				<summary>
					<?php kf_solar_icon( 'hamburger-menu-linear' ); ?>
					<span><?php echo esc_html( $pages[ $tab ][0] ); ?></span>
					<span><?php esc_html_e( 'بخش‌های حساب', 'khat-farman' ); ?></span>
				</summary>
				<?php get_template_part( 'template-parts/account-nav', null, $navigation ); ?>
			</details>
		</aside>

		<div class="kf-account__main">
			<header class="kf-account__intro">
				<div>
					<p class="kf-account__path"><a href="<?php echo esc_url( kf_account_url() ); ?>"><?php esc_html_e( 'حساب کاربری', 'khat-farman' ); ?></a><span aria-hidden="true">/</span><span><?php echo esc_html( $pages[ $tab ][0] ); ?></span></p>
					<h1><?php echo esc_html( $pages[ $tab ][0] ); ?></h1>
					<p><?php echo esc_html( $panels[ $tab ] ); ?></p>
				</div>
				<?php if ( 'overview' === $tab ) : ?>
					<a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( current_user_can( 'edit_posts' ) ? kf_account_url( 'manage' ) : $articles ); ?>"><?php echo current_user_can( 'edit_posts' ) ? esc_html__( 'مدیریت مقالات', 'khat-farman' ) : esc_html__( 'مرور مقالات', 'khat-farman' ); ?></a>
				<?php elseif ( 'profile' === $tab ) : ?>
					<a class="kf-account__button" href="<?php echo esc_url( $appearance ); ?>"><?php esc_html_e( 'تصویر و کاور', 'khat-farman' ); ?></a>
				<?php endif; ?>
			</header>

			<?php if ( isset( $feedback[ $result ] ) && ! str_starts_with( $result, 'media-' ) ) : ?>
				<p class="kf-account__status" role="status"><?php echo esc_html( $feedback[ $result ] ); ?></p>
			<?php endif; ?>

			<?php if ( 'overview' === $tab ) : ?>
				<?php if ( current_user_can( 'edit_posts' ) ) : ?>
					<section class="kf-account__panel kf-account__author-workspace" aria-labelledby="kf-author-workspace">
						<div>
							<h2 id="kf-author-workspace"><?php esc_html_e( 'میز کار نویسنده', 'khat-farman' ); ?></h2>
							<p><?php printf( esc_html__( '%s مقالهٔ منتشرشده', 'khat-farman' ), esc_html( number_format_i18n( count_user_posts( $user->ID, 'post', true ) ) ) ); ?></p>
						</div>
						<div class="kf-account__actions">
							<a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'نوشتن مقاله', 'khat-farman' ); ?></a>
							<a class="kf-account__button" href="<?php echo esc_url( kf_account_url( 'articles' ) ); ?>"><?php esc_html_e( 'مقالات من', 'khat-farman' ); ?></a>
							<a class="kf-account__button" href="<?php echo esc_url( kf_account_url( 'stats' ) ); ?>"><?php esc_html_e( 'آمار مقالات', 'khat-farman' ); ?></a>
						</div>
					</section>
				<?php endif; ?>
				<ul class="kf-account__stats" aria-label="<?php esc_attr_e( 'آمار حساب', 'khat-farman' ); ?>">
					<?php foreach ( $stats as $key => list( $label, $icon, $url ) ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>">
							<span class="kf-account__stat-icon"><?php kf_solar_icon( $icon ); ?></span>
							<span><strong><?php echo esc_html( number_format_i18n( $totals[ $key ] ) ); ?></strong><span><?php echo esc_html( $label ); ?></span></span>
						</a></li>
					<?php endforeach; ?>
				</ul>
				<section class="kf-account__identity-strip" aria-labelledby="kf-reader-name">
					<?php if ( $cover ) : ?><img class="kf-account__cover-image" src="<?php echo esc_attr( $cover ); ?>" alt=""><?php endif; ?>
					<span class="kf-account__avatar" aria-hidden="true">
						<?php if ( $avatar ) : ?><img src="<?php echo esc_attr( $avatar ); ?>" alt="">
						<?php elseif ( $initial ) : ?><?php echo esc_html( $initial[0] ); ?>
						<?php else : ?><?php kf_solar_icon( 'user-rounded-linear' ); ?><?php endif; ?>
					</span>
					<div>
						<h2 id="kf-reader-name"><bdi><?php echo esc_html( $name ); ?></bdi></h2>
						<p><?php echo current_user_can( 'edit_posts' ) ? esc_html__( 'حساب نویسنده', 'khat-farman' ) : esc_html__( 'حساب کاربر', 'khat-farman' ); ?></p>
					</div>
					<a class="kf-account__button" href="<?php echo esc_url( $appearance ); ?>"><?php esc_html_e( 'تصویر و کاور', 'khat-farman' ); ?></a>
				</section>
				<h2 class="kf-account__section-title"><?php esc_html_e( 'فعالیت اخیر', 'khat-farman' ); ?></h2>
				<div class="kf-account__overview">
				<?php
				$recent = array(
					array( 'saved', __( 'آخرین ذخیره‌ها', 'khat-farman' ), kf_account_saved( 0, 3 ), 'bookmark-linear', __( 'هنوز مقاله‌ای ذخیره نکرده‌ای.', 'khat-farman' ) ),
					array( 'replies', __( 'آخرین پاسخ‌ها', 'khat-farman' ), kf_account_replies( 0, 0, 3 ), 'bell-linear', __( 'هنوز پاسخی به دیدگاه‌هایت نرسیده است.', 'khat-farman' ) ),
					array( 'likes', __( 'آخرین پسندها', 'khat-farman' ), kf_account_articles( 'like', 0, 3 ), 'heart-linear', __( 'هنوز مقاله‌ای را نپسندیده‌ای.', 'khat-farman' ) ),
				);
				foreach ( $recent as list( $kind, $label, $ids, $icon, $empty ) ) :
					?>
					<section class="kf-account__panel" id="kf-account-<?php echo esc_attr( $kind ); ?>">
						<div class="kf-account__panel-head">
							<h3><?php kf_solar_icon( $icon ); ?> <?php echo esc_html( $label ); ?></h3>
							<a class="kf-account__recent-link" href="<?php echo esc_url( kf_account_url( $kind ) ); ?>"><?php echo esc_html( $pages[ $kind ][0] ); ?> <span aria-hidden="true">←</span></a>
						</div>
						<?php
						if ( $ids ) {
							get_template_part( 'template-parts/account-list', null, array( 'kind' => $kind, 'items' => $ids, 'compact' => true ) );
						} else {
							?>
							<p class="kf-account__placeholder"><?php kf_solar_icon( $icon ); ?> <?php echo esc_html( $empty ); ?></p>
							<?php
						}
						?>
					</section>
				<?php endforeach; ?>
				</div>
			<?php elseif ( 'profile' === $tab ) : ?>
				<div class="kf-account__settings-grid">
				<section class="kf-account__panel">
					<h3><?php esc_html_e( 'اطلاعات نمایشی', 'khat-farman' ); ?></h3>
					<form class="kf-account__profile-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="kf_account_save_profile">
						<?php wp_nonce_field( 'kf_account_profile' ); ?>
						<label for="kf-display-name"><?php esc_html_e( 'نام نمایشی', 'khat-farman' ); ?></label>
						<p id="kf-display-help"><?php esc_html_e( 'این نام کنار دیدگاه‌هایت نمایش داده می‌شود.', 'khat-farman' ); ?></p>
						<input id="kf-display-name" name="display_name" type="text" dir="auto" maxlength="60" required autocomplete="nickname" aria-describedby="kf-display-help" value="<?php echo esc_attr( $user->display_name ); ?>">
						<button class="kf-account__button kf-account__button--primary" type="submit"><?php esc_html_e( 'ذخیرهٔ نام نمایشی', 'khat-farman' ); ?></button>
					</form>
				</section>
				<section class="kf-account__panel">
					<h3><?php esc_html_e( 'ایمیل و رمز عبور', 'khat-farman' ); ?></h3>
					<p><?php esc_html_e( 'ایمیل حساب', 'khat-farman' ); ?> <bdi><?php echo esc_html( $user->user_email ); ?></bdi></p>
					<p><?php esc_html_e( 'تغییر ایمیل از صفحهٔ حساب وردپرس انجام می‌شود و نشانی تازه باید تأیید شود.', 'khat-farman' ); ?></p>
					<div class="kf-account__actions">
						<a class="kf-account__button" href="<?php echo esc_url( get_edit_profile_url( $user->ID ) ); ?>"><?php esc_html_e( 'تغییر ایمیل یا رمز', 'khat-farman' ); ?></a>
						<a class="kf-account__button kf-account__button--quiet" href="<?php echo esc_url( wp_lostpassword_url( kf_account_url( 'profile' ) ) ); ?>"><?php esc_html_e( 'بازیابی رمز', 'khat-farman' ); ?></a>
					</div>
				</section>
				</div>
				<?php get_template_part( 'template-parts/account-profile-media', null, array( 'feedback' => str_starts_with( $result, 'media-' ) ? ( $feedback[ $result ] ?? '' ) : '' ) ); ?>
			<?php elseif ( 'stats' === $tab ) : ?>
				<?php get_template_part( 'template-parts/account-author-stats', null, array( 'filters' => $author_filters ) ); ?>
			<?php elseif ( 'manage' === $tab ) : ?>
				<?php get_template_part( 'template-parts/account-author-manage', null, array( 'filters' => $author_filters, 'items' => array_slice( $items, 0, 20 ) ) ); ?>
			<?php else : ?>
				<?php if ( 'articles' === $tab && $items ) : ?>
					<div class="kf-account__actions"><a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'نوشتن مقاله', 'khat-farman' ); ?></a></div>
				<?php endif; ?>
				<?php if ( in_array( $tab, array( 'saved', 'likes' ), true ) && ( $totals[ $tab ] || '' !== $search ) ) : ?>
					<form class="kf-account__search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<input type="hidden" name="kf_account" value="<?php echo esc_attr( $tab ); ?>">
						<label class="screen-reader-text" for="kf-saved-search"><?php esc_html_e( 'عنوان مقاله', 'khat-farman' ); ?></label>
						<input id="kf-saved-search" type="search" dir="auto" name="kf_search" maxlength="100" placeholder="<?php esc_attr_e( 'جست‌وجو در عنوان مقاله‌ها', 'khat-farman' ); ?>" value="<?php echo esc_attr( $search ); ?>">
						<button class="kf-account__button" type="submit"><?php esc_html_e( 'جست‌وجو', 'khat-farman' ); ?></button>
						<?php if ( '' !== $search ) : ?><a class="kf-account__button kf-account__button--quiet" href="<?php echo esc_url( kf_account_url( $tab ) ); ?>"><?php esc_html_e( 'پاک کردن جست‌وجو', 'khat-farman' ); ?></a><?php endif; ?>
					</form>
				<?php endif; ?>
				<?php if ( 'replies' === $tab ) : ?>
					<nav class="kf-account__actions" aria-label="<?php esc_attr_e( 'فیلتر پاسخ‌ها', 'khat-farman' ); ?>">
						<a class="kf-account__button" href="<?php echo esc_url( kf_account_url( 'replies' ) ); ?>"<?php if ( ! $unread_only ) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e( 'همهٔ پاسخ‌ها', 'khat-farman' ); ?></a>
						<a class="kf-account__button" href="<?php echo esc_url( add_query_arg( 'kf_reply', 'unread', kf_account_url( 'replies' ) ) ); ?>"<?php if ( $unread_only ) : ?> aria-current="page"<?php endif; ?>><?php printf( esc_html__( 'خوانده‌نشده (%s)', 'khat-farman' ), esc_html( number_format_i18n( $totals['replies'] ) ) ); ?></a>
					</nav>
				<?php endif; ?>
				<section class="kf-account__panel">
					<?php if ( $items ) : ?>
						<?php
						$list = 'articles' === $tab ? 'template-parts/account-author-list' : 'template-parts/account-list';
						$visible = array_slice( $items, 0, 20 );
						$featured = 0;
						if ( 'articles' === $tab && 1 === $page ) {
							$top = kf_author_ranked_posts( 'views' )[0] ?? null;
							if ( $top && (int) $top->total > 0 && in_array( (int) $top->ID, array_map( 'intval', wp_list_pluck( $visible, 'ID' ) ), true ) ) {
								$featured = (int) $top->ID;
								usort( $visible, static function ( $a, $b ) use ( $featured ) {
									return ( (int) $b->ID === $featured ) <=> ( (int) $a->ID === $featured );
								} );
							}
						}
						get_template_part( $list, null, array( 'kind' => $tab, 'items' => $visible, 'featured' => $featured ) );
						?>
					<?php else : ?>
						<div class="kf-account__empty">
							<span class="kf-account__avatar" aria-hidden="true"><?php kf_solar_icon( $pages[ $tab ][1] ); ?></span>
							<?php if ( 'replies' === $tab && $unread_only && 1 === $page ) : ?>
								<h3><?php esc_html_e( 'پاسخ خوانده‌نشده‌ای نداری', 'khat-farman' ); ?></h3>
								<a class="kf-account__button" href="<?php echo esc_url( kf_account_url( 'replies' ) ); ?>"><?php esc_html_e( 'همهٔ پاسخ‌ها', 'khat-farman' ); ?></a>
							<?php elseif ( $page > 1 || '' !== $search ) : ?>
								<h3><?php esc_html_e( 'نتیجه‌ای برای نمایش نیست', 'khat-farman' ); ?></h3>
								<p><?php echo esc_html( in_array( $tab, array( 'saved', 'likes' ), true ) ? __( 'به صفحهٔ اول فهرست برگرد یا عبارت دیگری جست‌وجو کن.', 'khat-farman' ) : __( 'برای دیدن موارد دیگر به صفحهٔ قبل برگرد.', 'khat-farman' ) ); ?></p>
							<?php elseif ( 'articles' === $tab ) : ?>
								<h3><?php esc_html_e( 'هنوز مقاله‌ای منتشر نکرده‌ای', 'khat-farman' ); ?></h3>
								<p><?php esc_html_e( 'پس از انتشار، مقاله و آمار پسندها و دیدگاه‌هایش در این فهرست ظاهر می‌شوند.', 'khat-farman' ); ?></p>
							<?php elseif ( 'saved' === $tab ) : ?>
								<h3><?php esc_html_e( 'هنوز مقاله‌ای ذخیره نکرده‌ای', 'khat-farman' ); ?></h3>
								<p><?php esc_html_e( 'در صفحهٔ هر مقاله، «ذخیره» را بزن تا بعداً از همین‌جا دوباره پیدایش کنی.', 'khat-farman' ); ?></p>
							<?php elseif ( 'likes' === $tab ) : ?>
								<h3><?php esc_html_e( 'هنوز مقاله‌ای را نپسندیده‌ای', 'khat-farman' ); ?></h3>
								<p><?php esc_html_e( 'برای نگه داشتن پسند یک مقاله، قلب کنار نوار مطالعه را بزن.', 'khat-farman' ); ?></p>
							<?php else : ?>
								<h3><?php esc_html_e( 'هنوز پاسخی نداری', 'khat-farman' ); ?></h3>
								<p><?php esc_html_e( 'وقتی کاربر دیگری به دیدگاهت پاسخ بدهد و پاسخ تأیید شود، اینجا نمایش داده می‌شود.', 'khat-farman' ); ?></p>
							<?php endif; ?>
							<?php if ( 'articles' === $tab ) : ?>
								<a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'نوشتن مقاله', 'khat-farman' ); ?></a>
							<?php else : ?>
								<a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( $articles ); ?>"><?php esc_html_e( 'مشاهدهٔ مقالات', 'khat-farman' ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		<?php if ( in_array( $tab, array( 'articles', 'manage', 'saved', 'likes', 'replies' ), true ) && ( $page > 1 || count( $items ) > 20 ) ) : ?>
					<nav class="kf-account__actions" aria-label="<?php esc_attr_e( 'صفحه‌های فهرست', 'khat-farman' ); ?>">
						<?php
						$list_url = 'manage' === $tab ? kf_author_filter_url( $tab, $author_filters ) : kf_account_url( $tab );
						if ( in_array( $tab, array( 'saved', 'likes' ), true ) && '' !== $search ) {
							$list_url = add_query_arg( 'kf_search', rawurlencode( $search ), $list_url );
						}
						if ( 'replies' === $tab && $unread_only ) {
							$list_url = add_query_arg( 'kf_reply', 'unread', $list_url );
						}
						foreach ( array( $page - 1 => __( 'صفحهٔ قبل', 'khat-farman' ), $page + 1 => __( 'صفحهٔ بعد', 'khat-farman' ) ) as $number => $label ) :
							if ( $number > 0 && ( $number < $page || count( $items ) > 20 ) ) :
								?>
								<a class="kf-account__button" href="<?php echo esc_url( add_query_arg( 'kf_page', $number, $list_url ) ); ?>"><?php echo esc_html( $label ); ?></a>
								<?php
							endif;
						endforeach;
						?>
					</nav>
				<?php endif; ?>
		</div>
	</div>
</section>
<?php
get_footer();

