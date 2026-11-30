<?php
/**
 * Disinstallazione: rimuove la tabella degli esiti, le impostazioni e le cache.
 * Le schede dei libri NON vengono cancellate: sono contenuti editoriali e possono
 * avere testi scritti dalla redazione. Si eliminano a mano da "Che libro sei → Tutti i libri".
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'ltu_esiti' ); // phpcs:ignore
delete_option( 'ltu_cls_impostazioni' );
delete_option( 'ltu_cls_db' );
foreach ( array( 'ltu_cls_catalogo', 'ltu_cls_classifica_0', 'ltu_cls_classifica_7', 'ltu_cls_classifica_30', 'ltu_cls_classifica_365' ) as $t ) {
	delete_transient( $t );
}
