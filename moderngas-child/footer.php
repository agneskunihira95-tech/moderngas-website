<?php
/**
 * Footer – template override of Astra's footer.php.
 * Replaces the parent footer with a branded 4-column footer
 * (same idea as the MMU footer: about, quick links, products, contacts).
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php astra_content_bottom(); ?>
	</div> <!-- ast-container -->
	</div><!-- #content -->
<?php
astra_content_after();
astra_footer_before();
?>

<footer class="mg-footer" role="contentinfo">
	<div class="mg-footer__top">
		<div class="mg-wrap mg-footer__grid">

			<div>
				<a class="mg-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php
					$logo_id  = (int) get_theme_mod( 'custom_logo' );
					$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
					printf(
						'<img src="%1$s" alt="%2$s" width="190" height="78" loading="lazy">',
						esc_url( $logo_url ? $logo_url : mg_asset( 'logo.png' ) ),
						esc_attr( get_bloginfo( 'name' ) )
					);
					?>
				</a>
				<p><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : mg_opt( 'why_text' ) ); ?></p>
				<?php mg_social_links(); ?>
			</div>

			<div>
				<h4><?php esc_html_e( 'Quick Links', 'moderngas' ); ?></h4>
				<?php
				if ( has_nav_menu( 'mg-footer-links' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'mg-footer-links',
							'container'      => false,
							'depth'          => 1,
						)
					);
				} else {
					$links = array(
						'/about/'        => __( 'About Us', 'moderngas' ),
						'/shop/'         => __( 'Shop', 'moderngas' ),
						'/order-refill/' => __( 'Order a Refill', 'moderngas' ),
						'/track-order/'  => __( 'Track Order', 'moderngas' ),
						'/blog/'         => __( 'Safety Tips', 'moderngas' ),
						'/contact/'      => __( 'Contact', 'moderngas' ),
					);
					echo '<ul>';
					foreach ( $links as $path => $label ) {
						printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( $path ) ), esc_html( $label ) );
					}
					echo '</ul>';
				}
				?>
			</div>

			<div>
				<h4><?php esc_html_e( 'Products', 'moderngas' ); ?></h4>
				<ul>
					<?php
					$cats = array();
					if ( taxonomy_exists( 'product_cat' ) ) {
						$cats = get_terms(
							array(
								'taxonomy'   => 'product_cat',
								'hide_empty' => true,
								'number'     => 6,
								'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
							)
						);
						if ( ! is_wp_error( $cats ) ) {
							foreach ( $cats as $cat ) {
								printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $cat ) ), esc_html( $cat->name ) );
							}
						}
					}
					?>
					<?php if ( empty( $cats ) || is_wp_error( $cats ) ) : ?>
						<?php foreach ( mg_sell_categories() as $slug => $c ) : ?>
							<li><a href="<?php echo esc_url( mg_category_link( $slug ) ); ?>"><?php echo esc_html( $c[0] ); ?></a></li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>

			<div>
				<h4><?php esc_html_e( 'Contact Us', 'moderngas' ); ?></h4>
				<ul class="mg-footer__contact">
					<?php if ( mg_opt( 'address' ) ) : ?>
						<li><?php mg_icon( 'pin' ); ?><span><?php echo nl2br( esc_html( mg_opt( 'address' ) ) ); ?></span></li>
					<?php endif; ?>
					<?php if ( mg_opt( 'phone' ) ) : ?>
						<li><?php mg_icon( 'phone' ); ?><a href="tel:<?php echo esc_attr( mg_tel( mg_opt( 'phone' ) ) ); ?>"><?php echo esc_html( mg_opt( 'phone' ) ); ?></a></li>
					<?php endif; ?>
					<?php if ( mg_opt( 'email' ) ) : ?>
						<li><?php mg_icon( 'mail' ); ?><a href="mailto:<?php echo esc_attr( antispambot( mg_opt( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( mg_opt( 'email' ) ) ); ?></a></li>
					<?php endif; ?>
					<?php if ( mg_opt( 'hours' ) ) : ?>
						<li><?php mg_icon( 'clock' ); ?><span><?php echo esc_html( mg_opt( 'hours' ) ); ?></span></li>
					<?php endif; ?>
				</ul>
			</div>

		</div>
	</div>

	<div class="mg-footer__bottom">
		<div class="mg-wrap">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All Rights Reserved.', 'moderngas' ); ?></span>
			<span><a href="<?php echo esc_url( get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'moderngas' ); ?></a></span>
		</div>
	</div>
</footer>

<?php astra_footer_after(); ?>
	</div><!-- #page -->
<?php
astra_body_bottom();
wp_footer();
?>
	</body>
</html>
