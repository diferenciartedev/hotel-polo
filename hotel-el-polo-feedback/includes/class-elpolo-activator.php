<?php
/**
 * Lógica de activación del plugin.
 *
 * @package Hotel_El_Polo_Feedback
 */

// Evitar el acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elpolo_Feedback_Activator
 */
class Elpolo_Feedback_Activator {

	/**
	 * Se ejecuta al activar el plugin: crea la tabla y las opciones por defecto.
	 *
	 * @return void
	 */
	public static function activate() {
		// Crear/actualizar la tabla personalizada.
		Elpolo_Feedback_Database::create_table();

		// Guardar la versión para futuras migraciones.
		update_option( 'elpolo_feedback_db_version', ELPOLO_FEEDBACK_VERSION );

		// Configuración general por defecto.
		if ( false === get_option( ELPOLO_FEEDBACK_OPT_GENERAL ) ) {
			add_option( ELPOLO_FEEDBACK_OPT_GENERAL, self::default_general_settings() );
		}

		// Configuración de reseñas por defecto.
		if ( false === get_option( ELPOLO_FEEDBACK_OPT_REVIEWS ) ) {
			add_option( ELPOLO_FEEDBACK_OPT_REVIEWS, self::default_reviews_settings() );
		}
	}

	/**
	 * Valores por defecto para la configuración general.
	 *
	 * @return array
	 */
	public static function default_general_settings() {
		return array(
			'logo_url'         => 'https://hotelelpolo.com/wp-content/uploads/2025/07/logo.hotel_.blanco-1.png',
			'survey_title'     => '¡Gracias por tu visita!',
			'survey_intro'     => 'Tu opinión nos ayuda a mejorar nuestros servicios. Responder esta encuesta te tomará menos de un minuto.',
			'primary_color'    => '#000000',
			'background_color' => '#efeeed',
			'enable_name'      => 1,
			'enable_room'      => 1,
			'enable_contact'   => 1,
		);
	}

	/**
	 * Valores por defecto para la configuración de reseñas.
	 *
	 * @return array
	 */
	public static function default_reviews_settings() {
		return array(
			'google_enabled'      => 1,
			'google_url'          => 'https://g.page/r/CQJdUp8VHSVrEAE/review',
			'booking_enabled'     => 1,
			'booking_url'         => 'https://www.booking.com/Share-9fa3bj9',
			'tripadvisor_enabled' => 1,
			'tripadvisor_url'     => 'https://www.tripadvisor.com.pe/UserReviewEdit-g294316-d472202-El_Polo_Apart_Hotel_Suites-Lima_Lima_Region.html',
			'reviews_title'       => '¡Gracias por hospedarte con nosotros!',
			'reviews_intro'       => 'Tu experiencia es muy importante para Hotel El Polo. Si disfrutaste tu estadía, te invitamos a dejar tu reseña en la plataforma que prefieras.',
			'reviews_final'       => 'Gracias por elegir Hotel El Polo. Esperamos recibirte nuevamente muy pronto.',
		);
	}
}
