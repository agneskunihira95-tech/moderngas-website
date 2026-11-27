<?php
/**
 * Customizer settings: lets the client's non-technical staff edit the homepage
 * from Appearance → Customize → Modern Gas Homepage (no code needed).
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field map: section => [ key => [ label, type ] ].
 * Types: text, textarea, url, email, number, image.
 */
function mg_customizer_fields() {
	$slides = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$slides[ "slide{$i}_title" ] = array( "Slide {$i} – Heading", 'text' );
		$slides[ "slide{$i}_text" ]  = array( "Slide {$i} – Text", 'textarea' );
		$slides[ "slide{$i}_btn" ]   = array( "Slide {$i} – Button label", 'text' );
		$slides[ "slide{$i}_url" ]   = array( "Slide {$i} – Button link (e.g. /shop/)", 'text' );
		$slides[ "slide{$i}_badge" ] = array( "Slide {$i} – Badge on the photo", 'text' );
		$slides[ "slide{$i}_img" ]   = array( "Slide {$i} – Photo (landscape, at least 900px wide)", 'image' );
	}

	$quick = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$quick[ "quick{$i}_title" ] = array( "Card {$i} – Title", 'text' );
		$quick[ "quick{$i}_text" ]  = array( "Card {$i} – Text", 'text' );
		$quick[ "quick{$i}_url" ]   = array( "Card {$i} – Link", 'text' );
	}

	$why = array(
		'why_title' => array( 'Heading', 'text' ),
		'why_text'  => array( 'Intro text', 'textarea' ),
		'why_img'   => array( 'Main photo', 'image' ),
		'why_img2'  => array( 'Small photo', 'image' ),
	);
	for ( $i = 1; $i <= 4; $i++ ) {
		$why[ "feat{$i}_title" ] = array( "Feature {$i} – Title", 'text' );
		$why[ "feat{$i}_text" ]  = array( "Feature {$i} – Text", 'text' );
	}

	$stats = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$stats[ "stat{$i}_num" ]   = array( "Counter {$i} – Number", 'number' );
		$stats[ "stat{$i}_label" ] = array( "Counter {$i} – Label", 'text' );
	}

	$brands = array( 'brands_title' => array( 'Heading', 'text' ) );

	return array(
		'mg_contact'  => array(
			'title'  => __( 'Contact & Top Bar', 'moderngas' ),
			'fields' => array(
				'phone'       => array( 'Phone number', 'text' ),
				'whatsapp'    => array( 'WhatsApp number (e.g. 256700000000)', 'text' ),
				'email'       => array( 'Email address', 'email' ),
				'address'     => array( 'Physical address', 'textarea' ),
				'hours'       => array( 'Opening hours', 'text' ),
				'facebook'    => array( 'Facebook URL', 'url' ),
				'instagram'   => array( 'Instagram URL', 'url' ),
				'x'           => array( 'X (Twitter) URL', 'url' ),
				'tiktok'      => array( 'TikTok URL', 'url' ),
				'order_label' => array( 'Order button label', 'text' ),
				'order_url'   => array( 'Order button link', 'text' ),
			),
		),
		'mg_hero'     => array( 'title' => __( 'Hero Slider', 'moderngas' ), 'fields' => $slides ),
		'mg_quick'    => array( 'title' => __( 'Quick Action Cards', 'moderngas' ), 'fields' => $quick ),
		'mg_why'      => array( 'title' => __( 'Why Choose Us', 'moderngas' ), 'fields' => $why ),
		'mg_director' => array(
			'title'  => __( "Director's Message", 'moderngas' ),
			'fields' => array(
				'dir_heading' => array( 'Heading', 'text' ),
				'dir_message' => array( 'Message', 'textarea' ),
				'dir_name'    => array( 'Name', 'text' ),
				'dir_role'    => array( 'Role / Title', 'text' ),
				'dir_img'     => array( 'Photo (portrait)', 'image' ),
				'dir_url'     => array( '"Read more" link', 'text' ),
			),
		),
		'mg_stats'    => array( 'title' => __( 'Counters', 'moderngas' ), 'fields' => $stats ),
		'mg_brands'   => array( 'title' => __( 'Brands We Stock', 'moderngas' ), 'fields' => $brands ),
		'mg_cta'      => array(
			'title'  => __( 'Call to Action Band', 'moderngas' ),
			'fields' => array(
				'cta_title' => array( 'Heading', 'text' ),
				'cta_text'  => array( 'Text', 'text' ),
			),
		),
	);
}

/**
 * Register panel, sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 */
function mg_customize_register( $wp_customize ) {
	$defaults = mg_defaults();

	$wp_customize->add_panel(
		'mg_panel',
		array(
			'title'    => __( 'Modern Gas Homepage', 'moderngas' ),
			'priority' => 25,
		)
	);

	$sanitizers = array(
		'text'     => 'sanitize_text_field',
		'textarea' => 'sanitize_textarea_field',
		'url'      => 'esc_url_raw',
		'email'    => 'sanitize_email',
		'number'   => 'absint',
		'image'    => 'esc_url_raw',
	);

	$priority = 10;
	foreach ( mg_customizer_fields() as $section_id => $section ) {
		$wp_customize->add_section(
			$section_id,
			array(
				'title'    => $section['title'],
				'panel'    => 'mg_panel',
				'priority' => $priority += 10,
			)
		);

		foreach ( $section['fields'] as $key => $field ) {
			list( $label, $type ) = $field;
			$setting_id           = 'mg_' . $key;

			$wp_customize->add_setting(
				$setting_id,
				array(
					'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
					'sanitize_callback' => $sanitizers[ $type ],
					'transport'         => 'refresh',
				)
			);

			if ( 'image' === $type ) {
				$wp_customize->add_control(
					new WP_Customize_Image_Control(
						$wp_customize,
						$setting_id,
						array(
							'label'   => $label,
							'section' => $section_id,
						)
					)
				);
			} else {
				$wp_customize->add_control(
					$setting_id,
					array(
						'label'   => $label,
						'section' => $section_id,
						'type'    => $type,
					)
				);
			}
		}
	}
}
add_action( 'customize_register', 'mg_customize_register' );
