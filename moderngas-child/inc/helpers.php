<?php
/**
 * Helper functions: options, links, icons, social links.
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default values for every Customizer setting.
 * Text in [brackets] is a placeholder – replace it with the client's real details
 * in Appearance → Customize → Modern Gas Homepage.
 * Image settings default to '' and fall back to the photos in assets/img (see mg_img()).
 */
function mg_defaults() {
	return array(
		// Contact.
		'phone'          => '+256 7XX XXX XXX',
		'whatsapp'       => '',
		'email'          => 'info@moderngas.example',
		'address'        => '[Plot / Street], [Town], Uganda',
		'hours'          => 'Mon – Sun: 7:00am – 9:00pm',
		'facebook'       => '',
		'instagram'      => '',
		'x'              => '',
		'tiktok'         => '',
		'order_label'    => 'Order Gas',
		'order_url'      => '/order-refill/',

		// Hero slides.
		'slide1_title'   => 'Clean cooking gas, delivered to your door',
		'slide1_text'    => 'Genuine LPG cylinders and quick refills for homes, restaurants, schools and hotels.',
		'slide1_btn'     => 'Order a Refill',
		'slide1_url'     => '/order-refill/',
		'slide1_img'     => '',
		'slide1_badge'   => 'Same-day delivery',
		'slide2_title'   => 'Every cylinder size, every major brand',
		'slide2_text'    => 'From 6kg home cylinders to 45kg commercial cylinders – new cylinders, refills and accessories in stock.',
		'slide2_btn'     => 'Shop Products',
		'slide2_url'     => '/shop/',
		'slide2_img'     => '',
		'slide2_badge'   => 'Shell, Total, Stabex, Oryx and more',
		'slide3_title'   => 'Safety first, every time',
		'slide3_text'    => 'Every cylinder is checked for leaks and correct weight before it leaves our depot.',
		'slide3_btn'     => 'Gas Safety Tips',
		'slide3_url'     => '/blog/',
		'slide3_img'     => '',
		'slide3_badge'   => 'Leak-checked and weighed',

		// Quick actions.
		'quick1_title'   => 'Refill a Cylinder',
		'quick1_text'    => 'Request a refill and we deliver it the same day.',
		'quick1_url'     => '/order-refill/',
		'quick2_title'   => 'Buy a New Cylinder',
		'quick2_text'    => 'Complete starter kits, regulators and burners.',
		'quick2_url'     => '/shop/',
		'quick3_title'   => 'Track Your Order',
		'quick3_text'    => 'Use your order number and phone to check status.',
		'quick3_url'     => '/track-order/',

		// Why choose us.
		'why_title'      => 'Why customers choose Modern Gas',
		'why_text'       => 'Modern Gas Suppliers Uganda Ltd supplies safe, affordable and reliable cooking gas to households, restaurants, schools and businesses – with friendly service from people who know gas.',
		'why_img'        => '',
		'why_img2'       => '',
		'feat1_title'    => 'Fast Delivery',
		'feat1_text'     => 'Same-day delivery by our own riders, straight to your kitchen.',
		'feat2_title'    => 'Genuine & Full Weight',
		'feat2_text'     => 'Sealed cylinders from licensed brands, weighed before delivery.',
		'feat3_title'    => 'Fair Prices',
		'feat3_text'     => 'Transparent refill prices with no hidden charges.',
		'feat4_title'    => 'Safety Support',
		'feat4_text'     => 'Free advice on safe installation and leak checks.',

		// Director's message.
		'dir_heading'    => 'A word from our Director',
		'dir_message'    => '[Write a short welcome message from the business owner here – who you are, what you stand for and your promise to customers.]',
		'dir_name'       => '[Director Name]',
		'dir_role'       => 'Managing Director, Modern Gas Suppliers Uganda Ltd',
		'dir_img'        => '',
		'dir_url'        => '/about/',

		// Counters.
		'stat1_num'      => 1500,
		'stat1_label'    => 'Happy Customers',
		'stat2_num'      => 10000,
		'stat2_label'    => 'Cylinders Refilled',
		'stat3_num'      => 5,
		'stat3_label'    => 'Years in Business',
		'stat4_num'      => 3,
		'stat4_label'    => 'Delivery Bikes',

		// Brands.
		'brands_title'   => 'Brands we stock',

		// CTA.
		'cta_title'      => 'Running low on gas?',
		'cta_text'       => 'Order a refill now and we will bring it to you.',
	);
}

/**
 * URL of a bundled photo in assets/img.
 *
 * @param string $file File name, e.g. "hero-stock.webp".
 * @return string
 */
function mg_asset( $file ) {
	return MG_THEME_URI . '/assets/img/' . $file;
}

/**
 * Image for a Customizer setting: the uploaded image if set, otherwise the bundled photo.
 *
 * @param string $key      Option key (without mg_ prefix).
 * @param string $fallback Bundled file name.
 * @return string
 */
function mg_img( $key, $fallback ) {
	$url = (string) mg_opt( $key );
	return '' !== $url ? $url : mg_asset( $fallback );
}

/** Fallback photo for each hero slide. */
function mg_slide_images() {
	return array(
		1 => 'hero-delivery.webp',
		2 => 'hero-stock.webp',
		3 => 'hero-safety.webp',
	);
}

/** Brands we stock: name => photo. */
function mg_brands() {
	return array(
		'Shell Gas' => 'brand-shell.webp',
		'Total'     => 'brand-total.webp',
		'Stabex'    => 'brand-stabex.webp',
		'Oryx'      => 'brand-oryx.webp',
		'Mogas'     => 'brand-mogas.webp',
		'VenGas'    => 'brand-vengas.webp',
	);
}

/** Homepage gallery: photo => caption. */
function mg_gallery_items() {
	return array(
		'team-group.webp'        => __( 'The Modern Gas team', 'moderngas' ),
		'gallery-bike.webp'      => __( 'Deliveries by motorcycle', 'moderngas' ),
		'gallery-racks.webp'     => __( 'Stock ready at the depot', 'moderngas' ),
		'gallery-customer.webp'  => __( 'Happy customers', 'moderngas' ),
		'gallery-tricycle.webp'  => __( 'Bulk delivery tricycle', 'moderngas' ),
	);
}

/** What we sell: category slug => [title, text, photo]. */
function mg_sell_categories() {
	return array(
		'gas-refills'     => array( __( 'Gas Refills', 'moderngas' ), __( '6kg, 12kg and 45kg refills of all major brands.', 'moderngas' ), 'product-refill-6kg.webp' ),
		'gas-cylinders'   => array( __( 'New Cylinders', 'moderngas' ), __( 'Full cylinders and complete starter kits.', 'moderngas' ), 'product-cylinder-12kg.webp' ),
		'cookers-burners' => array( __( 'Cookers & Burners', 'moderngas' ), __( 'Single burners, table-top stoves and grills.', 'moderngas' ), 'product-stove.webp' ),
		'accessories'     => array( __( 'Accessories', 'moderngas' ), __( 'Regulators, hose pipes and gas lighters.', 'moderngas' ), 'product-regulator.webp' ),
	);
}

/**
 * Link for a "What we sell" card: the WooCommerce category if it exists, else the order page.
 */
function mg_category_link( $slug ) {
	if ( taxonomy_exists( 'product_cat' ) ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}
	return mg_link( 'order_url' );
}

/**
 * Echo a framed photo.
 *
 * @param string $url     Image URL.
 * @param string $alt     Alt text.
 * @param string $class   Extra classes.
 * @param string $caption Optional caption.
 * @param bool   $lazy    Lazy-load (false for the first hero image).
 */
function mg_photo( $url, $alt, $class = '', $caption = '', $lazy = true ) {
	printf(
		'<figure class="mg-photo %1$s"><img src="%2$s" alt="%3$s"%4$s decoding="async">%5$s</figure>',
		esc_attr( $class ),
		esc_url( $url ),
		esc_attr( $alt ),
		$lazy ? ' loading="lazy"' : '',
		$caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : ''
	);
}

/**
 * Get a theme option with its default.
 *
 * @param string $key Option key.
 * @return mixed
 */
function mg_opt( $key ) {
	$defaults = mg_defaults();
	return get_theme_mod( 'mg_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
}

/**
 * Turn a relative path option (e.g. "/shop/") into a full URL.
 *
 * @param string $key Option key.
 * @return string
 */
function mg_link( $key ) {
	$url = (string) mg_opt( $key );
	if ( '' === $url ) {
		return home_url( '/' );
	}
	return ( 0 === strpos( $url, '/' ) ) ? home_url( $url ) : $url;
}

/**
 * Clean a phone number for tel: links.
 */
function mg_tel( $phone ) {
	return preg_replace( '/[^\d+]/', '', (string) $phone );
}

/**
 * Inline SVG icons (no icon font = faster page).
 *
 * @param string $name Icon name.
 * @return string
 */
function mg_svg( $name ) {
	$icons = array(
		// Filled (top bar / footer).
		'phone'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z"/></svg>',
		'mail'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
		'clock'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 10.4 3.5 2.1-.8 1.3L11 13V7h2v5.4z"/></svg>',
		'pin'       => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>',
		'facebook'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3c-2.8 0-4 1.7-4 4.5V11H7v4h3v9h4v-9h3l1-4h-4V8.8c0-.5.3-.8 1-.8z"/></svg>',
		'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm6-7.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0zM21.9 8c-.1-1.6-.4-3-1.6-4.2S17.7 2.2 16 2.1C14.4 2 9.6 2 8 2.1c-1.6.1-3 .4-4.2 1.6S2.2 6.4 2.1 8C2 9.6 2 14.4 2.1 16c.1 1.6.4 3 1.6 4.2s2.6 1.5 4.2 1.6c1.6.1 6.4.1 8 0 1.6-.1 3-.4 4.2-1.6s1.5-2.6 1.6-4.2c.1-1.6.1-6.4 0-8z"/></svg>',
		'x'         => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.5l11.2 14.5z"/></svg>',
		'tiktok'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.6 2h-3.4v13.6a2.9 2.9 0 1 1-2-2.8V9.3a6.3 6.3 0 1 0 5.4 6.3V8.7a7.6 7.6 0 0 0 4.4 1.4V6.7a4.4 4.4 0 0 1-4.4-4.7z"/></svg>',
		'whatsapp'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1-.4-.1-1-.3-1.7-.6a13 13 0 0 1-5-4.4c-.4-.5-1-1.5-1-2.8 0-1.4.7-2 1-2.3.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.7 1.2 1.6 1.9 1 .9 1.9 1.2 2.2 1.4.3.1.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg>',
		// Line icons (feature cards).
		'truck'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 4h13v12H1z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="17.5" cy="18.5" r="2"/></svg>',
		'cylinder'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 2h6v3H9z"/><rect x="5" y="5" width="14" height="17" rx="5"/><path d="M5 11h14"/></svg>',
		'search'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>',
		'shield'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
		'scale'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M5 21h14M6 7h12"/><path d="m6 7-3 7a3 3 0 0 0 6 0zM18 7l-3 7a3 3 0 0 0 6 0z"/></svg>',
		'tag'       => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>',
		'flame'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22c4 0 7-3 7-7 0-5-5-8-5-13-3 2-5 5-5 8-1-1-2-2-2-4-2 2-2 5-2 7 0 5 3 9 7 9z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * Echo an icon.
 */
function mg_icon( $name ) {
	echo mg_svg( $name ); // phpcs:ignore WordPress.Security.EscapeOutput -- static, trusted SVG.
}

/**
 * Echo social links (only the ones filled in the Customizer).
 */
function mg_social_links() {
	$networks = array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'x'         => 'X (Twitter)',
		'tiktok'    => 'TikTok',
		'whatsapp'  => 'WhatsApp',
	);
	$out = '';
	foreach ( $networks as $key => $label ) {
		$val = mg_opt( $key );
		if ( ! $val ) {
			continue;
		}
		$url  = ( 'whatsapp' === $key ) ? 'https://wa.me/' . preg_replace( '/\D/', '', $val ) : $val;
		$out .= sprintf(
			'<a href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			esc_attr( $label ),
			mg_svg( $key )
		);
	}
	if ( $out ) {
		echo '<div class="mg-social">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
	}
}
