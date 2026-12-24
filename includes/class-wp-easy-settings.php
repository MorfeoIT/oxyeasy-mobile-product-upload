<?php
/**
 * Pagina delle impostazioni in bacheca.
 *
 * @package WP_Easy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Impostazioni del plugin.
 */
class WP_Easy_Settings {

	/**
	 * Aggancia gli hook.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );

		// Cambiando l'indirizzo cambiano le regole di riscrittura: svuotandole
		// qui, WordPress le ricostruisce da solo alla richiesta successiva.
		add_action( 'update_option_' . WP_Easy::OPTION, array( __CLASS__, 'soft_flush' ) );
	}

	/**
	 * Voce di menu, sotto WooCommerce se c'e'.
	 */
	public static function menu() {
		$parent = WP_Easy::woocommerce_active() ? 'woocommerce' : 'options-general.php';

		// Voce che porta dritti alla schermata: passando un indirizzo completo
		// al posto dello slug, WordPress la disegna come collegamento.
		// Compare a chi puo' caricare, non solo a chi amministra il negozio.
		if ( WP_Easy::woocommerce_active() ) {
			add_submenu_page(
				$parent,
				__( 'Add a product', 'oxyeasy-mobile-product-upload' ),
				__( 'Add a product', 'oxyeasy-mobile-product-upload' ),
				WP_Easy::capability(),
				WP_Easy::app_url()
			);
		}

		add_submenu_page(
			$parent,
			__( 'OxyEasy Mobile Product Upload', 'oxyeasy-mobile-product-upload' ),
			__( 'OxyEasy', 'oxyeasy-mobile-product-upload' ),
			'manage_woocommerce',
			'wp-easy',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Registra l'opzione unica con la sua sanificazione.
	 */
	public static function register() {
		register_setting(
			'wp_easy',
			WP_Easy::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => WP_Easy::defaults(),
			)
		);
	}

	/**
	 * Svuota le regole di riscrittura salvate.
	 */
	public static function soft_flush() {
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Ripulisce i valori in arrivo dal form.
	 *
	 * @param array $input Valori grezzi.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = WP_Easy::defaults();
		$out      = array();

		$slug        = isset( $input['slug'] ) ? sanitize_title( $input['slug'] ) : '';
		$out['slug'] = $slug ? $slug : $defaults['slug'];

		$out['default_status'] = ( isset( $input['default_status'] ) && 'publish' === $input['default_status'] ) ? 'publish' : 'draft';

		$out['max_photos'] = isset( $input['max_photos'] ) ? min( 20, max( 1, (int) $input['max_photos'] ) ) : $defaults['max_photos'];
		$out['max_side']   = isset( $input['max_side'] ) ? min( 4000, max( 600, (int) $input['max_side'] ) ) : $defaults['max_side'];
		$out['quality']    = isset( $input['quality'] ) ? min( 95, max( 40, (int) $input['quality'] ) ) : $defaults['quality'];

		return $out;
	}

	/**
	 * Disegna la pagina.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$options = WP_Easy::options();
		$url     = WP_Easy::app_url();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'OxyEasy Mobile Product Upload', 'oxyeasy-mobile-product-upload' ); ?></h1>

			<p>
				<?php esc_html_e( 'The upload screen lives here:', 'oxyeasy-mobile-product-upload' ); ?>
				<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noreferrer"><strong><?php echo esc_html( $url ); ?></strong></a>
			</p>
			<p class="description">
				<?php esc_html_e( 'Open it on your phone and add it to the home screen: from there it behaves like an app. Anyone who can manage products can use it.', 'oxyeasy-mobile-product-upload' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'wp_easy' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="wp_easy_slug"><?php esc_html_e( 'Screen address', 'oxyeasy-mobile-product-upload' ); ?></label>
						</th>
						<td>
							<?php echo esc_html( trailingslashit( home_url() ) ); ?>
							<input type="text" id="wp_easy_slug" name="<?php echo esc_attr( WP_Easy::OPTION ); ?>[slug]"
								value="<?php echo esc_attr( $options['slug'] ); ?>" class="regular-text" style="width:12em">
							<p class="description"><?php esc_html_e( 'It must differ from the addresses of pages that already exist.', 'oxyeasy-mobile-product-upload' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'How to save products', 'oxyeasy-mobile-product-upload' ); ?></th>
						<td>
							<select name="<?php echo esc_attr( WP_Easy::OPTION ); ?>[default_status]">
								<option value="draft" <?php selected( $options['default_status'], 'draft' ); ?>>
									<?php esc_html_e( 'As drafts (someone else publishes them)', 'oxyeasy-mobile-product-upload' ); ?>
								</option>
								<option value="publish" <?php selected( $options['default_status'], 'publish' ); ?>>
									<?php esc_html_e( 'Published to the shop straight away', 'oxyeasy-mobile-product-upload' ); ?>
								</option>
							</select>
							<p class="description"><?php esc_html_e( 'This is only the starting choice: whoever uploads can change it each time, if they are allowed to publish.', 'oxyeasy-mobile-product-upload' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Photos per product', 'oxyeasy-mobile-product-upload' ); ?></th>
						<td>
							<input type="number" min="1" max="20" name="<?php echo esc_attr( WP_Easy::OPTION ); ?>[max_photos]"
								value="<?php echo esc_attr( $options['max_photos'] ); ?>" class="small-text">
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Photo quality', 'oxyeasy-mobile-product-upload' ); ?></th>
						<td>
							<label>
								<?php esc_html_e( 'Long side', 'oxyeasy-mobile-product-upload' ); ?>
								<input type="number" min="600" max="4000" step="100" name="<?php echo esc_attr( WP_Easy::OPTION ); ?>[max_side]"
									value="<?php echo esc_attr( $options['max_side'] ); ?>" class="small-text"> px
							</label>
							&nbsp;&nbsp;
							<label>
								<?php esc_html_e( 'Compression', 'oxyeasy-mobile-product-upload' ); ?>
								<input type="number" min="40" max="95" name="<?php echo esc_attr( WP_Easy::OPTION ); ?>[quality]"
									value="<?php echo esc_attr( $options['quality'] ); ?>" class="small-text"> %
							</label>
							<p class="description">
								<?php esc_html_e( 'Photos are shrunk and compressed by the phone before they are sent: at 1600 px and 82% a 5 MB shot leaves as roughly 300 KB. Raising these values means longer waits on a mobile connection.', 'oxyeasy-mobile-product-upload' ); ?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
