<?php
/**
 * Modern Gas child theme – bootstrap.
 *
 * Customisation layer on top of the Astra parent theme:
 *  - loads brand fonts, styles and scripts
 *  - adds a top bar above the Astra header (hook)
 *  - registers Customizer settings for the homepage (inc/customizer.php)
 *  - small hardening tweaks (inc/hardening.php)
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MG_THEME_VER', '1.1.0' );
define( 'MG_THEME_DIR', get_stylesheet_directory() );
define( 'MG_THEME_URI', get_stylesheet_directory_uri() );

require_once MG_THEME_DIR . '/inc/helpers.php';
require_once MG_THEME_DIR . '/inc/customizer.php';
require_once MG_THEME_DIR . '/inc/hardening.php';
require_once MG_THEME_DIR . '/inc/pages.php';
require_once MG_THEME_DIR . '/inc/setup.php';

/**
 * Theme setup.
 */
function mg_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_image_size( 'mg-card', 640, 400, true );

	register_nav_menus(
		array(
			'mg-footer-links' => __( 'Footer – Quick Links', 'moderngas' ),
		)
	);
}
add_action( 'after_setup_theme', 'mg_setup' );

/**
 * Styles and scripts. Priority 20 so we load after Astra.
 */
function mg_enqueue_assets() {
	wp_enqueue_style(
		'moderngas-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'moderngas', get_stylesheet_uri(), array( 'astra-theme-css' ), MG_THEME_VER );
	wp_enqueue_script( 'moderngas', MG_THEME_URI . '/assets/js/main.js', array(), MG_THEME_VER, true );
}
add_action( 'wp_enqueue_scripts', 'mg_enqueue_assets', 20 );

/**
 * Speed up Google Fonts with preconnect.
 */
function mg_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'mg_resource_hints', 10, 2 );

/**
 * Body class for the custom homepage (lets CSS go full-width).
 */
function mg_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'mg-front';
	}
	return $classes;
}
add_filter( 'body_class', 'mg_body_class' );

/**
 * Top bar above the Astra header (MMU-style utility bar).
 */
function mg_top_bar() {
	$phone = mg_opt( 'phone' );
	$email = mg_opt( 'email' );
	$hours = mg_opt( 'hours' );
	?>
	<div class="mg-topbar" role="complementary" aria-label="<?php esc_attr_e( 'Contact information', 'moderngas' ); ?>">
		<div class="mg-wrap">
			<div class="mg-topbar__info">
				<?php if ( $phone ) : ?>
					<span><?php mg_icon( 'phone' ); ?><a href="tel:<?php echo esc_attr( mg_tel( $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></span>
				<?php endif; ?>
				<?php if ( $email ) : ?>
					<span class="mg-topbar__hide-sm"><?php mg_icon( 'mail' ); ?><a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esc_html( antispambot( $email ) ); ?></a></span>
				<?php endif; ?>
				<?php if ( $hours ) : ?>
					<span class="mg-topbar__hide-sm"><?php mg_icon( 'clock' ); ?><?php echo esc_html( $hours ); ?></span>
				<?php endif; ?>
			</div>
			<div class="mg-topbar__right">
				<?php mg_social_links(); ?>
				<a class="mg-btn mg-btn--flame mg-btn--sm" href="<?php echo esc_url( mg_link( 'order_url' ) ); ?>"><?php echo esc_html( mg_opt( 'order_label' ) ); ?></a>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'astra_header_before', 'mg_top_bar' );

/**
 * Floating WhatsApp button (common way Ugandan customers order gas).
 */
function mg_whatsapp_button() {
	$wa = mg_opt( 'whatsapp' );
	if ( ! $wa ) {
		return;
	}
	$text = rawurlencode( __( 'Hello Modern Gas, I would like to order a gas refill.', 'moderngas' ) );
	printf(
		'<a class="mg-wa" href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s</a>',
		esc_url( 'https://wa.me/' . preg_replace( '/\D/', '', $wa ) . '?text=' . $text ),
		esc_attr__( 'Chat with us on WhatsApp', 'moderngas' ),
		mg_svg( 'whatsapp' ) // phpcs:ignore WordPress.Security.EscapeOutput -- static, trusted SVG.
	);
}
add_action( 'wp_footer', 'mg_whatsapp_button' );
