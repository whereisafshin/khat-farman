<?php
/**
 * بخش معرفی (Hero) با جستجوی زنده و برچسب‌ها.
 *
 * @package KhatFarman
 */

$hero_title     = kf_mod( 'kf_hero_title' );
$hero_highlight = kf_mod( 'kf_hero_highlight' );
$hero_subtitle  = kf_mod( 'kf_hero_subtitle' );
?>
<section class="hero">
	<div class="container hero__layout">
		<div class="hero__content">
			<h1 class="hero__title">
				<?php echo esc_html( $hero_title ); ?>
				<?php if ( $hero_highlight ) : ?>
					<span class="hero__highlight"><?php echo esc_html( $hero_highlight ); ?></span>
				<?php endif; ?>
			</h1>

			<?php if ( $hero_subtitle ) : ?>
				<p class="hero__subtitle"><?php echo esc_html( $hero_subtitle ); ?></p>
			<?php endif; ?>

			<div class="hero-search-wrap">
				<form id="kf-hero-search" class="hero-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php kf_icon_search( 20 ); ?>
					<label class="screen-reader-text" for="kf-hero-search-input"><?php esc_html_e( 'جستجو در مقالات', 'khat-farman' ); ?></label>
					<input id="kf-hero-search-input" type="search" name="s" dir="auto" placeholder="<?php echo esc_attr( kf_mod( 'kf_search_placeholder' ) ); ?>" autocomplete="off" aria-controls="kf-hero-search-results">
					<button type="submit" class="hero-search__submit"><?php esc_html_e( 'جست‌وجو', 'khat-farman' ); ?></button>
				</form>
				<div id="kf-hero-search-results" class="search-results" aria-live="polite" hidden></div>
			</div>

			<?php
			$tags = get_tags(
				array(
					'orderby'    => 'count',
					'order'      => 'DESC',
					'number'     => 8,
					'hide_empty' => true,
				)
			);
			if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) :
				?>
				<nav class="hero__tags" aria-label="<?php esc_attr_e( 'موضوع‌های پرطرفدار', 'khat-farman' ); ?>">
					<span class="hero__tags-label" aria-hidden="true"><?php esc_html_e( 'موضوع‌های پرطرفدار', 'khat-farman' ); ?></span>
					<?php foreach ( $tags as $tag ) : ?>
						<a class="chip" href="<?php echo esc_url( get_tag_link( $tag ) ); ?>"><?php echo esc_html( $tag->name ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>

		<?php if ( kf_terminal_mod( 'kf_terminal_enabled' ) ) : ?>
		<figure class="hero-terminal" data-speed="<?php echo esc_attr( kf_terminal_mod( 'kf_terminal_speed' ) ); ?>" data-animate="<?php echo kf_terminal_mod( 'kf_terminal_animate' ) ? '1' : '0'; ?>">
			<figcaption class="hero-terminal__bar">
				<span class="hero-terminal__lights" aria-hidden="true"><i></i><i></i><i></i></span>
				<span class="screen-reader-text"><?php esc_html_e( 'نمونه دستور در ترمینال', 'khat-farman' ); ?></span>
				<span dir="ltr" aria-hidden="true">bash</span>
				<button type="button" class="hero-terminal__stop" hidden><?php esc_html_e( 'نمایش کامل نمونه', 'khat-farman' ); ?></button>
			</figcaption>
			<pre class="hero-terminal__session" dir="ltr" tabindex="0"><code><?php
				$prompt = kf_terminal_mod( 'kf_terminal_prompt' );
				for ( $i = 1; $i <= 4; $i++ ) {
					$command = kf_terminal_mod( 'kf_terminal_command_' . $i );
					if ( '' === trim( $command ) ) {
						continue;
					}
					$output = kf_terminal_mod( 'kf_terminal_output_' . $i );
					?><span class="hero-terminal__command"><span class="hero-terminal__prompt" aria-hidden="true"><?php echo esc_html( $prompt . ' ' ); ?></span><?php echo esc_html( $command ); ?></span>
<span class="hero-terminal__output"><?php echo esc_html( $output ); ?></span>

<?php } ?><span class="hero-terminal__prompt hero-terminal__ready" aria-hidden="true"><?php echo esc_html( $prompt . ' ' ); ?><span class="hero-terminal__cursor"></span></span></code></pre>
		</figure>
		<?php endif; ?>
	</div>
</section>
