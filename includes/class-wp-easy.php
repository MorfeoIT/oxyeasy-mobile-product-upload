<?php
/**
 * Nucleo del plugin: opzioni, permessi e avvio dei sottosistemi.
 *
 * @package WP_Easy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Classe principale.
 */
class WP_Easy {

	const OPTION = 'wp_easy_options';

	/**
	 * Istanza unica.
	 *
	 * @var WP_Easy|null
	 */
	private static $instance = null;

	/**
	 * Restituisce l'istanza, creandola alla prima chiamata.
	 *
	 * @return WP_Easy
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Aggancia i sottosistemi.
	 */
	private function __construct() {
		WP_Easy_Settings::init();
		WP_Easy_Screen::init();
		WP_Easy_Rest::init();

		add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		add_filter( 'plugin_action_links_' . plugin_basename( WP_EASY_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Valori predefiniti delle opzioni.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'slug'           => 'carica',
			'default_status' => 'draft',
			'max_photos'     => 8,
			'max_side'       => 1600,
			'quality'        => 82,
		);
	}

	/**
	 * Opzioni salvate, completate con i valori predefiniti.
	 *
	 * @return array
	 */
	public static function options() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Legge una singola opzione.
	 *
	 * @param string $key Nome dell'opzione.
	 * @return mixed
	 */
	public static function option( $key ) {
		$options = self::options();
		return isset( $options[ $key ] ) ? $options[ $key ] : null;
	}

	/**
	 * Indirizzo pubblico della schermata di caricamento.
	 *
	 * @return string
	 */
	public static function app_url() {
		$slug = self::option( 'slug' );

		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . $slug . '/' );
		}

		// Senza permalink "belli" si passa dalla query var, che funziona uguale.
		return add_query_arg( 'wp_easy', 'app', home_url( '/' ) );
	}

	/**
	 * Chi puo' usare OxyEasy: chi puo' gia' gestire i prodotti del negozio.
	 *
	 * Filtrabile con `wp_easy_capability` per assegnarla a un ruolo dedicato.
	 *
	 * @return string
	 */
	public static function capability() {
		return apply_filters( 'wp_easy_capability', 'edit_products' );
	}

	/**
	 * L'utente corrente puo' caricare articoli?
	 *
	 * @return bool
	 */
	public static function user_can_upload() {
		return is_user_logged_in() && current_user_can( self::capability() );
	}

	/**
	 * L'utente corrente puo' pubblicare, o solo salvare in bozza?
	 *
	 * @return bool
	 */
	public static function user_can_publish() {
		return current_user_can( apply_filters( 'wp_easy_publish_capability', 'publish_products' ) );
	}

	/**
	 * WooCommerce e' attivo?
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' ) && class_exists( 'WC_Product_Simple' );
	}

	/**
	 * Avviso in bacheca se manca WooCommerce: senza, il plugin non ha dove
	 * scrivere gli articoli.
	 */
	public function woocommerce_missing_notice() {
		if ( self::woocommerce_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'OxyEasy Mobile Product Upload needs WooCommerce to be active in order to create products.', 'oxyeasy-mobile-product-upload' );
		echo '</p></div>';
	}

	/**
	 * Voce nella barra di amministrazione, cosi' la schermata e' a un tocco da
	 * qualsiasi pagina del sito, bacheca compresa.
	 *
	 * @param WP_Admin_Bar $bar Barra di amministrazione.
	 */
	public function admin_bar( $bar ) {
		if ( ! self::user_can_upload() || ! self::woocommerce_active() ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'wp-easy',
				'title' => __( 'OxyEasy', 'oxyeasy-mobile-product-upload' ),
				'href'  => self::app_url(),
				'meta'  => array( 'title' => __( 'Open the upload screen for the phone', 'oxyeasy-mobile-product-upload' ) ),
			)
		);
	}

	/**
	 * Collegamenti rapidi nella lista dei plugin.
	 *
	 * @param array $links Collegamenti esistenti.
	 * @return array
	 */
	public function action_links( $links ) {
		$mine = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=wp-easy' ) ) . '">' . esc_html__( 'Settings', 'oxyeasy-mobile-product-upload' ) . '</a>',
			'<a href="' . esc_url( self::app_url() ) . '">' . esc_html__( 'Open the upload screen', 'oxyeasy-mobile-product-upload' ) . '</a>',
		);
		return array_merge( $mine, $links );
	}
}
