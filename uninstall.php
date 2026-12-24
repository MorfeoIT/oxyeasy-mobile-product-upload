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
