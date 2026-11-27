<?php
/**
 * Data layer: creates the custom tables and performs all CRUD.
 *
 * Every query that contains user input goes through $wpdb->prepare()
 * (or $wpdb->insert / update / delete, which prepare internally).
 * $wpdb is WordPress' database class – it wraps MySQLi, so these are real
 * prepared/parameterised queries with %s (string), %d (integer) and %f (float) placeholders.
 *
 * @package MGRT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MGRT_DB {

	/** Allowed order statuses (value => label). */
	const STATUSES = array(
		'pending'          => 'Pending',
		'confirmed'        => 'Confirmed',
		'out_for_delivery' => 'Out for delivery',
		'delivered'        => 'Delivered',
		'cancelled'        => 'Cancelled',
	);

	/**
	 * Full table name, e.g. wp_mg_orders. Table names are fixed strings
	 * (never user input), so it is safe to place them directly in SQL.
	 *
	 * @param string $name customers|cylinder_types|orders.
	 * @return string
	 */
	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'mg_' . $name;
	}

	/* ============================================================
	 * Install / upgrade
	 * ============================================================ */

	/**
	 * Create tables (runs on plugin activation). dbDelta() compares the
	 * schema and only adds what is missing, so it is safe to run again.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset   = $wpdb->get_charset_collate();
		$types     = self::t( 'cylinder_types' );
		$customers = self::t( 'customers' );
		$orders    = self::t( 'orders' );

		$sql = "CREATE TABLE {$types} (
  id int(10) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(100) NOT NULL,
  size_kg decimal(5,1) NOT NULL DEFAULT 0.0,
  service varchar(10) NOT NULL DEFAULT 'refill',
  price int(10) unsigned NOT NULL DEFAULT 0,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  KEY is_active (is_active)
) {$charset};
CREATE TABLE {$customers} (
  id int(10) unsigned NOT NULL AUTO_INCREMENT,
  full_name varchar(120) NOT NULL,
  phone varchar(20) NOT NULL,
  email varchar(120) DEFAULT NULL,
  area varchar(100) DEFAULT NULL,
  address varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY phone (phone)
) {$charset};
CREATE TABLE {$orders} (
  id int(10) unsigned NOT NULL AUTO_INCREMENT,
  order_ref varchar(20) NOT NULL,
  customer_id int(10) unsigned NOT NULL,
  cylinder_type_id int(10) unsigned NOT NULL,
  quantity smallint(5) unsigned NOT NULL DEFAULT 1,
  unit_price int(10) unsigned NOT NULL DEFAULT 0,
  total int(10) unsigned NOT NULL DEFAULT 0,
  delivery_address varchar(255) NOT NULL,
  preferred_date date DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  notes text,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY  (id),
  UNIQUE KEY order_ref (order_ref),
  KEY customer_id (customer_id),
  KEY cylinder_type_id (cylinder_type_id),
  KEY status (status)
) {$charset};";

		dbDelta( $sql );

		// Seed common cylinder sizes once. Prices are 0 until staff set real prices.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$types}" );
		if ( 0 === $count ) {
			$seed = array(
				array( '6kg Refill', 6, 'refill' ),
				array( '12kg Refill', 12, 'refill' ),
				array( '45kg Refill', 45, 'refill' ),
				array( '6kg New Cylinder (full)', 6, 'new' ),
				array( '12kg New Cylinder (full)', 12, 'new' ),
			);
			foreach ( $seed as $row ) {
				$wpdb->insert(
					$types,
					array(
						'name'    => $row[0],
						'size_kg' => $row[1],
						'service' => $row[2],
						'price'   => 0,
					),
					array( '%s', '%f', '%s', '%d' )
				);
			}
		}

		update_option( 'mgrt_db_version', MGRT_DB_VERSION );
	}

	/** Re-run install if the schema version changed (e.g. after a plugin update). */
	public static function maybe_upgrade() {
		if ( get_option( 'mgrt_db_version' ) !== MGRT_DB_VERSION ) {
			self::install();
		}
	}

	/* ============================================================
	 * Helpers
	 * ============================================================ */

	/** Normalise Ugandan phone numbers: 0772... / 772... / +256772... → +256772... */
	public static function normalise_phone( $phone ) {
		$digits = preg_replace( '/\D/', '', (string) $phone );
		if ( 0 === strpos( $digits, '256' ) ) {
			$digits = substr( $digits, 3 );
		}
		$digits = ltrim( $digits, '0' );
		return $digits ? '+256' . $digits : '';
	}

	/** Valid Ugandan mobile = +256 followed by 9 digits. */
	public static function is_valid_phone( $phone ) {
		return (bool) preg_match( '/^\+256\d{9}$/', $phone );
	}

	/** Format UGX amount. */
	public static function money( $amount ) {
		return $amount > 0 ? 'UGX ' . number_format_i18n( (int) $amount ) : __( 'Price on request', 'mg-refill' );
	}

	/* ============================================================
	 * Cylinder types – CRUD
	 * ============================================================ */

	public static function types_all( $active_only = false ) {
		global $wpdb;
		$table = self::t( 'cylinder_types' );
		$where = $active_only ? 'WHERE is_active = 1' : '';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- no user input.
		return $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY service ASC, size_kg ASC" );
	}

	public static function type_get( $id ) {
		global $wpdb;
		$table = self::t( 'cylinder_types' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
	}

	/**
	 * Create (id = 0) or update a cylinder type.
	 *
	 * @return int|false Row id or false.
	 */
	public static function type_save( array $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'name'      => sanitize_text_field( $data['name'] ),
			'size_kg'   => (float) $data['size_kg'],
			'service'   => ( 'new' === $data['service'] ) ? 'new' : 'refill',
			'price'     => absint( $data['price'] ),
			'is_active' => empty( $data['is_active'] ) ? 0 : 1,
		);
		$fmt = array( '%s', '%f', '%s', '%d', '%d' );

		if ( $id ) {
			$ok = $wpdb->update( self::t( 'cylinder_types' ), $row, array( 'id' => $id ), $fmt, array( '%d' ) );
			return false === $ok ? false : (int) $id;
		}
		$ok = $wpdb->insert( self::t( 'cylinder_types' ), $row, $fmt );
		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Delete a type – blocked if orders use it (keeps data consistent,
	 * acting like a FOREIGN KEY ... ON DELETE RESTRICT).
	 *
	 * @return true|WP_Error
	 */
	public static function type_delete( $id ) {
		global $wpdb;
		$orders = self::t( 'orders' );
		$used   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$orders} WHERE cylinder_type_id = %d", $id ) ); // phpcs:ignore
		if ( $used > 0 ) {
			return new WP_Error( 'in_use', sprintf( __( 'This type is used by %d order(s). Mark it inactive instead.', 'mg-refill' ), $used ) );
		}
		$wpdb->delete( self::t( 'cylinder_types' ), array( 'id' => $id ), array( '%d' ) );
		return true;
	}

	/* ============================================================
	 * Customers – CRUD
	 * ============================================================ */

	/**
	 * List customers with their number of orders and total spent (LEFT JOIN + GROUP BY).
	 */
	public static function customers_all( $search = '' ) {
		global $wpdb;
		$c = self::t( 'customers' );
		$o = self::t( 'orders' );

		$sql  = "SELECT c.*, COUNT(o.id) AS order_count, COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total ELSE 0 END), 0) AS total_spent
				FROM {$c} c
				LEFT JOIN {$o} o ON o.customer_id = c.id";
		$args = array();
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$sql   .= ' WHERE c.full_name LIKE %s OR c.phone LIKE %s OR c.area LIKE %s';
			$args   = array( $like, $like, $like );
		}
		$sql .= ' GROUP BY c.id ORDER BY c.full_name ASC LIMIT 500';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql );
	}

	public static function customer_get( $id ) {
		global $wpdb;
		$table = self::t( 'customers' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
	}

	public static function customer_find_by_phone( $phone ) {
		global $wpdb;
		$table = self::t( 'customers' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE phone = %s", $phone ) ); // phpcs:ignore
	}

	/**
	 * Create or update a customer.
	 *
	 * @return int|WP_Error
	 */
	public static function customer_save( array $data, $id = 0 ) {
		global $wpdb;
		$phone = self::normalise_phone( $data['phone'] );
		if ( ! self::is_valid_phone( $phone ) ) {
			return new WP_Error( 'phone', __( 'Enter a valid phone number, e.g. 0772 123456.', 'mg-refill' ) );
		}
		$name = sanitize_text_field( $data['full_name'] );
		if ( '' === $name ) {
			return new WP_Error( 'name', __( 'Customer name is required.', 'mg-refill' ) );
		}

		// Phone must be unique.
		$existing = self::customer_find_by_phone( $phone );
		if ( $existing && (int) $existing->id !== (int) $id ) {
			return new WP_Error( 'dup', __( 'Another customer already uses this phone number.', 'mg-refill' ) );
		}

		$email = sanitize_email( isset( $data['email'] ) ? $data['email'] : '' );
		$row   = array(
			'full_name' => $name,
			'phone'     => $phone,
			'email'     => $email ? $email : null,
			'area'      => sanitize_text_field( isset( $data['area'] ) ? $data['area'] : '' ),
			'address'   => sanitize_text_field( isset( $data['address'] ) ? $data['address'] : '' ),
		);
		$fmt = array( '%s', '%s', '%s', '%s', '%s' );

		if ( $id ) {
			$ok = $wpdb->update( self::t( 'customers' ), $row, array( 'id' => $id ), $fmt, array( '%d' ) );
			return false === $ok ? new WP_Error( 'db', $wpdb->last_error ) : (int) $id;
		}
		$ok = $wpdb->insert( self::t( 'customers' ), $row, $fmt );
		return $ok ? (int) $wpdb->insert_id : new WP_Error( 'db', $wpdb->last_error );
	}

	/** @return true|WP_Error */
	public static function customer_delete( $id ) {
		global $wpdb;
		$orders = self::t( 'orders' );
		$used   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$orders} WHERE customer_id = %d", $id ) ); // phpcs:ignore
		if ( $used > 0 ) {
			return new WP_Error( 'in_use', sprintf( __( 'This customer has %d order(s). Delete their orders first.', 'mg-refill' ), $used ) );
		}
		$wpdb->delete( self::t( 'customers' ), array( 'id' => $id ), array( '%d' ) );
		return true;
	}

	/* ============================================================
	 * Orders – CRUD (with INNER JOINs)
	 * ============================================================ */

	/** Shared SELECT … JOIN used by every order read. */
	private static function order_select() {
		$o = self::t( 'orders' );
		$c = self::t( 'customers' );
		$t = self::t( 'cylinder_types' );
		return "SELECT o.*, c.full_name, c.phone, c.email, c.area,
					t.name AS cylinder_name, t.size_kg, t.service
				FROM {$o} o
				INNER JOIN {$c} c ON c.id = o.customer_id
				INNER JOIN {$t} t ON t.id = o.cylinder_type_id";
	}

	/** Build WHERE clause + args from filters. */
	private static function order_where( array $f ) {
		global $wpdb;
		$where = ' WHERE 1=1';
		$args  = array();
		if ( ! empty( $f['status'] ) && isset( self::STATUSES[ $f['status'] ] ) ) {
			$where .= ' AND o.status = %s';
			$args[] = $f['status'];
		}
		if ( ! empty( $f['search'] ) ) {
			$like   = '%' . $wpdb->esc_like( $f['search'] ) . '%';
			$where .= ' AND (o.order_ref LIKE %s OR c.full_name LIKE %s OR c.phone LIKE %s)';
			array_push( $args, $like, $like, $like );
		}
		if ( ! empty( $f['customer_id'] ) ) {
			$where .= ' AND o.customer_id = %d';
			$args[] = (int) $f['customer_id'];
		}
		return array( $where, $args );
	}

	/**
	 * List orders joined with customer and cylinder type.
	 *
	 * @param array $f status, search, customer_id, per_page, page.
	 */
	public static function orders_list( array $f = array() ) {
		global $wpdb;
		list( $where, $args ) = self::order_where( $f );
		$per_page = isset( $f['per_page'] ) ? max( 1, (int) $f['per_page'] ) : 20;
		$page     = isset( $f['page'] ) ? max( 1, (int) $f['page'] ) : 1;

		$sql    = self::order_select() . $where . ' ORDER BY o.created_at DESC, o.id DESC LIMIT %d OFFSET %d';
		$args[] = $per_page;
		$args[] = ( $page - 1 ) * $per_page;

		return $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore
	}

	public static function orders_count( array $f = array() ) {
		global $wpdb;
		list( $where, $args ) = self::order_where( $f );
		$o   = self::t( 'orders' );
		$c   = self::t( 'customers' );
		$sql = "SELECT COUNT(*) FROM {$o} o INNER JOIN {$c} c ON c.id = o.customer_id" . $where;
		return (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_var( $sql ) ); // phpcs:ignore
	}

	public static function order_get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( self::order_select() . ' WHERE o.id = %d', $id ) ); // phpcs:ignore
	}

	/** Public tracking: order ref AND phone must both match. */
	public static function order_track( $ref, $phone ) {
		global $wpdb;
		return $wpdb->get_row( // phpcs:ignore
			$wpdb->prepare(
				self::order_select() . ' WHERE o.order_ref = %s AND c.phone = %s', // phpcs:ignore
				strtoupper( trim( $ref ) ),
				self::normalise_phone( $phone )
			)
		);
	}

	/** Unique, human-friendly reference like MG2611-4821. */
	private static function new_ref() {
		global $wpdb;
		$o = self::t( 'orders' );
		do {
			$ref    = 'MG' . gmdate( 'ym' ) . '-' . wp_rand( 1000, 9999 );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$o} WHERE order_ref = %s", $ref ) ); // phpcs:ignore
		} while ( $exists );
		return $ref;
	}

	/**
	 * Create or update an order. Price is always taken from the database,
	 * never from the form, so customers cannot change what they pay.
	 *
	 * @return int|WP_Error Order id.
	 */
	public static function order_save( array $data, $id = 0 ) {
		global $wpdb;

		$type = self::type_get( absint( $data['cylinder_type_id'] ) );
		if ( ! $type ) {
			return new WP_Error( 'type', __( 'Please choose a cylinder.', 'mg-refill' ) );
		}
		if ( ! self::customer_get( absint( $data['customer_id'] ) ) ) {
			return new WP_Error( 'customer', __( 'Customer not found.', 'mg-refill' ) );
		}
		$qty = min( 20, max( 1, absint( $data['quantity'] ) ) );

		$address = sanitize_text_field( $data['delivery_address'] );
		if ( '' === $address ) {
			return new WP_Error( 'address', __( 'Delivery address is required.', 'mg-refill' ) );
		}

		$date = isset( $data['preferred_date'] ) ? sanitize_text_field( $data['preferred_date'] ) : '';
		$date = ( $date && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) ? $date : null;

		$status = ( isset( $data['status'] ) && isset( self::STATUSES[ $data['status'] ] ) ) ? $data['status'] : 'pending';

		$row = array(
			'customer_id'      => absint( $data['customer_id'] ),
			'cylinder_type_id' => (int) $type->id,
			'quantity'         => $qty,
			'unit_price'       => (int) $type->price,
			'total'            => (int) $type->price * $qty,
			'delivery_address' => $address,
			'preferred_date'   => $date,
			'status'           => $status,
			'notes'            => sanitize_textarea_field( isset( $data['notes'] ) ? $data['notes'] : '' ),
		);
		$fmt = array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' );

		if ( $id ) {
			$ok = $wpdb->update( self::t( 'orders' ), $row, array( 'id' => $id ), $fmt, array( '%d' ) );
			return false === $ok ? new WP_Error( 'db', $wpdb->last_error ) : (int) $id;
		}

		$row['order_ref'] = self::new_ref();
		$fmt[]            = '%s';
		$ok               = $wpdb->insert( self::t( 'orders' ), $row, $fmt );
		return $ok ? (int) $wpdb->insert_id : new WP_Error( 'db', $wpdb->last_error );
	}

	/** Quick status change from the orders list. */
	public static function order_set_status( $id, $status ) {
		global $wpdb;
		if ( ! isset( self::STATUSES[ $status ] ) ) {
			return false;
		}
		return false !== $wpdb->update( self::t( 'orders' ), array( 'status' => $status ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	public static function order_delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::t( 'orders' ), array( 'id' => $id ), array( '%d' ) );
	}

	/** Dashboard summary: orders per status (GROUP BY). */
	public static function status_counts() {
		global $wpdb;
		$o    = self::t( 'orders' );
		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS n, SUM(total) AS value FROM {$o} GROUP BY status" ); // phpcs:ignore
		$out  = array_fill_keys( array_keys( self::STATUSES ), array( 'n' => 0, 'value' => 0 ) );
		foreach ( (array) $rows as $r ) {
			$out[ $r->status ] = array( 'n' => (int) $r->n, 'value' => (int) $r->value );
		}
		return $out;
	}
}
