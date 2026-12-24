<?php
/**
 * کارت نوشته (برای بخش مقالات ویژه).
 *
 * @package KhatFarman
 */

?>
<article <?php post_class( 'post-card' ); ?>>
	<div class="post-card__media" aria-hidden="true">
		<?php kf_post_thumbnail( 'kf-card', array( 'alt' => '' ) ); ?>
	</div>
	<div class="post-card__body">
		<?php kf_post_meta(); ?>
		<h3 class="post-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>
		<p class="post-card__excerpt"><?php echo esc_html( kf_get_excerpt( 26 ) ); ?></p>
	</div>
</article>
