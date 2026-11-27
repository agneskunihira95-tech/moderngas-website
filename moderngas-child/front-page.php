<?php
/**
 * Homepage template.
 * Order follows the MMU homepage idea: top bar → slider → quick cards → about/why us →
 * what we sell → brands → message → counters → gallery → news & notice board → call to action.
 * Text and photos come from Appearance → Customize → Modern Gas Homepage; photos fall back
 * to the bundled images in assets/img.
 *
 * @package ModernGas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main id="primary" class="mg-home">

	<?php /* ---------------- 1. Hero slider ---------------- */ ?>
	<section class="mg-hero" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Highlights', 'moderngas' ); ?>">
		<div class="mg-wrap">
			<div class="mg-hero__slides">
				<?php
				$badge_icons = array( 1 => 'truck', 2 => 'cylinder', 3 => 'shield' );
				$slide_imgs  = mg_slide_images();
				for ( $i = 1; $i <= 3; $i++ ) :
					$title = mg_opt( "slide{$i}_title" );
					if ( ! $title ) {
						continue;
					}
					$tag = ( 1 === $i ) ? 'h1' : 'h2';
					?>
					<div class="mg-slide<?php echo 1 === $i ? ' is-active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( $i . ' / 3' ); ?>">
						<div class="mg-slide__content">
							<span class="mg-eyebrow"><?php esc_html_e( 'Modern Gas Suppliers', 'moderngas' ); ?></span>
							<<?php echo $tag; // phpcs:ignore ?>><?php echo esc_html( $title ); ?></<?php echo $tag; // phpcs:ignore ?>>
							<p><?php echo esc_html( mg_opt( "slide{$i}_text" ) ); ?></p>
							<div class="mg-slide__actions">
								<a class="mg-btn mg-btn--flame" href="<?php echo esc_url( mg_link( "slide{$i}_url" ) ); ?>"><?php echo esc_html( mg_opt( "slide{$i}_btn" ) ); ?></a>
								<a class="mg-btn mg-btn--ghost" href="tel:<?php echo esc_attr( mg_tel( mg_opt( 'phone' ) ) ); ?>"><?php mg_icon( 'phone' ); ?> <?php esc_html_e( 'Call Us', 'moderngas' ); ?></a>
							</div>
						</div>
						<div class="mg-slide__media">
							<?php mg_photo( mg_img( "slide{$i}_img", $slide_imgs[ $i ] ), $title, '', '', 1 !== $i ); ?>
							<?php if ( mg_opt( "slide{$i}_badge" ) ) : ?>
								<div class="mg-slide__badge">
									<span class="mg-icon"><?php mg_icon( $badge_icons[ $i ] ); ?></span>
									<span><strong><?php echo esc_html( mg_opt( "slide{$i}_badge" ) ); ?></strong><?php esc_html_e( 'Modern Gas promise', 'moderngas' ); ?></span>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endfor; ?>
			</div>

			<ul class="mg-hero__trust">
				<li><?php esc_html_e( 'Same-day delivery', 'moderngas' ); ?></li>
				<li><?php esc_html_e( 'Genuine brands', 'moderngas' ); ?></li>
				<li><?php esc_html_e( 'Pay on delivery or Mobile Money', 'moderngas' ); ?></li>
			</ul>

			<div class="mg-hero__nav">
				<button class="mg-hero__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Previous slide', 'moderngas' ); ?>">&#8249;</button>
				<div class="mg-hero__dots"></div>
				<button class="mg-hero__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Next slide', 'moderngas' ); ?>">&#8250;</button>
			</div>
		</div>
	</section>

	<?php /* ---------------- 2. Quick action cards ---------------- */ ?>
	<section class="mg-quick">
		<div class="mg-wrap mg-quick__grid">
			<?php
			$quick_icons = array( 1 => 'flame', 2 => 'cylinder', 3 => 'search' );
			for ( $i = 1; $i <= 3; $i++ ) :
				?>
				<a class="mg-quick__card" href="<?php echo esc_url( mg_link( "quick{$i}_url" ) ); ?>">
					<span class="mg-icon"><?php mg_icon( $quick_icons[ $i ] ); ?></span>
					<span>
						<h3><?php echo esc_html( mg_opt( "quick{$i}_title" ) ); ?></h3>
						<p><?php echo esc_html( mg_opt( "quick{$i}_text" ) ); ?></p>
					</span>
				</a>
			<?php endfor; ?>
		</div>
	</section>

	<?php /* ---------------- 3. Why choose us ---------------- */ ?>
	<section class="mg-section">
		<div class="mg-wrap mg-why">
			<div class="mg-why__media">
				<?php mg_photo( mg_img( 'why_img', 'why-us.webp' ), __( 'Modern Gas staff handling gas cylinders at the depot', 'moderngas' ), 'mg-photo--main' ); ?>
				<?php mg_photo( mg_img( 'why_img2', 'depot-truck.webp' ), __( 'Gas cylinders loaded for delivery', 'moderngas' ), 'mg-photo--inset' ); ?>
				<div class="mg-why__stamp"><?php echo esc_html( number_format_i18n( absint( mg_opt( 'stat3_num' ) ) ) ); ?>+ <small><?php echo esc_html( mg_opt( 'stat3_label' ) ); ?></small></div>
			</div>
			<div class="mg-why__intro">
				<span class="mg-eyebrow"><?php esc_html_e( 'Why Choose Us', 'moderngas' ); ?></span>
				<h2><?php echo esc_html( mg_opt( 'why_title' ) ); ?></h2>
				<p><?php echo esc_html( mg_opt( 'why_text' ) ); ?></p>
				<div class="mg-why__grid">
					<?php
					$feat_icons = array( 1 => 'truck', 2 => 'scale', 3 => 'tag', 4 => 'shield' );
					for ( $i = 1; $i <= 4; $i++ ) :
						?>
						<div class="mg-feature">
							<span class="mg-icon"><?php mg_icon( $feat_icons[ $i ] ); ?></span>
							<div>
								<h3><?php echo esc_html( mg_opt( "feat{$i}_title" ) ); ?></h3>
								<p><?php echo esc_html( mg_opt( "feat{$i}_text" ) ); ?></p>
							</div>
						</div>
					<?php endfor; ?>
				</div>
				<a class="mg-btn mg-btn--navy" href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About Us', 'moderngas' ); ?></a>
			</div>
		</div>
	</section>

	<?php /* ---------------- 4. What we sell + featured products ---------------- */ ?>
	<section class="mg-section mg-section--sky">
		<div class="mg-wrap">
			<div class="mg-section__head">
				<span class="mg-eyebrow"><?php esc_html_e( 'What We Sell', 'moderngas' ); ?></span>
				<h2><?php esc_html_e( 'Cylinders, refills, cookers & accessories', 'moderngas' ); ?></h2>
				<p><?php esc_html_e( 'Order online and pay on delivery with cash or Mobile Money.', 'moderngas' ); ?></p>
			</div>

			<div class="mg-cats">
				<?php foreach ( mg_sell_categories() as $slug => $cat ) : ?>
					<a class="mg-cat" href="<?php echo esc_url( mg_category_link( $slug ) ); ?>">
						<?php mg_photo( mg_asset( $cat[2] ), $cat[0] ); ?>
						<div class="mg-cat__body">
							<h3><?php echo esc_html( $cat[0] ); ?></h3>
							<p><?php echo esc_html( $cat[1] ); ?></p>
							<span><?php esc_html_e( 'View range →', 'moderngas' ); ?></span>
						</div>
					</a>
				<?php endforeach; ?>
			</div>

			<?php
			$mg_products = function_exists( 'wc_get_products' )
				? wc_get_products(
					array(
						'status'   => 'publish',
						'limit'    => 4,
						'featured' => true,
					)
				)
				: array();
			if ( $mg_products ) :
				?>
				<div class="mg-products">
					<?php foreach ( $mg_products as $product ) : ?>
						<article class="mg-product">
							<a class="mg-product__img" href="<?php echo esc_url( $product->get_permalink() ); ?>">
								<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- WooCommerce escapes this. ?>
							</a>
							<div class="mg-product__body">
								<h3><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
								<div class="mg-product__price">
									<?php
									$price_html = $product->get_price_html();
									echo $price_html ? wp_kses_post( $price_html ) : esc_html__( 'Call for price', 'moderngas' );
									?>
								</div>
								<?php if ( $product->is_purchasable() ) : ?>
									<a class="mg-btn mg-btn--flame mg-btn--sm" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"><?php echo esc_html( $product->add_to_cart_text() ); ?></a>
								<?php else : ?>
									<a class="mg-btn mg-btn--outline mg-btn--sm" href="<?php echo esc_url( mg_link( 'order_url' ) ); ?>"><?php esc_html_e( 'Order now', 'moderngas' ); ?></a>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
				<div class="mg-center">
					<a class="mg-btn mg-btn--navy" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'View All Products', 'moderngas' ); ?></a>
				</div>
			<?php elseif ( current_user_can( 'activate_plugins' ) ) : ?>
				<p class="mg-notice-admin">
					<?php
					echo function_exists( 'wc_get_products' )
						? esc_html__( 'Tick "Featured" (the star) on up to 4 products in WooCommerce → Products to show them here.', 'moderngas' )
						: esc_html__( 'Install WooCommerce to show featured products here (needs PHP 7.4 or newer).', 'moderngas' );
					?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<?php /* ---------------- 5. Brands we stock ---------------- */ ?>
	<section class="mg-section">
		<div class="mg-wrap">
			<div class="mg-section__head">
				<span class="mg-eyebrow"><?php esc_html_e( 'Genuine Brands', 'moderngas' ); ?></span>
				<h2><?php echo esc_html( mg_opt( 'brands_title' ) ); ?></h2>
				<p><?php esc_html_e( 'Sealed, full-weight cylinders from licensed LPG marketers.', 'moderngas' ); ?></p>
			</div>
			<div class="mg-brands">
				<?php foreach ( mg_brands() as $name => $file ) : ?>
					<div class="mg-brand">
						<?php mg_photo( mg_asset( $file ), sprintf( /* translators: brand */ __( '%s gas cylinders', 'moderngas' ), $name ) ); ?>
						<span><?php echo esc_html( $name ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php /* ---------------- 6. Director's message ---------------- */ ?>
	<section class="mg-section mg-section--sky">
		<div class="mg-wrap mg-director">
			<div class="mg-director__img">
				<?php mg_photo( mg_img( 'dir_img', 'director.webp' ), mg_opt( 'dir_name' ) ); ?>
			</div>
			<div>
				<span class="mg-eyebrow"><?php esc_html_e( 'Message', 'moderngas' ); ?></span>
				<h2><?php echo esc_html( mg_opt( 'dir_heading' ) ); ?></h2>
				<blockquote><?php echo wp_kses_post( wpautop( mg_opt( 'dir_message' ) ) ); ?></blockquote>
				<div class="mg-director__name"><?php echo esc_html( mg_opt( 'dir_name' ) ); ?></div>
				<div class="mg-director__role"><?php echo esc_html( mg_opt( 'dir_role' ) ); ?></div>
				<a class="mg-btn mg-btn--navy" href="<?php echo esc_url( mg_link( 'dir_url' ) ); ?>"><?php esc_html_e( 'Meet Our Team', 'moderngas' ); ?></a>
			</div>
		</div>
	</section>

	<?php /* ---------------- 7. Counters ---------------- */ ?>
	<section class="mg-counters">
		<div class="mg-wrap mg-counters__grid">
			<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
				<div>
					<div class="mg-counter__num" data-count="<?php echo esc_attr( absint( mg_opt( "stat{$i}_num" ) ) ); ?>"><?php echo esc_html( number_format_i18n( absint( mg_opt( "stat{$i}_num" ) ) ) ); ?></div>
					<div class="mg-counter__label"><?php echo esc_html( mg_opt( "stat{$i}_label" ) ); ?></div>
				</div>
			<?php endfor; ?>
		</div>
	</section>

	<?php /* ---------------- 8. Gallery ---------------- */ ?>
	<section class="mg-section">
		<div class="mg-wrap">
			<div class="mg-news__head">
				<div>
					<span class="mg-eyebrow"><?php esc_html_e( 'Gallery', 'moderngas' ); ?></span>
					<h2><?php esc_html_e( 'From our depot to your kitchen', 'moderngas' ); ?></h2>
				</div>
				<a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>"><?php esc_html_e( 'See all photos →', 'moderngas' ); ?></a>
			</div>
			<div class="mg-gallery">
				<?php
				foreach ( mg_gallery_items() as $file => $caption ) {
					mg_photo( mg_asset( $file ), $caption, '', $caption );
				}
				?>
			</div>
		</div>
	</section>

	<?php /* ---------------- 9. News + Noticeboard ---------------- */ ?>
	<section class="mg-section mg-section--sky">
		<div class="mg-wrap mg-news">
			<div>
				<div class="mg-news__head">
					<div>
						<span class="mg-eyebrow"><?php esc_html_e( 'Blog', 'moderngas' ); ?></span>
						<h2><?php esc_html_e( 'Gas Safety Tips & News', 'moderngas' ); ?></h2>
					</div>
					<?php $blog_id = (int) get_option( 'page_for_posts' ); ?>
					<a href="<?php echo esc_url( $blog_id ? get_permalink( $blog_id ) : home_url( '/blog/' ) ); ?>"><?php esc_html_e( 'Read all articles →', 'moderngas' ); ?></a>
				</div>
				<?php
				$notices_cat = get_category_by_slug( 'notices' );
				$news        = new WP_Query(
					array(
						'posts_per_page'      => 4,
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
						'category__not_in'    => $notices_cat ? array( $notices_cat->term_id ) : array(),
					)
				);
				if ( $news->have_posts() ) :
					?>
					<div class="mg-posts">
						<?php
						while ( $news->have_posts() ) :
							$news->the_post();
							?>
							<article class="mg-post">
								<a class="mg-post__img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
									<?php
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'mg-card', array( 'loading' => 'lazy' ) );
									}
									?>
								</a>
								<div class="mg-post__body">
									<time class="mg-post__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
									<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
									<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
								</div>
							</article>
						<?php endwhile; ?>
					</div>
					<?php
					wp_reset_postdata();
				else :
					echo '<p>' . esc_html__( 'Articles will appear here once published.', 'moderngas' ) . '</p>';
				endif;
				?>
			</div>

			<aside class="mg-board" aria-labelledby="mg-board-title">
				<h2 id="mg-board-title"><?php esc_html_e( 'Notice Board', 'moderngas' ); ?></h2>
				<?php
				if ( $notices_cat ) :
					$notices = get_posts(
						array(
							'numberposts' => 5,
							'category'    => $notices_cat->term_id,
						)
					);
					if ( $notices ) :
						echo '<ul>';
						foreach ( $notices as $notice ) {
							printf(
								'<li><a href="%1$s">%2$s</a><span>%3$s</span></li>',
								esc_url( get_permalink( $notice ) ),
								esc_html( get_the_title( $notice ) ),
								esc_html( get_the_date( '', $notice ) )
							);
						}
						echo '</ul>';
					else :
						echo '<p>' . esc_html__( 'No notices right now.', 'moderngas' ) . '</p>';
					endif;
					?>
					<a class="mg-btn mg-btn--flame mg-btn--sm" href="<?php echo esc_url( get_category_link( $notices_cat ) ); ?>"><?php esc_html_e( 'All Notices', 'moderngas' ); ?></a>
				<?php else : ?>
					<p><?php esc_html_e( 'Create a post category with the slug "notices" for price updates and announcements.', 'moderngas' ); ?></p>
				<?php endif; ?>
			</aside>
		</div>
	</section>

	<?php /* ---------------- 10. Call to action ---------------- */ ?>
	<section class="mg-cta">
		<div class="mg-wrap">
			<div>
				<h2><?php echo esc_html( mg_opt( 'cta_title' ) ); ?></h2>
				<p><?php echo esc_html( mg_opt( 'cta_text' ) ); ?></p>
			</div>
			<div class="mg-slide__actions">
				<a class="mg-btn mg-btn--navy" href="<?php echo esc_url( mg_link( 'order_url' ) ); ?>"><?php echo esc_html( mg_opt( 'order_label' ) ); ?></a>
				<a class="mg-btn mg-btn--outline" href="tel:<?php echo esc_attr( mg_tel( mg_opt( 'phone' ) ) ); ?>"><?php mg_icon( 'phone' ); ?> <?php echo esc_html( mg_opt( 'phone' ) ); ?></a>
			</div>
		</div>
	</section>

</main>

<?php
get_footer();
