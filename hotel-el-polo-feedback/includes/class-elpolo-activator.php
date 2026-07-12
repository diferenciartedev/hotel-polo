<?php
/**
 * Lógica de activación y actualización del plugin.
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
		Elpolo_Feedback_Database::create_table();

		update_option( 'elpolo_feedback_db_version', ELPOLO_FEEDBACK_VERSION );

		if ( false === get_option( ELPOLO_FEEDBACK_OPT_GENERAL ) ) {
			add_option( ELPOLO_FEEDBACK_OPT_GENERAL, self::default_general_settings() );
		}

		if ( false === get_option( ELPOLO_FEEDBACK_OPT_REVIEWS ) ) {
			add_option( ELPOLO_FEEDBACK_OPT_REVIEWS, self::default_reviews_settings() );
		}

		if ( false === get_option( ELPOLO_FEEDBACK_OPT_QUESTIONS ) ) {
			add_option( ELPOLO_FEEDBACK_OPT_QUESTIONS, self::default_questions() );
		}
	}

	/**
	 * Comprueba la versión de la base de datos y ejecuta migraciones si es necesario.
	 * Se engancha en admin_init para instalaciones ya activas que se actualizan.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$installed = get_option( 'elpolo_feedback_db_version', '0' );

		if ( version_compare( $installed, ELPOLO_FEEDBACK_VERSION, '<' ) ) {
			Elpolo_Feedback_Database::create_table();

			// Sembrar opciones nuevas que no existían en versiones previas.
			if ( false === get_option( ELPOLO_FEEDBACK_OPT_QUESTIONS ) ) {
				add_option( ELPOLO_FEEDBACK_OPT_QUESTIONS, self::default_questions() );
			}

			update_option( 'elpolo_feedback_db_version', ELPOLO_FEEDBACK_VERSION );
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
			'submit_label'     => 'Enviar opinión',
			'primary_color'    => '#000000',
			'background_color' => '#efeeed',
			'enable_name'      => 1,
			'enable_room'      => 1,
			'enable_contact'   => 1,
			'thanks_positive'  => '¡Gracias por compartir tu experiencia! Si disfrutaste tu estadía, también nos ayudaría muchísimo dejando una reseña.',
			'thanks_neutral'   => 'Gracias por compartir tu opinión. Tu comentario será revisado por nuestro equipo para seguir mejorando.',
		);
	}

	/**
	 * Preguntas por defecto de la encuesta.
	 *
	 * Cada pregunta es un array con:
	 *  - id: identificador único (slug).
	 *  - type: faces | rating_group | single | multi | textarea | text.
	 *  - label: texto de la pregunta.
	 *  - required: 0|1.
	 *  - enabled: 0|1.
	 *  - placeholder: (text/textarea).
	 *  - choices: array de opciones (single/multi).
	 *  - aspects: array de aspectos (rating_group).
	 *  - scale: array de niveles (rating_group).
	 *
	 * @return array
	 */
	public static function default_questions() {
		return array(
			array(
				'id'          => 'satisfaction',
				'type'        => 'faces',
				'label'       => '¿Qué tan satisfecho estás con nuestro servicio?',
				'required'    => 1,
				'enabled'     => 1,
				'placeholder' => '',
				'choices'     => array(),
				'aspects'     => array(),
				'scale'       => array(),
			),
			array(
				'id'          => 'aspectos',
				'type'        => 'rating_group',
				'label'       => '¿Cómo calificarías estos aspectos?',
				'required'    => 0,
				'enabled'     => 1,
				'placeholder' => '',
				'choices'     => array(),
				'aspects'     => array( 'Check-in', 'Atención del personal', 'Limpieza', 'Comodidad de la habitación' ),
				'scale'       => array( 'Malo', 'Regular', 'Bueno', 'Excelente' ),
			),
			array(
				'id'          => 'disfrutaste',
				'type'        => 'multi',
				'label'       => '¿Qué fue lo que más disfrutaste?',
				'required'    => 0,
				'enabled'     => 1,
				'placeholder' => '',
				'choices'     => array( 'Habitación', 'Personal', 'Desayuno', 'Ubicación', 'Restaurante', 'Relación calidad-precio', 'Otro' ),
				'aspects'     => array(),
				'scale'       => array(),
			),
			array(
				'id'          => 'mejorar',
				'type'        => 'textarea',
				'label'       => '¿Qué podríamos mejorar?',
				'required'    => 0,
				'enabled'     => 1,
				'placeholder' => 'Cuéntanos cómo podemos hacer que tu próxima estadía sea aún mejor…',
				'choices'     => array(),
				'aspects'     => array(),
				'scale'       => array(),
			),
			array(
				'id'          => 'volverias',
				'type'        => 'single',
				'label'       => '¿Volverías a hospedarte en Hotel El Polo?',
				'required'    => 0,
				'enabled'     => 1,
				'placeholder' => '',
				'choices'     => array( 'Definitivamente', 'Probablemente', 'Tal vez', 'No' ),
				'aspects'     => array(),
				'scale'       => array(),
			),
		);
	}

	/**
	 * Valores por defecto para la configuración de reseñas.
	 *
	 * @return array
	 */
	public static function default_reviews_settings() {
		return array(
			'reviews_title' => '¡Gracias por hospedarte con nosotros!',
			'reviews_intro' => 'Tu experiencia es muy importante para Hotel El Polo. Si disfrutaste tu estadía, te invitamos a dejar tu reseña en la plataforma que prefieras.',
			'reviews_final' => 'Gracias por elegir Hotel El Polo. Esperamos recibirte nuevamente muy pronto.',
			'platforms'     => array(
				array(
					'id'       => 'google',
					'name'     => 'Google',
					'enabled'  => 1,
					'url'      => 'https://g.page/r/CQJdUp8VHSVrEAE/review',
					'icon'     => 'google',
					'logo_url' => '',
				),
				array(
					'id'       => 'booking',
					'name'     => 'Booking',
					'enabled'  => 1,
					'url'      => 'https://www.booking.com/Share-9fa3bj9',
					'icon'     => 'booking',
					'logo_url' => '',
				),
				array(
					'id'       => 'tripadvisor',
					'name'     => 'TripAdvisor',
					'enabled'  => 1,
					'url'      => 'https://www.tripadvisor.com.pe/UserReviewEdit-g294316-d472202-El_Polo_Apart_Hotel_Suites-Lima_Lima_Region.html',
					'icon'     => 'tripadvisor',
					'logo_url' => '',
				),
			),
		);
	}
}
