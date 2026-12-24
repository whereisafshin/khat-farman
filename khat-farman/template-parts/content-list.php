<?php
/**
 * ردیف نوشته (فهرست‌ها، آرشیوها و جستجو).
 *
 * @package KhatFarman
 */

$kf_show_thumb = ! isset( $args['hide_thumb'] ) || ! $args['hide_thumb'];
?>
<article <?php post_class( 'post-row' ); ?>>
	<div class="post-row__content">
		<?php kf_post_meta( true ); ?>
		<h3 class="post-row__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h3>
		<p class="post-row__excerpt"><?php echo esc_html( kf_get_excerpt( 30 ) ); ?></p>
	</div>
	<?php if ( $kf_show_thumb ) : ?>
		<a class="post-row__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php kf_post_thumbnail( 'kf-list-thumb' ); ?>
		</a>
	<?php endif; ?>
</article>
