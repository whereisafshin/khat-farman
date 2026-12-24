<?php
/**
 * تنظیمات سفارشی‌ساز قالب خط فرمان.
 *
 * @package KhatFarman
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مقادیر پیش‌فرض تنظیمات قالب.
 *
 * @return array
 */
function kf_defaults() {
	return array(
		'kf_hero_title'            => __( 'آموزش‌های کاربردی لینوکس', 'khat-farman' ),
		'kf_hero_highlight'        => __( 'و راهنمای خط فرمان', 'khat-farman' ),
		'kf_hero_subtitle'         => __( 'آموزش‌های لینوکس، Bash، شبکه و امنیت را جست‌وجو کنید.', 'khat-farman' ),
		'kf_search_placeholder'    => __( 'دستورها و آموزش‌ها را جستجو کنید…', 'khat-farman' ),
		'kf_newsletter_title'      => __( 'خبرنامه هفتگی خط فرمان', 'khat-farman' ),
		'kf_newsletter_text'       => __( 'خلاصه‌ای از آموزش‌ها، خبرها و نکته‌های تازه، هر هفته در صندوق ایمیل شما.', 'khat-farman' ),
		'kf_newsletter_button'     => __( 'عضویت', 'khat-farman' ),
		'kf_newsletter_note'       => __( 'هر زمان بخواهید می‌توانید لغو عضویت کنید.', 'khat-farman' ),
		'kf_footer_text'           => __( '© ۲۰۲۶ خط فرمان. تمامی حقوق محفوظ است.', 'khat-farman' ),
		'kf_cheatsheet_category'   => 'cheatsheet',
	);
}

/**
 * دریافت یک تنظیم قالب با پیش‌فرض.
 *
 * @param string $key کلید.
 * @return string
 */
function kf_mod( $key ) {
	$defaults = kf_defaults();
	$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	return get_theme_mod( $key, $default );
}

/**
 * ثبت تنظیمات در سفارشی‌ساز.
 *
 * @param WP_Customize_Manager $wp_customize شیء سفارشی‌ساز.
 */
function kf_customize_register( $wp_customize ) {
	$defaults = kf_defaults();

	$wp_customize->add_panel(
		'kf_theme_panel',
		array(
			'title'       => __( 'تنظیمات قالب خط فرمان', 'khat-farman' ),
			'description' => __( 'معرفی سایت، جست‌وجو، خبرنامه، پابرگ و پیوندهای اجتماعی را تنظیم کنید.', 'khat-farman' ),
			'priority'    => 30,
		)
	);

	// بخش سربرگ (هیرو).
	$wp_customize->add_section(
		'kf_hero_section',
		array(
			'title' => __( 'معرفی و جست‌وجو', 'khat-farman' ),
			'priority' => 10,
			'panel' => 'kf_theme_panel',
		)
	);

	$hero_fields = array(
		'kf_hero_title'         => __( 'عنوان اصلی', 'khat-farman' ),
		'kf_hero_highlight'     => __( 'عنوان برجسته (خط دوم)', 'khat-farman' ),
		'kf_hero_subtitle'      => __( 'توضیح کوتاه', 'khat-farman' ),
		'kf_search_placeholder' => __( 'متن راهنمای کادر جستجو', 'khat-farman' ),
	);
	$i = 10;
	foreach ( $hero_fields as $key => $label ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $label,
				'section' => 'kf_hero_section',
				'type'    => 'text',
				'priority'=> $i,
			)
		);
		$i += 10;
	}

	// بخش خبرنامه.
	$wp_customize->add_section(
		'kf_newsletter_section',
		array(
			'title' => __( 'خبرنامه', 'khat-farman' ),
			'priority' => 20,
			'panel' => 'kf_theme_panel',
		)
	);

	$newsletter_fields = array(
		'kf_newsletter_title'  => array( __( 'عنوان خبرنامه', 'khat-farman' ), 'text' ),
		'kf_newsletter_text'   => array( __( 'توضیح خبرنامه', 'khat-farman' ), 'textarea' ),
		'kf_newsletter_button' => array( __( 'متن دکمه عضویت', 'khat-farman' ), 'text' ),
		'kf_newsletter_note'   => array( __( 'یادداشت زیر فرم', 'khat-farman' ), 'text' ),
	);
	$i = 10;
	foreach ( $newsletter_fields as $key => $config ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => ( 'textarea' === $config[1] ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'    => $config[0],
				'section'  => 'kf_newsletter_section',
				'type'     => $config[1],
				'priority' => $i,
			)
		);
		$i += 10;
	}

	// بخش عمومی.
	$wp_customize->add_section(
		'kf_general_section',
		array(
			'title' => __( 'پابرگ و دستهٔ برگه‌های تقلب', 'khat-farman' ),
			'priority' => 30,
			'panel' => 'kf_theme_panel',
		)
	);

	$wp_customize->add_setting(
		'kf_footer_text',
		array(
			'default'           => $defaults['kf_footer_text'],
			'sanitize_callback' => 'wp_kses_post',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'kf_footer_text',
		array(
			'label'   => __( 'متن پابرگ', 'khat-farman' ),
			'section' => 'kf_general_section',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'kf_cheatsheet_category',
		array(
			'default'           => $defaults['kf_cheatsheet_category'],
			'sanitize_callback' => 'sanitize_title',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		'kf_cheatsheet_category',
		array(
			'label'       => __( 'اسلاگ دسته «برگه‌های تقلب»', 'khat-farman' ),
			'description' => __( 'مقاله‌های این دسته در بخش برگه‌های تقلب صفحه اصلی نمایش داده می‌شوند.', 'khat-farman' ),
			'section'     => 'kf_general_section',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'kf_customize_register' );
function kf_social_networks() {
	return array(
		'telegram'  => array( 'label' => 'Telegram', 'path' => 'M21 3 3 10l5 2 2 6 3-4 5 4z M8 12 21 3' ),
		'x'         => array( 'label' => 'X', 'path' => 'M4 4h4l12 16h-4z M19 4 4 20' ),
		'linkedin'  => array( 'label' => 'LinkedIn', 'path' => 'M5 10v9m0-14v1m6 13v-9m0 4a4 4 0 0 1 8 0v5' ),
		'instagram' => array( 'label' => 'Instagram', 'path' => 'M8 3h8a5 5 0 0 1 5 5v8a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5ZM16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Zm1.5-5.5h.01' ),
		'youtube'   => array( 'label' => 'YouTube', 'path' => 'M7 5h10a4 4 0 0 1 4 4v6a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a4 4 0 0 1 4-4Zm3 4 5 3-5 3z' ),
		'whatsapp'  => array( 'label' => 'WhatsApp', 'path' => 'M20 12a8 8 0 0 1-12 7l-4 1 1-4a8 8 0 1 1 15-4ZM9 9c0 3 2 5 5 6l1-2-2-1-1 1-2-2 1-1-1-2z' ),
		'github'    => array( 'label' => 'GitHub', 'path' => 'M8 20c-4 0-3-3-5-3m13 3v-2c0-1-.3-2-1-2 4-.5 5-2 5-5 0-1-.4-2-1-3V5l-3 1a13 13 0 0 0-8 0L5 5v3c-.6 1-1 2-1 3 0 3 1 4.5 5 5-.7 0-1 1-1 2v2' ),
	);
}

function kf_sanitize_social_url( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = trim( $value );
	if ( strlen( $value ) > 2048 || wp_parse_url( $value, PHP_URL_USER ) !== null || wp_parse_url( $value, PHP_URL_PASS ) !== null || ! filter_var( $value, FILTER_VALIDATE_URL ) || ! in_array( wp_parse_url( $value, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
		return '';
	}
	return esc_url_raw( $value, array( 'http', 'https' ) );
}

function kf_customize_social( $customizer ) {
	$customizer->add_section( 'kf_social_section', array(
		'title'       => __( 'شبکه‌های اجتماعی پابرگ', 'khat-farman' ),
		'description' => __( 'نشانی کامل حساب رسمی را وارد کنید. شبکه‌های بدون نشانی در پابرگ نمایش داده نمی‌شوند.', 'khat-farman' ),
		'panel'       => 'kf_theme_panel',
		'priority'    => 40,
	) );
	foreach ( kf_social_networks() as $key => $network ) {
		$id = 'kf_social_' . $key;
		$customizer->add_setting( $id, array( 'sanitize_callback' => 'kf_sanitize_social_url' ) );
		$customizer->add_control( $id, array(
			'label'   => $network['label'],
			'section' => 'kf_social_section',
			'type'    => 'url',
		) );
	}
}
add_action( 'customize_register', 'kf_customize_social', 11 );

function kf_palettes() {
	return array(
		'midnight' => 'Midnight & Mint — پیشنهاد شده',
		'slate' => 'Slate & Indigo',
		'graphite' => 'Graphite & Copper',
	);
}

function kf_sanitize_palette( $value, $setting = null ) {
	return is_string( $value ) && isset( kf_palettes()[ $value ] ) ? $value : 'slate';
}

function kf_sanitize_toggle( $value, $setting = null ) {
	return in_array( $value, array( true, 1, '1' ), true );
}

// Native radio inputs retain keyboard navigation and Customizer setting binding.
function kf_palette_control( $customizer ) {
	class KF_Palette_Control extends WP_Customize_Control {
		public $type = 'radio';
		protected function render_content() {
			$swatches = array(
				'midnight' => array( '#101827 #182334 #23324A #EEF3FA #AAB8CF #6EE7D8 #A5B4FC #0D1C24', '#F6F8FC #FFFFFF #E8EEF5 #172338 #526174 #0F766E #4F46E5 #FFFFFF' ),
				'slate' => array( '#0F172A #182335 #223149 #E8EDF5 #AAB8CB #4F46E5 #A5B4FC #FFFFFF', '#F8FAFC #FFFFFF #E5EAF4 #172338 #475569 #4338CA #087C8C #FFFFFF' ),
				'graphite' => array( '#19181B #26242A #35313A #F3EEEB #C3B8B1 #F4B36D #78C9BA #21150B', '#FBF8F4 #FFFFFF #F3EBE2 #262022 #615953 #9A4A16 #0F766E #FFFFFF' ),
			);
			?>
			<fieldset class="kf-palette-cards">
				<legend class="customize-control-title"><?php echo esc_html( $this->label ); ?></legend>
				<?php foreach ( $this->choices as $value => $label ) : ?>
					<label class="kf-palette-card">
						<input type="radio" name="<?php echo esc_attr( $this->id ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php $this->link(); checked( $this->value(), $value ); ?>>
						<span class="kf-palette-card__content">
							<bdi><?php echo esc_html( $label ); ?></bdi>
							<?php foreach ( $swatches[ $value ] as $row ) : ?>
								<span class="kf-palette-card__swatches" aria-hidden="true" dir="ltr">
									<?php foreach ( explode( ' ', $row ) as $color ) : ?>
										<span style="background-color:<?php echo esc_attr( $color ); ?>"></span>
									<?php endforeach; ?>
								</span>
							<?php endforeach; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<?php
		}
	}
	$customizer->add_control( new KF_Palette_Control( $customizer, 'kf_palette', array(
		'label' => __( 'رنگ‌بندی', 'khat-farman' ),
		'section' => 'kf_palette_section',
		'choices' => kf_palettes(),
	) ) );
}

function kf_palette_control_styles() {
	wp_enqueue_style( 'kf-customizer', get_template_directory_uri() . '/assets/css/customizer.css', array(), filemtime( get_template_directory() . '/assets/css/customizer.css' ) );
}
add_action( 'customize_controls_enqueue_scripts', 'kf_palette_control_styles' );

function kf_customize_appearance( $customizer ) {
	$customizer->add_section( 'kf_palette_section', array(
		'title' => __( 'رنگ‌بندی سایت', 'khat-farman' ),
		'priority' => 29,
	) );
	$customizer->add_setting( 'kf_palette', array(
		'default' => 'slate',
		'type' => 'theme_mod',
		'transport' => 'refresh',
		'sanitize_callback' => 'kf_sanitize_palette',
		'capability' => 'edit_theme_options',
	) );
	kf_palette_control( $customizer );
	$customizer->add_setting( 'kf_initial_loader', array(
		'default' => true,
		'type' => 'theme_mod',
		'transport' => 'refresh',
		'sanitize_callback' => 'kf_sanitize_toggle',
		'capability' => 'edit_theme_options',
	) );
	$customizer->add_control( 'kf_initial_loader', array(
		'label' => __( 'لودینگ اولیه', 'khat-farman' ),
		'description' => __( 'نمونه در پیش‌نمایش نمایش داده می‌شود.', 'khat-farman' ),
		'section' => 'kf_palette_section',
		'type' => 'checkbox',
	) );
}
add_action( 'customize_register', 'kf_customize_appearance' );

// Plain text is deliberately preserved, including shell redirection and HTML examples.
function kf_terminal_defaults() {
	return array(
		'kf_terminal_enabled' => true,
		'kf_terminal_animate' => true,
		'kf_terminal_prompt' => 'user@linux:~$',
		'kf_terminal_speed' => 65,
		'kf_terminal_command_1' => 'whoami',
		'kf_terminal_output_1' => 'user',
		'kf_terminal_command_2' => 'pwd',
		'kf_terminal_output_2' => '/home/user',
		'kf_terminal_command_3' => 'uname -s',
		'kf_terminal_output_3' => 'Linux',
		'kf_terminal_command_4' => 'echo Hello',
		'kf_terminal_output_4' => 'Hello',
	);
}

function kf_terminal_text( $value, $limit, $multiline = false ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = wp_check_invalid_utf8( substr( $value, 0, $limit * 4 ) );
	$value = str_replace( array( "\r\n", "\r" ), "\n", $value );
	$value = preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]/', '', $value );
	if ( ! $multiline ) {
		$value = str_replace( array( "\n", "\t" ), ' ', $value );
	}
	// Count Unicode characters without requiring the optional mbstring extension.
	preg_match( '/^.{0,' . $limit . '}/us', $value, $match );
	return isset( $match[0] ) ? $match[0] : '';
}

function kf_terminal_sanitize( $value, $setting ) {
	$id = $setting->id;
	if ( in_array( $id, array( 'kf_terminal_enabled', 'kf_terminal_animate' ), true ) ) {
		return kf_sanitize_toggle( $value );
	}
	if ( 'kf_terminal_speed' === $id ) {
		return is_scalar( $value ) && is_numeric( $value ) ? max( 20, min( 150, (int) $value ) ) : 65;
	}
	if ( 'kf_terminal_prompt' === $id ) {
		return kf_terminal_text( $value, 24 );
	}
	return strpos( $id, 'kf_terminal_output_' ) === 0 ?
		kf_terminal_text( $value, 600, true ) : kf_terminal_text( $value, 120 );
}

function kf_terminal_mod( $id ) {
	$defaults = kf_terminal_defaults();
	return kf_terminal_sanitize( get_theme_mod( $id, $defaults[ $id ] ), (object) array( 'id' => $id ) );
}

function kf_customize_terminal( $customizer ) {
	$section = 'kf_terminal_section';
	$customizer->add_section( $section, array(
		'title' => __( 'ترمینال صفحهٔ اصلی', 'khat-farman' ),
		'description' => __( 'نمونه‌ها فقط متن نمایشی هستند. برای حذف یک نمونه، دستور آن را خالی کنید.', 'khat-farman' ),
		'priority' => 31,
	) );
	$fields = array(
		'kf_terminal_enabled' => array( __( 'نمایش ترمینال', 'khat-farman' ), 'checkbox' ),
		'kf_terminal_animate' => array( __( 'پویانمایی تایپ', 'khat-farman' ), 'checkbox' ),
		'kf_terminal_prompt' => array( __( 'اعلان فرمان (حداکثر ۲۴ نویسه)', 'khat-farman' ), 'text' ),
		'kf_terminal_speed' => array( __( 'فاصلهٔ تایپ (میلی‌ثانیه)', 'khat-farman' ), 'number' ),
	);
	for ( $i = 1; $i <= 4; $i++ ) {
		$fields[ 'kf_terminal_command_' . $i ] = array( sprintf( __( 'دستور %d (حداکثر ۱۲۰ نویسه)', 'khat-farman' ), $i ), 'text' );
		$fields[ 'kf_terminal_output_' . $i ] = array( sprintf( __( 'خروجی %d (حداکثر ۶۰۰ نویسه)', 'khat-farman' ), $i ), 'textarea' );
	}
	foreach ( kf_terminal_defaults() as $id => $default ) {
		$customizer->add_setting( $id, array(
			'default' => $default,
			'type' => 'theme_mod',
			'capability' => 'edit_theme_options',
			'transport' => 'refresh',
			'sanitize_callback' => 'kf_terminal_sanitize',
		) );
		$customizer->add_control( $id, array(
			'label' => $fields[ $id ][0],
			'type' => $fields[ $id ][1],
			'section' => $section,
			'input_attrs' => 'kf_terminal_speed' === $id ? array( 'min' => 20, 'max' => 150, 'step' => 1 ) : array( 'dir' => 'ltr' ),
		) );
	}
	class KF_Terminal_Reset_Control extends WP_Customize_Control {
		protected function render_content() {
			?>
			<button type="button" class="button" id="kf-terminal-reset"><?php esc_html_e( 'بازگردانی پیش‌فرض‌های ترمینال', 'khat-farman' ); ?></button>
			<?php
		}
	}
	$customizer->add_control( new KF_Terminal_Reset_Control( $customizer, 'kf_terminal_reset', array(
		'section' => $section,
		'settings' => 'kf_terminal_enabled',
		'priority' => 100,
	) ) );
}
add_action( 'customize_register', 'kf_customize_terminal' );

function kf_terminal_controls_script() {
	wp_enqueue_script( 'kf-terminal-controls', get_template_directory_uri() . '/assets/js/terminal-controls.js', array( 'customize-controls' ), filemtime( get_template_directory() . '/assets/js/terminal-controls.js' ), true );
	wp_add_inline_script( 'kf-terminal-controls', 'var kfTerminalDefaults = ' . wp_json_encode( kf_terminal_defaults(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'customize_controls_enqueue_scripts', 'kf_terminal_controls_script' );
