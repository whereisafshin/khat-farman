<?php
/**
 * فرم جستجو.
 *
 * @package KhatFarman
 */

$kf_search_id = 'kf-search-form-' . wp_unique_id();
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $kf_search_id ); ?>"><?php esc_html_e( 'جستجو در مقالات', 'khat-farman' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $kf_search_id ); ?>" class="search-form__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( kf_mod( 'kf_search_placeholder' ) ); ?>">
	<button type="submit" class="btn btn--primary"><?php esc_html_e( 'جستجو', 'khat-farman' ); ?></button>
</form>
