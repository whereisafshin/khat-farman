<?php
/**
 * Accessible comparison chart for the signed-in author.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;
$metric = $args['filters']['metric'];
$labels = kf_author_metrics_labels();
$started = get_option( 'kf_views_started' );
$unavailable = ( 'views' === $metric && ! $started ) || ( in_array( $metric, array( 'likes', 'saves' ), true ) && '1' !== get_option( 'kf_activity_schema' ) );
$items = $unavailable ? array() : kf_author_ranked_posts( $metric );
$maximum = $items ? (int) $items[0]->total : 0;
?>
<section class="kf-account__panel kf-author-chart">
	<form class="kf-author-filter" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<input type="hidden" name="kf_account" value="stats">
		<label for="kf-chart-metric"><?php esc_html_e( 'معیار مقایسه', 'khat-farman' ); ?>
			<select name="kf_metric" id="kf-chart-metric">
				<?php foreach ( $labels as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $metric, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button class="kf-account__button kf-account__button--primary" type="submit"><?php esc_html_e( 'نمایش آمار', 'khat-farman' ); ?></button>
	</form>
	<h3 id="kf-author-chart-title"><?php printf( esc_html__( '۱۰ مقالهٔ برتر بر اساس %s', 'khat-farman' ), esc_html( $labels[ $metric ] ) ); ?></h3>
	<?php if ( 'views' === $metric ) : ?>
		<p><?php
			if ( $started ) {
				printf( esc_html__( 'شمارش از %s آغاز شده است. باز کردن مقاله در مرورگر، حداکثر یک‌بار در هر ۳۰ دقیقه برای همان مقاله ثبت می‌شود. بازدیدهای پیشین در این عدد نیستند.', 'khat-farman' ), esc_html( mysql2date( get_option( 'date_format' ), $started . ' 00:00:00' ) ) );
			} else {
				esc_html_e( 'شمارش بازدید هنوز فعال نشده است.', 'khat-farman' );
			}
		?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'اعداد، شمار فعلی واکنش‌های ثبت‌شده برای نوشته‌ها هستند.', 'khat-farman' ); ?></p>
	<?php endif; ?>
	<?php if ( ! $items ) : ?>
		<p><?php echo esc_html( $unavailable ? __( 'هنوز دادهٔ قابل نمایش برای این معیار وجود ندارد.', 'khat-farman' ) : __( 'برای مقایسه هنوز مقاله‌ای منتشر نکرده‌ای.', 'khat-farman' ) ); ?></p>
	<?php else : ?>
		<?php if ( ! $maximum ) : ?><p><?php esc_html_e( 'همهٔ مقالات در این معیار فعلاً مقدار صفر دارند.', 'khat-farman' ); ?></p><?php endif; ?>
		<ol class="kf-author-chart__bars" aria-labelledby="kf-author-chart-title">
			<?php foreach ( $items as $item ) : ?>
				<?php $percent = $maximum ? (int) round( 100 * ( (int) $item->total / $maximum ) ) : 0; ?>
				<li>
					<div><a href="<?php echo esc_url( get_permalink( $item->ID ) ); ?>"><?php echo esc_html( $item->post_title ?: __( 'بدون عنوان', 'khat-farman' ) ); ?></a><strong><?php echo esc_html( number_format_i18n( $item->total ) ); ?></strong></div>
					<span class="kf-author-chart__track" aria-hidden="true"><span style="--kf-bar:<?php echo esc_attr( $percent ); ?>%" title="<?php echo esc_attr( sprintf( __( '%1$s %2$s', 'khat-farman' ), number_format_i18n( $item->total ), $labels[ $metric ] ) ); ?>"></span></span>
				</li>
			<?php endforeach; ?>
		</ol>
		<details class="kf-author-chart__data">
			<summary><?php esc_html_e( 'مشاهدهٔ جدول داده‌ها', 'khat-farman' ); ?></summary>
			<table class="kf-author-table">
				<caption class="screen-reader-text"><?php esc_html_e( 'مقادیر نمودار رتبه‌بندی مقالات', 'khat-farman' ); ?></caption>
				<thead><tr><th scope="col"><?php esc_html_e( 'مقاله', 'khat-farman' ); ?></th><th scope="col"><?php echo esc_html( $labels[ $metric ] ); ?></th></tr></thead>
				<tbody><?php foreach ( $items as $item ) : ?><tr><th scope="row"><?php echo esc_html( $item->post_title ?: __( 'بدون عنوان', 'khat-farman' ) ); ?></th><td><?php echo esc_html( number_format_i18n( $item->total ) ); ?></td></tr><?php endforeach; ?></tbody>
			</table>
		</details>
	<?php endif; ?>
</section>

