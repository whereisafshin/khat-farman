<?php
/**
 * Server-filtered, private author table.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;
$filters = $args['filters'];
$metrics = kf_author_metrics( $args['items'] );
$labels = kf_author_metrics_labels();
if ( ! get_option( 'kf_views_started' ) ) {
	unset( $labels['views'] );
}
if ( '1' !== get_option( 'kf_activity_schema' ) ) {
	unset( $labels['likes'], $labels['saves'] );
}
$column_sort = array(
	'title'    => array( 'title-asc', __( 'عنوان', 'khat-farman' ) ),
	'date'     => array( 'date-desc', __( 'تاریخ', 'khat-farman' ) ),
	'comments' => array( 'comments-desc', __( 'دیدگاه', 'khat-farman' ) ),
);
?>
<div class="kf-account__author-heading">
<div class="kf-account__actions"><a class="kf-account__button kf-account__button--primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'نوشتن مقاله', 'khat-farman' ); ?></a></div>
</div>
<section class="kf-account__panel">
	<form class="kf-author-filter" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<input type="hidden" name="kf_account" value="manage">
		<label><?php esc_html_e( 'جست‌وجوی نوشته‌ها', 'khat-farman' ); ?><input dir="auto" type="search" name="kf_search" maxlength="100" value="<?php echo esc_attr( $filters['search'] ); ?>"></label>
		<label>
			<?php esc_html_e( 'دسته', 'khat-farman' ); ?>
			<?php
			wp_dropdown_categories( array(
				'name' => 'kf_category', 'show_option_all' => __( 'همهٔ دسته‌ها', 'khat-farman' ),
				'hide_empty' => false, 'selected' => $filters['category'],
			) );
			?>
		</label>
		<label><?php esc_html_e( 'وضعیت', 'khat-farman' ); ?>
			<select name="kf_status">
				<option value=""><?php esc_html_e( 'همهٔ وضعیت‌ها', 'khat-farman' ); ?></option>
				<?php foreach ( kf_author_statuses() as $key ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['status'], $key ); ?>><?php echo esc_html( get_post_status_object( $key )->label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label><?php esc_html_e( 'مرتب‌سازی', 'khat-farman' ); ?>
			<select name="kf_order">
				<?php foreach ( kf_author_order() as $key => $choice ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['order'], $key ); ?>><?php echo esc_html( $choice[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<div class="kf-account__actions">
			<button class="kf-account__button kf-account__button--primary" type="submit"><?php esc_html_e( 'اعمال فیلترها', 'khat-farman' ); ?></button>
			<a class="kf-account__button" href="<?php echo esc_url( kf_account_url( 'manage' ) ); ?>"><?php esc_html_e( 'پاک کردن فیلترها', 'khat-farman' ); ?></a>
		</div>
	</form>
</section>
<section class="kf-account__panel kf-author-table-panel">
	<?php if ( ! $metrics ) : ?>
		<div class="kf-account__empty"><h3><?php esc_html_e( 'نوشته‌ای برای نمایش نیست', 'khat-farman' ); ?></h3><p><?php esc_html_e( 'فیلترها را تغییر بده یا در وردپرس یک نوشتهٔ تازه بساز.', 'khat-farman' ); ?></p></div>
	<?php else : ?>
		<div class="kf-author-table-scroll" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'جدول نوشته‌ها', 'khat-farman' ); ?>">
			<table class="kf-author-table">
				<caption class="screen-reader-text"><?php esc_html_e( 'نوشته‌های خودم و آمار آن‌ها', 'khat-farman' ); ?></caption>
				<thead><tr>
				<?php
				$columns = array( 'title' => __( 'عنوان', 'khat-farman' ), 'date' => __( 'تاریخ', 'khat-farman' ), 'status' => __( 'وضعیت', 'khat-farman' ) ) + $labels + array( 'actions' => __( 'اقدام‌ها', 'khat-farman' ) );
				foreach ( $columns as $key => $label ) :
					$active_sort = isset( $column_sort[ $key ] ) && str_starts_with( $filters['order'], $key . '-' );
					$ascending = str_ends_with( $filters['order'], '-asc' );
					?>
					<th scope="col"<?php if ( $active_sort ) : ?> aria-sort="<?php echo $ascending ? 'ascending' : 'descending'; ?>"<?php endif; ?>>
						<?php if ( isset( $column_sort[ $key ] ) ) : ?>
							<?php $next = $active_sort ? $key . ( $ascending ? '-desc' : '-asc' ) : $column_sort[ $key ][0]; ?>
							<a href="<?php echo esc_url( kf_author_filter_url( 'manage', $filters, array( 'kf_order' => $next ) ) ); ?>"><?php echo esc_html( $label ); ?><?php if ( $active_sort ) : ?> <span aria-hidden="true"><?php echo $ascending ? '↑' : '↓'; ?></span><?php endif; ?></a>
						<?php else : ?>
							<?php echo esc_html( $label ); ?>
						<?php endif; ?>
					</th>
				<?php endforeach; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $args['items'] as $article ) : ?>
					<?php
					$id = $article->ID;
					if ( ! isset( $metrics[ $id ] ) ) { continue; }
					$title = get_the_title( $id ) ?: __( 'بدون عنوان', 'khat-farman' );
					$edit = current_user_can( 'edit_post', $id ) ? get_edit_post_link( $id, 'raw' ) : '';
					?>
					<tr>
						<th scope="row"><span class="kf-author-table-title"><?php if ( has_post_thumbnail( $id ) ) { echo get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); } ?> <span dir="auto"><?php echo esc_html( $title ); ?></span></span></th>
						<td><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $id ) ); ?>"><bdi dir="auto"><?php echo esc_html( get_the_date( '', $id ) ); ?></bdi></time></td>
						<td><span class="kf-account__badge"><?php echo esc_html( get_post_status_object( $article->post_status )->label ); ?></span></td>
						<?php foreach ( $labels as $key => $label ) : ?><td><?php echo esc_html( number_format_i18n( $metrics[ $id ][ $key ] ) ); ?></td><?php endforeach; ?>
						<td>
							<?php if ( 'publish' === $article->post_status ) : ?><a href="<?php echo esc_url( get_permalink( $id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'مشاهدهٔ %s', 'khat-farman' ), $title ) ); ?>"><?php esc_html_e( 'مشاهده', 'khat-farman' ); ?></a><?php endif; ?>
							<?php if ( $edit ) : ?><a href="<?php echo esc_url( $edit ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'ویرایش %s', 'khat-farman' ), $title ) ); ?>"><?php esc_html_e( 'ویرایش', 'khat-farman' ); ?></a><?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

