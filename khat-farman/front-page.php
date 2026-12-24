<?php
/**
 * صفحه اصلی قالب.
 *
 * @package KhatFarman
 */

get_header();

get_template_part( 'template-parts/hero' );
?>
<div class="container front-sections">
	<?php
	get_template_part( 'template-parts/section', 'featured' );
	get_template_part( 'template-parts/section', 'latest' );
	get_template_part( 'template-parts/section', 'series' );
	get_template_part( 'template-parts/section', 'cheatsheets' );
	get_template_part( 'template-parts/section', 'newsletter' );
	?>
</div>
<?php
get_footer();
