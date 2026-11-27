<?php
/**
 * Inner pages: a branded banner (title, breadcrumb, photo) above the content,
 * and the [mg_contact_details] shortcode used on the Contact page.
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data for the banner on the current screen, or null for screens without one.
 *
 * @return array|null { title, text, image }
 */
function mg_banner_data() {
	if ( is_front_page() || is_admin() ) {
		return null;
	}

	$title = '';
	$text  = '';
	$image = '';

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$title = woocommerce_page_title( false );
		$text  = __( 'Gas refills, new cylinders, cookers and accessories. Pay on delivery.', 'moderngas' );
		$image = mg_asset( 'hero-stock.webp' );
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term  = get_queried_object();
		$title = single_term_title( '', false );
		$text  = $term && ! empty( $term->description ) ? $term->description : '';
		$thumb = $term ? (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) : 0;
		$image = $thumb ? wp_get_attachment_image_url( $thumb, 'medium_large' ) : mg_asset( 'hero-stock.webp' );
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		return null; // WooCommerce product pages have their own gallery and title.
	} elseif ( is_home() ) {
		$blog_id = (int) get_option( 'page_for_posts' );
		$title   = $blog_id ? get_the_title( $blog_id ) : __( 'Blog', 'moderngas' );
		$text    = __( 'Gas safety tips, news and notices from Modern Gas.', 'moderngas' );
		$image   = mg_asset( 'blog-leak.webp' );
	} elseif ( is_page() ) {
		$id    = get_queried_object_id();
		$title = get_the_title( $id );
		$text  = (string) get_post_meta( $id, '_mg_banner_text', true );
		$image = has_post_thumbnail( $id ) ? get_the_post_thumbnail_url( $id, 'medium_large' ) : '';
	} elseif ( is_singular( 'post' ) ) {
		$id    = get_queried_object_id();
		$title = get_the_title( $id );
		$text  = sprintf( /* translators: date */ __( 'Published %s', 'moderngas' ), get_the_date( '', $id ) );
	} elseif ( is_category() || is_tag() || is_archive() ) {
		$title = wp_strip_all_tags( get_the_archive_title() );
		$text  = wp_strip_all_tags( get_the_archive_description() );
	} elseif ( is_search() ) {
		$title = sprintf( /* translators: search term */ __( 'Search results for "%s"', 'moderngas' ), get_search_query() );
	} elseif ( is_404() ) {
		$title = __( 'Page not found', 'moderngas' );
		$text  = __( 'The page you are looking for has moved. Try the menu above or order a refill below.', 'moderngas' );
		$image = mg_asset( 'track-order.webp' );
	} else {
		return null;
	}

	return array(
		'title' => $title,
		'text'  => $text,
		'image' => $image,
	);
}

/** Body class so CSS can hide Astra's own title when our banner is shown. */
function mg_banner_body_class( $classes ) {
	if ( mg_banner_data() ) {
		$classes[] = 'mg-has-banner';
	}
	return $classes;
}
add_filter( 'body_class', 'mg_banner_body_class' );

/** Output the banner between the header and the content. */
function mg_page_banner() {
	$b = mg_banner_data();
	if ( ! $b ) {
		return;
	}
	?>
	<section class="mg-banner">
		<div class="mg-wrap">
			<div>
				<nav class="mg-banner__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'moderngas' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'moderngas' ); ?></a> / <?php echo esc_html( $b['title'] ); ?>
				</nav>
				<h1><?php echo esc_html( $b['title'] ); ?></h1>
				<?php if ( $b['text'] ) : ?>
					<p><?php echo esc_html( $b['text'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php
			if ( $b['image'] ) {
				mg_photo( $b['image'], $b['title'], '', '', false );
			}
			?>
		</div>
	</section>
	<?php
}
add_action( 'astra_content_before', 'mg_page_banner' );

/**
 * [mg_contact_details] – phone, WhatsApp, email, address and hours from the Customizer,
 * so contact details are typed once and appear the same everywhere.
 */
function mg_contact_details_shortcode() {
	$rows = array();
	if ( mg_opt( 'phone' ) ) {
		$rows[] = array( 'phone', __( 'Call us', 'moderngas' ), '<a href="tel:' . esc_attr( mg_tel( mg_opt( 'phone' ) ) ) . '">' . esc_html( mg_opt( 'phone' ) ) . '</a>' );
	}
	if ( mg_opt( 'whatsapp' ) ) {
		$wa     = preg_replace( '/\D/', '', mg_opt( 'whatsapp' ) );
		$rows[] = array( 'whatsapp', __( 'WhatsApp', 'moderngas' ), '<a href="' . esc_url( 'https://wa.me/' . $wa ) . '" target="_blank" rel="noopener">+' . esc_html( $wa ) . '</a>' );
	}
	if ( mg_opt( 'email' ) ) {
		$email  = antispambot( mg_opt( 'email' ) );
		$rows[] = array( 'mail', __( 'Email', 'moderngas' ), '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' );
	}
	if ( mg_opt( 'address' ) ) {
		$rows[] = array( 'pin', __( 'Visit us', 'moderngas' ), nl2br( esc_html( mg_opt( 'address' ) ) ) );
	}
	if ( mg_opt( 'hours' ) ) {
		$rows[] = array( 'clock', __( 'Opening hours', 'moderngas' ), esc_html( mg_opt( 'hours' ) ) );
	}

	$out = '<div class="mg-contact-card"><ul>';
	foreach ( $rows as $r ) {
		$out .= '<li>' . mg_svg( $r[0] ) . '<span><strong>' . esc_html( $r[1] ) . '</strong>' . $r[2] . '</span></li>';
	}
	$out .= '</ul></div>';
	return $out;
}
add_shortcode( 'mg_contact_details', 'mg_contact_details_shortcode' );
