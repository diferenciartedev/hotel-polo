<?php
/**
 * Capa de acceso a datos del plugin.
 *
 * @package Hotel_El_Polo_Feedback
 */

// Evitar el acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elpolo_Feedback_Database
 *
 * Gestiona la tabla personalizada de respuestas de la encuesta.
 */
class Elpolo_Feedback_Database {

	/**
	 * Sufijo de la tabla (sin el prefijo de WordPress).
	 *
	 * @var string
	 */
	const TABLE_SUFFIX = 'elpolo_feedback_responses';

	/**
	 * Devuelve el nombre completo de la tabla, incluyendo el prefijo de WordPress.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SUFFIX;
	}

	/**
	 * Crea o actualiza la tabla usando dbDelta.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			guest_name varchar(191) NOT NULL DEFAULT '',
			room_number varchar(50) NOT NULL DEFAULT '',
			contact varchar(191) NOT NULL DEFAULT '',
			satisfaction_score tinyint(1) NOT NULL DEFAULT 0,
			satisfaction_label varchar(50) NOT NULL DEFAULT '',
			checkin_rating varchar(20) NOT NULL DEFAULT '',
			staff_rating varchar(20) NOT NULL DEFAULT '',
			cleanliness_rating varchar(20) NOT NULL DEFAULT '',
			comfort_rating varchar(20) NOT NULL DEFAULT '',
			enjoyed_options text NULL,
			improvement_comment text NULL,
			return_intention varchar(30) NOT NULL DEFAULT '',
			answers_json longtext NULL,
			ip_address varchar(45) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY satisfaction_score (satisfaction_score)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Inserta una respuesta en la tabla.
	 *
	 * @param array $data Datos ya sanitizados.
	 * @return int|false ID insertado o false en caso de error.
	 */
	public static function insert_response( $data ) {
		global $wpdb;

		$defaults = array(
			'created_at'         => current_time( 'mysql' ),
			'guest_name'         => '',
			'room_number'        => '',
			'contact'            => '',
			'satisfaction_score' => 0,
			'satisfaction_label' => '',
			'checkin_rating'     => '',
			'staff_rating'       => '',
			'cleanliness_rating' => '',
			'comfort_rating'     => '',
			'enjoyed_options'    => '',
			'improvement_comment' => '',
			'return_intention'   => '',
			'answers_json'       => '',
			'ip_address'         => '',
			'user_agent'         => '',
		);

		$data = wp_parse_args( $data, $defaults );

		$formats = array(
			'%s', // created_at.
			'%s', // guest_name.
			'%s', // room_number.
			'%s', // contact.
			'%d', // satisfaction_score.
			'%s', // satisfaction_label.
			'%s', // checkin_rating.
			'%s', // staff_rating.
			'%s', // cleanliness_rating.
			'%s', // comfort_rating.
			'%s', // enjoyed_options.
			'%s', // improvement_comment.
			'%s', // return_intention.
			'%s', // answers_json.
			'%s', // ip_address.
			'%s', // user_agent.
		);

		// Reordenar el array según el orden de $formats para mantener la coherencia.
		$row = array(
			'created_at'          => $data['created_at'],
			'guest_name'          => $data['guest_name'],
			'room_number'         => $data['room_number'],
			'contact'             => $data['contact'],
			'satisfaction_score'  => $data['satisfaction_score'],
			'satisfaction_label'  => $data['satisfaction_label'],
			'checkin_rating'      => $data['checkin_rating'],
			'staff_rating'        => $data['staff_rating'],
			'cleanliness_rating'  => $data['cleanliness_rating'],
			'comfort_rating'      => $data['comfort_rating'],
			'enjoyed_options'     => $data['enjoyed_options'],
			'improvement_comment' => $data['improvement_comment'],
			'return_intention'    => $data['return_intention'],
			'answers_json'        => $data['answers_json'],
			'ip_address'          => $data['ip_address'],
			'user_agent'          => $data['user_agent'],
		);

		$result = $wpdb->insert( self::table_name(), $row, $formats );

		if ( false === $result ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Obtiene una lista de respuestas con filtros y paginación.
	 *
	 * @param array $args Argumentos de consulta.
	 * @return array Lista de objetos.
	 */
	public static function get_responses( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'per_page'   => 20,
			'page'       => 1,
			'date_from'  => '',
			'date_to'    => '',
			'score'      => 0,
			'orderby'    => 'created_at',
			'order'      => 'DESC',
		);

		$args  = wp_parse_args( $args, $defaults );
		$table = self::table_name();

		$where  = 'WHERE 1=1';
		$params = array();

		if ( ! empty( $args['date_from'] ) ) {
			$where   .= ' AND created_at >= %s';
			$params[] = $args['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where   .= ' AND created_at <= %s';
			$params[] = $args['date_to'] . ' 23:59:59';
		}

		if ( ! empty( $args['score'] ) ) {
			$where   .= ' AND satisfaction_score = %d';
			$params[] = (int) $args['score'];
		}

		// Listas blancas para ordenamiento (evitar inyección SQL).
		$allowed_orderby = array( 'id', 'created_at', 'satisfaction_score', 'guest_name' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
		$order           = ( 'ASC' === strtoupper( $args['order'] ) ) ? 'ASC' : 'DESC';

		$per_page = max( 1, (int) $args['per_page'] );
		$page     = max( 1, (int) $args['page'] );
		$offset   = ( $page - 1 ) * $per_page;

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table y $orderby/$order provienen de listas blancas.
		$sql = "SELECT * FROM {$table} {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$prepared = $wpdb->prepare( $sql, $params );

		return $wpdb->get_results( $prepared ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Cuenta el número de respuestas que coinciden con los filtros.
	 *
	 * @param array $args Argumentos de consulta.
	 * @return int
	 */
	public static function count_responses( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'date_from' => '',
			'date_to'   => '',
			'score'     => 0,
		);

		$args  = wp_parse_args( $args, $defaults );
		$table = self::table_name();

		$where  = 'WHERE 1=1';
		$params = array();

		if ( ! empty( $args['date_from'] ) ) {
			$where   .= ' AND created_at >= %s';
			$params[] = $args['date_from'] . ' 00:00:00';
		}

		if ( ! empty( $args['date_to'] ) ) {
			$where   .= ' AND created_at <= %s';
			$params[] = $args['date_to'] . ' 23:59:59';
		}

		if ( ! empty( $args['score'] ) ) {
			$where   .= ' AND satisfaction_score = %d';
			$params[] = (int) $args['score'];
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table proviene del prefijo interno.
		$sql = "SELECT COUNT(*) FROM {$table} {$where}";

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $wpdb->prepare( $sql, $params );
		}

		return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Obtiene una respuesta por su ID.
	 *
	 * @param int $id ID de la respuesta.
	 * @return object|null
	 */
	public static function get_response( $id ) {
		global $wpdb;

		$table = self::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id );

		return $wpdb->get_row( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Elimina una respuesta por su ID.
	 *
	 * @param int $id ID de la respuesta.
	 * @return int|false Número de filas afectadas o false.
	 */
	public static function delete_response( $id ) {
		global $wpdb;

		return $wpdb->delete( self::table_name(), array( 'id' => (int) $id ), array( '%d' ) );
	}
}
