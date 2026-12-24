<?php
/**
 * Saved article and notification rows.
 *
 * @package KhatFarman
 */

defined( 'ABSPATH' ) || exit;

$kind = $args['kind'];
$compact = ! empty( $args['compact'] );
?>
<ul class="kf-account__list">
	<?php foreach ( $args['items'] as $id ) : ?>
		<?php if ( 'replies' === $kind ) : ?>
			<?php
			$reply = get_comment( $id );
			if ( ! $reply || '1' !== $reply->comment_approved || ! kf_public_article( $reply->comment_post_ID ) ) {
				continue;
			}
			$parent = $reply->comment_parent ? get_comment( $reply->comment_parent ) : null;
			if ( ! $parent || '1' !== $parent->comment_approved || (int) $parent->user_id !== get_current_user_id()
				|| (int) $parent->comment_post_ID !== (int) $reply->comment_post_ID || (int) $reply->user_id === get_current_user_id() ) {
				continue;
			}
			$read = kf_activity_has( get_current_user_id(), 'reply_read', $id );
			?>
			<li class="kf-account__row<?php echo $read ? '' : ' kf-account__row--unread'; ?>">
				<div class="kf-account__row-body">
					<div class="kf-account__row-meta">
						<span class="kf-account__badge"><?php echo $read ? esc_html__( 'خوانده‌شده', 'khat-farman' ) : esc_html__( 'خوانده‌نشده', 'khat-farman' ); ?></span>
						<time datetime="<?php echo esc_attr( get_comment_date( 'c', $reply ) ); ?>"><bdi dir="auto"><?php echo esc_html( get_comment_date( '', $reply ) ); ?></bdi></time>
					</div>
					<a class="kf-account__row-title" href="<?php echo esc_url( get_comment_link( $reply ) ); ?>"><?php echo esc_html( get_the_title( $reply->comment_post_ID ) ); ?></a>
					<p dir="auto"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $reply->comment_content ), 32 ) ); ?></p>
					<?php if ( ! $compact ) : ?>
						<a class="kf-account__button kf-account__button--quiet" href="<?php echo esc_url( get_comment_link( $reply ) ); ?>"><?php esc_html_e( 'مشاهده و پاسخ', 'khat-farman' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( ! $compact ) : ?>
					<?php kf_account_action_form( $read ? 'reply_unread' : 'reply_read', $id, $read ? __( 'علامت‌گذاری به‌عنوان خوانده‌نشده', 'khat-farman' ) : __( 'علامت‌گذاری به‌عنوان خوانده‌شده', 'khat-farman' ) ); ?>
				<?php endif; ?>
			</li>
		<?php elseif ( kf_public_article( $id ) ) : ?>
			<li class="kf-account__row">
				<a class="kf-account__thumb" href="<?php echo esc_url( get_permalink( $id ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php if ( has_post_thumbnail( $id ) ) : ?>
						<?php echo get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
					<?php else : ?>
						<?php kf_solar_icon( 'bookmark-linear' ); ?>
					<?php endif; ?>
				</a>
				<div class="kf-account__row-body">
					<a class="kf-account__row-title" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a>
					<div class="kf-account__row-meta">
						<?php $categories = get_the_category( $id ); ?>
						<?php if ( $categories ) : ?><span><?php echo esc_html( $categories[0]->name ); ?></span><?php endif; ?>
						<span><?php printf( esc_html__( '%s دقیقه مطالعه', 'khat-farman' ), esc_html( number_format_i18n( kf_get_reading_time( $id ) ) ) ); ?></span>
					</div>
				</div>
				<?php if ( in_array( $kind, array( 'saved', 'likes' ), true ) && ! $compact ) : ?>
					<?php kf_account_action_form( 'saved' === $kind ? 'bookmark' : 'like', $id, 'saved' === $kind ? __( 'برداشتن از ذخیره‌ها', 'khat-farman' ) : __( 'برداشتن پسند', 'khat-farman' ) ); ?>
				<?php endif; ?>
			</li>
		<?php endif; ?>
	<?php endforeach; ?>
</ul>

