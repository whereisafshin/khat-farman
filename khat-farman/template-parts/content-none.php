<?php
/**
 * نمایش زمانی که نوشته‌ای وجود ندارد.
 *
 * @package KhatFarman
 */

?>
<div class="empty-state">
	<h2 class="empty-state__title"><?php esc_html_e( 'چیزی پیدا نشد', 'khat-farman' ); ?></h2>
	<p class="empty-state__text"><?php esc_html_e( 'ممکن است عبارت دیگری را امتحان کنید یا از کادر جستجو استفاده کنید.', 'khat-farman' ); ?></p>
	<?php get_search_form(); ?>
</div>
