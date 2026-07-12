<?php
/**
 * Desinstalación del plugin Hotel El Polo Feedback.
 *
 * Se ejecuta al eliminar el plugin desde el panel de WordPress.
 * Elimina la tabla personalizada y las opciones almacenadas.
 *
 * @package Hotel_El_Polo_Feedback
 */

// Solo se ejecuta cuando WordPress solicita la desinstalación.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Eliminar la tabla personalizada.
$table_name = $wpdb->prefix . 'elpolo_feedback_responses';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

// Eliminar las opciones.
delete_option( 'elpolo_feedback_general' );
delete_option( 'elpolo_feedback_reviews' );
delete_option( 'elpolo_feedback_questions' );
delete_option( 'elpolo_feedback_db_version' );
