<?php
/**
 * Private profile image forms.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;
$images = array(
	'avatar' => array( __( 'تصویر پروفایل', 'khat-farman' ), __( 'JPG، PNG یا WebP تا ۲ مگابایت. برش از مرکز به شکل مربع.', 'khat-farman' ) ),
	'cover'  => array( __( 'کاور حساب', 'khat-farman' ), __( 'JPG، PNG یا WebP تا ۵ مگابایت. برش از مرکز به شکل عریض.', 'khat-farman' ) ),
);
?>
<section class="kf-account__panel" id="kf-profile-images">
	<h3><?php esc_html_e( 'تصویر پروفایل و کاور', 'khat-farman' ); ?></h3>
	<p><?php esc_html_e( 'این تصاویر فقط در پنل شخصی خودت نمایش داده می‌شوند. هنگام ذخیره، نسخهٔ کوچک‌شده جایگزین تصویر قبلی می‌شود.', 'khat-farman' ); ?></p>
	<?php if ( ! empty( $args['feedback'] ) ) : ?><p class="kf-account__status" role="status"><?php echo esc_html( $args['feedback'] ); ?></p><?php endif; ?>
	<div class="kf-profile-media">
		<?php foreach ( $images as $kind => list( $label, $note ) ) : ?>
			<?php $source = kf_profile_image_source( $kind ); ?>
			<form class="kf-profile-media__form" data-profile-media data-max-bytes="<?php echo esc_attr( kf_profile_media_types()[ $kind ]['bytes'] ); ?>" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="kf_profile_media">
				<input type="hidden" name="media_kind" value="<?php echo esc_attr( $kind ); ?>">
				<?php wp_nonce_field( 'kf_profile_media_' . $kind ); ?>
				<label for="kf-media-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $label ); ?></label>
				<p id="kf-media-note-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $note ); ?></p>
				<div class="kf-profile-media__preview kf-profile-media__preview--<?php echo esc_attr( $kind ); ?>">
					<img data-profile-preview alt="<?php esc_attr_e( 'پیش‌نمایش تصویر انتخابی', 'khat-farman' ); ?>"<?php if ( $source ) : ?> src="<?php echo esc_attr( $source ); ?>"<?php else : ?> hidden<?php endif; ?>>
					<span data-profile-preview-fallback<?php if ( $source ) : ?> hidden<?php endif; ?> aria-hidden="true"><?php kf_solar_icon( 'user-rounded-linear' ); ?></span>
				</div>
				<input type="file" id="kf-media-<?php echo esc_attr( $kind ); ?>" name="profile_image" accept="image/jpeg,image/png,image/webp" aria-describedby="kf-media-note-<?php echo esc_attr( $kind ); ?> kf-media-preview-status-<?php echo esc_attr( $kind ); ?>">
				<p id="kf-media-preview-status-<?php echo esc_attr( $kind ); ?>" data-profile-preview-status role="status"></p>
				<div class="kf-account__actions">
					<button class="kf-account__button kf-account__button--primary" name="media_mode" value="save" type="submit"><?php esc_html_e( 'ذخیرهٔ تصویر', 'khat-farman' ); ?></button>
					<?php if ( $source ) : ?><button class="kf-account__button kf-account__button--quiet" name="media_mode" value="reset" type="submit"><?php esc_html_e( 'بازگشت به پیش‌فرض', 'khat-farman' ); ?></button><?php endif; ?>
				</div>
			</form>
		<?php endforeach; ?>
	</div>
</section>

