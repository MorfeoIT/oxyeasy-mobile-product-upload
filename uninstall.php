<?php
/**
 * Disinstallazione: si tolgono solo le impostazioni del plugin.
 *
 * Gli articoli e le foto restano dove sono: sono roba del negozio, non del
 * plugin, e cancellarli sarebbe un danno.
 *
 * @package WP_Easy
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wp_easy_options' );
delete_option( 'rewrite_rules' );

// Quello che il controllo degli aggiornamenti ricorda dell'ultima risposta
// del sito del prodotto. Scade da solo; qui si toglie per non lasciare niente.
delete_transient( 'oxyeasy_self_update' );

// Lo stesso, col nome che aveva nella 1.5.1.
delete_transient( 'wp_easy_self_update' );
