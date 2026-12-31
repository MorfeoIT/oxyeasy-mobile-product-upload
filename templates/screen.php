<?php
/**
 * Schermata di caricamento. Documento HTML completo: il tema del sito non
 * viene caricato di proposito.
 *
 * @package WP_Easy
 *
 * @var array  $data     Dati per il JavaScript.
 * @var string $manifest Indirizzo del manifest.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
	<meta name="robots" content="noindex, nofollow">
	<meta name="theme-color" content="#04266B">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-title" content="<?php esc_attr_e( 'OxyEasy', 'oxyeasy-mobile-product-upload' ); ?>">
	<link rel="manifest" href="<?php echo esc_url( $manifest ); ?>">
	<link rel="icon" href="<?php echo esc_url( WP_EASY_URL . 'assets/icon.svg' ); ?>" type="image/svg+xml">
	<?php // Safari non accetta l'SVG per l'icona della schermata home: ci vuole un PNG. ?>
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( WP_EASY_URL . 'assets/icon-180.png' ); ?>">
	<?php
	// Solo il nostro foglio di stile, non tutta la coda del sito.
	wp_print_styles( 'wp-easy' );

	/**
	 * Dentro <head> della schermata: qui gli add-on aggiungono i loro fogli di
	 * stile. Il tema del sito non viene caricato, quindi non esiste wp_head().
	 */
	do_action( 'oxyeasy_head' );

	// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
	do_action_deprecated( 'wp_easy_head', array(), '1.5.2', 'oxyeasy_head' );
	?>
	<title><?php echo esc_html( sprintf( /* translators: %s: site name. */ __( 'OxyEasy — %s', 'oxyeasy-mobile-product-upload' ), get_bloginfo( 'name' ) ) ); ?></title>
</head>
<body>

<header class="topbar">
	<h1 id="screen-title"><?php esc_html_e( 'New product', 'oxyeasy-mobile-product-upload' ); ?></h1>
	<span class="sub"><?php echo esc_html( $data['site'] ); ?></span>
</header>

<main class="page">

	<section id="view-carica">
		<div id="feedback" hidden></div>

		<form id="upload-form">
			<div class="card">
				<span class="label"><?php esc_html_e( 'Photos', 'oxyeasy-mobile-product-upload' ); ?></span>
				<p class="hint"><?php esc_html_e( 'The first photo is the cover. They are shrunk on the phone before they are sent.', 'oxyeasy-mobile-product-upload' ); ?></p>

				<div class="photos" id="photos"></div>

				<div class="photo-actions" id="photo-actions">
					<button type="button" class="secondary" id="btn-camera"><?php esc_html_e( 'Take a photo', 'oxyeasy-mobile-product-upload' ); ?></button>
					<button type="button" class="secondary" id="btn-gallery"><?php esc_html_e( 'From the gallery', 'oxyeasy-mobile-product-upload' ); ?></button>
				</div>
				<p class="hint" id="photo-info" hidden></p>

				<input type="file" id="input-camera" accept="image/*" capture="environment" hidden>
				<input type="file" id="input-gallery" accept="image/*" multiple hidden>
			</div>

			<div class="card">
				<label for="title"><?php esc_html_e( 'Title', 'oxyeasy-mobile-product-upload' ); ?></label>
				<input type="text" id="title" name="title" required>

				<label for="description"><?php esc_html_e( 'Description', 'oxyeasy-mobile-product-upload' ); ?></label>
				<textarea id="description" name="description"></textarea>

				<div class="row">
					<div>
						<label for="price"><?php echo esc_html( sprintf( /* translators: %s: currency symbol. */ __( 'Price (%s)', 'oxyeasy-mobile-product-upload' ), $data['currency'] ) ); ?></label>
						<input type="text" id="price" name="price" inputmode="decimal" placeholder="<?php esc_attr_e( '0.00', 'oxyeasy-mobile-product-upload' ); ?>" required>
					</div>
					<div>
						<label for="quantity"><?php esc_html_e( 'Quantity', 'oxyeasy-mobile-product-upload' ); ?></label>
						<input type="text" id="quantity" name="quantity" inputmode="numeric" placeholder="<?php esc_attr_e( 'unlimited', 'oxyeasy-mobile-product-upload' ); ?>">
					</div>
				</div>

				<?php if ( $data['canPublish'] ) : ?>
					<label for="status"><?php esc_html_e( 'Publishing', 'oxyeasy-mobile-product-upload' ); ?></label>
					<select id="status" name="status">
						<option value="draft" <?php selected( $data['status'], 'draft' ); ?>><?php esc_html_e( 'Save as a draft', 'oxyeasy-mobile-product-upload' ); ?></option>
						<option value="publish" <?php selected( $data['status'], 'publish' ); ?>><?php esc_html_e( 'Publish straight away', 'oxyeasy-mobile-product-upload' ); ?></option>
					</select>
				<?php else : ?>
					<input type="hidden" id="status" value="draft">
					<p class="hint"><?php esc_html_e( 'Your products are saved as drafts: whoever runs the shop publishes them.', 'oxyeasy-mobile-product-upload' ); ?></p>
				<?php endif; ?>

				<?php
				/**
				 * In fondo ai campi dell'articolo: qui gli add-on aggiungono i
				 * loro (categoria, codice, altro). Quello che stampano viene
				 * inviato con il resto del modulo.
				 */
				do_action( 'oxyeasy_form_fields' );

				// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
				do_action_deprecated( 'wp_easy_form_fields', array(), '1.5.2', 'oxyeasy_form_fields' );
				?>
			</div>

			<div class="progress" id="progress" hidden><span></span></div>

			<button type="submit" id="btn-submit"><?php esc_html_e( 'Upload to the shop', 'oxyeasy-mobile-product-upload' ); ?></button>
		</form>
	</section>

	<section id="view-articoli" hidden>
		<div id="history"><p class="empty"><?php esc_html_e( 'Loading…', 'oxyeasy-mobile-product-upload' ); ?></p></div>
	</section>

	<section id="view-altro" hidden>
		<div class="card">
			<p class="muted"><?php echo esc_html( sprintf( /* translators: %s: user display name. */ __( 'Signed in as %s.', 'oxyeasy-mobile-product-upload' ), $data['user'] ) ); ?></p>
			<a class="btn secondary" href="<?php echo esc_url( $data['adminUrl'] ); ?>"><?php esc_html_e( 'Open the dashboard', 'oxyeasy-mobile-product-upload' ); ?></a>
			<a class="btn secondary" href="<?php echo esc_url( $data['logoutUrl'] ); ?>"><?php esc_html_e( 'Sign out', 'oxyeasy-mobile-product-upload' ); ?></a>
		</div>
		<p class="hint">
			<?php esc_html_e( 'To keep it as an app: open the browser menu and choose “Add to Home Screen”.', 'oxyeasy-mobile-product-upload' ); ?>
		</p>
	</section>

</main>

<nav class="tabbar">
	<a href="#carica" data-view="carica" class="active"><span class="ico" aria-hidden="true">＋</span><?php esc_html_e( 'Upload', 'oxyeasy-mobile-product-upload' ); ?></a>
	<a href="#articoli" data-view="articoli"><span class="ico" aria-hidden="true">☰</span><?php esc_html_e( 'Products', 'oxyeasy-mobile-product-upload' ); ?></a>
	<a href="#altro" data-view="altro"><span class="ico" aria-hidden="true">⚙</span><?php esc_html_e( 'More', 'oxyeasy-mobile-product-upload' ); ?></a>
</nav>

<?php
// I dati per il JavaScript viaggiano con lo script, come inline "before":
// vedi WP_Easy_Screen::render_app().
wp_print_scripts( 'wp-easy' );

/**
 * In fondo alla pagina, dopo il nostro script: qui gli add-on stampano il
 * proprio, con wp_print_scripts( 'loro-handle' ). Serve perche' questa pagina
 * non chiama wp_footer() e quindi la coda di WordPress non viene stampata.
 */
do_action( 'oxyeasy_footer' );

// Il nome che aveva fino alla 1.5.1: vale ancora, segnalato come deprecato.
do_action_deprecated( 'wp_easy_footer', array(), '1.5.2', 'oxyeasy_footer' );
?>
</body>
</html>
