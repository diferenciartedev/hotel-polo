<?php
/**
 * Área pública del plugin: shortcodes, formularios y envío de datos.
 *
 * @package Hotel_El_Polo_Feedback
 */

// Evitar el acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elpolo_Feedback_Public
 */
class Elpolo_Feedback_Public {

	/**
	 * Etiquetas de satisfacción indexadas por puntuación (1-5).
	 *
	 * @var array
	 */
	private $satisfaction_map = array(
		1 => 'Muy insatisfecho',
		2 => 'Insatisfecho',
		3 => 'Neutral',
		4 => 'Satisfecho',
		5 => 'Muy satisfecho',
	);

	/**
	 * Emojis por puntuación.
	 *
	 * @var array
	 */
	private $satisfaction_emoji = array(
		1 => '😡',
		2 => '😕',
		3 => '😐',
		4 => '🙂',
		5 => '😍',
	);

	/**
	 * Valores permitidos para las calificaciones por aspecto.
	 *
	 * @var array
	 */
	private $rating_values = array( 'Malo', 'Regular', 'Bueno', 'Excelente' );

	/**
	 * Opciones permitidas para "lo que más disfrutó".
	 *
	 * @var array
	 */
	private $enjoyed_values = array(
		'Habitación',
		'Personal',
		'Desayuno',
		'Ubicación',
		'Restaurante',
		'Relación calidad-precio',
		'Otro',
	);

	/**
	 * Valores permitidos para la intención de regreso.
	 *
	 * @var array
	 */
	private $return_values = array( 'Definitivamente', 'Probablemente', 'Tal vez', 'No' );

	/**
	 * Registra hooks y shortcodes.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'elpolo_encuesta_satisfaccion', array( $this, 'render_survey' ) );
		add_shortcode( 'elpolo_resenas', array( $this, 'render_reviews' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

		// Envío de la encuesta vía AJAX (usuarios logueados y anónimos).
		add_action( 'wp_ajax_elpolo_submit_survey', array( $this, 'handle_submit' ) );
		add_action( 'wp_ajax_nopriv_elpolo_submit_survey', array( $this, 'handle_submit' ) );
	}

	/**
	 * Registra (sin encolar) los assets. Se encolan solo cuando el shortcode está presente.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style(
			'elpolo-feedback-public',
			ELPOLO_FEEDBACK_URL . 'assets/css/public.css',
			array(),
			ELPOLO_FEEDBACK_VERSION
		);

		wp_register_script(
			'elpolo-feedback-public',
			ELPOLO_FEEDBACK_URL . 'assets/js/public.js',
			array(),
			ELPOLO_FEEDBACK_VERSION,
			true
		);
	}

	/**
	 * Encola los assets y aplica los colores dinámicos como variables CSS.
	 *
	 * @return void
	 */
	private function enqueue_assets() {
		$general = $this->get_general_settings();

		wp_enqueue_style( 'elpolo-feedback-public' );
		wp_enqueue_script( 'elpolo-feedback-public' );

		wp_localize_script(
			'elpolo-feedback-public',
			'ElpoloFeedback',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);

		$primary    = $this->sanitize_color( $general['primary_color'], '#000000' );
		$background  = $this->sanitize_color( $general['background_color'], '#efeeed' );

		$inline_css = sprintf(
			':root{--elpolo-primary:%1$s;--elpolo-bg:%2$s;}',
			esc_html( $primary ),
			esc_html( $background )
		);

		wp_add_inline_style( 'elpolo-feedback-public', $inline_css );
	}

	/**
	 * Obtiene la configuración general combinada con los valores por defecto.
	 *
	 * @return array
	 */
	private function get_general_settings() {
		$general = get_option( ELPOLO_FEEDBACK_OPT_GENERAL, array() );
		return wp_parse_args( (array) $general, Elpolo_Feedback_Activator::default_general_settings() );
	}

	/**
	 * Obtiene la configuración de reseñas combinada con los valores por defecto.
	 *
	 * @return array
	 */
	private function get_reviews_settings() {
		$reviews = get_option( ELPOLO_FEEDBACK_OPT_REVIEWS, array() );
		return wp_parse_args( (array) $reviews, Elpolo_Feedback_Activator::default_reviews_settings() );
	}

	/**
	 * Renderiza la cabecera negra con el logo centrado.
	 *
	 * @param string $logo_url URL del logo.
	 * @return string
	 */
	private function render_header( $logo_url ) {
		$logo_url = esc_url( $logo_url );

		if ( empty( $logo_url ) ) {
			return '<header class="elpolo-header"><span class="elpolo-header__brand">Hotel El Polo</span></header>';
		}

		return sprintf(
			'<header class="elpolo-header"><img class="elpolo-header__logo" src="%1$s" alt="%2$s" /></header>',
			$logo_url,
			esc_attr__( 'Hotel El Polo', 'hotel-el-polo-feedback' )
		);
	}

	/**
	 * Shortcode: encuesta de satisfacción.
	 *
	 * @return string
	 */
	public function render_survey() {
		$this->enqueue_assets();

		$general = $this->get_general_settings();
		$reviews = $this->get_reviews_settings();

		$nonce = wp_create_nonce( 'elpolo_submit_survey' );

		ob_start();
		?>
		<div class="elpolo-wrap">
			<div class="elpolo-card">
				<?php echo wp_kses_post( $this->render_header( $general['logo_url'] ) ); ?>

				<div class="elpolo-body">
					<div class="elpolo-form-view">
						<h1 class="elpolo-title"><?php echo esc_html( $general['survey_title'] ); ?></h1>
						<p class="elpolo-intro"><?php echo esc_html( $general['survey_intro'] ); ?></p>

						<form class="elpolo-survey-form" novalidate>
							<input type="hidden" name="action" value="elpolo_submit_survey" />
							<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>" />
							<input type="hidden" name="satisfaction_score" value="" />

							<!-- Pregunta 1: Caritas -->
							<div class="elpolo-question">
								<p class="elpolo-question__label">¿Qué tan satisfecho estás con nuestro servicio?</p>
								<div class="elpolo-faces" role="radiogroup" aria-label="Nivel de satisfacción">
									<?php foreach ( $this->satisfaction_map as $score => $label ) : ?>
										<button type="button"
											class="elpolo-face"
											role="radio"
											aria-checked="false"
											data-score="<?php echo esc_attr( $score ); ?>"
											data-label="<?php echo esc_attr( $label ); ?>">
											<span class="elpolo-face__emoji"><?php echo esc_html( $this->satisfaction_emoji[ $score ] ); ?></span>
											<span class="elpolo-face__text"><?php echo esc_html( $label ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
								<p class="elpolo-error" data-error="satisfaction_score">Por favor selecciona una opción.</p>
							</div>

							<!-- Pregunta 2: Aspectos -->
							<div class="elpolo-question">
								<p class="elpolo-question__label">¿Cómo calificarías estos aspectos?</p>
								<?php
								$aspects = array(
									'checkin_rating'     => 'Check-in',
									'staff_rating'       => 'Atención del personal',
									'cleanliness_rating' => 'Limpieza',
									'comfort_rating'     => 'Comodidad de la habitación',
								);
								foreach ( $aspects as $field => $aspect_label ) :
									?>
									<div class="elpolo-aspect" data-field="<?php echo esc_attr( $field ); ?>">
										<span class="elpolo-aspect__name"><?php echo esc_html( $aspect_label ); ?></span>
										<div class="elpolo-aspect__options">
											<input type="hidden" name="<?php echo esc_attr( $field ); ?>" value="" />
											<?php foreach ( $this->rating_values as $value ) : ?>
												<button type="button" class="elpolo-pill" data-value="<?php echo esc_attr( $value ); ?>">
													<?php echo esc_html( $value ); ?>
												</button>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>

							<!-- Pregunta 3: Chips -->
							<div class="elpolo-question">
								<p class="elpolo-question__label">¿Qué fue lo que más disfrutaste?</p>
								<div class="elpolo-chips" data-field="enjoyed_options">
									<?php foreach ( $this->enjoyed_values as $value ) : ?>
										<button type="button" class="elpolo-chip" data-value="<?php echo esc_attr( $value ); ?>">
											<?php echo esc_html( $value ); ?>
										</button>
									<?php endforeach; ?>
								</div>
								<div class="elpolo-enjoyed-hidden"></div>
							</div>

							<!-- Pregunta 4: Mejora -->
							<div class="elpolo-question">
								<p class="elpolo-question__label">¿Qué podríamos mejorar?</p>
								<textarea name="improvement_comment"
									class="elpolo-textarea"
									rows="4"
									maxlength="2000"
									placeholder="Cuéntanos cómo podemos hacer que tu próxima estadía sea aún mejor…"></textarea>
							</div>

							<!-- Pregunta 5: Regreso -->
							<div class="elpolo-question">
								<p class="elpolo-question__label">¿Volverías a hospedarte en Hotel El Polo?</p>
								<div class="elpolo-chips elpolo-chips--single" data-field="return_intention">
									<input type="hidden" name="return_intention" value="" />
									<?php foreach ( $this->return_values as $value ) : ?>
										<button type="button" class="elpolo-chip" data-value="<?php echo esc_attr( $value ); ?>">
											<?php echo esc_html( $value ); ?>
										</button>
									<?php endforeach; ?>
								</div>
							</div>

							<!-- Campos opcionales -->
							<?php if ( ! empty( $general['enable_name'] ) || ! empty( $general['enable_room'] ) || ! empty( $general['enable_contact'] ) ) : ?>
								<div class="elpolo-question elpolo-optional">
									<?php if ( ! empty( $general['enable_name'] ) ) : ?>
										<div class="elpolo-field">
											<label for="elpolo-guest-name">Nombre</label>
											<input type="text" id="elpolo-guest-name" name="guest_name" maxlength="150" />
										</div>
									<?php endif; ?>
									<?php if ( ! empty( $general['enable_room'] ) ) : ?>
										<div class="elpolo-field">
											<label for="elpolo-room-number">Habitación</label>
											<input type="text" id="elpolo-room-number" name="room_number" maxlength="50" />
										</div>
									<?php endif; ?>
									<?php if ( ! empty( $general['enable_contact'] ) ) : ?>
										<div class="elpolo-field">
											<label for="elpolo-contact">Email o WhatsApp</label>
											<input type="text" id="elpolo-contact" name="contact" maxlength="150" />
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<div class="elpolo-submit-row">
								<button type="submit" class="elpolo-btn elpolo-btn--primary elpolo-submit">
									<span class="elpolo-submit__text">Enviar opinión</span>
									<span class="elpolo-submit__spinner" aria-hidden="true"></span>
								</button>
							</div>
							<p class="elpolo-form-error" role="alert"></p>
						</form>
					</div>

					<!-- Vista de agradecimiento (oculta hasta el envío) -->
					<div class="elpolo-thanks-view" hidden>
						<div class="elpolo-thanks">
							<div class="elpolo-thanks__icon">✓</div>
							<h2 class="elpolo-thanks__title"></h2>
							<p class="elpolo-thanks__text"></p>

							<div class="elpolo-thanks__reviews" hidden>
								<?php echo $this->render_review_cards( $reviews ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML seguro generado internamente. ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Shortcode: invitación a reseñas.
	 *
	 * @return string
	 */
	public function render_reviews() {
		$this->enqueue_assets();

		$general = $this->get_general_settings();
		$reviews = $this->get_reviews_settings();

		ob_start();
		?>
		<div class="elpolo-wrap">
			<div class="elpolo-card">
				<?php echo wp_kses_post( $this->render_header( $general['logo_url'] ) ); ?>

				<div class="elpolo-body elpolo-body--center">
					<h1 class="elpolo-title"><?php echo esc_html( $reviews['reviews_title'] ); ?></h1>
					<p class="elpolo-intro"><?php echo esc_html( $reviews['reviews_intro'] ); ?></p>

					<?php echo $this->render_review_cards( $reviews ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML seguro generado internamente. ?>

					<p class="elpolo-reviews-final"><?php echo esc_html( $reviews['reviews_final'] ); ?></p>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Genera las tarjetas de reseñas para las plataformas activas.
	 *
	 * @param array $reviews Configuración de reseñas.
	 * @return string HTML.
	 */
	private function render_review_cards( $reviews ) {
		$platforms = array(
			'google'      => array(
				'name'    => 'Google',
				'enabled' => ! empty( $reviews['google_enabled'] ),
				'url'     => $reviews['google_url'],
				'logo'    => $this->platform_logo( 'google' ),
			),
			'booking'     => array(
				'name'    => 'Booking',
				'enabled' => ! empty( $reviews['booking_enabled'] ),
				'url'     => $reviews['booking_url'],
				'logo'    => $this->platform_logo( 'booking' ),
			),
			'tripadvisor' => array(
				'name'    => 'TripAdvisor',
				'enabled' => ! empty( $reviews['tripadvisor_enabled'] ),
				'url'     => $reviews['tripadvisor_url'],
				'logo'    => $this->platform_logo( 'tripadvisor' ),
			),
		);

		$cards = '';
		foreach ( $platforms as $key => $platform ) {
			if ( ! $platform['enabled'] || empty( $platform['url'] ) ) {
				continue;
			}

			$cards .= sprintf(
				'<a class="elpolo-review-card elpolo-review-card--%1$s" href="%2$s" target="_blank" rel="noopener noreferrer">
					<span class="elpolo-review-card__logo">%3$s</span>
					<span class="elpolo-review-card__name">%4$s</span>
					<span class="elpolo-review-card__cta">Dejar reseña</span>
				</a>',
				esc_attr( $key ),
				esc_url( $platform['url'] ),
				$platform['logo'], // SVG interno seguro.
				esc_html( $platform['name'] )
			);
		}

		if ( empty( $cards ) ) {
			return '';
		}

		return '<div class="elpolo-review-cards">' . $cards . '</div>';
	}

	/**
	 * Devuelve el logo SVG en línea de cada plataforma.
	 *
	 * @param string $platform Clave de la plataforma.
	 * @return string SVG.
	 */
	private function platform_logo( $platform ) {
		switch ( $platform ) {
			case 'google':
				return '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M45.12 24.5c0-1.56-.14-3.06-.4-4.5H24v8.51h11.84c-.51 2.75-2.06 5.08-4.39 6.64v5.52h7.11c4.16-3.83 6.56-9.47 6.56-16.17z"/><path fill="#34A853" d="M24 46c5.94 0 10.92-1.97 14.56-5.33l-7.11-5.52c-1.97 1.32-4.49 2.1-7.45 2.1-5.73 0-10.58-3.87-12.31-9.07H4.34v5.7C7.96 41.07 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.69 28.18c-.44-1.32-.69-2.73-.69-4.18s.25-2.86.69-4.18v-5.7H4.34C2.85 17.09 2 20.45 2 24s.85 6.91 2.34 9.88l7.35-5.7z"/><path fill="#EA4335" d="M24 10.75c3.23 0 6.13 1.11 8.41 3.29l6.31-6.31C34.91 4.18 29.93 2 24 2 15.4 2 7.96 6.93 4.34 14.12l7.35 5.7c1.73-5.2 6.58-9.07 12.31-9.07z"/></svg>';

			case 'booking':
				return '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="8" fill="#003580"/><path fill="#ffffff" d="M18 13h7.6c4.2 0 6.7 2 6.7 5.4 0 2.1-1.1 3.6-2.7 4.3v.1c2.1.6 3.5 2.3 3.5 4.8 0 3.9-2.9 6-7.5 6H18V13zm7 7.9c1.7 0 2.7-.9 2.7-2.3 0-1.4-1-2.2-2.7-2.2h-2.6v4.5H25zm.3 8.2c1.9 0 3-1 3-2.6 0-1.6-1.1-2.5-3.1-2.5h-2.8v5.1h2.9z"/><circle cx="30" cy="33" r="2.4" fill="#00bafc"/></svg>';

			case 'tripadvisor':
				return '<svg viewBox="0 0 48 48" width="40" height="40" aria-hidden="true" focusable="false"><circle cx="24" cy="24" r="22" fill="#34E0A1"/><path fill="#000" d="M24 15c-3.8 0-7.3 1-10.3 2.7H6l2.9 3.2A6.9 6.9 0 0 0 13.5 33a6.9 6.9 0 0 0 5-2.2l2.6 2.8 2.9-3.2 2.9 3.2 2.6-2.8a6.9 6.9 0 0 0 5 2.2 6.9 6.9 0 0 0 4.6-12.1L42 17.7h-7.7A22.6 22.6 0 0 0 24 15zm-10.5 15.6a3.7 3.7 0 1 1 0-7.4 3.7 3.7 0 0 1 0 7.4zm10.5.1c-1.2-2.3-3.2-4-5.6-4.9A9.9 9.9 0 0 1 24 21a9.9 9.9 0 0 1 5.6 4.8c-2.4.9-4.4 2.6-5.6 4.9zm10.5-.1a3.7 3.7 0 1 1 0-7.4 3.7 3.7 0 0 1 0 7.4zm0-5.7a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-21 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>';

			default:
				return '';
		}
	}

	/**
	 * Maneja el envío de la encuesta vía AJAX.
	 *
	 * @return void
	 */
	public function handle_submit() {
		// Verificar el nonce.
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'elpolo_submit_survey' ) ) {
			wp_send_json_error(
				array( 'message' => 'La sesión ha expirado. Por favor recarga la página e inténtalo de nuevo.' ),
				403
			);
		}

		// Validación del lado servidor: la puntuación principal es obligatoria.
		$score = isset( $_POST['satisfaction_score'] ) ? absint( wp_unslash( $_POST['satisfaction_score'] ) ) : 0;
		if ( $score < 1 || $score > 5 ) {
			wp_send_json_error(
				array( 'message' => 'Por favor selecciona tu nivel de satisfacción.' ),
				400
			);
		}

		$general = $this->get_general_settings();

		// Sanitizar los campos.
		$data = array(
			'created_at'          => current_time( 'mysql' ),
			'satisfaction_score'  => $score,
			'satisfaction_label'  => $this->satisfaction_map[ $score ],
			'checkin_rating'      => $this->sanitize_rating( $this->post_field( 'checkin_rating' ) ),
			'staff_rating'        => $this->sanitize_rating( $this->post_field( 'staff_rating' ) ),
			'cleanliness_rating'  => $this->sanitize_rating( $this->post_field( 'cleanliness_rating' ) ),
			'comfort_rating'      => $this->sanitize_rating( $this->post_field( 'comfort_rating' ) ),
			'enjoyed_options'     => $this->sanitize_enjoyed(),
			'improvement_comment' => sanitize_textarea_field( $this->post_field( 'improvement_comment' ) ),
			'return_intention'    => $this->sanitize_return( $this->post_field( 'return_intention' ) ),
			'ip_address'          => $this->get_client_ip(),
			'user_agent'          => substr( sanitize_text_field( isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '' ), 0, 255 ),
		);

		// Campos opcionales, solo si están habilitados.
		$data['guest_name']  = ! empty( $general['enable_name'] ) ? sanitize_text_field( $this->post_field( 'guest_name' ) ) : '';
		$data['room_number'] = ! empty( $general['enable_room'] ) ? sanitize_text_field( $this->post_field( 'room_number' ) ) : '';
		$data['contact']     = ! empty( $general['enable_contact'] ) ? sanitize_text_field( $this->post_field( 'contact' ) ) : '';

		$inserted = Elpolo_Feedback_Database::insert_response( $data );

		if ( ! $inserted ) {
			wp_send_json_error(
				array( 'message' => 'No pudimos guardar tu respuesta. Por favor inténtalo nuevamente.' ),
				500
			);
		}

		// Determinar el tipo de mensaje según la satisfacción.
		$is_positive = ( $score >= 4 );

		if ( $is_positive ) {
			$response = array(
				'positive' => true,
				'title'    => '¡Gracias por compartir tu experiencia!',
				'message'  => '¡Gracias por compartir tu experiencia! Si disfrutaste tu estadía, también nos ayudaría muchísimo dejando una reseña.',
			);
		} else {
			$response = array(
				'positive' => false,
				'title'    => 'Gracias por tu opinión',
				'message'  => 'Gracias por compartir tu opinión. Tu comentario será revisado por nuestro equipo para seguir mejorando.',
			);
		}

		wp_send_json_success( $response );
	}

	/**
	 * Obtiene un campo POST sin barras invertidas.
	 *
	 * @param string $key Nombre del campo.
	 * @return string
	 */
	private function post_field( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- El nonce se verifica en handle_submit().
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
	}

	/**
	 * Sanitiza un valor de calificación por aspecto.
	 *
	 * @param string $value Valor recibido.
	 * @return string Valor válido o cadena vacía.
	 */
	private function sanitize_rating( $value ) {
		$value = sanitize_text_field( $value );
		return in_array( $value, $this->rating_values, true ) ? $value : '';
	}

	/**
	 * Sanitiza y valida la intención de regreso.
	 *
	 * @param string $value Valor recibido.
	 * @return string Valor válido o cadena vacía.
	 */
	private function sanitize_return( $value ) {
		$value = sanitize_text_field( $value );
		return in_array( $value, $this->return_values, true ) ? $value : '';
	}

	/**
	 * Sanitiza y valida las opciones "lo que más disfrutó" (múltiples).
	 *
	 * @return string Valores separados por comas.
	 */
	private function sanitize_enjoyed() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- El nonce se verifica en handle_submit().
		$raw = isset( $_POST['enjoyed_options'] ) ? wp_unslash( $_POST['enjoyed_options'] ) : array();

		if ( ! is_array( $raw ) ) {
			$raw = array( $raw );
		}

		$clean = array();
		foreach ( $raw as $item ) {
			$item = sanitize_text_field( $item );
			if ( in_array( $item, $this->enjoyed_values, true ) && ! in_array( $item, $clean, true ) ) {
				$clean[] = $item;
			}
		}

		return implode( ', ', $clean );
	}

	/**
	 * Obtiene la IP del cliente de forma segura.
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = filter_var( $ip, FILTER_VALIDATE_IP );
		return $ip ? $ip : '';
	}

	/**
	 * Sanitiza un color hexadecimal con valor por defecto.
	 *
	 * @param string $color   Color a validar.
	 * @param string $default Valor por defecto.
	 * @return string
	 */
	private function sanitize_color( $color, $default ) {
		$color = sanitize_hex_color( $color );
		return $color ? $color : $default;
	}
}
