<?php
/**
 * One-click site setup: Appearance → Modern Gas Setup.
 *
 * Loads the bundled photos into the Media Library, sets the logo and site icon,
 * creates and organises the pages, menus, blog posts and notices, and (when
 * WooCommerce is active) the product categories and products with their photos.
 *
 * Safe to run more than once: anything that already exists is kept, and pages
 * the client has already written are not overwritten.
 * Written for PHP 7.2+ (no arrow functions or typed properties).
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =====================================================================
 * Admin page, notice and request handling
 * ===================================================================== */

function mg_setup_menu() {
	add_theme_page( __( 'Modern Gas Setup', 'moderngas' ), __( 'Modern Gas Setup', 'moderngas' ), 'manage_options', 'mg-setup', 'mg_setup_page' );
}
add_action( 'admin_menu', 'mg_setup_menu' );

function mg_setup_notice() {
	if ( get_option( 'mg_setup_done' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'appearance_page_mg-setup' === $screen->id ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s <a class="button button-primary" href="%3$s">%4$s</a></p></div>',
		esc_html__( 'Modern Gas theme:', 'moderngas' ),
		esc_html__( 'load the logo, photos, pages, menu, blog posts and products in one click.', 'moderngas' ),
		esc_url( admin_url( 'themes.php?page=mg-setup' ) ),
		esc_html__( 'Open setup', 'moderngas' )
	);
}
add_action( 'admin_notices', 'mg_setup_notice' );

function mg_setup_handle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'moderngas' ) );
	}
	check_admin_referer( 'mg_run_setup' );
	$log = mg_run_setup();
	set_transient( 'mg_setup_log_' . get_current_user_id(), $log, HOUR_IN_SECONDS );
	wp_safe_redirect( admin_url( 'themes.php?page=mg-setup&done=1' ) );
	exit;
}
add_action( 'admin_post_mg_run_setup', 'mg_setup_handle' );

function mg_setup_page() {
	$log = get_transient( 'mg_setup_log_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Modern Gas Setup', 'moderngas' ); ?></h1>
		<p style="max-width:720px"><?php esc_html_e( 'This loads everything the Modern Gas theme needs. It is safe to run again: existing content is kept and pages you have already written are not overwritten.', 'moderngas' ); ?></p>
		<ol style="max-width:720px">
			<li><?php esc_html_e( 'Adds the Modern Gas photos to the Media Library with alt text, and sets the logo and site icon.', 'moderngas' ); ?></li>
			<li><?php esc_html_e( 'Creates the pages Home, About Us, Order a Refill, Track Your Order, Gallery, Blog and Contact Us, each with a banner photo.', 'moderngas' ); ?></li>
			<li><?php esc_html_e( 'Sets the homepage and blog page, friendly URLs, and the main and footer menus.', 'moderngas' ); ?></li>
			<li><?php esc_html_e( 'Publishes three gas-safety articles and two notices, and removes the WordPress sample post and page.', 'moderngas' ); ?></li>
			<li><?php esc_html_e( 'If WooCommerce is active: sets Uganda Shillings, cash/Mobile Money on delivery, product categories and 11 products with photos. Prices are left for you to enter.', 'moderngas' ); ?></li>
		</ol>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'mg_run_setup' ); ?>
			<input type="hidden" name="action" value="mg_run_setup">
			<?php submit_button( get_option( 'mg_setup_done' ) ? __( 'Run setup again', 'moderngas' ) : __( 'Run setup', 'moderngas' ), 'primary large' ); ?>
		</form>
		<?php if ( $log && ! empty( $_GET['done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<h2><?php esc_html_e( 'What was done', 'moderngas' ); ?></h2>
			<ul style="list-style:disc;padding-left:20px;max-width:820px">
				<?php foreach ( $log as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><?php esc_html_e( 'View site', 'moderngas' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Customize homepage text', 'moderngas' ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
}

/* =====================================================================
 * Main routine
 * ===================================================================== */

/**
 * Run every setup step and return a human-readable log.
 *
 * @return string[]
 */
function mg_run_setup() {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';

	$log = array();

	/* 1. Images */
	$count = 0;
	foreach ( array_keys( mg_setup_alt_texts() ) as $file ) {
		if ( mg_setup_attach( $file ) ) {
			$count++;
		}
	}
	$log[] = sprintf( 'Media Library: %d Modern Gas photos available (with alt text).', $count );

	/* 2. Identity */
	$logo = mg_setup_attach( 'logo.png' );
	if ( $logo ) {
		set_theme_mod( 'custom_logo', $logo );
		$log[] = 'Logo set (Modern Gas Suppliers Uganda Ltd).';
	}
	$icon = mg_setup_attach( 'site-icon.png' );
	if ( $icon ) {
		update_option( 'site_icon', $icon );
		$log[] = 'Site icon (browser tab) set.';
	}
	if ( in_array( get_option( 'blogname' ), array( '', 'Modern Gas', 'My WordPress Website', 'BIT' ), true ) ) {
		update_option( 'blogname', 'Modern Gas Suppliers Uganda Ltd' );
		$log[] = 'Site title set to "Modern Gas Suppliers Uganda Ltd".';
	}
	if ( in_array( get_option( 'blogdescription' ), array( '', 'Just another WordPress site' ), true ) ) {
		update_option( 'blogdescription', 'Safe, affordable cooking gas delivered to your door' );
		$log[] = 'Tagline set.';
	}
	if ( 'astra' === get_template() ) {
		$astra = get_option( 'astra-settings', array() );
		if ( ! is_array( $astra ) ) {
			$astra = array();
		}
		$astra['display-site-title-responsive']   = array( 'desktop' => false, 'tablet' => false, 'mobile' => false );
		$astra['display-site-tagline-responsive'] = array( 'desktop' => false, 'tablet' => false, 'mobile' => false );
		$astra['ast-header-responsive-logo-width'] = array( 'desktop' => 190, 'tablet' => 170, 'mobile' => 150 );
		update_option( 'astra-settings', $astra );
		$log[] = 'Astra header: logo only (site title text hidden), logo width 190px.';
	}

	/* 3. Customizer photos (so they show in Appearance → Customize and can be swapped) */
	$mods = array(
		'mg_slide1_img' => 'hero-delivery.webp',
		'mg_slide2_img' => 'hero-stock.webp',
		'mg_slide3_img' => 'hero-safety.webp',
		'mg_why_img'    => 'why-us.webp',
		'mg_why_img2'   => 'depot-truck.webp',
		'mg_dir_img'    => 'director.webp',
	);
	foreach ( $mods as $mod => $file ) {
		$id = mg_setup_attach( $file );
		if ( $id && ! get_theme_mod( $mod ) ) {
			set_theme_mod( $mod, wp_get_attachment_url( $id ) );
		}
	}
	$log[] = 'Homepage slider, "Why choose us" and Director photos linked in the Customizer.';

	/* 4. WooCommerce (before menus, so the Shop page exists) */
	$log = array_merge( $log, mg_setup_woocommerce() );

	/* 5. Pages */
	$page_ids = array();
	foreach ( mg_setup_pages() as $slug => $p ) {
		$result             = mg_setup_page_upsert( $slug, $p );
		$page_ids[ $slug ]  = $result[0];
		$log[]              = $result[1];
	}

	/* 6. Reading settings + permalinks */
	if ( ! empty( $page_ids['home'] ) && ! empty( $page_ids['blog'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids['home'] );
		update_option( 'page_for_posts', $page_ids['blog'] );
		$log[] = 'Settings → Reading: homepage = Home, posts page = Blog.';
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		if ( got_url_rewrite() ) {
			update_option( 'permalink_structure', '/%postname%/' );
			$log[] = 'Friendly URLs turned on (Settings → Permalinks → Post name).';
		} else {
			$log[] = 'Friendly URLs NOT turned on: your server has no mod_rewrite. In WampServer tick Apache → Apache modules → rewrite_module, then set Settings → Permalinks → Post name.';
		}
	}

	/* 7. Blog posts and notices */
	$log = array_merge( $log, mg_setup_posts() );

	/* 8. Menus */
	$log = array_merge( $log, mg_setup_menus( $page_ids ) );

	flush_rewrite_rules( false );
	update_option( 'mg_setup_done', current_time( 'mysql' ) );
	$log[] = 'Done. Next: Appearance → Customize → Modern Gas Homepage to enter the real phone number, address, director name and counters.';
	return $log;
}

/* =====================================================================
 * Media
 * ===================================================================== */

/** file name => alt text (from assets/img/alt-text.txt). */
function mg_setup_alt_texts() {
	static $alts = null;
	if ( null !== $alts ) {
		return $alts;
	}
	$alts = array();
	$path = MG_THEME_DIR . '/assets/img/alt-text.txt';
	if ( file_exists( $path ) ) {
		foreach ( file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			$parts = explode( "\t", $line, 2 );
			if ( 2 === count( $parts ) ) {
				$alts[ trim( $parts[0] ) ] = trim( $parts[1] );
			}
		}
	}
	return $alts;
}

/**
 * Import a bundled image into the Media Library once and return its attachment ID.
 *
 * @param string $file File name in assets/img.
 * @return int
 */
function mg_setup_attach( $file ) {
	$map = get_option( 'mg_setup_media', array() );
	if ( ! is_array( $map ) ) {
		$map = array();
	}
	if ( ! empty( $map[ $file ] ) && 'attachment' === get_post_type( (int) $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$path = MG_THEME_DIR . '/assets/img/' . $file;
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	$bits = wp_upload_bits( $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $bits['error'] ) ) {
		return 0;
	}
	$alts  = mg_setup_alt_texts();
	$alt   = isset( $alts[ $file ] ) ? $alts[ $file ] : ( 'logo.png' === $file ? 'Modern Gas Suppliers Uganda Ltd logo' : 'Modern Gas Suppliers' );
	$type  = wp_check_filetype( $bits['file'] );
	$id    = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			'post_title'     => $alt,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$bits['file']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	$meta = wp_generate_attachment_metadata( $id, $bits['file'] );
	if ( $meta ) {
		wp_update_attachment_metadata( $id, $meta );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$map[ $file ] = (int) $id;
	update_option( 'mg_setup_media', $map, false );
	return (int) $id;
}

/* =====================================================================
 * Block markup helpers (so pages stay editable in the block editor)
 * ===================================================================== */

function mg_b_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>" . $html . "</p>\n<!-- /wp:paragraph -->";
}

function mg_b_h( $text, $level = 2 ) {
	$attrs = 2 === $level ? '' : ' {"level":' . (int) $level . '}';
	return '<!-- wp:heading' . $attrs . " -->\n<h" . $level . ' class="wp-block-heading">' . esc_html( $text ) . '</h' . $level . ">\n<!-- /wp:heading -->";
}

function mg_b_img( $file, $size = 'full' ) {
	$id = mg_setup_attach( $file );
	if ( ! $id ) {
		return '';
	}
	$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
	return '<!-- wp:image {"id":' . $id . ',"sizeSlug":"' . $size . '","linkDestination":"none"} -->' . "\n"
		. '<figure class="wp-block-image size-' . $size . '"><img src="' . esc_url( wp_get_attachment_url( $id ) ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/></figure>' . "\n"
		. '<!-- /wp:image -->';
}

function mg_b_list( $items ) {
	$out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>" . $item . "</li>\n<!-- /wp:list-item -->";
	}
	return $out . "</ul>\n<!-- /wp:list -->";
}

function mg_b_cols( $columns, $class = '' ) {
	$attrs = $class ? ' {"className":"' . $class . '"}' : '';
	$out   = '<!-- wp:columns' . $attrs . " -->\n<div class=\"wp-block-columns" . ( $class ? ' ' . $class : '' ) . '">';
	foreach ( $columns as $inner ) {
		$out .= "<!-- wp:column -->\n<div class=\"wp-block-column\">" . $inner . "</div>\n<!-- /wp:column -->";
	}
	return $out . "</div>\n<!-- /wp:columns -->";
}

function mg_b_gallery( $files, $columns = 3 ) {
	$out = '<!-- wp:gallery {"columns":' . (int) $columns . ',"linkTo":"none"} -->' . "\n"
		. '<figure class="wp-block-gallery has-nested-images columns-' . (int) $columns . ' is-cropped">';
	foreach ( $files as $file ) {
		$out .= mg_b_img( $file, 'large' );
	}
	return $out . "</figure>\n<!-- /wp:gallery -->";
}

function mg_b_shortcode( $code ) {
	return "<!-- wp:shortcode -->\n" . $code . "\n<!-- /wp:shortcode -->";
}

function mg_b_buttons( $buttons ) {
	$out = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">";
	foreach ( $buttons as $label => $url ) {
		$out .= "<!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . esc_url( $url ) . '">' . esc_html( $label ) . "</a></div>\n<!-- /wp:button -->";
	}
	return $out . "</div>\n<!-- /wp:buttons -->";
}

function mg_blocks( $blocks ) {
	return implode( "\n\n", array_filter( $blocks ) );
}

/* =====================================================================
 * Pages
 * ===================================================================== */

/**
 * slug => title, content, banner photo, banner text, required shortcode.
 * [Bracketed text] is for the client's real details.
 */
function mg_setup_pages() {
	$about = mg_blocks(
		array(
			mg_b_p( '<strong>Modern Gas Suppliers Uganda Ltd</strong> supplies liquefied petroleum gas (LPG) for cooking. We sell and refill gas cylinders of all major brands and deliver them to homes, restaurants, schools, hotels and businesses in [Town] and the surrounding area.' ),
			mg_b_p( '[Add your story here: when and how the business started, who started it, and how it has grown.]' ),
			mg_b_img( 'team-group.webp' ),
			mg_b_cols(
				array(
					mg_b_h( 'Our mission', 3 ) . "\n\n" . mg_b_p( 'To make clean, safe cooking gas easy to get and affordable for every household and business we serve.' ),
					mg_b_h( 'Our vision', 3 ) . "\n\n" . mg_b_p( 'To be the most trusted LPG supplier in [Region], known for genuine gas, full weight and fast delivery.' ),
					mg_b_h( 'Our values', 3 ) . "\n\n" . mg_b_list( array( 'Safety first', 'Honest weight and fair prices', 'Fast, friendly service', 'Cleaner cooking for a greener Uganda' ) ),
				)
			),
			mg_b_h( 'What we do' ),
			mg_b_list(
				array(
					'Gas refills (6kg, 12kg and 45kg) for Shell Gas, Total, Stabex, Oryx, Mogas, VenGas and other brands',
					'New full cylinders and complete starter kits',
					'Cookers, burners, regulators, hose pipes and gas lighters',
					'Home and business delivery by motorcycle and cargo tricycle',
					'Free safety checks and advice on installing your cylinder',
				)
			),
			mg_b_h( 'Meet our team' ),
			mg_b_cols(
				array(
					mg_b_img( 'team-1.webp' ) . "\n\n" . mg_b_h( '[Name]', 3 ) . "\n\n" . mg_b_p( '[Role, e.g. Operations Manager]' ),
					mg_b_img( 'team-2.webp' ) . "\n\n" . mg_b_h( '[Name]', 3 ) . "\n\n" . mg_b_p( '[Role, e.g. Sales &amp; Customer Care]' ),
					mg_b_img( 'team-3.webp' ) . "\n\n" . mg_b_h( '[Name]', 3 ) . "\n\n" . mg_b_p( '[Role, e.g. Depot Supervisor]' ),
					mg_b_img( 'team-4.webp' ) . "\n\n" . mg_b_h( '[Name]', 3 ) . "\n\n" . mg_b_p( '[Role, e.g. Accounts]' ),
				),
				'mg-team'
			),
			mg_b_buttons(
				array(
					'Order a refill' => home_url( '/order-refill/' ),
					'Contact us'     => home_url( '/contact/' ),
				)
			),
		)
	);

	$gallery = mg_blocks(
		array(
			mg_b_h( 'Our depot' ),
			mg_b_gallery( array( 'hero-stock.webp', 'gallery-racks.webp', 'gallery-blue.webp', 'gallery-industrial.webp', 'depot-truck.webp', 'gallery-truck.webp' ) ),
			mg_b_h( 'Deliveries' ),
			mg_b_gallery( array( 'hero-delivery.webp', 'gallery-bike.webp', 'gallery-tricycle.webp' ) ),
			mg_b_h( 'Our team and customers' ),
			mg_b_gallery( array( 'team-group.webp', 'team-selfie.webp', 'why-us.webp', 'gallery-customer.webp', 'gallery-customers.webp', 'hero-safety.webp' ) ),
		)
	);

	$contact = mg_blocks(
		array(
			mg_b_cols(
				array(
					mg_b_h( 'Get in touch' ) . "\n\n" . mg_b_p( 'Call, WhatsApp or visit us. To order gas, use the order form and we will call you back to confirm.' ) . "\n\n" . mg_b_shortcode( '[mg_contact_details]' ),
					mg_b_h( 'Find our depot' ) . "\n\n" . mg_b_p( '[Describe how to find you, e.g. "Opposite ... on ... Road, next to ...".]' ) . "\n\n" . mg_b_p( '[Optional: add a Google Map here – in Google Maps click Share → Embed a map, copy the code and paste it into a Custom HTML block.]' ) . "\n\n" . mg_b_buttons( array( 'Order a refill' => home_url( '/order-refill/' ) ) ),
				)
			),
		)
	);

	return array(
		'home'         => array( 'Home', '', '', '', '' ),
		'about'        => array( 'About Us', $about, 'team-group.webp', 'Your local supplier of genuine LPG cooking gas, cylinders and accessories.', '' ),
		'order-refill' => array(
			'Order a Refill',
			mg_blocks(
				array(
					mg_b_p( 'Fill in the form and our team will call you to confirm your order and delivery time. Pay the rider in cash or by Mobile Money when your gas arrives.' ),
					mg_b_shortcode( '[mg_order_form]' ),
				)
			),
			'hero-delivery.webp',
			'Request a refill or a new cylinder and we deliver it to your door.',
			'[mg_order_form]',
		),
		'track-order'  => array(
			'Track Your Order',
			mg_blocks(
				array(
					mg_b_p( 'Enter the order number we gave you (for example MG2611-1234) and the phone number you ordered with.' ),
					mg_b_shortcode( '[mg_track_order]' ),
				)
			),
			'track-order.webp',
			'Check whether your gas is confirmed, on the way or delivered.',
			'[mg_track_order]',
		),
		'gallery'      => array( 'Gallery', $gallery, 'gallery-racks.webp', 'Our depot, our delivery riders, our team and our customers.', '' ),
		'blog'         => array( 'Blog', '', '', '', '' ),
		'contact'      => array( 'Contact Us', $contact, 'why-us.webp', 'Call, WhatsApp or visit our depot.', '' ),
	);
}

/**
 * Create a page, or tidy an existing one without losing the client's writing.
 *
 * @return array [ page id, log line ]
 */
function mg_setup_page_upsert( $slug, $p ) {
	list( $title, $content, $image, $banner, $shortcode ) = $p;

	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $page && 'contact' === $slug ) {
		$page = get_page_by_path( 'contact-us', OBJECT, 'page' );
	}
	if ( ! $page && 'about' === $slug ) {
		$page = get_page_by_path( 'about-us', OBJECT, 'page' );
	}

	if ( ! $page ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
			)
		);
		$msg = sprintf( 'Page created: %s', $title );
	} else {
		$id       = (int) $page->ID;
		$existing = trim( wp_strip_all_tags( $page->post_content ) );
		$update   = array( 'ID' => $id );
		if ( 'publish' !== $page->post_status ) {
			$update['post_status'] = 'publish';
		}
		if ( $shortcode && false === strpos( $page->post_content, $shortcode ) ) {
			$update['post_content'] = $content; // the page must contain its form
		} elseif ( $content && strlen( $existing ) < 160 ) {
			$update['post_content'] = $content; // only a placeholder was there
		}
		if ( count( $update ) > 1 ) {
			wp_update_post( $update );
			$msg = sprintf( 'Page updated: %s', $page->post_title );
		} else {
			$msg = sprintf( 'Page kept as you wrote it: %s', $page->post_title );
		}
	}

	if ( $id && $image && ! has_post_thumbnail( $id ) ) {
		$img = mg_setup_attach( $image );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
	}
	if ( $id && $banner ) {
		update_post_meta( $id, '_mg_banner_text', $banner );
	}
	return array( (int) $id, $msg );
}

/* =====================================================================
 * Blog posts and notices
 * ===================================================================== */

function mg_setup_posts() {
	$log = array();

	// Remove WordPress demo content (only if unchanged).
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && false !== strpos( $hello->post_content, 'Welcome to WordPress' ) ) {
		wp_trash_post( $hello->ID );
		$log[] = 'Removed the "Hello world!" sample post (moved to Trash).';
	}
	$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $sample && false !== strpos( $sample->post_content, 'This is an example page' ) ) {
		wp_trash_post( $sample->ID );
		$log[] = 'Removed the WordPress "Sample Page" (moved to Trash).';
	}

	$tips = get_category_by_slug( 'gas-safety' );
	$tips_id = $tips ? (int) $tips->term_id : 0;
	if ( ! $tips_id ) {
		$t       = wp_insert_term( 'Gas Safety', 'category', array( 'slug' => 'gas-safety', 'description' => 'Tips for using LPG cooking gas safely.' ) );
		$tips_id = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	$notices = get_category_by_slug( 'notices' );
	$notices_id = $notices ? (int) $notices->term_id : 0;
	if ( ! $notices_id ) {
		$t          = wp_insert_term( 'Notices', 'category', array( 'slug' => 'notices', 'description' => 'Price updates and announcements from Modern Gas.' ) );
		$notices_id = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
		$log[]      = 'Category created: Notices (shown on the homepage Notice Board).';
	}

	$posts = array(
		array( 'how-to-detect-a-gas-leak-at-home', 'How to detect a gas leak at home (and what to do next)', mg_setup_article_leak(), 'blog-leak.webp', $tips_id, 'Learn the four signs of an LPG leak, the soap-water test, and the exact steps to take if you smell gas.' ),
		array( 'make-your-lpg-cylinder-last-longer', '7 ways to make your LPG cylinder last longer', mg_setup_article_last(), 'blog-last-longer.webp', $tips_id, 'Simple cooking and maintenance habits that stretch every refill and keep your kitchen safe.' ),
		array( 'choosing-the-right-gas-cylinder-size', 'Choosing the right gas cylinder size for your home or business', mg_setup_article_sizes(), 'blog-sizes.webp', $tips_id, '6kg, 12kg or 45kg? How to pick the cylinder that fits your cooking.' ),
		array( 'order-gas-online-and-track-delivery', 'You can now order gas online and track your delivery', mg_blocks( array( mg_b_p( 'You can now order a gas refill or a new cylinder on our website. Fill in the <a href="' . esc_url( home_url( '/order-refill/' ) ) . '">order form</a>, and you will get an order number straight away.' ), mg_b_p( 'Use that number on the <a href="' . esc_url( home_url( '/track-order/' ) ) . '">Track Your Order</a> page to see when your order is confirmed, out for delivery and delivered.' ) ) ), 'hero-delivery.webp', $notices_id, 'Order online and follow your delivery with your order number.' ),
		array( 'safety-reminder-check-your-gas-hose', 'Safety reminder: check your gas hose and regulator', mg_blocks( array( mg_b_p( 'Rubber gas hoses harden and crack with age and heat. Check yours today: bend it gently and look for cracks, and replace it if it is stiff, cracked or past the date printed on it.' ), mg_b_p( 'We sell approved hoses and regulators and can check your connection for free when we deliver your next refill.' ) ) ), 'product-regulator.webp', $notices_id, 'Look for cracks and stiffness, and replace old hoses.' ),
	);

	foreach ( $posts as $i => $p ) {
		list( $slug, $title, $content, $image, $cat, $excerpt ) = $p;
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $post ) {
			$id = (int) $post->ID;
		} else {
			$id    = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $title,
					'post_name'     => $slug,
					'post_content'  => $content,
					'post_excerpt'  => $excerpt,
					'post_category' => $cat ? array( $cat ) : array(),
					'post_date'     => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( count( $posts ) - $i ) * HOUR_IN_SECONDS ),
				)
			);
			$log[] = sprintf( 'Post published: %s', $title );
		}
		if ( $id && ! has_post_thumbnail( $id ) ) {
			$img = mg_setup_attach( $image );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
		}
	}
	return $log;
}

function mg_setup_article_leak() {
	return mg_blocks(
		array(
			mg_b_p( 'LPG (liquefied petroleum gas) is a clean and efficient cooking fuel, and used correctly it is very safe. But a small leak that goes unnoticed can become dangerous, so every family that cooks with gas should know how to spot a leak and what to do. This guide explains the warning signs, a simple test you can do at home, and the steps to follow if you ever smell gas.' ),
			mg_b_h( 'Why LPG leaks need quick action' ),
			mg_b_p( 'LPG is heavier than air. When it escapes it does not rise and blow away; it sinks and collects near the floor, under cupboards and in corners. A spark from a light switch, a phone, a charcoal stove or a match can ignite that gas. Acting quickly and calmly prevents almost every accident.' ),
			mg_b_h( 'Four signs of a gas leak' ),
			mg_b_list(
				array(
					'<strong>A strong smell.</strong> LPG has no smell of its own, so suppliers add an odorant that smells like rotten eggs or cabbage. If you notice this smell, treat it as a leak.',
					'<strong>A hissing sound</strong> near the cylinder valve, the regulator or along the hose.',
					'<strong>Frost or a white mark</strong> on the valve or regulator, which can appear when gas escapes quickly.',
					'<strong>Your gas finishing much faster than usual</strong>, even though you are cooking the same way.',
				)
			),
			mg_b_h( 'The soap-water test' ),
			mg_b_p( 'If you suspect a small leak, you can find it safely with soap and water. Never use a match or lighter to look for a leak.' ),
			mg_b_list(
				array(
					'Mix liquid soap and water in a cup until it is foamy.',
					'With the cylinder valve open and all burners off, brush or pour the soapy water over the valve, the regulator connection and the whole length of the hose.',
					'Watch for bubbles. Growing bubbles show exactly where gas is escaping.',
					'If you see bubbles, close the cylinder valve and do not use the cylinder until the faulty part has been replaced.',
				)
			),
			mg_b_h( 'What to do if you smell gas' ),
			mg_b_list(
				array(
					'Do not switch any lights or electrical appliances on or off, and do not use your phone inside the room.',
					'Put out any flames, including charcoal stoves and candles. Do not smoke.',
					'Turn off the regulator and close the cylinder valve.',
					'Open doors and windows wide so the gas can flow out at floor level.',
					'Take everyone, including children and pets, outside.',
					'From outside, call your gas supplier. If there is a fire or the smell is very strong, call emergency services on 112 or 999.',
					'Do not reconnect or use the cylinder until it has been checked.',
				)
			),
			mg_b_h( 'How to prevent leaks' ),
			mg_b_list(
				array(
					'Always keep the cylinder upright, in a well-ventilated place, away from heat and direct sun.',
					'Use an approved regulator and a proper LPG hose with clips at both ends.',
					'Check the hose regularly and replace it when it is cracked, stiff or past the date printed on it.',
					'Close the regulator after cooking and the cylinder valve at night or when you travel.',
					'Buy sealed cylinders from licensed dealers and never refill or repair cylinders yourself.',
				)
			),
			mg_b_p( 'At Modern Gas Suppliers every cylinder is leak-checked and weighed before delivery, and our team will gladly check your regulator and hose for free when we bring your next refill. If you are ever unsure, call us – we would much rather check a false alarm than have you take a risk.' ),
			mg_b_buttons( array( 'Order a safety-checked refill' => home_url( '/order-refill/' ) ) ),
		)
	);
}

function mg_setup_article_last() {
	return mg_blocks(
		array(
			mg_b_p( 'Gas is one of the biggest monthly costs in many kitchens. These seven habits help every refill last longer, and most of them also make cooking safer.' ),
			mg_b_list(
				array(
					'<strong>Prepare before you light.</strong> Chop vegetables and measure ingredients first, so the burner is not running while you get ready.',
					'<strong>Match the flame to the pan.</strong> The flame should stay under the base of the pot. Flames licking up the sides waste gas.',
					'<strong>Cover your pots.</strong> A lid keeps heat in, so food boils and cooks faster on a lower flame.',
					'<strong>Soak beans and grains.</strong> Soaked beans, peas and rice cook in much less time.',
					'<strong>Keep burners clean.</strong> A blue flame burns efficiently; a yellow or uneven flame usually means blocked burner holes that need cleaning.',
					'<strong>Close the regulator after cooking.</strong> This stops tiny losses from the hose and connections.',
					'<strong>Check for leaks.</strong> If your gas is finishing faster than usual, do the soap-water test on the valve, regulator and hose.',
				)
			),
			mg_b_p( 'Need a new regulator, hose or burner? We stock genuine accessories and can fit them when we deliver your gas.' ),
			mg_b_buttons( array( 'Order gas or accessories' => home_url( '/order-refill/' ) ) ),
		)
	);
}

function mg_setup_article_sizes() {
	return mg_blocks(
		array(
			mg_b_p( 'Cooking gas cylinders come in several sizes. The right one depends on how many people you cook for, how often you cook with gas, and where the cylinder will stand. How long a cylinder lasts varies a lot with cooking habits, so treat the guide below as a starting point.' ),
			mg_b_h( '6kg – small households' ),
			mg_b_p( 'Light and easy to carry, the 6kg cylinder suits students, single people and small families. Many households use a 6kg cylinder with a single burner fitted on top. It is also the cheapest cylinder to buy and refill.' ),
			mg_b_h( '12kg – families' ),
			mg_b_p( 'The 12kg (sometimes 13kg) cylinder is the most popular choice for families who cook most meals with gas on a two-burner or four-burner cooker. You refill less often, and the price per kilogram is usually lower than for a 6kg refill.' ),
			mg_b_h( '45kg – restaurants, schools and hotels' ),
			mg_b_p( 'Commercial kitchens use 45kg cylinders, often connected in pairs, so cooking never stops while one cylinder is being changed. These cylinders must stand outside the kitchen in a ventilated, secure place.' ),
			mg_b_h( 'Questions to ask before you buy' ),
			mg_b_list(
				array(
					'How many meals a day do you cook with gas?',
					'Do you have space for the cylinder to stand upright in a ventilated spot?',
					'Who will carry the cylinder? A full 12kg cylinder weighs over 25kg.',
					'Do you need a complete kit (cylinder, regulator, hose and burner) or only the gas?',
				)
			),
			mg_b_p( 'Still not sure? Call us and tell us how you cook – we will recommend the right size and brand.' ),
			mg_b_buttons( array( 'See cylinders and kits' => home_url( '/shop/' ) ) ),
		)
	);
}

/* =====================================================================
 * Menus
 * ===================================================================== */

function mg_setup_menus( $page_ids ) {
	$log  = array();
	$shop = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;

	$main = array( 'home', 'about', 'shop', 'order-refill', 'track-order', 'gallery', 'blog', 'contact' );
	$foot = array( 'about', 'shop', 'order-refill', 'track-order', 'blog', 'contact' );

	$menus = array(
		'Main Menu'    => $main,
		'Footer Links' => $foot,
	);
	$ids = array();
	foreach ( $menus as $name => $slugs ) {
		$menu = wp_get_nav_menu_object( $name );
		$mid  = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $name );
		foreach ( (array) wp_get_nav_menu_items( $mid ) as $item ) {
			wp_delete_post( $item->ID, true );
		}
		$pos = 1;
		foreach ( $slugs as $slug ) {
			$pid = ( 'shop' === $slug ) ? $shop : ( isset( $page_ids[ $slug ] ) ? (int) $page_ids[ $slug ] : 0 );
			if ( $pid <= 0 || 'publish' !== get_post_status( $pid ) ) {
				continue;
			}
			wp_update_nav_menu_item(
				$mid,
				0,
				array(
					'menu-item-object-id' => $pid,
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $pos++,
				)
			);
		}
		$ids[ $name ] = $mid;
		$log[]        = sprintf( 'Menu "%s": %d links.', $name, $pos - 1 );
	}

	$locations  = get_theme_mod( 'nav_menu_locations', array() );
	$registered = get_registered_nav_menus();
	foreach ( array( 'primary', 'mobile_menu' ) as $loc ) {
		if ( isset( $registered[ $loc ] ) ) {
			$locations[ $loc ] = $ids['Main Menu'];
		}
	}
	if ( isset( $registered['mg-footer-links'] ) ) {
		$locations['mg-footer-links'] = $ids['Footer Links'];
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	$log[] = 'Menus placed: Main Menu in the header, Footer Links in the footer.';
	return $log;
}

/* =====================================================================
 * WooCommerce
 * ===================================================================== */

function mg_setup_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Simple' ) ) {
		return array( 'WooCommerce is not active, so products were skipped. Install WooCommerce (needs PHP 7.4+) and run setup again.' );
	}
	$log = array();

	update_option( 'woocommerce_default_country', 'UG' );
	update_option( 'woocommerce_currency', 'UGX' );
	update_option( 'woocommerce_currency_pos', 'left_space' );
	update_option( 'woocommerce_price_num_decimals', '0' );
	update_option( 'woocommerce_price_thousand_sep', ',' );
	$cod = get_option( 'woocommerce_cod_settings', array() );
	if ( ! is_array( $cod ) ) {
		$cod = array();
	}
	$cod = array_merge(
		$cod,
		array(
			'enabled'     => 'yes',
			'title'       => 'Pay on delivery (cash or Mobile Money)',
			'description' => 'Pay the rider in cash or by Mobile Money when your gas arrives.',
		)
	);
	update_option( 'woocommerce_cod_settings', $cod );
	$log[] = 'WooCommerce: Uganda, Ugandan Shilling (UGX, no decimals), "Pay on delivery" turned on.';

	$cats = array();
	foreach ( mg_sell_categories() as $slug => $c ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$r    = wp_insert_term( $c[0], 'product_cat', array( 'slug' => $slug, 'description' => $c[1] ) );
			$tid  = is_wp_error( $r ) ? 0 : (int) $r['term_id'];
		} else {
			$tid = (int) $term->term_id;
		}
		if ( $tid ) {
			$img = mg_setup_attach( $c[2] );
			if ( $img && ! get_term_meta( $tid, 'thumbnail_id', true ) ) {
				update_term_meta( $tid, 'thumbnail_id', $img );
			}
			$cats[ $slug ] = $tid;
		}
	}
	$log[] = sprintf( 'Product categories ready: %d (with photos).', count( $cats ) );

	$products = array(
		array( '6kg Gas Refill', 'gas-refills', 'product-refill-6kg.webp', true, 'Swap your empty 6kg cylinder for a full, sealed one of the same brand.', 'Bring or hand over your empty 6kg cylinder and get a full, sealed and weighed refill of the same brand. Available for Shell Gas, Total, Stabex, Oryx, Mogas and VenGas cylinders.' ),
		array( '12kg Gas Refill', 'gas-refills', 'product-refill-12kg.webp', true, 'Full 12kg refill for family kitchens, delivered the same day.', 'The most popular size for family cooking. Every refill is leak-checked and weighed before delivery.' ),
		array( '45kg Commercial Gas Refill', 'gas-refills', 'product-commercial.webp', false, 'For restaurants, schools and hotels.', 'Commercial 45kg refills with scheduled delivery for businesses. Ask us about regular supply.' ),
		array( '6kg Gas Cylinder (New, Full)', 'gas-cylinders', 'product-cylinder-6kg.webp', true, 'New 6kg cylinder supplied full of gas.', 'A new 6kg cylinder, full of gas. Add a single burner and regulator for a complete starter kit.' ),
		array( '12kg Gas Cylinder (New, Full)', 'gas-cylinders', 'product-cylinder-12kg.webp', false, 'New 12kg cylinder supplied full of gas.', 'A new 12kg cylinder, full of gas, for two-burner and four-burner cookers.' ),
		array( 'Single Gas Burner', 'cookers-burners', 'product-burner.webp', false, 'Burner that fits directly on top of a 6kg cylinder.', 'A sturdy single burner that sits on top of a 6kg cylinder. Ideal for small kitchens and students.' ),
		array( 'Two-Burner Glass Top Gas Stove', 'cookers-burners', 'product-stove.webp', true, 'Table-top stove with two burners and a tempered glass top.', 'Easy-to-clean two-burner table-top stove. Connect it to your cylinder with a regulator and hose.' ),
		array( 'Outdoor Gas Grill', 'cookers-burners', 'product-grill.webp', false, 'Gas grill for outdoor cooking and events.', 'Outdoor gas grill for homes, hotels and events. Ask us about the right cylinder to pair with it.' ),
		array( 'Gas Regulator', 'accessories', 'product-regulator.webp', false, 'Approved low-pressure regulator for domestic cylinders.', 'Controls the gas pressure from the cylinder to your cooker. Replace a regulator that is damaged or leaking.' ),
		array( 'Refillable Gas Lighter', 'accessories', 'product-lighter.webp', false, 'Long-nose lighter for lighting burners safely.', 'Long-nose refillable lighter keeps your hand away from the flame when lighting burners.' ),
		array( 'Multi-Purpose Gas Lighter (Pack)', 'accessories', 'product-lighter-pack.webp', false, 'Pack of multi-purpose lighters.', 'Multi-purpose lighters for cookers, grills and candles.' ),
	);

	$made = 0;
	foreach ( $products as $p ) {
		list( $name, $cat, $image, $featured, $short, $desc ) = $p;
		$slug = sanitize_title( $name );
		if ( get_page_by_path( $slug, OBJECT, 'product' ) ) {
			continue;
		}
		try {
			$product = new WC_Product_Simple();
			$product->set_name( $name );
			$product->set_slug( $slug );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_short_description( $short );
			$product->set_description( $desc );
			$product->set_featured( $featured );
			$product->set_stock_status( 'instock' );
			if ( isset( $cats[ $cat ] ) ) {
				$product->set_category_ids( array( $cats[ $cat ] ) );
			}
			$img = mg_setup_attach( $image );
			if ( $img ) {
				$product->set_image_id( $img );
			}
			$product->save();
			$made++;
		} catch ( Exception $e ) {
			$log[] = sprintf( 'Could not create product %s: %s', $name, $e->getMessage() );
		}
	}
	$log[] = sprintf( 'Products created: %d (with photos). Enter the real prices in Products → edit each product → Regular price.', $made );
	return $log;
}
