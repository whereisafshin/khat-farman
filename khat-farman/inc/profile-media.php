<?php
/**
 * Owner-only profile images stored as size-bounded JPEG user metadata.
 *
 * @package KhatFarman
 */
defined( 'ABSPATH' ) || exit;

function kf_profile_media_types() {
	return array(
		'avatar' => array( 'meta' => '_kf_profile_avatar', 'width' => 320, 'height' => 320, 'bytes' => 2 * MB_IN_BYTES, 'output' => 128 * KB_IN_BYTES ),
		'cover'  => array( 'meta' => '_kf_profile_cover', 'width' => 1200, 'height' => 360, 'bytes' => 5 * MB_IN_BYTES, 'output' => 384 * KB_IN_BYTES ),
	);
}

function kf_profile_image_source( $kind ) {
	$types = kf_profile_media_types();
	if ( ! is_string( $kind ) || ! isset( $types[ $kind ] ) || ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
		return '';
	}
	$value = get_user_meta( get_current_user_id(), $types[ $kind ]['meta'], true );
	if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 4 * ceil( $types[ $kind ]['output'] / 3 ) || ! str_starts_with( $value, '/9j/' ) ) {
		return '';
	}
	return 'data:image/jpeg;base64,' . $value;
}

function kf_prepare_profile_image( $file, $limits ) {
	if ( ! is_array( $file ) || ! isset( $file['error'], $file['tmp_name'], $file['name'] )
		|| ! is_int( $file['error'] ) || ! is_string( $file['tmp_name'] ) || ! is_string( $file['name'] ) ) {
		return new WP_Error( 'media-missing' );
	}
	if ( in_array( (int) $file['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
		return new WP_Error( 'media-size' );
	}
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( UPLOAD_ERR_NO_FILE === (int) $file['error'] ? 'media-missing' : 'media-failed' );
	}
	$path = $file['tmp_name'];
	$size = filesize( $path );
	if ( ! $size || $size > $limits['bytes'] ) {
		return new WP_Error( 'media-size' );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	$name = sanitize_file_name( $file['name'] );
	$mimes = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	$checked = wp_check_filetype_and_ext( $path, $name, $mimes );
	$mime = wp_get_image_mime( $path );
	if ( ! $checked['ext'] || ! $checked['type'] || $checked['proper_filename'] || $mime !== $checked['type'] || ! in_array( $mime, $mimes, true ) ) {
		return new WP_Error( 'media-format' );
	}
	$dimensions = wp_getimagesize( $path );
	if ( ! $dimensions || $dimensions[0] < 48 || $dimensions[1] < 48 || max( $dimensions[0], $dimensions[1] ) > 7000
		|| $dimensions[0] * $dimensions[1] > 16000000 ) {
		return new WP_Error( 'media-dimensions' );
	}

	$profile_editor = static function () { return array( 'WP_Image_Editor_GD' ); };
	add_filter( 'wp_image_editors', $profile_editor, PHP_INT_MAX );
	try {
		$editor = wp_get_image_editor( $path, array( 'mime_type' => $mime ) );
	} finally {
		remove_filter( 'wp_image_editors', $profile_editor, PHP_INT_MAX );
	}
	if ( is_wp_error( $editor ) ) {
		return new WP_Error( 'media-format' );
	}
	if ( 'image/jpeg' === $mime ) { $editor->maybe_exif_rotate(); }
	$original = $editor->get_size();
	$scale = min( 1, $original['width'] / $limits['width'], $original['height'] / $limits['height'] );
	$width = (int) floor( $scale * $limits['width'] );
	$height = (int) floor( $scale * $limits['height'] );
	$resize = $original['width'] !== $width || $original['height'] !== $height;
	if ( ( $resize && is_wp_error( $editor->resize( $width, $height, true ) ) )
		|| is_wp_error( $editor->set_quality( 82 ) ) ) {
		return new WP_Error( 'media-failed' );
	}

	$temp = wp_tempnam( 'kf-profile-image.jpg' );
	if ( ! $temp ) {
		return new WP_Error( 'media-failed' );
	}
	$saved = null;
	try {
		$saved = $editor->save( $temp . '.jpg', 'image/jpeg' );
		if ( is_wp_error( $saved ) || 'image/jpeg' !== $saved['mime-type'] || wp_get_image_mime( $saved['path'] ) !== 'image/jpeg' ) {
			return new WP_Error( 'media-failed' );
		}
		$output_size = filesize( $saved['path'] );
		if ( ! $output_size || $output_size > $limits['output'] ) {
			return new WP_Error( 'media-size' );
		}
		$bytes = file_get_contents( $saved['path'] );
		return false === $bytes ? new WP_Error( 'media-failed' ) : base64_encode( $bytes );
	} finally {
		if ( is_array( $saved ) && ! empty( $saved['path'] ) && ! in_array( $saved['path'], array( $temp, $temp . '.jpg' ), true ) ) {
			wp_delete_file( $saved['path'] );
		}
		wp_delete_file( $temp . '.jpg' );
		wp_delete_file( $temp );
	}
}

function kf_save_profile_media() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}

	$kind = $_POST['media_kind'] ?? '';
	$mode = $_POST['media_mode'] ?? '';
	$types = kf_profile_media_types();
	if ( ! is_string( $kind ) || ! isset( $types[ $kind ] ) || ! in_array( $mode, array( 'save', 'reset' ), true ) ) {
		wp_die( '', '', array( 'response' => 400 ) );
	}

	check_admin_referer( 'kf_profile_media_' . $kind );
	$id = get_current_user_id();
	$meta = $types[ $kind ]['meta'];
	if ( 'reset' === $mode ) {
		delete_user_meta( $id, $meta );
		$result = metadata_exists( 'user', $id, $meta ) ? 'media-failed' : 'media-reset';
	} else {
		$bucket = 'kf_profile_upload_' . $id;
		$attempts = (int) get_transient( $bucket );
		if ( $attempts >= 10 ) {
			$result = 'media-rate';
		} else {
			set_transient( $bucket, $attempts + 1, 10 * MINUTE_IN_SECONDS );
			$encoded = kf_prepare_profile_image( $_FILES['profile_image'] ?? null, $types[ $kind ] );
			if ( is_wp_error( $encoded ) ) {
				$result = $encoded->get_error_code();
			} else {
				$updated = update_user_meta( $id, $meta, $encoded );
				$result = ( $updated || get_user_meta( $id, $meta, true ) === $encoded ) ? 'media-saved' : 'media-failed';
			}
		}
	}

	wp_safe_redirect( add_query_arg( 'kf_result', $result, kf_account_url( 'profile' ) ) . '#kf-profile-images', 303 );
	exit;
}
add_action( 'admin_post_kf_profile_media', 'kf_save_profile_media' );

add_filter( 'wp_privacy_personal_data_erasers', static function ( $erasers ) {
	$erasers['kf-profile-images'] = array(
		'eraser_friendly_name' => __( 'تصاویر خصوصی خط فرمان', 'khat-farman' ),
		'callback' => static function ( $email ) {
			$user = get_user_by( 'email', $email );
			$removed = false;
			$retained = false;
			if ( $user ) {
				foreach ( kf_profile_media_types() as $limits ) {
					if ( metadata_exists( 'user', $user->ID, $limits['meta'] ) ) {
						$deleted = delete_user_meta( $user->ID, $limits['meta'] );
						$removed = $removed || $deleted;
						$retained = $retained || ! $deleted;
					}
				}
			}
			return array( 'items_removed' => $removed, 'items_retained' => $retained, 'messages' => array(), 'done' => true );
		},
	);
	return $erasers;
} );

