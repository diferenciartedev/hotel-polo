<?php
/**
 * Área de administración del plugin.
 *
 * @package Hotel_El_Polo_Feedback
 */

// Evitar el acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Elpolo_Feedback_Admin
 */
class Elpolo_Feedback_Admin {

	const MENU_SLUG  = 'elpolo-feedback';
	const CAPABILITY = 'manage_options';

	/**
	 * Registra los hooks del área de administración.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		add_action( 'admin_post_elpolo_export_csv', array( $this, 'handle_export_csv' ) );
		add_action( 'admin_post_elpolo_delete_response', array( $this, 'handle_delete_response' ) );
	}

	/* ---------------------------------------------------------------------
	 * Menú
	 * ------------------------------------------------------------------- */

	/**
	 * Registra el menú y los submenús.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'Hotel El Polo Feedback', 'hotel-el-polo-feedback' ),
			__( 'Hotel El Polo Feedback', 'hotel-el-polo-feedback' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_general_page' ),
			'dashicons-feedback',
			58
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Configuración general', 'hotel-el-polo-feedback' ),
			__( 'Configuración general', 'hotel-el-polo-feedback' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_general_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Preguntas de la encuesta', 'hotel-el-polo-feedback' ),
			__( 'Preguntas de la encuesta', 'hotel-el-polo-feedback' ),
			self::CAPABILITY,
			self::MENU_SLUG . '-questions',
			array( $this, 'render_questions_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Respuestas de encuesta', 'hotel-el-polo-feedback' ),
			__( 'Respuestas de encuesta', 'hotel-el-polo-feedback' ),
			self::CAPABILITY,
			self::MENU_SLUG . '-responses',
			array( $this, 'render_responses_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Configuración de reseñas', 'hotel-el-polo-feedback' ),
			__( 'Configuración de reseñas', 'hotel-el-polo-feedback' ),
			self::CAPABILITY,
			self::MENU_SLUG . '-reviews',
			array( $this, 'render_reviews_page' )
		);
	}

	/**
	 * Encola los assets del admin solo en las páginas del plugin.
	 *
	 * @param string $hook Hook de la página actual.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, self::MENU_SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'elpolo-feedback-admin',
			ELPOLO_FEEDBACK_URL . 'assets/css/admin.css',
			array(),
			ELPOLO_FEEDBACK_VERSION
		);

		wp_enqueue_script(
			'elpolo-feedback-admin',
			ELPOLO_FEEDBACK_URL . 'assets/js/admin.js',
			array(),
			ELPOLO_FEEDBACK_VERSION,
			true
		);

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_media();
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".elpolo-color-field").wpColorPicker();});' );
	}

	/* ---------------------------------------------------------------------
	 * Settings API
	 * ------------------------------------------------------------------- */

	/**
	 * Registra las opciones y sus callbacks de sanitización.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'elpolo_feedback_general_group',
			ELPOLO_FEEDBACK_OPT_GENERAL,
			array( 'sanitize_callback' => array( $this, 'sanitize_general' ) )
		);

		register_setting(
			'elpolo_feedback_reviews_group',
			ELPOLO_FEEDBACK_OPT_REVIEWS,
			array( 'sanitize_callback' => array( $this, 'sanitize_reviews' ) )
		);

		register_setting(
			'elpolo_feedback_questions_group',
			ELPOLO_FEEDBACK_OPT_QUESTIONS,
			array( 'sanitize_callback' => array( $this, 'sanitize_questions' ) )
		);
	}

	/**
	 * Sanitiza la configuración general.
	 *
	 * @param array $input Datos crudos.
	 * @return array
	 */
	public function sanitize_general( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$default = Elpolo_Feedback_Activator::default_general_settings();

		$clean = array();

		$clean['logo_url']     = isset( $input['logo_url'] ) ? esc_url_raw( trim( $input['logo_url'] ) ) : $default['logo_url'];
		$clean['survey_title'] = isset( $input['survey_title'] ) ? sanitize_text_field( $input['survey_title'] ) : $default['survey_title'];
		$clean['survey_intro'] = isset( $input['survey_intro'] ) ? sanitize_textarea_field( $input['survey_intro'] ) : $default['survey_intro'];
		$clean['submit_label'] = isset( $input['submit_label'] ) ? sanitize_text_field( $input['submit_label'] ) : $default['submit_label'];

		$primary                   = isset( $input['primary_color'] ) ? sanitize_hex_color( $input['primary_color'] ) : '';
		$clean['primary_color']    = $primary ? $primary : $default['primary_color'];
		$background                = isset( $input['background_color'] ) ? sanitize_hex_color( $input['background_color'] ) : '';
		$clean['background_color'] = $background ? $background : $default['background_color'];

		$clean['enable_name']    = empty( $input['enable_name'] ) ? 0 : 1;
		$clean['enable_room']    = empty( $input['enable_room'] ) ? 0 : 1;
		$clean['enable_contact'] = empty( $input['enable_contact'] ) ? 0 : 1;

		$clean['thanks_positive'] = isset( $input['thanks_positive'] ) ? sanitize_textarea_field( $input['thanks_positive'] ) : $default['thanks_positive'];
		$clean['thanks_neutral']  = isset( $input['thanks_neutral'] ) ? sanitize_textarea_field( $input['thanks_neutral'] ) : $default['thanks_neutral'];

		return $clean;
	}

	/**
	 * Sanitiza la configuración de reseñas (incluye plataformas dinámicas).
	 *
	 * @param array $input Datos crudos.
	 * @return array
	 */
	public function sanitize_reviews( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$default = Elpolo_Feedback_Activator::default_reviews_settings();

		$clean = array();

		$clean['reviews_title'] = isset( $input['reviews_title'] ) ? sanitize_text_field( $input['reviews_title'] ) : $default['reviews_title'];
		$clean['reviews_intro'] = isset( $input['reviews_intro'] ) ? sanitize_textarea_field( $input['reviews_intro'] ) : $default['reviews_intro'];
		$clean['reviews_final'] = isset( $input['reviews_final'] ) ? sanitize_textarea_field( $input['reviews_final'] ) : $default['reviews_final'];

		$valid_icons = array_keys( Elpolo_Feedback_Public::preset_icons() );
		$platforms   = array();

		if ( isset( $input['platforms'] ) && is_array( $input['platforms'] ) ) {
			foreach ( $input['platforms'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
				$url  = isset( $row['url'] ) ? esc_url_raw( trim( $row['url'] ) ) : '';

				// Descartar filas totalmente vacías.
				if ( '' === $name && '' === $url ) {
					continue;
				}

				$icon = isset( $row['icon'] ) && in_array( $row['icon'], $valid_icons, true ) ? $row['icon'] : 'star';

				$platforms[] = array(
					'id'       => sanitize_key( $name ? $name : uniqid( 'p_' ) ),
					'name'     => $name,
					'enabled'  => empty( $row['enabled'] ) ? 0 : 1,
					'url'      => $url,
					'icon'     => $icon,
					'logo_url' => isset( $row['logo_url'] ) ? esc_url_raw( trim( $row['logo_url'] ) ) : '',
				);
			}
		}

		$clean['platforms'] = $platforms;

		return $clean;
	}

	/**
	 * Sanitiza el conjunto de preguntas configurables.
	 *
	 * @param array $input Datos crudos.
	 * @return array
	 */
	public function sanitize_questions( $input ) {
		if ( ! is_array( $input ) ) {
			return Elpolo_Feedback_Activator::default_questions();
		}

		$valid_types = array( 'faces', 'rating_group', 'single', 'multi', 'textarea', 'text' );
		$out         = array();
		$used_ids    = array();
		$index       = 0;

		foreach ( $input as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$type  = isset( $row['type'] ) && in_array( $row['type'], $valid_types, true ) ? $row['type'] : 'text';
			$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';

			// Descartar filas sin etiqueta (probablemente la plantilla o filas vacías).
			if ( '' === trim( $label ) ) {
				continue;
			}

			// ID único.
			$id = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';
			if ( '' === $id ) {
				$id = sanitize_title( $label );
			}
			if ( '' === $id ) {
				$id = 'q' . $index;
			}
			$base    = $id;
			$counter = 2;
			while ( in_array( $id, $used_ids, true ) ) {
				$id = $base . '-' . $counter;
				$counter++;
			}
			$used_ids[] = $id;

			$out[] = array(
				'id'          => $id,
				'type'        => $type,
				'label'       => $label,
				'required'    => empty( $row['required'] ) ? 0 : 1,
				'enabled'     => empty( $row['enabled'] ) ? 0 : 1,
				'placeholder' => isset( $row['placeholder'] ) ? sanitize_text_field( $row['placeholder'] ) : '',
				'choices'     => isset( $row['choices'] ) ? $this->parse_lines( $row['choices'] ) : array(),
				'aspects'     => isset( $row['aspects'] ) ? $this->parse_lines( $row['aspects'] ) : array(),
				'scale'       => isset( $row['scale'] ) ? $this->parse_lines( $row['scale'] ) : array(),
			);

			$index++;
		}

		if ( empty( $out ) ) {
			return Elpolo_Feedback_Activator::default_questions();
		}

		return $out;
	}

	/**
	 * Convierte un textarea (una opción por línea) en un array limpio.
	 *
	 * @param string $text Texto crudo.
	 * @return array
	 */
	private function parse_lines( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
		$clean = array();

		foreach ( $lines as $line ) {
			$line = sanitize_text_field( $line );
			if ( '' !== trim( $line ) ) {
				$clean[] = $line;
			}
		}

		return $clean;
	}

	/* ---------------------------------------------------------------------
	 * Getters
	 * ------------------------------------------------------------------- */

	private function get_general_settings() {
		$general = get_option( ELPOLO_FEEDBACK_OPT_GENERAL, array() );
		return wp_parse_args( (array) $general, Elpolo_Feedback_Activator::default_general_settings() );
	}

	private function get_reviews_settings() {
		$reviews = get_option( ELPOLO_FEEDBACK_OPT_REVIEWS, array() );
		$reviews = wp_parse_args( (array) $reviews, Elpolo_Feedback_Activator::default_reviews_settings() );
		if ( ! isset( $reviews['platforms'] ) || ! is_array( $reviews['platforms'] ) ) {
			$reviews['platforms'] = array();
		}
		return $reviews;
	}

	private function get_questions() {
		$questions = get_option( ELPOLO_FEEDBACK_OPT_QUESTIONS, array() );
		if ( empty( $questions ) || ! is_array( $questions ) ) {
			$questions = Elpolo_Feedback_Activator::default_questions();
		}
		return $questions;
	}

	/* ---------------------------------------------------------------------
	 * Página: Configuración general
	 * ------------------------------------------------------------------- */

	/**
	 * Renderiza la página de configuración general.
	 *
	 * @return void
	 */
	public function render_general_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$g   = $this->get_general_settings();
		$opt = ELPOLO_FEEDBACK_OPT_GENERAL;
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Configuración general', 'hotel-el-polo-feedback' ); ?></h1>

			<div class="elpolo-admin__intro">
				<p><?php esc_html_e( 'Crea páginas en WordPress y coloca estos shortcodes:', 'hotel-el-polo-feedback' ); ?></p>
				<p><code>[elpolo_encuesta_satisfaccion]</code> <?php esc_html_e( '— Encuesta de satisfacción', 'hotel-el-polo-feedback' ); ?></p>
				<p><code>[elpolo_resenas]</code> <?php esc_html_e( '— Invitación a reseñas', 'hotel-el-polo-feedback' ); ?></p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'elpolo_feedback_general_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="elpolo-logo-url"><?php esc_html_e( 'URL del logo', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="url" id="elpolo-logo-url" class="regular-text elpolo-media-field" name="<?php echo esc_attr( $opt ); ?>[logo_url]" value="<?php echo esc_attr( $g['logo_url'] ); ?>" />
							<button type="button" class="button elpolo-media-btn"><?php esc_html_e( 'Elegir imagen', 'hotel-el-polo-feedback' ); ?></button>
							<p class="description"><?php esc_html_e( 'Se muestra centrado sobre el fondo negro del encabezado.', 'hotel-el-polo-feedback' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-survey-title"><?php esc_html_e( 'Título de la encuesta', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><input type="text" id="elpolo-survey-title" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[survey_title]" value="<?php echo esc_attr( $g['survey_title'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-survey-intro"><?php esc_html_e( 'Texto introductorio', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><textarea id="elpolo-survey-intro" class="large-text" rows="3" name="<?php echo esc_attr( $opt ); ?>[survey_intro]"><?php echo esc_textarea( $g['survey_intro'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-submit-label"><?php esc_html_e( 'Texto del botón enviar', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><input type="text" id="elpolo-submit-label" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[submit_label]" value="<?php echo esc_attr( $g['submit_label'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-primary-color"><?php esc_html_e( 'Color principal', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><input type="text" id="elpolo-primary-color" class="elpolo-color-field" name="<?php echo esc_attr( $opt ); ?>[primary_color]" value="<?php echo esc_attr( $g['primary_color'] ); ?>" data-default-color="#000000" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-background-color"><?php esc_html_e( 'Color de fondo', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><input type="text" id="elpolo-background-color" class="elpolo-color-field" name="<?php echo esc_attr( $opt ); ?>[background_color]" value="<?php echo esc_attr( $g['background_color'] ); ?>" data-default-color="#efeeed" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Campos opcionales', 'hotel-el-polo-feedback' ); ?></th>
						<td>
							<label><input type="checkbox" value="1" name="<?php echo esc_attr( $opt ); ?>[enable_name]" <?php checked( $g['enable_name'], 1 ); ?> /> <?php esc_html_e( 'Nombre', 'hotel-el-polo-feedback' ); ?></label><br />
							<label><input type="checkbox" value="1" name="<?php echo esc_attr( $opt ); ?>[enable_room]" <?php checked( $g['enable_room'], 1 ); ?> /> <?php esc_html_e( 'Habitación', 'hotel-el-polo-feedback' ); ?></label><br />
							<label><input type="checkbox" value="1" name="<?php echo esc_attr( $opt ); ?>[enable_contact]" <?php checked( $g['enable_contact'], 1 ); ?> /> <?php esc_html_e( 'Email / WhatsApp', 'hotel-el-polo-feedback' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-thanks-positive"><?php esc_html_e( 'Mensaje de agradecimiento (positivo)', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<textarea id="elpolo-thanks-positive" class="large-text" rows="2" name="<?php echo esc_attr( $opt ); ?>[thanks_positive]"><?php echo esc_textarea( $g['thanks_positive'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Se muestra al calificar “Satisfecho” o “Muy satisfecho” (junto con los botones de reseña).', 'hotel-el-polo-feedback' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-thanks-neutral"><?php esc_html_e( 'Mensaje de agradecimiento (neutral/negativo)', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<textarea id="elpolo-thanks-neutral" class="large-text" rows="2" name="<?php echo esc_attr( $opt ); ?>[thanks_neutral]"><?php echo esc_textarea( $g['thanks_neutral'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Se muestra al calificar “Neutral” o inferior (sin botones de reseña).', 'hotel-el-polo-feedback' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Página: Preguntas (constructor)
	 * ------------------------------------------------------------------- */

	/**
	 * Renderiza el constructor de preguntas.
	 *
	 * @return void
	 */
	public function render_questions_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$questions = $this->get_questions();
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Preguntas de la encuesta', 'hotel-el-polo-feedback' ); ?></h1>
			<p class="description"><?php esc_html_e( 'Agrega, edita, reordena o elimina preguntas. Arrastra usando los botones ↑ ↓. Recuerda pulsar "Guardar cambios".', 'hotel-el-polo-feedback' ); ?></p>

			<form method="post" action="options.php" class="elpolo-questions-form">
				<?php settings_fields( 'elpolo_feedback_questions_group' ); ?>

				<div class="elpolo-repeatable" id="elpolo-questions-list">
					<?php foreach ( $questions as $i => $q ) : ?>
						<?php echo $this->render_question_row( $i, $q ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>

				<p>
					<button type="button" class="button button-secondary" id="elpolo-add-question">+ <?php esc_html_e( 'Agregar pregunta', 'hotel-el-polo-feedback' ); ?></button>
				</p>

				<?php submit_button( __( 'Guardar cambios', 'hotel-el-polo-feedback' ) ); ?>
			</form>

			<script type="text/html" id="elpolo-question-template">
				<?php echo $this->render_question_row( '%INDEX%', $this->empty_question() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</script>
		</div>
		<?php
	}

	/**
	 * Definición vacía usada por la plantilla JS.
	 *
	 * @return array
	 */
	private function empty_question() {
		return array(
			'id'          => '',
			'type'        => 'single',
			'label'       => '',
			'required'    => 0,
			'enabled'     => 1,
			'placeholder' => '',
			'choices'     => array(),
			'aspects'     => array(),
			'scale'       => array(),
		);
	}

	/**
	 * Renderiza una fila del constructor de preguntas.
	 *
	 * @param int|string $index Índice o token de plantilla.
	 * @param array      $q     Datos de la pregunta.
	 * @return string HTML.
	 */
	private function render_question_row( $index, $q ) {
		$opt   = ELPOLO_FEEDBACK_OPT_QUESTIONS;
		$base  = $opt . '[' . $index . ']';
		$types = array(
			'faces'        => __( 'Caritas de satisfacción (1 a 5)', 'hotel-el-polo-feedback' ),
			'single'       => __( 'Opción única', 'hotel-el-polo-feedback' ),
			'multi'        => __( 'Opción múltiple', 'hotel-el-polo-feedback' ),
			'rating_group' => __( 'Matriz de aspectos', 'hotel-el-polo-feedback' ),
			'textarea'     => __( 'Comentario (texto largo)', 'hotel-el-polo-feedback' ),
			'text'         => __( 'Texto corto', 'hotel-el-polo-feedback' ),
		);

		$type = isset( $q['type'] ) ? $q['type'] : 'single';

		ob_start();
		?>
		<div class="elpolo-q-row" data-type="<?php echo esc_attr( $type ); ?>">
			<div class="elpolo-q-row__head">
				<span class="elpolo-q-row__handle" title="<?php esc_attr_e( 'Reordenar', 'hotel-el-polo-feedback' ); ?>">⠿</span>
				<input type="text" class="elpolo-q-label" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( isset( $q['label'] ) ? $q['label'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Escribe la pregunta…', 'hotel-el-polo-feedback' ); ?>" />
				<span class="elpolo-q-row__actions">
					<button type="button" class="button-link elpolo-q-up" title="<?php esc_attr_e( 'Subir', 'hotel-el-polo-feedback' ); ?>">↑</button>
					<button type="button" class="button-link elpolo-q-down" title="<?php esc_attr_e( 'Bajar', 'hotel-el-polo-feedback' ); ?>">↓</button>
					<button type="button" class="button-link elpolo-q-remove" title="<?php esc_attr_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?>">✕</button>
				</span>
			</div>

			<input type="hidden" class="elpolo-q-id" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( isset( $q['id'] ) ? $q['id'] : '' ); ?>" />

			<div class="elpolo-q-row__body">
				<label class="elpolo-q-field">
					<span><?php esc_html_e( 'Tipo', 'hotel-el-polo-feedback' ); ?></span>
					<select class="elpolo-q-type" name="<?php echo esc_attr( $base ); ?>[type]">
						<?php foreach ( $types as $value => $tlabel ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $tlabel ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="elpolo-q-field elpolo-q-toggles">
					<span><input type="checkbox" value="1" name="<?php echo esc_attr( $base ); ?>[enabled]" <?php checked( ! empty( $q['enabled'] ) ); ?> /> <?php esc_html_e( 'Activa', 'hotel-el-polo-feedback' ); ?></span>
					<span><input type="checkbox" value="1" name="<?php echo esc_attr( $base ); ?>[required]" <?php checked( ! empty( $q['required'] ) ); ?> /> <?php esc_html_e( 'Obligatoria', 'hotel-el-polo-feedback' ); ?></span>
				</label>

				<label class="elpolo-q-field elpolo-needs-choices">
					<span><?php esc_html_e( 'Opciones de respuesta (una por línea)', 'hotel-el-polo-feedback' ); ?></span>
					<textarea rows="4" name="<?php echo esc_attr( $base ); ?>[choices]"><?php echo esc_textarea( implode( "\n", isset( $q['choices'] ) ? (array) $q['choices'] : array() ) ); ?></textarea>
				</label>

				<label class="elpolo-q-field elpolo-needs-matrix">
					<span><?php esc_html_e( 'Aspectos a calificar (uno por línea)', 'hotel-el-polo-feedback' ); ?></span>
					<textarea rows="4" name="<?php echo esc_attr( $base ); ?>[aspects]"><?php echo esc_textarea( implode( "\n", isset( $q['aspects'] ) ? (array) $q['aspects'] : array() ) ); ?></textarea>
				</label>

				<label class="elpolo-q-field elpolo-needs-matrix">
					<span><?php esc_html_e( 'Niveles de calificación (uno por línea)', 'hotel-el-polo-feedback' ); ?></span>
					<textarea rows="4" name="<?php echo esc_attr( $base ); ?>[scale]"><?php echo esc_textarea( implode( "\n", isset( $q['scale'] ) ? (array) $q['scale'] : array() ) ); ?></textarea>
				</label>

				<label class="elpolo-q-field elpolo-needs-placeholder">
					<span><?php esc_html_e( 'Texto de ayuda (placeholder)', 'hotel-el-polo-feedback' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[placeholder]" value="<?php echo esc_attr( isset( $q['placeholder'] ) ? $q['placeholder'] : '' ); ?>" />
				</label>

				<p class="elpolo-q-field elpolo-needs-faces description">
					<?php esc_html_e( 'La pregunta de caritas usa 5 niveles fijos (Muy insatisfecho a Muy satisfecho) y determina si se invita a dejar reseña. Se recomienda tener solo una.', 'hotel-el-polo-feedback' ); ?>
				</p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Página: Reseñas (plataformas dinámicas)
	 * ------------------------------------------------------------------- */

	/**
	 * Renderiza la configuración de reseñas.
	 *
	 * @return void
	 */
	public function render_reviews_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$r   = $this->get_reviews_settings();
		$opt = ELPOLO_FEEDBACK_OPT_REVIEWS;
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Configuración de reseñas', 'hotel-el-polo-feedback' ); ?></h1>

			<form method="post" action="options.php" class="elpolo-reviews-form">
				<?php settings_fields( 'elpolo_feedback_reviews_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="elpolo-reviews-title"><?php esc_html_e( 'Título principal', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><input type="text" id="elpolo-reviews-title" class="regular-text" name="<?php echo esc_attr( $opt ); ?>[reviews_title]" value="<?php echo esc_attr( $r['reviews_title'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-reviews-intro"><?php esc_html_e( 'Texto principal', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><textarea id="elpolo-reviews-intro" class="large-text" rows="3" name="<?php echo esc_attr( $opt ); ?>[reviews_intro]"><?php echo esc_textarea( $r['reviews_intro'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-reviews-final"><?php esc_html_e( 'Texto final', 'hotel-el-polo-feedback' ); ?></label></th>
						<td><textarea id="elpolo-reviews-final" class="large-text" rows="2" name="<?php echo esc_attr( $opt ); ?>[reviews_final]"><?php echo esc_textarea( $r['reviews_final'] ); ?></textarea></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Plataformas de reseña', 'hotel-el-polo-feedback' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Agrega las plataformas que quieras. Elige un logo preestablecido o usa un logo propio con su URL.', 'hotel-el-polo-feedback' ); ?></p>

				<div class="elpolo-repeatable" id="elpolo-platforms-list">
					<?php foreach ( $r['platforms'] as $i => $p ) : ?>
						<?php echo $this->render_platform_row( $i, $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>

				<p>
					<button type="button" class="button button-secondary" id="elpolo-add-platform">+ <?php esc_html_e( 'Agregar plataforma', 'hotel-el-polo-feedback' ); ?></button>
				</p>

				<?php submit_button(); ?>
			</form>

			<script type="text/html" id="elpolo-platform-template">
				<?php echo $this->render_platform_row( '%INDEX%', $this->empty_platform() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</script>
		</div>
		<?php
	}

	/**
	 * Plataforma vacía para la plantilla JS.
	 *
	 * @return array
	 */
	private function empty_platform() {
		return array(
			'id'       => '',
			'name'     => '',
			'enabled'  => 1,
			'url'      => '',
			'icon'     => 'star',
			'logo_url' => '',
		);
	}

	/**
	 * Renderiza una fila de plataforma de reseña.
	 *
	 * @param int|string $index Índice o token de plantilla.
	 * @param array      $p     Datos de la plataforma.
	 * @return string HTML.
	 */
	private function render_platform_row( $index, $p ) {
		$opt   = ELPOLO_FEEDBACK_OPT_REVIEWS;
		$base  = $opt . '[platforms][' . $index . ']';
		$icons = Elpolo_Feedback_Public::preset_icons();
		$icon  = isset( $p['icon'] ) ? $p['icon'] : 'star';

		ob_start();
		?>
		<div class="elpolo-p-row" data-icon="<?php echo esc_attr( $icon ); ?>">
			<div class="elpolo-p-row__preview">
				<?php echo Elpolo_Feedback_Public::platform_logo( $icon, isset( $p['logo_url'] ) ? $p['logo_url'] : '', isset( $p['name'] ) ? $p['name'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<div class="elpolo-p-row__fields">
				<label class="elpolo-q-field">
					<span><?php esc_html_e( 'Nombre', 'hotel-el-polo-feedback' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( isset( $p['name'] ) ? $p['name'] : '' ); ?>" placeholder="Google, Booking…" />
				</label>
				<label class="elpolo-q-field">
					<span><?php esc_html_e( 'Enlace (URL)', 'hotel-el-polo-feedback' ); ?></span>
					<input type="url" name="<?php echo esc_attr( $base ); ?>[url]" value="<?php echo esc_attr( isset( $p['url'] ) ? $p['url'] : '' ); ?>" placeholder="https://…" />
				</label>
				<label class="elpolo-q-field">
					<span><?php esc_html_e( 'Logo', 'hotel-el-polo-feedback' ); ?></span>
					<select class="elpolo-p-icon" name="<?php echo esc_attr( $base ); ?>[icon]">
						<?php foreach ( $icons as $value => $ilabel ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $icon, $value ); ?>><?php echo esc_html( $ilabel ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="elpolo-q-field elpolo-p-custom">
					<span><?php esc_html_e( 'URL de logo personalizado', 'hotel-el-polo-feedback' ); ?></span>
					<input type="url" class="elpolo-p-logo" name="<?php echo esc_attr( $base ); ?>[logo_url]" value="<?php echo esc_attr( isset( $p['logo_url'] ) ? $p['logo_url'] : '' ); ?>" placeholder="https://…/logo.png" />
				</label>
				<label class="elpolo-q-field elpolo-p-enabled">
					<span><input type="checkbox" value="1" name="<?php echo esc_attr( $base ); ?>[enabled]" <?php checked( ! empty( $p['enabled'] ) ); ?> /> <?php esc_html_e( 'Activa', 'hotel-el-polo-feedback' ); ?></span>
				</label>
			</div>
			<button type="button" class="button-link elpolo-p-remove" title="<?php esc_attr_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?>">✕</button>
		</div>
		<?php
		return ob_get_clean();
	}

	/* ---------------------------------------------------------------------
	 * Página: Respuestas
	 * ------------------------------------------------------------------- */

	/**
	 * Renderiza la página de respuestas (listado o detalle).
	 *
	 * @return void
	 */
	public function render_responses_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		if ( $view_id ) {
			$this->render_response_detail( $view_id );
			return;
		}

		$this->render_responses_list();
	}

	/**
	 * Listado de respuestas con filtros y paginación.
	 *
	 * @return void
	 */
	private function render_responses_list() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$score     = isset( $_GET['score'] ) ? absint( $_GET['score'] ) : 0;
		$paged     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$date_from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ? $date_from : '';
		$date_to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ? $date_to : '';

		$per_page = 20;
		$args     = array(
			'per_page'  => $per_page,
			'page'      => $paged,
			'date_from' => $date_from,
			'date_to'   => $date_to,
			'score'     => $score,
		);

		$responses = Elpolo_Feedback_Database::get_responses( $args );
		$total     = Elpolo_Feedback_Database::count_responses( $args );
		$pages     = (int) ceil( $total / $per_page );

		$labels = array(
			1 => 'Muy insatisfecho',
			2 => 'Insatisfecho',
			3 => 'Neutral',
			4 => 'Satisfecho',
			5 => 'Muy satisfecho',
		);

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action'    => 'elpolo_export_csv',
					'date_from' => $date_from,
					'date_to'   => $date_to,
					'score'     => $score,
				),
				admin_url( 'admin-post.php' )
			),
			'elpolo_export_csv',
			'_elpolo_nonce'
		);
		?>
		<div class="wrap elpolo-admin">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Respuestas de encuesta', 'hotel-el-polo-feedback' ); ?></h1>
			<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action"><?php esc_html_e( 'Exportar a CSV', 'hotel-el-polo-feedback' ); ?></a>
			<hr class="wp-header-end" />

			<?php $this->maybe_show_notice(); ?>

			<form method="get" class="elpolo-filters">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG . '-responses' ); ?>" />
				<label><?php esc_html_e( 'Desde', 'hotel-el-polo-feedback' ); ?><input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" /></label>
				<label><?php esc_html_e( 'Hasta', 'hotel-el-polo-feedback' ); ?><input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" /></label>
				<label>
					<?php esc_html_e( 'Calificación', 'hotel-el-polo-feedback' ); ?>
					<select name="score">
						<option value="0"><?php esc_html_e( 'Todas', 'hotel-el-polo-feedback' ); ?></option>
						<?php foreach ( $labels as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $score, $value ); ?>><?php echo esc_html( $value . ' - ' . $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button type="submit" class="button"><?php esc_html_e( 'Filtrar', 'hotel-el-polo-feedback' ); ?></button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '-responses' ) ); ?>" class="button-link"><?php esc_html_e( 'Limpiar', 'hotel-el-polo-feedback' ); ?></a>
			</form>

			<p class="elpolo-count">
				<?php
				/* translators: %d: número de respuestas. */
				echo esc_html( sprintf( _n( '%d respuesta encontrada', '%d respuestas encontradas', $total, 'hotel-el-polo-feedback' ), $total ) );
				?>
			</p>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Fecha', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Nombre', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Habitación', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Contacto', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Satisfacción', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'hotel-el-polo-feedback' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $responses ) ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No hay respuestas todavía.', 'hotel-el-polo-feedback' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $responses as $row ) : ?>
							<?php
							$view_url   = add_query_arg(
								array(
									'page' => self::MENU_SLUG . '-responses',
									'view' => (int) $row->id,
								),
								admin_url( 'admin.php' )
							);
							$delete_url = wp_nonce_url(
								add_query_arg(
									array(
										'action' => 'elpolo_delete_response',
										'id'     => (int) $row->id,
									),
									admin_url( 'admin-post.php' )
								),
								'elpolo_delete_response_' . (int) $row->id,
								'_elpolo_nonce'
							);
							?>
							<tr>
								<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $row->created_at ) ); ?></td>
								<td><?php echo esc_html( $row->guest_name ? $row->guest_name : '—' ); ?></td>
								<td><?php echo esc_html( $row->room_number ? $row->room_number : '—' ); ?></td>
								<td><?php echo esc_html( $row->contact ? $row->contact : '—' ); ?></td>
								<td>
									<?php if ( $row->satisfaction_score ) : ?>
										<span class="elpolo-badge elpolo-badge--score-<?php echo esc_attr( $row->satisfaction_score ); ?>"><?php echo esc_html( $row->satisfaction_score . ' · ' . $row->satisfaction_label ); ?></span>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td>
									<a href="<?php echo esc_url( $view_url ); ?>"><?php esc_html_e( 'Ver', 'hotel-el-polo-feedback' ); ?></a> |
									<a href="<?php echo esc_url( $delete_url ); ?>" class="elpolo-delete" onclick="return confirm('<?php echo esc_js( __( '¿Eliminar esta respuesta? Esta acción no se puede deshacer.', 'hotel-el-polo-feedback' ) ); ?>');"><?php esc_html_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav"><div class="tablenav-pages">
					<?php
					$base_args = array(
						'page'      => self::MENU_SLUG . '-responses',
						'date_from' => $date_from,
						'date_to'   => $date_to,
						'score'     => $score,
					);
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( array_merge( $base_args, array( 'paged' => '%#%' ) ), admin_url( 'admin.php' ) ),
								'format'    => '',
								'current'   => $paged,
								'total'     => $pages,
								'prev_text' => '‹',
								'next_text' => '›',
							)
						)
					);
					?>
				</div></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Vista de detalle de una respuesta.
	 *
	 * @param int $id ID de la respuesta.
	 * @return void
	 */
	private function render_response_detail( $id ) {
		$row      = Elpolo_Feedback_Database::get_response( $id );
		$back_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '-responses' );

		if ( ! $row ) {
			?>
			<div class="wrap elpolo-admin">
				<h1><?php esc_html_e( 'Respuesta no encontrada', 'hotel-el-polo-feedback' ); ?></h1>
				<p><a href="<?php echo esc_url( $back_url ); ?>" class="button">&larr; <?php esc_html_e( 'Volver al listado', 'hotel-el-polo-feedback' ); ?></a></p>
			</div>
			<?php
			return;
		}

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'elpolo_delete_response',
					'id'     => (int) $row->id,
				),
				admin_url( 'admin-post.php' )
			),
			'elpolo_delete_response_' . (int) $row->id,
			'_elpolo_nonce'
		);

		$answers = json_decode( (string) $row->answers_json, true );
		$answers = is_array( $answers ) ? $answers : array();

		$meta = array(
			__( 'Fecha', 'hotel-el-polo-feedback' )            => mysql2date( 'Y-m-d H:i', $row->created_at ),
			__( 'Nombre', 'hotel-el-polo-feedback' )           => $row->guest_name,
			__( 'Habitación', 'hotel-el-polo-feedback' )       => $row->room_number,
			__( 'Email / WhatsApp', 'hotel-el-polo-feedback' ) => $row->contact,
		);
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Detalle de la respuesta', 'hotel-el-polo-feedback' ); ?> #<?php echo esc_html( $row->id ); ?></h1>

			<p>
				<a href="<?php echo esc_url( $back_url ); ?>" class="button">&larr; <?php esc_html_e( 'Volver al listado', 'hotel-el-polo-feedback' ); ?></a>
				<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-link-delete" onclick="return confirm('<?php echo esc_js( __( '¿Eliminar esta respuesta? Esta acción no se puede deshacer.', 'hotel-el-polo-feedback' ) ); ?>');"><?php esc_html_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?></a>
			</p>

			<table class="widefat elpolo-detail">
				<tbody>
					<?php foreach ( $meta as $label => $value ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php echo esc_html( '' !== trim( (string) $value ) ? $value : '—' ); ?></td>
						</tr>
					<?php endforeach; ?>

					<tr><th scope="row" colspan="2" class="elpolo-detail__sep"><?php esc_html_e( 'Respuestas', 'hotel-el-polo-feedback' ); ?></th></tr>

					<?php if ( empty( $answers ) ) : ?>
						<tr><td colspan="2"><?php esc_html_e( '(Sin respuestas registradas)', 'hotel-el-polo-feedback' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $answers as $answer ) : ?>
							<?php
							$a_label   = isset( $answer['label'] ) ? $answer['label'] : '';
							$a_display = isset( $answer['display'] ) ? $answer['display'] : '';
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $a_label ); ?></th>
								<td><?php echo esc_html( '' !== trim( (string) $a_display ) ? $a_display : '—' ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>

					<tr><th scope="row"><?php esc_html_e( 'Dirección IP', 'hotel-el-polo-feedback' ); ?></th><td><?php echo esc_html( $row->ip_address ? $row->ip_address : '—' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Navegador', 'hotel-el-polo-feedback' ); ?></th><td><?php echo esc_html( $row->user_agent ? $row->user_agent : '—' ); ?></td></tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Muestra avisos según parámetros de URL.
	 *
	 * @return void
	 */
	private function maybe_show_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = isset( $_GET['elpolo_notice'] ) ? sanitize_key( wp_unslash( $_GET['elpolo_notice'] ) ) : '';
		if ( 'deleted' === $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Respuesta eliminada correctamente.', 'hotel-el-polo-feedback' ) . '</p></div>';
		}
	}

	/* ---------------------------------------------------------------------
	 * Acciones (admin-post)
	 * ------------------------------------------------------------------- */

	/**
	 * Elimina una respuesta.
	 *
	 * @return void
	 */
	public function handle_delete_response() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'hotel-el-polo-feedback' ) );
		}

		$id    = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$nonce = isset( $_GET['_elpolo_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_elpolo_nonce'] ) ) : '';

		if ( ! $id || ! wp_verify_nonce( $nonce, 'elpolo_delete_response_' . $id ) ) {
			wp_die( esc_html__( 'Verificación de seguridad fallida.', 'hotel-el-polo-feedback' ) );
		}

		Elpolo_Feedback_Database::delete_response( $id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'          => self::MENU_SLUG . '-responses',
					'elpolo_notice' => 'deleted',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Exporta las respuestas a CSV.
	 *
	 * @return void
	 */
	public function handle_export_csv() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'hotel-el-polo-feedback' ) );
		}

		$nonce = isset( $_GET['_elpolo_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_elpolo_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'elpolo_export_csv' ) ) {
			wp_die( esc_html__( 'Verificación de seguridad fallida.', 'hotel-el-polo-feedback' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$score     = isset( $_GET['score'] ) ? absint( $_GET['score'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$date_from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ? $date_from : '';
		$date_to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ? $date_to : '';

		$args = array(
			'per_page'  => 100000,
			'page'      => 1,
			'date_from' => $date_from,
			'date_to'   => $date_to,
			'score'     => $score,
		);

		$responses = Elpolo_Feedback_Database::get_responses( $args );

		// Columnas dinámicas a partir de las preguntas activas.
		$questions = $this->get_questions();
		$q_cols    = array();
		foreach ( $questions as $q ) {
			if ( ! empty( $q['id'] ) ) {
				$q_cols[ $q['id'] ] = isset( $q['label'] ) ? $q['label'] : $q['id'];
			}
		}

		$filename = 'elpolo-feedback-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );

		$output = fopen( 'php://output', 'w' );
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		$headers = array_merge(
			array( 'ID', 'Fecha', 'Nombre', 'Habitación', 'Contacto', 'Satisfacción (score)', 'Satisfacción (etiqueta)' ),
			array_values( $q_cols ),
			array( 'IP', 'Navegador' )
		);
		fputcsv( $output, $headers );

		foreach ( $responses as $row ) {
			$answers = json_decode( (string) $row->answers_json, true );
			$answers = is_array( $answers ) ? $answers : array();

			$by_id = array();
			foreach ( $answers as $answer ) {
				if ( isset( $answer['id'] ) ) {
					$by_id[ $answer['id'] ] = isset( $answer['display'] ) ? $answer['display'] : '';
				}
			}

			$line = array(
				$row->id,
				$row->created_at,
				$row->guest_name,
				$row->room_number,
				$row->contact,
				$row->satisfaction_score,
				$row->satisfaction_label,
			);

			foreach ( $q_cols as $qid => $qlabel ) {
				$line[] = isset( $by_id[ $qid ] ) ? $by_id[ $qid ] : '';
			}

			$line[] = $row->ip_address;
			$line[] = $row->user_agent;

			fputcsv( $output, $line );
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
