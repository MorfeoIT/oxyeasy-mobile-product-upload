<?php
/**
 * Endpoint REST usati dalla schermata: creazione articolo e storico.
 *
 * @package WP_Easy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rotte REST del plugin.
 */
class WP_Easy_Rest {

	const NAMESPACE_V1 = 'wp-easy/v1';

	/**
	 * Aggancia gli hook.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registra le rotte.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/products',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'create_product' ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				),
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'list_products' ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				),
			)
		);
	}

	/**
	 * Solo chi puo' gestire i prodotti.
	 *
	 * @return bool|WP_Error
	 */
	public static function permission() {
		if ( ! WP_Easy::user_can_upload() ) {
			return new WP_Error(
				'wp_easy_forbidden',
				__( 'You are not allowed to add products.', 'oxyeasy-mobile-product-upload' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Ultimi articoli caricati con OxyEasy dall'utente corrente.
	 *
	 * @return WP_REST_Response
	 */
	public static function list_products() {
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'author'         => get_current_user_id(),
				'posts_per_page' => 30,
				'meta_key'       => '_wp_easy', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'  => true,
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : null;
			if ( ! $product ) {
				continue;
			}

			$items[] = array(
				'id'        => $product->get_id(),
				'title'     => $product->get_name(),
				'price'     => wc_price( $product->get_regular_price() ),
				'stock'     => $product->get_manage_stock() ? (int) $product->get_stock_quantity() : null,
				'status'    => $product->get_status(),
				'date'      => get_the_date( 'd/m H:i', $post ),
				'permalink' => get_permalink( $post ),
				'edit'      => get_edit_post_link( $post->ID, 'raw' ),
				'thumb'     => get_the_post_thumbnail_url( $post->ID, 'thumbnail' ),
			);
		}

		/**
		 * Righe dello storico: gli add-on aggiungono le proprie colonne o
		 * cambiano cosa si vede (per esempio lo stato di approvazione).
		 *
		 * @param array $items Righe pronte per la schermata.
		 */
		$items = apply_filters( 'oxyeasy_history_items', $items );

		// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
		$items = apply_filters_deprecated( 'wp_easy_history_items', array( $items ), '1.5.2', 'oxyeasy_history_items' );

		return rest_ensure_response( $items );
	}

	/**
	 * Crea l'articolo con le foto allegate.
	 *
	 * @param WP_REST_Request $request Richiesta multipart.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create_product( WP_REST_Request $request ) {
		if ( ! WP_Easy::woocommerce_active() ) {
			return new WP_Error(
				'wp_easy_no_woocommerce',
				__( 'WooCommerce is not active on this site.', 'oxyeasy-mobile-product-upload' ),
				array( 'status' => 503 )
			);
		}

		$title       = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$description = wp_kses_post( (string) $request->get_param( 'description' ) );
		$raw_price   = (string) $request->get_param( 'price' );
		$raw_qty     = trim( (string) $request->get_param( 'quantity' ) );
		$status      = 'publish' === $request->get_param( 'status' ) ? 'publish' : 'draft';

		if ( '' === $title ) {
			return new WP_Error( 'wp_easy_no_title', __( 'The title is required.', 'oxyeasy-mobile-product-upload' ), array( 'status' => 400 ) );
		}

		$price = wc_format_decimal( str_replace( ',', '.', $raw_price ) );
		if ( '' === $price || ! is_numeric( $price ) || (float) $price < 0 ) {
			return new WP_Error( 'wp_easy_bad_price', __( 'The price is not valid.', 'oxyeasy-mobile-product-upload' ), array( 'status' => 400 ) );
		}

		// Quantità vuota = magazzino non gestito, cioe' disponibilita' illimitata.
		$quantity = ( '' === $raw_qty ) ? null : max( 0, (int) $raw_qty );

		// Chi non puo' pubblicare salva comunque, ma in bozza.
		if ( 'publish' === $status && ! WP_Easy::user_can_publish() ) {
			$status = 'draft';
		}

		$attachment_ids = self::handle_photos();
		if ( is_wp_error( $attachment_ids ) ) {
			return $attachment_ids;
		}

		$product = new WC_Product_Simple();
		$product->set_name( $title );
		$product->set_description( $description );
		$product->set_regular_price( $price );
		$product->set_status( $status );
		$product->set_catalog_visibility( 'visible' );

		if ( null === $quantity ) {
			$product->set_manage_stock( false );
			$product->set_stock_status( 'instock' );
		} else {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $quantity );
			$product->set_stock_status( $quantity > 0 ? 'instock' : 'outofstock' );
		}

		if ( $attachment_ids ) {
			$product->set_image_id( $attachment_ids[0] );
			if ( count( $attachment_ids ) > 1 ) {
				$product->set_gallery_image_ids( array_slice( $attachment_ids, 1 ) );
			}
		}

		$product->add_meta_data( '_wp_easy', WP_EASY_VERSION, true );

		/**
		 * Prima del salvataggio: qui gli add-on toccano il prodotto (categorie,
		 * codice, altro) leggendo i propri campi dalla richiesta.
		 *
		 * @param WC_Product_Simple $product Prodotto non ancora salvato.
		 * @param WP_REST_Request   $request Richiesta in arrivo dalla schermata.
		 */
		do_action( 'oxyeasy_before_save', $product, $request );

		// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
		do_action_deprecated( 'wp_easy_before_save', array( $product, $request ), '1.5.2', 'oxyeasy_before_save' );

		$product_id = $product->save();
		if ( ! $product_id ) {
			return new WP_Error(
				'wp_easy_save_failed',
				__( 'The product could not be saved.', 'oxyeasy-mobile-product-upload' ),
				array( 'status' => 500 )
			);
		}

		// L'autore va forzato: WC_Product salva con l'autore corrente solo in
		// admin, e senza questo lo storico dell'utente resta vuoto.
		wp_update_post(
			array(
				'ID'          => $product_id,
				'post_author' => get_current_user_id(),
			)
		);

		// Le foto restano "non allegate" nella libreria media se non si imposta
		// il post padre: cosi' invece si vedono attaccate al prodotto.
		foreach ( $attachment_ids as $attachment_id ) {
			wp_update_post(
				array(
					'ID'          => $attachment_id,
					'post_parent' => $product_id,
				)
			);
		}

		/**
		 * Ad articolo creato: notifiche, registri, code di approvazione.
		 *
		 * @param int             $product_id Articolo appena creato.
		 * @param WP_REST_Request $request    Richiesta in arrivo dalla schermata.
		 */
		do_action( 'oxyeasy_product_created', $product_id, $request );

		// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
		do_action_deprecated( 'wp_easy_product_created', array( $product_id, $request ), '1.5.2', 'oxyeasy_product_created' );

		$response = array(
			'id'        => $product_id,
			'status'    => $status,
			'permalink' => get_permalink( $product_id ),
			'edit'      => get_edit_post_link( $product_id, 'raw' ),
			'photos'    => count( $attachment_ids ),
		);

		/**
		 * Risposta restituita alla schermata.
		 *
		 * @param array           $response   Risposta.
		 * @param int             $product_id Articolo creato.
		 * @param WP_REST_Request $request    Richiesta.
		 */
		$response = apply_filters( 'oxyeasy_create_response', $response, $product_id, $request );

		// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
		$response = apply_filters_deprecated( 'wp_easy_create_response', array( $response, $product_id, $request ), '1.5.2', 'oxyeasy_create_response' );

		return rest_ensure_response( $response );
	}

	/**
	 * Sposta le foto nella libreria media e restituisce gli ID.
	 *
	 * @return array|WP_Error Elenco di ID allegato, in ordine.
	 */
	private static function handle_photos() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- il nonce lo verifica la REST API prima di arrivare qui (vedi il commento sotto).
		if ( empty( $_FILES['photos'] ) || empty( $_FILES['photos']['name'] ) ) {
			return array();
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		/*
		 * $_FILES si legge direttamente perche' e' l'unico modo: WP_REST_Request
		 * non espone gli allegati caricati.
		 *
		 * Sull'autenticazione non c'e' un buco: questa funzione la chiama solo
		 * create_product(), che passa dal permission_callback della rotta REST,
		 * e WordPress ha gia' verificato il nonce X-WP-Nonce prima di arrivare
		 * qui. Il nome del file viene ripulito; tmp_name no, e' un percorso
		 * scritto da PHP, non dall'utente, e alterarlo romperebbe l'upload.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$photos = $_FILES['photos'];
		$names  = is_array( $photos['name'] ) ? $photos['name'] : array( $photos['name'] );
		$max    = (int) WP_Easy::option( 'max_photos' );
		$ids    = array();

		foreach ( array_keys( $names ) as $i ) {
			if ( count( $ids ) >= $max ) {
				break;
			}

			$file = is_array( $photos['name'] )
				? array(
					'name'     => sanitize_file_name( wp_unslash( $photos['name'][ $i ] ) ),
					'type'     => sanitize_mime_type( $photos['type'][ $i ] ),
					'tmp_name' => $photos['tmp_name'][ $i ],
					'error'    => (int) $photos['error'][ $i ],
					'size'     => (int) $photos['size'][ $i ],
				)
				: array(
					'name'     => sanitize_file_name( wp_unslash( $photos['name'] ) ),
					'type'     => sanitize_mime_type( $photos['type'] ),
					'tmp_name' => $photos['tmp_name'],
					'error'    => (int) $photos['error'],
					'size'     => (int) $photos['size'],
				);

			if ( UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
				continue;
			}

			$check = wp_check_filetype( $file['name'] );
			if ( empty( $check['type'] ) || 0 !== strpos( $check['type'], 'image/' ) ) {
				self::rollback( $ids );
				return new WP_Error(
					'wp_easy_bad_file',
					__( 'One of the files is not an image.', 'oxyeasy-mobile-product-upload' ),
					array( 'status' => 400 )
				);
			}

			// media_handle_upload legge da $_FILES: gli si prepara una voce
			// singola, che e' il modo previsto per gestire piu' file.
			$_FILES['wp_easy_photo'] = $file;

			$attachment_id = media_handle_upload( 'wp_easy_photo', 0 );
			unset( $_FILES['wp_easy_photo'] );

			if ( is_wp_error( $attachment_id ) ) {
				self::rollback( $ids );
				return new WP_Error(
					'wp_easy_upload_failed',
					sprintf(
						/* translators: %s: WordPress error message. */
						__( 'The photo could not be uploaded: %s', 'oxyeasy-mobile-product-upload' ),
						$attachment_id->get_error_message()
					),
					array( 'status' => 500 )
				);
			}

			$ids[] = (int) $attachment_id;
		}

		return $ids;
	}

	/**
	 * Se una foto fallisce si tolgono anche le precedenti: meglio niente che
	 * immagini orfane nella libreria media di un negozio vero.
	 *
	 * @param array $ids ID degli allegati gia' creati.
	 */
	private static function rollback( $ids ) {
		foreach ( $ids as $id ) {
			wp_delete_attachment( $id, true );
		}
	}
}
