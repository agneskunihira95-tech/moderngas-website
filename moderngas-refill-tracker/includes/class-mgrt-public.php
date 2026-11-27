<?php
/**
 * Front-end shortcodes:
 *   [mg_order_form]  – customers request a refill / new cylinder (CREATE)
 *   [mg_track_order] – customers check status with order ref + phone (READ with JOIN)
 *
 * @package MGRT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MGRT_Public {

	/** @var string[] Validation errors for the current request. */
	private $errors = array();

	/** @var array Old input to refill the form after an error. */
	private $old = array();

	public function __construct() {
		add_shortcode( 'mg_order_form', array( $this, 'order_form' ) );
		add_shortcode( 'mg_track_order', array( $this, 'track_form' ) );
		add_action( 'template_redirect', array( $this, 'handle_order' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets() {
		wp_register_style( 'mgrt-public', MGRT_URL . 'assets/public.css', array(), MGRT_VERSION );
	}

	/* ------------------------------------------------------------ handle submission */

	public function handle_order() {
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['mgrt_public_order'] ) ) { // phpcs:ignore
			return;
		}

		// 1. Nonce (CSRF protection).
		if ( ! isset( $_POST['_mgrt_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_mgrt_nonce'] ), 'mgrt_public_order' ) ) {
			$this->errors[] = __( 'Your session expired. Please submit the form again.', 'mg-refill' );
			return;
		}

		$data      = wp_unslash( $_POST );
		$this->old = array_map( 'sanitize_text_field', array_intersect_key( $data, array_flip( array( 'full_name', 'phone', 'email', 'area', 'delivery_address', 'cylinder_type_id', 'quantity', 'preferred_date', 'notes' ) ) ) );

		// 2. Honeypot (bots fill hidden fields).
		if ( ! empty( $data['mg_website'] ) ) {
			return;
		}

		// 3. Rate limit: max 5 orders per IP per 10 minutes.
		$ip_key = 'mgrt_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$hits   = (int) get_transient( $ip_key );
		if ( $hits >= 5 ) {
			$this->errors[] = __( 'Too many requests. Please call us or try again in a few minutes.', 'mg-refill' );
			return;
		}

		// 4. Validate.
		if ( '' === trim( (string) $data['full_name'] ) ) {
			$this->errors[] = __( 'Please enter your name.', 'mg-refill' );
		}
		$phone = MGRT_DB::normalise_phone( $data['phone'] );
		if ( ! MGRT_DB::is_valid_phone( $phone ) ) {
			$this->errors[] = __( 'Please enter a valid phone number, e.g. 0772 123456.', 'mg-refill' );
		}
		if ( ! empty( $data['email'] ) && ! is_email( $data['email'] ) ) {
			$this->errors[] = __( 'Please enter a valid email address or leave it blank.', 'mg-refill' );
		}
		if ( '' === trim( (string) $data['delivery_address'] ) ) {
			$this->errors[] = __( 'Please tell us where to deliver.', 'mg-refill' );
		}
		$type = MGRT_DB::type_get( absint( $data['cylinder_type_id'] ) );
		if ( ! $type || ! $type->is_active ) {
			$this->errors[] = __( 'Please choose a cylinder.', 'mg-refill' );
		}
		if ( $this->errors ) {
			return;
		}

		// 5. Find or create the customer (by phone), keep their details up to date.
		$existing    = MGRT_DB::customer_find_by_phone( $phone );
		$customer_id = MGRT_DB::customer_save(
			array(
				'full_name' => $data['full_name'],
				'phone'     => $phone,
				'email'     => isset( $data['email'] ) ? $data['email'] : '',
				'area'      => isset( $data['area'] ) ? $data['area'] : '',
				'address'   => $data['delivery_address'],
			),
			$existing ? (int) $existing->id : 0
		);
		if ( is_wp_error( $customer_id ) ) {
			$this->errors[] = $customer_id->get_error_message();
			return;
		}

		// 6. Create the order (status is always "pending" from the public form).
		$order_id = MGRT_DB::order_save(
			array(
				'customer_id'      => $customer_id,
				'cylinder_type_id' => $type->id,
				'quantity'         => $data['quantity'],
				'delivery_address' => $data['delivery_address'],
				'preferred_date'   => isset( $data['preferred_date'] ) ? $data['preferred_date'] : '',
				'notes'            => isset( $data['notes'] ) ? $data['notes'] : '',
				'status'           => 'pending',
			)
		);
		if ( is_wp_error( $order_id ) ) {
			$this->errors[] = __( 'Sorry, we could not save your order. Please call us.', 'mg-refill' );
			return;
		}

		set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );
		$order = MGRT_DB::order_get( $order_id );
		$this->notify( $order );

		// 7. Redirect (POST → GET) so a page refresh does not create a duplicate order.
		// Go back to the page that holds the form (wp_get_referer() is empty when posting to the same URL).
		$back = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'mg_ref', rawurlencode( $order->order_ref ), $back ) . '#mg-order' );
		exit;
	}

	/** Email the shop (uses the site admin email, e.g. orders@yourdomain). */
	private function notify( $o ) {
		$to      = apply_filters( 'mgrt_notify_email', get_option( 'admin_email' ) );
		$subject = sprintf( '[%s] New gas order %s', get_bloginfo( 'name' ), $o->order_ref );
		$body    = implode(
			"\n",
			array(
				'Order: ' . $o->order_ref,
				'Customer: ' . $o->full_name . ' (' . $o->phone . ')',
				'Cylinder: ' . $o->cylinder_name . ' x ' . $o->quantity,
				'Total: ' . MGRT_DB::money( $o->total ),
				'Deliver to: ' . $o->delivery_address . ( $o->area ? ', ' . $o->area : '' ),
				'Preferred date: ' . ( $o->preferred_date ? $o->preferred_date : 'ASAP' ),
				'Notes: ' . $o->notes,
				'',
				'Manage: ' . admin_url( 'admin.php?page=mgrt-orders&action=edit&id=' . $o->id ),
			)
		);
		wp_mail( $to, $subject, $body );
	}

	/* ------------------------------------------------------------ [mg_order_form] */

	public function order_form() {
		wp_enqueue_style( 'mgrt-public' );
		$types = MGRT_DB::types_all( true );
		$old   = $this->old;
		$v     = function ( $key, $default = '' ) use ( $old ) {
			return isset( $old[ $key ] ) ? $old[ $key ] : $default;
		};

		ob_start();
		echo '<div id="mg-order" class="mgrt-box">';

		if ( ! empty( $_GET['mg_ref'] ) && ! $this->errors ) { // phpcs:ignore WordPress.Security.NonceVerification
			$ref = sanitize_text_field( wp_unslash( $_GET['mg_ref'] ) ); // phpcs:ignore
			printf(
				'<div class="mgrt-alert mgrt-alert--ok"><strong>%1$s</strong><br>%2$s <strong>%3$s</strong>. %4$s</div>',
				esc_html__( 'Thank you! Your order has been received.', 'mg-refill' ),
				esc_html__( 'Your order number is', 'mg-refill' ),
				esc_html( $ref ),
				esc_html__( 'We will call you shortly to confirm delivery.', 'mg-refill' )
			);
		}

		if ( $this->errors ) {
			echo '<div class="mgrt-alert mgrt-alert--err" role="alert"><ul>';
			foreach ( $this->errors as $e ) {
				echo '<li>' . esc_html( $e ) . '</li>';
			}
			echo '</ul></div>';
		}

		if ( ! $types ) {
			echo '<p>' . esc_html__( 'Online ordering is not available right now. Please call us.', 'mg-refill' ) . '</p></div>';
			return ob_get_clean();
		}
		?>
		<form method="post" class="mgrt-form" novalidate>
			<?php wp_nonce_field( 'mgrt_public_order', '_mgrt_nonce' ); ?>
			<input type="hidden" name="mgrt_public_order" value="1">
			<p class="mgrt-hp" aria-hidden="true"><label>Website <input type="text" name="mg_website" tabindex="-1" autocomplete="off"></label></p>

			<div class="mgrt-grid">
				<p><label for="mg_full_name"><?php esc_html_e( 'Full name *', 'mg-refill' ); ?></label>
					<input type="text" id="mg_full_name" name="full_name" required autocomplete="name" value="<?php echo esc_attr( $v( 'full_name' ) ); ?>"></p>
				<p><label for="mg_phone"><?php esc_html_e( 'Phone number *', 'mg-refill' ); ?></label>
					<input type="tel" id="mg_phone" name="phone" required autocomplete="tel" placeholder="0772 123456" value="<?php echo esc_attr( $v( 'phone' ) ); ?>"></p>
				<p><label for="mg_email"><?php esc_html_e( 'Email (optional)', 'mg-refill' ); ?></label>
					<input type="email" id="mg_email" name="email" autocomplete="email" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></p>
				<p><label for="mg_area"><?php esc_html_e( 'Area / Village', 'mg-refill' ); ?></label>
					<input type="text" id="mg_area" name="area" value="<?php echo esc_attr( $v( 'area' ) ); ?>"></p>
				<p class="mgrt-full"><label for="mg_address"><?php esc_html_e( 'Delivery address / landmark *', 'mg-refill' ); ?></label>
					<input type="text" id="mg_address" name="delivery_address" required autocomplete="street-address" value="<?php echo esc_attr( $v( 'delivery_address' ) ); ?>"></p>
				<p><label for="mg_type"><?php esc_html_e( 'Cylinder *', 'mg-refill' ); ?></label>
					<select id="mg_type" name="cylinder_type_id" required>
						<?php foreach ( $types as $t ) : ?>
							<option value="<?php echo (int) $t->id; ?>" <?php selected( (int) $v( 'cylinder_type_id' ), (int) $t->id ); ?>><?php echo esc_html( $t->name . ' – ' . MGRT_DB::money( $t->price ) ); ?></option>
						<?php endforeach; ?>
					</select></p>
				<p><label for="mg_qty"><?php esc_html_e( 'Quantity', 'mg-refill' ); ?></label>
					<input type="number" id="mg_qty" name="quantity" min="1" max="10" value="<?php echo esc_attr( $v( 'quantity', '1' ) ); ?>"></p>
				<p><label for="mg_date"><?php esc_html_e( 'Preferred delivery date', 'mg-refill' ); ?></label>
					<input type="date" id="mg_date" name="preferred_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $v( 'preferred_date' ) ); ?>"></p>
				<p class="mgrt-full"><label for="mg_notes"><?php esc_html_e( 'Notes (optional)', 'mg-refill' ); ?></label>
					<textarea id="mg_notes" name="notes" rows="3"><?php echo esc_textarea( $v( 'notes' ) ); ?></textarea></p>
			</div>
			<p class="mgrt-small"><?php esc_html_e( 'Pay on delivery (cash or Mobile Money). We only use your details to deliver your order.', 'mg-refill' ); ?></p>
			<button type="submit" class="mg-btn mg-btn--flame"><?php esc_html_e( 'Place Order', 'mg-refill' ); ?></button>
		</form>
		<?php
		echo '</div>';
		return ob_get_clean();
	}

	/* ------------------------------------------------------------ [mg_track_order] */

	public function track_form() {
		wp_enqueue_style( 'mgrt-public' );
		// phpcs:disable WordPress.Security.NonceVerification -- read-only lookup.
		$ref   = isset( $_GET['ref'] ) ? sanitize_text_field( wp_unslash( $_GET['ref'] ) ) : '';
		$phone = isset( $_GET['tel'] ) ? sanitize_text_field( wp_unslash( $_GET['tel'] ) ) : '';
		// phpcs:enable

		ob_start();
		?>
		<div class="mgrt-box">
			<form method="get" class="mgrt-form mgrt-track">
				<p><label for="mg_ref"><?php esc_html_e( 'Order number', 'mg-refill' ); ?></label>
					<input type="text" id="mg_ref" name="ref" placeholder="MG2611-1234" required value="<?php echo esc_attr( $ref ); ?>"></p>
				<p><label for="mg_tel"><?php esc_html_e( 'Phone used for the order', 'mg-refill' ); ?></label>
					<input type="tel" id="mg_tel" name="tel" placeholder="0772 123456" required value="<?php echo esc_attr( $phone ); ?>"></p>
				<p><button type="submit" class="mg-btn mg-btn--flame"><?php esc_html_e( 'Track Order', 'mg-refill' ); ?></button></p>
			</form>
			<?php
			if ( $ref && $phone ) {
				$o = MGRT_DB::order_track( $ref, $phone );
				if ( ! $o ) {
					echo '<div class="mgrt-alert mgrt-alert--err">' . esc_html__( 'No order matches that number and phone. Please check and try again.', 'mg-refill' ) . '</div>';
				} else {
					$steps   = array( 'pending', 'confirmed', 'out_for_delivery', 'delivered' );
					$current = array_search( $o->status, $steps, true );
					?>
					<div class="mgrt-result">
						<h3><?php echo esc_html( sprintf( __( 'Order %s', 'mg-refill' ), $o->order_ref ) ); ?></h3>
						<p><?php echo esc_html( $o->cylinder_name . ' × ' . $o->quantity . ' – ' . MGRT_DB::money( $o->total ) ); ?><br>
							<?php echo esc_html__( 'Placed:', 'mg-refill' ) . ' ' . esc_html( mysql2date( 'd M Y, H:i', $o->created_at ) ); ?></p>
						<?php if ( 'cancelled' === $o->status ) : ?>
							<div class="mgrt-alert mgrt-alert--err"><?php esc_html_e( 'This order was cancelled. Please contact us for help.', 'mg-refill' ); ?></div>
						<?php else : ?>
							<ol class="mgrt-steps">
								<?php foreach ( $steps as $i => $s ) : ?>
									<li class="<?php echo ( false !== $current && $i <= $current ) ? 'is-done' : ''; ?>"><?php echo esc_html( MGRT_DB::STATUSES[ $s ] ); ?></li>
								<?php endforeach; ?>
							</ol>
						<?php endif; ?>
					</div>
					<?php
				}
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}
}
