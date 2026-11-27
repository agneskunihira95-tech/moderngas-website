<?php
/**
 * Admin screens: Gas Orders, Customers, Cylinder Types (full CRUD).
 * Every write is protected by a capability check + nonce, and uses the
 * POST → redirect → GET pattern so refreshing never repeats an action.
 *
 * @package MGRT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MGRT_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget' ) );
	}

	/* ------------------------------------------------------------ menu */

	public function menu() {
		$pending = MGRT_DB::orders_count( array( 'status' => 'pending' ) );
		$bubble  = $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '';

		add_menu_page( __( 'Gas Orders', 'mg-refill' ), __( 'Gas Orders', 'mg-refill' ) . $bubble, MGRT_CAP, 'mgrt-orders', array( $this, 'page_orders' ), 'dashicons-car', 56 );
		add_submenu_page( 'mgrt-orders', __( 'All Orders', 'mg-refill' ), __( 'All Orders', 'mg-refill' ), MGRT_CAP, 'mgrt-orders', array( $this, 'page_orders' ) );
		add_submenu_page( 'mgrt-orders', __( 'Add Order', 'mg-refill' ), __( 'Add Order', 'mg-refill' ), MGRT_CAP, 'mgrt-orders&action=new', '__return_null' );
		add_submenu_page( 'mgrt-orders', __( 'Customers', 'mg-refill' ), __( 'Customers', 'mg-refill' ), MGRT_CAP, 'mgrt-customers', array( $this, 'page_customers' ) );
		add_submenu_page( 'mgrt-orders', __( 'Cylinder Types & Prices', 'mg-refill' ), __( 'Cylinder Types', 'mg-refill' ), MGRT_CAP, 'mgrt-types', array( $this, 'page_types' ) );
	}

	public function assets( $hook ) {
		if ( false !== strpos( $hook, 'mgrt' ) ) {
			wp_enqueue_style( 'mgrt-admin', MGRT_URL . 'assets/admin.css', array(), MGRT_VERSION );
		}
	}

	/* ------------------------------------------------------------ helpers */

	private function url( $page, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	private function redirect( $page, $msg, $type = 'success', $args = array() ) {
		wp_safe_redirect(
			$this->url(
				$page,
				array_merge(
					$args,
					array(
						'mgrt_msg'  => rawurlencode( $msg ),
						'mgrt_type' => $type,
					)
				)
			)
		);
		exit;
	}

	private function notice() {
		if ( empty( $_GET['mgrt_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$type = ( isset( $_GET['mgrt_type'] ) && 'error' === $_GET['mgrt_type'] ) ? 'error' : 'success'; // phpcs:ignore
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( wp_unslash( rawurldecode( $_GET['mgrt_msg'] ) ) ) // phpcs:ignore
		);
	}

	private function status_badge( $status ) {
		$label = isset( MGRT_DB::STATUSES[ $status ] ) ? MGRT_DB::STATUSES[ $status ] : $status;
		return '<span class="mgrt-badge mgrt-badge--' . esc_attr( $status ) . '">' . esc_html( $label ) . '</span>';
	}

	/* ------------------------------------------------------------ actions (create / update / delete) */

	public function handle() {
		// Only our pages.
		$page = isset( $_REQUEST['page'] ) ? sanitize_key( $_REQUEST['page'] ) : ''; // phpcs:ignore
		if ( 0 !== strpos( $page, 'mgrt-' ) ) {
			return;
		}

		/* ---- POST: create / update ---- */
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['mgrt_action'] ) ) { // phpcs:ignore
			if ( ! current_user_can( MGRT_CAP ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'mg-refill' ) );
			}
			$action = sanitize_key( $_POST['mgrt_action'] );
			check_admin_referer( 'mgrt_' . $action );
			$data = wp_unslash( $_POST );
			$id   = isset( $data['id'] ) ? absint( $data['id'] ) : 0;

			switch ( $action ) {
				case 'save_order':
					$res = MGRT_DB::order_save( $data, $id );
					if ( is_wp_error( $res ) ) {
						$this->redirect( 'mgrt-orders', $res->get_error_message(), 'error', array( 'action' => $id ? 'edit' : 'new', 'id' => $id ) );
					}
					$this->redirect( 'mgrt-orders', $id ? __( 'Order updated.', 'mg-refill' ) : __( 'Order created.', 'mg-refill' ) );
					break;

				case 'order_status':
					MGRT_DB::order_set_status( $id, sanitize_key( $data['status'] ) );
					$this->redirect( 'mgrt-orders', __( 'Status updated.', 'mg-refill' ), 'success', array( 'status' => isset( $data['filter_status'] ) ? sanitize_key( $data['filter_status'] ) : '' ) );
					break;

				case 'save_customer':
					$res = MGRT_DB::customer_save( $data, $id );
					if ( is_wp_error( $res ) ) {
						$this->redirect( 'mgrt-customers', $res->get_error_message(), 'error', array( 'action' => 'edit', 'id' => $id ) );
					}
					$this->redirect( 'mgrt-customers', __( 'Customer saved.', 'mg-refill' ) );
					break;

				case 'save_type':
					if ( '' === trim( $data['name'] ) ) {
						$this->redirect( 'mgrt-types', __( 'Name is required.', 'mg-refill' ), 'error' );
					}
					MGRT_DB::type_save( $data, $id );
					$this->redirect( 'mgrt-types', __( 'Cylinder type saved.', 'mg-refill' ) );
					break;
			}
		}

		/* ---- GET: delete (nonce in link) ---- */
		if ( isset( $_GET['mgrt_delete'], $_GET['id'] ) ) { // phpcs:ignore
			if ( ! current_user_can( MGRT_CAP ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'mg-refill' ) );
			}
			$what = sanitize_key( $_GET['mgrt_delete'] );
			$id   = absint( $_GET['id'] );
			check_admin_referer( 'mgrt_delete_' . $what . '_' . $id );

			if ( 'order' === $what ) {
				MGRT_DB::order_delete( $id );
				$this->redirect( 'mgrt-orders', __( 'Order deleted.', 'mg-refill' ) );
			}
			if ( 'customer' === $what ) {
				$res = MGRT_DB::customer_delete( $id );
				$this->redirect( 'mgrt-customers', is_wp_error( $res ) ? $res->get_error_message() : __( 'Customer deleted.', 'mg-refill' ), is_wp_error( $res ) ? 'error' : 'success' );
			}
			if ( 'type' === $what ) {
				$res = MGRT_DB::type_delete( $id );
				$this->redirect( 'mgrt-types', is_wp_error( $res ) ? $res->get_error_message() : __( 'Cylinder type deleted.', 'mg-refill' ), is_wp_error( $res ) ? 'error' : 'success' );
			}
		}
	}

	private function delete_link( $what, $id, $page ) {
		$url = wp_nonce_url( $this->url( $page, array( 'mgrt_delete' => $what, 'id' => $id ) ), 'mgrt_delete_' . $what . '_' . $id );
		return sprintf(
			'<a class="mgrt-del" href="%1$s" onclick="return confirm(\'%2$s\');">%3$s</a>',
			esc_url( $url ),
			esc_js( __( 'Delete permanently?', 'mg-refill' ) ),
			esc_html__( 'Delete', 'mg-refill' )
		);
	}

	/* ============================================================ ORDERS */

	public function page_orders() {
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore
		if ( in_array( $action, array( 'new', 'edit' ), true ) ) {
			$this->order_form( 'edit' === $action ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore
			return;
		}

		$filters = array(
			'status'   => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '', // phpcs:ignore
			'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '', // phpcs:ignore
			'page'     => isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1, // phpcs:ignore
			'per_page' => 20,
		);
		$orders = MGRT_DB::orders_list( $filters );
		$total  = MGRT_DB::orders_count( $filters );
		$counts = MGRT_DB::status_counts();
		?>
		<div class="wrap mgrt">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Gas Orders', 'mg-refill' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( $this->url( 'mgrt-orders', array( 'action' => 'new' ) ) ); ?>"><?php esc_html_e( 'Add Order', 'mg-refill' ); ?></a>
			<hr class="wp-header-end">
			<?php $this->notice(); ?>

			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( $this->url( 'mgrt-orders' ) ); ?>" class="<?php echo '' === $filters['status'] ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'mg-refill' ); ?></a> |</li>
				<?php foreach ( MGRT_DB::STATUSES as $key => $label ) : ?>
					<li><a href="<?php echo esc_url( $this->url( 'mgrt-orders', array( 'status' => $key ) ) ); ?>" class="<?php echo $filters['status'] === $key ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?> <span class="count">(<?php echo (int) $counts[ $key ]['n']; ?>)</span></a><?php echo 'cancelled' !== $key ? ' |' : ''; ?></li>
				<?php endforeach; ?>
			</ul>

			<form method="get" class="search-box">
				<input type="hidden" name="page" value="mgrt-orders">
				<input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>">
				<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Ref, name or phone', 'mg-refill' ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'mg-refill' ); ?></button>
			</form>

			<table class="widefat striped mgrt-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Ref', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Cylinder', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Qty', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Total', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Deliver to', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Date', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Status', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'mg-refill' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $orders ) : ?>
					<tr><td colspan="9"><?php esc_html_e( 'No orders found.', 'mg-refill' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $orders as $o ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $o->order_ref ); ?></strong></td>
						<td><?php echo esc_html( $o->full_name ); ?><br><a href="tel:<?php echo esc_attr( $o->phone ); ?>"><?php echo esc_html( $o->phone ); ?></a></td>
						<td><?php echo esc_html( $o->cylinder_name ); ?></td>
						<td><?php echo (int) $o->quantity; ?></td>
						<td><?php echo esc_html( MGRT_DB::money( $o->total ) ); ?></td>
						<td><?php echo esc_html( $o->delivery_address ); ?><?php echo $o->area ? '<br><small>' . esc_html( $o->area ) . '</small>' : ''; ?></td>
						<td><?php echo esc_html( mysql2date( 'd M Y H:i', $o->created_at ) ); ?><?php echo $o->preferred_date ? '<br><small>' . esc_html__( 'Wanted:', 'mg-refill' ) . ' ' . esc_html( mysql2date( 'd M', $o->preferred_date ) ) . '</small>' : ''; ?></td>
						<td>
							<?php echo $this->status_badge( $o->status ); // phpcs:ignore ?>
							<form method="post" class="mgrt-inline">
								<?php wp_nonce_field( 'mgrt_order_status' ); ?>
								<input type="hidden" name="mgrt_action" value="order_status">
								<input type="hidden" name="id" value="<?php echo (int) $o->id; ?>">
								<input type="hidden" name="filter_status" value="<?php echo esc_attr( $filters['status'] ); ?>">
								<select name="status" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Change status', 'mg-refill' ); ?>">
									<?php foreach ( MGRT_DB::STATUSES as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $o->status, $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</form>
						</td>
						<td>
							<a href="<?php echo esc_url( $this->url( 'mgrt-orders', array( 'action' => 'edit', 'id' => $o->id ) ) ); ?>"><?php esc_html_e( 'Edit', 'mg-refill' ); ?></a> |
							<?php echo $this->delete_link( 'order', $o->id, 'mgrt-orders' ); // phpcs:ignore ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$pages = (int) ceil( $total / $filters['per_page'] );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo paginate_links( // phpcs:ignore
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $filters['page'],
						'total'   => $pages,
					)
				);
				echo '</div></div>';
			}
			?>
		</div>
		<?php
	}

	private function order_form( $id ) {
		$o         = $id ? MGRT_DB::order_get( $id ) : null;
		$customers = MGRT_DB::customers_all();
		$types     = MGRT_DB::types_all();
		?>
		<div class="wrap mgrt">
			<h1><?php echo $o ? esc_html( sprintf( __( 'Edit Order %s', 'mg-refill' ), $o->order_ref ) ) : esc_html__( 'Add Order', 'mg-refill' ); ?></h1>
			<?php $this->notice(); ?>
			<?php if ( ! $customers ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Add a customer first.', 'mg-refill' ); ?> <a href="<?php echo esc_url( $this->url( 'mgrt-customers', array( 'action' => 'edit' ) ) ); ?>"><?php esc_html_e( 'Add customer', 'mg-refill' ); ?></a></p></div>
			<?php endif; ?>

			<form method="post" class="mgrt-card">
				<?php wp_nonce_field( 'mgrt_save_order' ); ?>
				<input type="hidden" name="mgrt_action" value="save_order">
				<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="customer_id"><?php esc_html_e( 'Customer', 'mg-refill' ); ?></label></th>
						<td><select name="customer_id" id="customer_id" required>
							<option value=""><?php esc_html_e( '— Select —', 'mg-refill' ); ?></option>
							<?php foreach ( $customers as $c ) : ?>
								<option value="<?php echo (int) $c->id; ?>" <?php selected( $o ? $o->customer_id : 0, $c->id ); ?>><?php echo esc_html( $c->full_name . ' – ' . $c->phone ); ?></option>
							<?php endforeach; ?>
						</select></td>
					</tr>
					<tr>
						<th><label for="cylinder_type_id"><?php esc_html_e( 'Cylinder', 'mg-refill' ); ?></label></th>
						<td><select name="cylinder_type_id" id="cylinder_type_id" required>
							<?php foreach ( $types as $t ) : ?>
								<option value="<?php echo (int) $t->id; ?>" <?php selected( $o ? $o->cylinder_type_id : 0, $t->id ); ?>><?php echo esc_html( $t->name . ' – ' . MGRT_DB::money( $t->price ) . ( $t->is_active ? '' : ' (inactive)' ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Total is calculated from the current price × quantity when you save.', 'mg-refill' ); ?></p></td>
					</tr>
					<tr>
						<th><label for="quantity"><?php esc_html_e( 'Quantity', 'mg-refill' ); ?></label></th>
						<td><input type="number" min="1" max="20" name="quantity" id="quantity" value="<?php echo (int) ( $o ? $o->quantity : 1 ); ?>"></td>
					</tr>
					<tr>
						<th><label for="delivery_address"><?php esc_html_e( 'Delivery address', 'mg-refill' ); ?></label></th>
						<td><input type="text" class="regular-text" name="delivery_address" id="delivery_address" required value="<?php echo esc_attr( $o ? $o->delivery_address : '' ); ?>"></td>
					</tr>
					<tr>
						<th><label for="preferred_date"><?php esc_html_e( 'Preferred date', 'mg-refill' ); ?></label></th>
						<td><input type="date" name="preferred_date" id="preferred_date" value="<?php echo esc_attr( $o ? $o->preferred_date : '' ); ?>"></td>
					</tr>
					<tr>
						<th><label for="status"><?php esc_html_e( 'Status', 'mg-refill' ); ?></label></th>
						<td><select name="status" id="status">
							<?php foreach ( MGRT_DB::STATUSES as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $o ? $o->status : 'pending', $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select></td>
					</tr>
					<tr>
						<th><label for="notes"><?php esc_html_e( 'Notes', 'mg-refill' ); ?></label></th>
						<td><textarea name="notes" id="notes" rows="3" class="large-text"><?php echo esc_textarea( $o ? $o->notes : '' ); ?></textarea></td>
					</tr>
				</table>
				<?php submit_button( $o ? __( 'Update Order', 'mg-refill' ) : __( 'Create Order', 'mg-refill' ) ); ?>
				<a href="<?php echo esc_url( $this->url( 'mgrt-orders' ) ); ?>"><?php esc_html_e( '← Back to orders', 'mg-refill' ); ?></a>
			</form>
		</div>
		<?php
	}

	/* ============================================================ CUSTOMERS */

	public function page_customers() {
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : ''; // phpcs:ignore
		if ( 'edit' === $action ) {
			$this->customer_form( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore
			return;
		}
		$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
		$customers = MGRT_DB::customers_all( $search );
		?>
		<div class="wrap mgrt">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Customers', 'mg-refill' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( $this->url( 'mgrt-customers', array( 'action' => 'edit' ) ) ); ?>"><?php esc_html_e( 'Add Customer', 'mg-refill' ); ?></a>
			<hr class="wp-header-end">
			<?php $this->notice(); ?>
			<form method="get" class="search-box">
				<input type="hidden" name="page" value="mgrt-customers">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, phone or area', 'mg-refill' ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'mg-refill' ); ?></button>
			</form>
			<table class="widefat striped mgrt-table">
				<thead><tr>
					<th><?php esc_html_e( 'Name', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Email', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Area / Address', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Orders', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Spent (delivered)', 'mg-refill' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'mg-refill' ); ?></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $customers ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No customers yet.', 'mg-refill' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $customers as $c ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $c->full_name ); ?></strong></td>
						<td><?php echo esc_html( $c->phone ); ?></td>
						<td><?php echo esc_html( (string) $c->email ); ?></td>
						<td><?php echo esc_html( trim( $c->area . ' – ' . $c->address, ' –' ) ); ?></td>
						<td><a href="<?php echo esc_url( $this->url( 'mgrt-orders', array( 's' => $c->phone ) ) ); ?>"><?php echo (int) $c->order_count; ?></a></td>
						<td><?php echo esc_html( 'UGX ' . number_format_i18n( (int) $c->total_spent ) ); ?></td>
						<td>
							<a href="<?php echo esc_url( $this->url( 'mgrt-customers', array( 'action' => 'edit', 'id' => $c->id ) ) ); ?>"><?php esc_html_e( 'Edit', 'mg-refill' ); ?></a> |
							<?php echo $this->delete_link( 'customer', $c->id, 'mgrt-customers' ); // phpcs:ignore ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private function customer_form( $id ) {
		$c = $id ? MGRT_DB::customer_get( $id ) : null;
		?>
		<div class="wrap mgrt">
			<h1><?php echo $c ? esc_html__( 'Edit Customer', 'mg-refill' ) : esc_html__( 'Add Customer', 'mg-refill' ); ?></h1>
			<?php $this->notice(); ?>
			<form method="post" class="mgrt-card">
				<?php wp_nonce_field( 'mgrt_save_customer' ); ?>
				<input type="hidden" name="mgrt_action" value="save_customer">
				<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
				<table class="form-table" role="presentation">
					<tr><th><label for="full_name"><?php esc_html_e( 'Full name', 'mg-refill' ); ?></label></th>
						<td><input type="text" class="regular-text" name="full_name" id="full_name" required value="<?php echo esc_attr( $c ? $c->full_name : '' ); ?>"></td></tr>
					<tr><th><label for="phone"><?php esc_html_e( 'Phone', 'mg-refill' ); ?></label></th>
						<td><input type="tel" class="regular-text" name="phone" id="phone" required value="<?php echo esc_attr( $c ? $c->phone : '' ); ?>" placeholder="0772 123456"></td></tr>
					<tr><th><label for="email"><?php esc_html_e( 'Email', 'mg-refill' ); ?></label></th>
						<td><input type="email" class="regular-text" name="email" id="email" value="<?php echo esc_attr( $c ? (string) $c->email : '' ); ?>"></td></tr>
					<tr><th><label for="area"><?php esc_html_e( 'Area / Village', 'mg-refill' ); ?></label></th>
						<td><input type="text" class="regular-text" name="area" id="area" value="<?php echo esc_attr( $c ? (string) $c->area : '' ); ?>"></td></tr>
					<tr><th><label for="address"><?php esc_html_e( 'Address / Landmark', 'mg-refill' ); ?></label></th>
						<td><input type="text" class="regular-text" name="address" id="address" value="<?php echo esc_attr( $c ? (string) $c->address : '' ); ?>"></td></tr>
				</table>
				<?php submit_button( __( 'Save Customer', 'mg-refill' ) ); ?>
				<a href="<?php echo esc_url( $this->url( 'mgrt-customers' ) ); ?>"><?php esc_html_e( '← Back to customers', 'mg-refill' ); ?></a>
			</form>
		</div>
		<?php
	}

	/* ============================================================ CYLINDER TYPES */

	public function page_types() {
		$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore
		$edit    = $edit_id ? MGRT_DB::type_get( $edit_id ) : null;
		$types   = MGRT_DB::types_all();
		?>
		<div class="wrap mgrt">
			<h1><?php esc_html_e( 'Cylinder Types & Prices', 'mg-refill' ); ?></h1>
			<?php $this->notice(); ?>
			<div class="mgrt-cols">
				<form method="post" class="mgrt-card">
					<h2><?php echo $edit ? esc_html__( 'Edit type', 'mg-refill' ) : esc_html__( 'Add new type', 'mg-refill' ); ?></h2>
					<?php wp_nonce_field( 'mgrt_save_type' ); ?>
					<input type="hidden" name="mgrt_action" value="save_type">
					<input type="hidden" name="id" value="<?php echo (int) $edit_id; ?>">
					<p><label><?php esc_html_e( 'Name', 'mg-refill' ); ?><br><input type="text" name="name" class="regular-text" required value="<?php echo esc_attr( $edit ? $edit->name : '' ); ?>" placeholder="12kg Refill"></label></p>
					<p><label><?php esc_html_e( 'Size (kg)', 'mg-refill' ); ?><br><input type="number" step="0.5" min="0" name="size_kg" value="<?php echo esc_attr( $edit ? $edit->size_kg : '' ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Service', 'mg-refill' ); ?><br>
						<select name="service">
							<option value="refill" <?php selected( $edit ? $edit->service : 'refill', 'refill' ); ?>><?php esc_html_e( 'Refill', 'mg-refill' ); ?></option>
							<option value="new" <?php selected( $edit ? $edit->service : '', 'new' ); ?>><?php esc_html_e( 'New cylinder', 'mg-refill' ); ?></option>
						</select></label></p>
					<p><label><?php esc_html_e( 'Price (UGX)', 'mg-refill' ); ?><br><input type="number" min="0" step="500" name="price" value="<?php echo esc_attr( $edit ? $edit->price : '' ); ?>"></label></p>
					<p><label><input type="checkbox" name="is_active" value="1" <?php checked( $edit ? (int) $edit->is_active : 1, 1 ); ?>> <?php esc_html_e( 'Active (shown on the order form)', 'mg-refill' ); ?></label></p>
					<?php submit_button( $edit ? __( 'Update', 'mg-refill' ) : __( 'Add Type', 'mg-refill' ), 'primary', 'submit', false ); ?>
					<?php if ( $edit ) : ?>
						<a href="<?php echo esc_url( $this->url( 'mgrt-types' ) ); ?>"><?php esc_html_e( 'Cancel', 'mg-refill' ); ?></a>
					<?php endif; ?>
				</form>

				<table class="widefat striped mgrt-table">
					<thead><tr>
						<th><?php esc_html_e( 'Name', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Size', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Service', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Price', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Active', 'mg-refill' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'mg-refill' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $types as $t ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $t->name ); ?></strong></td>
							<td><?php echo esc_html( (float) $t->size_kg . ' kg' ); ?></td>
							<td><?php echo 'new' === $t->service ? esc_html__( 'New', 'mg-refill' ) : esc_html__( 'Refill', 'mg-refill' ); ?></td>
							<td><?php echo esc_html( MGRT_DB::money( $t->price ) ); ?></td>
							<td><?php echo $t->is_active ? '✔' : '—'; ?></td>
							<td>
								<a href="<?php echo esc_url( $this->url( 'mgrt-types', array( 'id' => $t->id ) ) ); ?>"><?php esc_html_e( 'Edit', 'mg-refill' ); ?></a> |
								<?php echo $this->delete_link( 'type', $t->id, 'mgrt-types' ); // phpcs:ignore ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/* ============================================================ DASHBOARD WIDGET */

	public function dashboard_widget() {
		if ( current_user_can( MGRT_CAP ) ) {
			wp_add_dashboard_widget( 'mgrt_summary', __( 'Gas Orders Summary', 'mg-refill' ), array( $this, 'render_widget' ) );
		}
	}

	public function render_widget() {
		echo '<table class="widefat striped"><tbody>';
		foreach ( MGRT_DB::status_counts() as $key => $row ) {
			printf(
				'<tr><td><a href="%1$s">%2$s</a></td><td>%3$d</td><td>%4$s</td></tr>',
				esc_url( $this->url( 'mgrt-orders', array( 'status' => $key ) ) ),
				esc_html( MGRT_DB::STATUSES[ $key ] ),
				(int) $row['n'],
				esc_html( 'UGX ' . number_format_i18n( $row['value'] ) )
			);
		}
		echo '</tbody></table>';
	}
}
