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

	/**
	 * Slug del menú principal.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'elpolo-feedback';

	/**
	 * Capacidad requerida.
	 *
	 * @var string
	 */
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

		// Acciones administrativas (exportar CSV, eliminar).
		add_action( 'admin_post_elpolo_export_csv', array( $this, 'handle_export_csv' ) );
		add_action( 'admin_post_elpolo_delete_response', array( $this, 'handle_delete_response' ) );
	}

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

		// Selector de color nativo de WordPress.
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".elpolo-color-field").wpColorPicker();});' );
	}

	/* ---------------------------------------------------------------------
	 * Registro de ajustes (Settings API)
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
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_general' ),
			)
		);

		register_setting(
			'elpolo_feedback_reviews_group',
			ELPOLO_FEEDBACK_OPT_REVIEWS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_reviews' ),
			)
		);
	}

	/**
	 * Sanitiza la configuración general antes de guardar.
	 *
	 * @param array $input Datos crudos del formulario.
	 * @return array
	 */
	public function sanitize_general( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$default = Elpolo_Feedback_Activator::default_general_settings();

		$clean = array();

		$clean['logo_url']     = isset( $input['logo_url'] ) ? esc_url_raw( trim( $input['logo_url'] ) ) : $default['logo_url'];
		$clean['survey_title'] = isset( $input['survey_title'] ) ? sanitize_text_field( $input['survey_title'] ) : $default['survey_title'];
		$clean['survey_intro'] = isset( $input['survey_intro'] ) ? sanitize_textarea_field( $input['survey_intro'] ) : $default['survey_intro'];

		$primary = isset( $input['primary_color'] ) ? sanitize_hex_color( $input['primary_color'] ) : '';
		$clean['primary_color'] = $primary ? $primary : $default['primary_color'];

		$background = isset( $input['background_color'] ) ? sanitize_hex_color( $input['background_color'] ) : '';
		$clean['background_color'] = $background ? $background : $default['background_color'];

		$clean['enable_name']    = empty( $input['enable_name'] ) ? 0 : 1;
		$clean['enable_room']    = empty( $input['enable_room'] ) ? 0 : 1;
		$clean['enable_contact'] = empty( $input['enable_contact'] ) ? 0 : 1;

		return $clean;
	}

	/**
	 * Sanitiza la configuración de reseñas antes de guardar.
	 *
	 * @param array $input Datos crudos del formulario.
	 * @return array
	 */
	public function sanitize_reviews( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$default = Elpolo_Feedback_Activator::default_reviews_settings();

		$clean = array();

		$clean['google_enabled']      = empty( $input['google_enabled'] ) ? 0 : 1;
		$clean['google_url']          = isset( $input['google_url'] ) ? esc_url_raw( trim( $input['google_url'] ) ) : $default['google_url'];
		$clean['booking_enabled']     = empty( $input['booking_enabled'] ) ? 0 : 1;
		$clean['booking_url']         = isset( $input['booking_url'] ) ? esc_url_raw( trim( $input['booking_url'] ) ) : $default['booking_url'];
		$clean['tripadvisor_enabled'] = empty( $input['tripadvisor_enabled'] ) ? 0 : 1;
		$clean['tripadvisor_url']     = isset( $input['tripadvisor_url'] ) ? esc_url_raw( trim( $input['tripadvisor_url'] ) ) : $default['tripadvisor_url'];

		$clean['reviews_title'] = isset( $input['reviews_title'] ) ? sanitize_text_field( $input['reviews_title'] ) : $default['reviews_title'];
		$clean['reviews_intro'] = isset( $input['reviews_intro'] ) ? sanitize_textarea_field( $input['reviews_intro'] ) : $default['reviews_intro'];
		$clean['reviews_final'] = isset( $input['reviews_final'] ) ? sanitize_textarea_field( $input['reviews_final'] ) : $default['reviews_final'];

		return $clean;
	}

	/**
	 * Obtiene la configuración general fusionada con los valores por defecto.
	 *
	 * @return array
	 */
	private function get_general_settings() {
		$general = get_option( ELPOLO_FEEDBACK_OPT_GENERAL, array() );
		return wp_parse_args( (array) $general, Elpolo_Feedback_Activator::default_general_settings() );
	}

	/**
	 * Obtiene la configuración de reseñas fusionada con los valores por defecto.
	 *
	 * @return array
	 */
	private function get_reviews_settings() {
		$reviews = get_option( ELPOLO_FEEDBACK_OPT_REVIEWS, array() );
		return wp_parse_args( (array) $reviews, Elpolo_Feedback_Activator::default_reviews_settings() );
	}

	/* ---------------------------------------------------------------------
	 * Páginas de administración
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

		$g = $this->get_general_settings();
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Configuración general', 'hotel-el-polo-feedback' ); ?></h1>

			<div class="elpolo-admin__intro">
				<p><?php esc_html_e( 'Crea páginas en WordPress y coloca los siguientes shortcodes:', 'hotel-el-polo-feedback' ); ?></p>
				<p>
					<code>[elpolo_encuesta_satisfaccion]</code>
					<?php esc_html_e( '— Encuesta de satisfacción', 'hotel-el-polo-feedback' ); ?>
				</p>
				<p>
					<code>[elpolo_resenas]</code>
					<?php esc_html_e( '— Invitación a reseñas', 'hotel-el-polo-feedback' ); ?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'elpolo_feedback_general_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="elpolo-logo-url"><?php esc_html_e( 'URL del logo', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="url" id="elpolo-logo-url" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[logo_url]"
								value="<?php echo esc_attr( $g['logo_url'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Se muestra centrado sobre el fondo negro del encabezado.', 'hotel-el-polo-feedback' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-survey-title"><?php esc_html_e( 'Título de la encuesta', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="text" id="elpolo-survey-title" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[survey_title]"
								value="<?php echo esc_attr( $g['survey_title'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-survey-intro"><?php esc_html_e( 'Texto introductorio', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<textarea id="elpolo-survey-intro" class="large-text" rows="3"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[survey_intro]"><?php echo esc_textarea( $g['survey_intro'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-primary-color"><?php esc_html_e( 'Color principal', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="text" id="elpolo-primary-color" class="elpolo-color-field"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[primary_color]"
								value="<?php echo esc_attr( $g['primary_color'] ); ?>"
								data-default-color="#000000" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-background-color"><?php esc_html_e( 'Color de fondo', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="text" id="elpolo-background-color" class="elpolo-color-field"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[background_color]"
								value="<?php echo esc_attr( $g['background_color'] ); ?>"
								data-default-color="#efeeed" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Campos opcionales', 'hotel-el-polo-feedback' ); ?></th>
						<td>
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[enable_name]"
									<?php checked( $g['enable_name'], 1 ); ?> />
								<?php esc_html_e( 'Nombre', 'hotel-el-polo-feedback' ); ?>
							</label><br />
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[enable_room]"
									<?php checked( $g['enable_room'], 1 ); ?> />
								<?php esc_html_e( 'Habitación', 'hotel-el-polo-feedback' ); ?>
							</label><br />
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_GENERAL ); ?>[enable_contact]"
									<?php checked( $g['enable_contact'], 1 ); ?> />
								<?php esc_html_e( 'Email / WhatsApp', 'hotel-el-polo-feedback' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renderiza la página de configuración de reseñas.
	 *
	 * @return void
	 */
	public function render_reviews_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$r = $this->get_reviews_settings();
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Configuración de reseñas', 'hotel-el-polo-feedback' ); ?></h1>

			<form method="post" action="options.php">
				<?php settings_fields( 'elpolo_feedback_reviews_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Google', 'hotel-el-polo-feedback' ); ?></th>
						<td>
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[google_enabled]"
									<?php checked( $r['google_enabled'], 1 ); ?> />
								<?php esc_html_e( 'Activar plataforma', 'hotel-el-polo-feedback' ); ?>
							</label>
							<br /><br />
							<input type="url" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[google_url]"
								value="<?php echo esc_attr( $r['google_url'] ); ?>"
								placeholder="https://g.page/r/..." />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Booking', 'hotel-el-polo-feedback' ); ?></th>
						<td>
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[booking_enabled]"
									<?php checked( $r['booking_enabled'], 1 ); ?> />
								<?php esc_html_e( 'Activar plataforma', 'hotel-el-polo-feedback' ); ?>
							</label>
							<br /><br />
							<input type="url" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[booking_url]"
								value="<?php echo esc_attr( $r['booking_url'] ); ?>"
								placeholder="https://www.booking.com/..." />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'TripAdvisor', 'hotel-el-polo-feedback' ); ?></th>
						<td>
							<label>
								<input type="checkbox" value="1"
									name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[tripadvisor_enabled]"
									<?php checked( $r['tripadvisor_enabled'], 1 ); ?> />
								<?php esc_html_e( 'Activar plataforma', 'hotel-el-polo-feedback' ); ?>
							</label>
							<br /><br />
							<input type="url" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[tripadvisor_url]"
								value="<?php echo esc_attr( $r['tripadvisor_url'] ); ?>"
								placeholder="https://www.tripadvisor.com/..." />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-reviews-title"><?php esc_html_e( 'Título principal de reseñas', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<input type="text" id="elpolo-reviews-title" class="regular-text"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[reviews_title]"
								value="<?php echo esc_attr( $r['reviews_title'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-reviews-intro"><?php esc_html_e( 'Texto principal de reseñas', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<textarea id="elpolo-reviews-intro" class="large-text" rows="3"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[reviews_intro]"><?php echo esc_textarea( $r['reviews_intro'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="elpolo-reviews-final"><?php esc_html_e( 'Texto final', 'hotel-el-polo-feedback' ); ?></label></th>
						<td>
							<textarea id="elpolo-reviews-final" class="large-text" rows="3"
								name="<?php echo esc_attr( ELPOLO_FEEDBACK_OPT_REVIEWS ); ?>[reviews_final]"><?php echo esc_textarea( $r['reviews_final'] ); ?></textarea>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Renderiza la página de respuestas (listado o detalle).
	 *
	 * @return void
	 */
	public function render_responses_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		// Vista de detalle.
		$view_id = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $view_id ) {
			$this->render_response_detail( $view_id );
			return;
		}

		$this->render_responses_list();
	}

	/**
	 * Renderiza el listado de respuestas con filtros y paginación.
	 *
	 * @return void
	 */
	private function render_responses_list() {
		// Recoger filtros (solo lectura, sin efectos secundarios: nonce no imprescindible).
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$score     = isset( $_GET['score'] ) ? absint( $_GET['score'] ) : 0;
		$paged     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Validar formato de fecha (YYYY-MM-DD).
		$date_from = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ? $date_from : '';
		$date_to   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ? $date_to : '';

		$per_page = 20;

		$args = array(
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

		// URL de exportación con los filtros actuales.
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
				<label>
					<?php esc_html_e( 'Desde', 'hotel-el-polo-feedback' ); ?>
					<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" />
				</label>
				<label>
					<?php esc_html_e( 'Hasta', 'hotel-el-polo-feedback' ); ?>
					<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" />
				</label>
				<label>
					<?php esc_html_e( 'Calificación', 'hotel-el-polo-feedback' ); ?>
					<select name="score">
						<option value="0"><?php esc_html_e( 'Todas', 'hotel-el-polo-feedback' ); ?></option>
						<?php foreach ( $labels as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $score, $value ); ?>>
								<?php echo esc_html( $value . ' - ' . $label ); ?>
							</option>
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
						<th><?php esc_html_e( '¿Volvería?', 'hotel-el-polo-feedback' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'hotel-el-polo-feedback' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $responses ) ) : ?>
						<tr>
							<td colspan="7"><?php esc_html_e( 'No hay respuestas todavía.', 'hotel-el-polo-feedback' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $responses as $row ) : ?>
							<?php
							$view_url = add_query_arg(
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
									<span class="elpolo-badge elpolo-badge--score-<?php echo esc_attr( $row->satisfaction_score ); ?>">
										<?php echo esc_html( $row->satisfaction_score . ' · ' . $row->satisfaction_label ); ?>
									</span>
								</td>
								<td><?php echo esc_html( $row->return_intention ? $row->return_intention : '—' ); ?></td>
								<td>
									<a href="<?php echo esc_url( $view_url ); ?>"><?php esc_html_e( 'Ver', 'hotel-el-polo-feedback' ); ?></a>
									|
									<a href="<?php echo esc_url( $delete_url ); ?>" class="elpolo-delete"
										onclick="return confirm('<?php echo esc_js( __( '¿Eliminar esta respuesta? Esta acción no se puede deshacer.', 'hotel-el-polo-feedback' ) ); ?>');">
										<?php esc_html_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav">
					<div class="tablenav-pages">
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
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Renderiza la vista de detalle de una respuesta.
	 *
	 * @param int $id ID de la respuesta.
	 * @return void
	 */
	private function render_response_detail( $id ) {
		$row = Elpolo_Feedback_Database::get_response( $id );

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

		$fields = array(
			__( 'Fecha', 'hotel-el-polo-feedback' )                  => mysql2date( 'Y-m-d H:i', $row->created_at ),
			__( 'Nombre', 'hotel-el-polo-feedback' )                 => $row->guest_name,
			__( 'Habitación', 'hotel-el-polo-feedback' )             => $row->room_number,
			__( 'Email / WhatsApp', 'hotel-el-polo-feedback' )       => $row->contact,
			__( 'Satisfacción principal', 'hotel-el-polo-feedback' ) => $row->satisfaction_score . ' · ' . $row->satisfaction_label,
			__( 'Check-in', 'hotel-el-polo-feedback' )               => $row->checkin_rating,
			__( 'Atención del personal', 'hotel-el-polo-feedback' )  => $row->staff_rating,
			__( 'Limpieza', 'hotel-el-polo-feedback' )               => $row->cleanliness_rating,
			__( 'Comodidad de la habitación', 'hotel-el-polo-feedback' ) => $row->comfort_rating,
			__( 'Lo que más disfrutó', 'hotel-el-polo-feedback' )    => $row->enjoyed_options,
			__( 'Comentario', 'hotel-el-polo-feedback' )             => $row->improvement_comment,
			__( '¿Volvería a hospedarse?', 'hotel-el-polo-feedback' ) => $row->return_intention,
			__( 'Dirección IP', 'hotel-el-polo-feedback' )           => $row->ip_address,
			__( 'Navegador', 'hotel-el-polo-feedback' )              => $row->user_agent,
		);
		?>
		<div class="wrap elpolo-admin">
			<h1><?php esc_html_e( 'Detalle de la respuesta', 'hotel-el-polo-feedback' ); ?> #<?php echo esc_html( $row->id ); ?></h1>

			<p>
				<a href="<?php echo esc_url( $back_url ); ?>" class="button">&larr; <?php esc_html_e( 'Volver al listado', 'hotel-el-polo-feedback' ); ?></a>
				<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-link-delete"
					onclick="return confirm('<?php echo esc_js( __( '¿Eliminar esta respuesta? Esta acción no se puede deshacer.', 'hotel-el-polo-feedback' ) ); ?>');">
					<?php esc_html_e( 'Eliminar', 'hotel-el-polo-feedback' ); ?>
				</a>
			</p>

			<table class="widefat elpolo-detail">
				<tbody>
					<?php foreach ( $fields as $label => $value ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php echo esc_html( '' !== trim( (string) $value ) ? $value : '—' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Muestra un aviso de administración según el parámetro de la URL.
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
	 * Maneja la eliminación de una respuesta.
	 *
	 * @return void
	 */
	public function handle_delete_response() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'hotel-el-polo-feedback' ) );
		}

		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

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
	 * Maneja la exportación de respuestas a CSV.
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

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- nonce verificado arriba.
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

		$filename = 'elpolo-feedback-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );

		$output = fopen( 'php://output', 'w' );

		// BOM para compatibilidad con Excel y acentos.
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		$headers = array(
			'ID',
			'Fecha',
			'Nombre',
			'Habitación',
			'Contacto',
			'Satisfacción (score)',
			'Satisfacción (etiqueta)',
			'Check-in',
			'Atención del personal',
			'Limpieza',
			'Comodidad',
			'Lo que más disfrutó',
			'Comentario',
			'¿Volvería?',
			'IP',
			'Navegador',
		);

		fputcsv( $output, $headers );

		foreach ( $responses as $row ) {
			fputcsv(
				$output,
				array(
					$row->id,
					$row->created_at,
					$row->guest_name,
					$row->room_number,
					$row->contact,
					$row->satisfaction_score,
					$row->satisfaction_label,
					$row->checkin_rating,
					$row->staff_rating,
					$row->cleanliness_rating,
					$row->comfort_rating,
					$row->enjoyed_options,
					$row->improvement_comment,
					$row->return_intention,
					$row->ip_address,
					$row->user_agent,
				)
			);
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
