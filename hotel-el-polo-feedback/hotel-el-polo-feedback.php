<?php
/**
 * Plugin Name:       Hotel El Polo Feedback
 * Plugin URI:        https://hotelelpolo.com/
 * Description:        Encuesta de satisfacción e invitación a reseñas para Hotel El Polo. Provee los shortcodes [elpolo_encuesta_satisfaccion] y [elpolo_resenas] con constructor de preguntas y panel de administración.
 * Version:           1.1.0
 * Author:            Hotel El Polo
 * Author URI:        https://hotelelpolo.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hotel-el-polo-feedback
 * Domain Path:       /languages
 *
 * @package Hotel_El_Polo_Feedback
 */

// Evitar el acceso directo al archivo.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constantes del plugin.
 */
define( 'ELPOLO_FEEDBACK_VERSION', '1.1.0' );
define( 'ELPOLO_FEEDBACK_FILE', __FILE__ );
define( 'ELPOLO_FEEDBACK_DIR', plugin_dir_path( __FILE__ ) );
define( 'ELPOLO_FEEDBACK_URL', plugin_dir_url( __FILE__ ) );
define( 'ELPOLO_FEEDBACK_BASENAME', plugin_basename( __FILE__ ) );

// Nombres de las opciones almacenadas en la base de datos.
define( 'ELPOLO_FEEDBACK_OPT_GENERAL', 'elpolo_feedback_general' );
define( 'ELPOLO_FEEDBACK_OPT_REVIEWS', 'elpolo_feedback_reviews' );
define( 'ELPOLO_FEEDBACK_OPT_QUESTIONS', 'elpolo_feedback_questions' );

/**
 * Carga de dependencias.
 */
require_once ELPOLO_FEEDBACK_DIR . 'includes/class-elpolo-database.php';
require_once ELPOLO_FEEDBACK_DIR . 'includes/class-elpolo-activator.php';
require_once ELPOLO_FEEDBACK_DIR . 'includes/class-elpolo-admin.php';
require_once ELPOLO_FEEDBACK_DIR . 'includes/class-elpolo-public.php';

/**
 * Código que se ejecuta durante la activación del plugin.
 *
 * @return void
 */
function elpolo_feedback_activate() {
	Elpolo_Feedback_Activator::activate();
}
register_activation_hook( __FILE__, 'elpolo_feedback_activate' );

/**
 * Arranque del plugin.
 *
 * @return void
 */
function elpolo_feedback_run() {
	// Área pública (shortcodes, formularios, assets).
	$public = new Elpolo_Feedback_Public();
	$public->register();

	// Área de administración.
	if ( is_admin() ) {
		$admin = new Elpolo_Feedback_Admin();
		$admin->register();

		// Migraciones para instalaciones que se actualizan sin reactivar.
		add_action( 'admin_init', array( 'Elpolo_Feedback_Activator', 'maybe_upgrade' ) );
	}
}
add_action( 'plugins_loaded', 'elpolo_feedback_run' );
