<?php
/**
 * Plugin Name:       OxyEasy Mobile Product Upload
 * Plugin URI:        https://oxywp.com/plugins/oxyeasy-mobile-product-upload/
 * Description:       Add products to WooCommerce from your phone: one screen, photos shrunk before they are sent, no dashboard.
 * Version:           1.5.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Oxysoft
 * Author URI:        https://www.oxysoft.it
 * Text Domain:       oxyeasy-mobile-product-upload
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package WP_Easy
 */

defined( 'ABSPATH' ) || exit;

define( 'WP_EASY_VERSION', '1.5.0' );
define( 'WP_EASY_FILE', __FILE__ );
define( 'WP_EASY_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_EASY_URL', plugin_dir_url( __FILE__ ) );

require_once WP_EASY_DIR . 'includes/class-wp-easy.php';
require_once WP_EASY_DIR . 'includes/class-wp-easy-settings.php';
require_once WP_EASY_DIR . 'includes/class-wp-easy-screen.php';
require_once WP_EASY_DIR . 'includes/class-wp-easy-rest.php';

/**
 * Carica le traduzioni.
 *
 * Va agganciato a `init` e non prima: da WordPress 6.7 chiamarlo troppo presto
 * fa comparire l'avviso «Translation loading was triggered too early».
 */
function wp_easy_load_textdomain() {
	load_plugin_textdomain( 'oxyeasy-mobile-product-upload', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'wp_easy_load_textdomain' );

/**
 * Le regole di riscrittura vengono registrate all'attivazione e poi svuotate,
 * altrimenti /carica risponde 404 finche' non si salvano i permalink a mano.
 */
function wp_easy_activate() {
	WP_Easy_Screen::add_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'wp_easy_activate' );

/**
 * Alla disattivazione le regole vanno tolte, sennò l'indirizzo resta
 * agganciato a un plugin che non c'e' piu'.
 */
function wp_easy_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'wp_easy_deactivate' );

WP_Easy::instance();
