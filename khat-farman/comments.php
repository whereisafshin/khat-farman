<?php
/**
 * بخش دیدگاه‌ها.
 *
 * @package KhatFarman
 */

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="comments-area">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title">
			<?php
			$kf_comment_count = (int) get_comments_number();
			printf(
				/* translators: %s: comment count */
				esc_html( _n( '%s دیدگاه', '%s دیدگاه', $kf_comment_count, 'khat-farman' ) ),
				esc_html( number_format_i18n( $kf_comment_count ) )
			);
			?>
		</h2>

		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 44,
				)
			);
			?>
		</ol>

		<?php the_comments_navigation(); ?>

		<?php if ( ! comments_open() ) : ?>
			<p class="no-comments"><?php esc_html_e( 'دیدگاه‌ها بسته شده است.', 'khat-farman' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'          => __( 'دیدگاه خود را بنویسید', 'khat-farman' ),
			'title_reply_before'   => '<h2 id="reply-title" class="comment-reply-title"><span class="comment-reply-icon" aria-hidden="true"></span>',
			'title_reply_after'    => '</h2>',
			'label_submit'         => __( 'ارسال دیدگاه', 'khat-farman' ),
			'class_submit'         => 'btn btn--primary',
			'comment_notes_before' => '<p class="comment-notes">' . esc_html__( 'نشانی ایمیل شما منتشر نخواهد شد.', 'khat-farman' ) . '</p>',
			'comment_field'        => sprintf(
				'<p class="comment-form-comment"><label for="comment">%1$s <span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" cols="45" rows="5" placeholder="%2$s" required></textarea></p>',
				esc_html__( 'دیدگاه', 'khat-farman' ),
				esc_attr__( 'سؤال یا تجربه‌تان دربارهٔ این مقاله را بنویسید…', 'khat-farman' )
			),
		)
	);
	?>
</div>
