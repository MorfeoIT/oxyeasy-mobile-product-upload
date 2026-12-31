<?php
/**
 * La schermata pubblica: indirizzo dedicato, controllo accessi e pagina HTML
 * costruita dal plugin, senza il tema del sito.
 *
 * Il tema non viene caricato di proposito: su un negozio vero il tema porta
 * header, menu, cookie banner e chat, tutta roba che su un telefono si mette
 * tra l'utente e il pulsante «Carica».
 *
 * @package WP_Easy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gestione della schermata di caricamento.
 */
class WP_Easy_Screen {

	/**
	 * Aggancia gli hook.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ) );
	}

	/**
	 * Regole per /<slug>/ e per il manifest della web app.
	 */
	public static function add_rewrite_rules() {
		$slug = WP_Easy::option( 'slug' );
		if ( ! $slug ) {
			return;
		}

		add_rewrite_rule( '^' . $slug . '/manifest\.webmanifest$', 'index.php?wp_easy=manifest', 'top' );
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?wp_easy=app', 'top' );
	}

	/**
	 * Registra la query var usata dalle regole di riscrittura.
	 *
	 * @param array $vars Variabili esistenti.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = 'wp_easy';
		return $vars;
	}

	/**
	 * Intercetta la richiesta e serve la schermata al posto del tema.
	 */
	public static function maybe_render() {
		$what = get_query_var( 'wp_easy' );
		if ( ! $what ) {
			return;
		}

		if ( 'manifest' === $what ) {
			self::render_manifest();
			exit;
		}

		if ( 'app' !== $what ) {
			return;
		}

		// Chi non ha fatto login torna qui dopo il login di WordPress.
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( WP_Easy::app_url() ) );
			exit;
		}

		if ( ! WP_Easy::user_can_upload() ) {
			wp_die(
				esc_html__( 'Your account is not allowed to add products to this shop.', 'oxyeasy-mobile-product-upload' ),
				esc_html__( 'Access denied', 'oxyeasy-mobile-product-upload' ),
				array( 'response' => 403 )
			);
		}

		if ( ! WP_Easy::woocommerce_active() ) {
			wp_die(
				esc_html__( 'WooCommerce is not active on this site, so there is nowhere to create products.', 'oxyeasy-mobile-product-upload' ),
				esc_html__( 'WooCommerce missing', 'oxyeasy-mobile-product-upload' ),
				array( 'response' => 503 )
			);
		}

		self::render_app();
		exit;
	}

	/**
	 * Dati passati al JavaScript della schermata.
	 *
	 * @return array
	 */
	private static function app_data() {
		$user = wp_get_current_user();

		$data = array(
			'root'       => esc_url_raw( rest_url( 'wp-easy/v1' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'site'       => wp_parse_url( home_url(), PHP_URL_HOST ),
			'user'       => $user->display_name,
			'canPublish' => WP_Easy::user_can_publish(),
			'status'     => WP_Easy::option( 'default_status' ),
			'maxPhotos'  => (int) WP_Easy::option( 'max_photos' ),
			'maxSide'    => (int) WP_Easy::option( 'max_side' ),
			'quality'    => (int) WP_Easy::option( 'quality' ) / 100,
			// WooCommerce restituisce il simbolo come entita' HTML (&euro;):
			// va decodificato, sennò l'etichetta del prezzo mostra la scritta.
			'currency'   => function_exists( 'get_woocommerce_currency_symbol' )
				? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' )
				: '€',
			'adminUrl'   => admin_url(),
			'logoutUrl'  => wp_logout_url( home_url() ),
			'i18n'       => self::js_strings(),
		);

		/**
		 * Dati passati al JavaScript della schermata.
		 *
		 * Punto di aggancio per gli add-on: da qui si aggiungono elenchi
		 * (categorie), testi propri e l'articolo da modificare.
		 *
		 * @param array $data Dati della schermata.
		 */
		$data = apply_filters( 'oxyeasy_app_data', $data );

		// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
		return apply_filters_deprecated( 'wp_easy_app_data', array( $data ), '1.5.2', 'oxyeasy_app_data' );
	}

	/**
	 * Testi usati da assets/app.js.
	 *
	 * Passano da qui e non stanno nel JavaScript perche' le stringhe traducibili
	 * devono trovarsi in PHP: cosi' finiscono nel .pot come tutte le altre.
	 * I segnaposto %s / %d vengono sostituiti dal JavaScript.
	 *
	 * @return array
	 */
	private static function js_strings() {
		return array(
			'cover'          => __( 'Cover', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: position of the photo in the list. */
			'photoAlt'       => __( 'Photo %d', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: position of the photo in the list. */
			'removePhoto'    => __( 'Remove photo %d', 'oxyeasy-mobile-product-upload' ),
			'optimising'     => __( 'Shrinking the photos…', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: maximum number of photos allowed per product. */
			'tooManyPhotos'  => __( 'You already have %d photos: remove one to add another.', 'oxyeasy-mobile-product-upload' ),
			/* translators: 1: number of photos, 2: size being sent, 3: original size. */
			'photoSummary'   => __( '%1$d photos: sending %2$s instead of %3$s.', 'oxyeasy-mobile-product-upload' ),
			'submit'         => __( 'Upload to the shop', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: upload progress as a percentage. */
			'sending'        => __( 'Sending… %d%%', 'oxyeasy-mobile-product-upload' ),
			'creating'       => __( 'Creating the product…', 'oxyeasy-mobile-product-upload' ),
			'missingFields'  => __( 'Title and price are required.', 'oxyeasy-mobile-product-upload' ),
			'published'      => __( 'Product published to the shop.', 'oxyeasy-mobile-product-upload' ),
			'drafted'        => __( 'Product saved as a draft.', 'oxyeasy-mobile-product-upload' ),
			'openOnSite'     => __( 'Open on the site', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: HTTP status code returned by the server. */
			'uploadFailed'   => __( 'Upload failed (%d).', 'oxyeasy-mobile-product-upload' ),
			'connectionLost' => __( 'The connection dropped while sending.', 'oxyeasy-mobile-product-upload' ),
			'loading'        => __( 'Loading…', 'oxyeasy-mobile-product-upload' ),
			'noProducts'     => __( 'You have not added any products yet.', 'oxyeasy-mobile-product-upload' ),
			'historyFailed'  => __( 'Your uploads could not be loaded.', 'oxyeasy-mobile-product-upload' ),
			/* translators: %d: number of items in stock. */
			'pieces'         => __( '%d pcs', 'oxyeasy-mobile-product-upload' ),
			'statePublished' => __( 'published', 'oxyeasy-mobile-product-upload' ),
			'stateDraft'     => __( 'draft', 'oxyeasy-mobile-product-upload' ),
			'titleUpload'    => __( 'New product', 'oxyeasy-mobile-product-upload' ),
			'titleHistory'   => __( 'Products added', 'oxyeasy-mobile-product-upload' ),
			'titleMore'      => __( 'More', 'oxyeasy-mobile-product-upload' ),
			/* translators: 1: photo file name, 2: reason it could not be used. */
			'photoError'     => __( '“%1$s”: %2$s', 'oxyeasy-mobile-product-upload' ),
			'unreadable'     => __( 'the image cannot be read', 'oxyeasy-mobile-product-upload' ),
		);
	}

	/**
	 * Stampa la pagina.
	 */
	private static function render_app() {
		$data     = self::app_data();
		$manifest = trailingslashit( WP_Easy::app_url() ) . 'manifest.webmanifest';

		// Foglio di stile e script passano dalla coda di WordPress anche se qui
		// non c'e' wp_head(): stampiamo solo i nostri handle, cosi' la pagina
		// resta pulita e il codice rispetta lo standard (niente <link> e
		// <script> scritti a mano, che la revisione segna come errore).
		wp_register_style( 'wp-easy', WP_EASY_URL . 'assets/app.css', array(), WP_EASY_VERSION );
		wp_register_script( 'wp-easy', WP_EASY_URL . 'assets/app.js', array(), WP_EASY_VERSION, true );
		wp_add_inline_script(
			'wp-easy',
			'window.WP_EASY_DATA = ' . wp_json_encode( $data ) . ';',
			'before'
		);
		wp_enqueue_style( 'wp-easy' );
		wp_enqueue_script( 'wp-easy' );

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		include WP_EASY_DIR . 'templates/screen.php';
	}

	/**
	 * Manifest per l'aggiunta alla schermata home del telefono.
	 */
	private static function render_manifest() {
		$manifest = array(
			'name'             => get_bloginfo( 'name' ) . ' — ' . __( 'OxyEasy', 'oxyeasy-mobile-product-upload' ),
			'short_name'       => __( 'Upload', 'oxyeasy-mobile-product-upload' ),
			'description'      => __( 'Add products to the shop from your phone.', 'oxyeasy-mobile-product-upload' ),
			'start_url'        => WP_Easy::app_url(),
			'scope'            => WP_Easy::app_url(),
			'display'          => 'standalone',
			'background_color' => '#f4f5f7',
			'theme_color'      => '#04266B',
			'icons'            => array(
				array(
					'src'   => WP_EASY_URL . 'assets/icon-192.png',
					'sizes' => '192x192',
					'type'  => 'image/png',
				),
				array(
					'src'   => WP_EASY_URL . 'assets/icon-512.png',
					'sizes' => '512x512',
					'type'  => 'image/png',
				),
				array(
					'src'   => WP_EASY_URL . 'assets/icon.svg',
					'sizes' => 'any',
					'type'  => 'image/svg+xml',
				),
			),
		);

		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode( $manifest );
	}
}
