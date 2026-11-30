<?php
/**
 * Plugin Name:       Che libro sei – Letteratu.it
 * Description:       Test di lettura in 14 domande che consiglia uno tra 100 libri, con classifica dei titoli più usciti e una scheda indicizzabile per ogni libro.
 * Version:           1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Letteratu.it
 * Text Domain:       ltu-cls
 * License:           GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LTU_CLS_VERSION', '1.0.0' );
define( 'LTU_CLS_FILE', __FILE__ );
define( 'LTU_CLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'LTU_CLS_URL', plugin_dir_url( __FILE__ ) );

require_once LTU_CLS_DIR . 'includes/class-libri.php';
require_once LTU_CLS_DIR . 'includes/class-esiti.php';
require_once LTU_CLS_DIR . 'includes/class-frontend.php';
require_once LTU_CLS_DIR . 'includes/class-admin.php';

/**
 * Gli 8 assi su cui sono valutati libri, profili e risposte (0-4).
 * L'ordine conta: è lo stesso del vettore usato dal JavaScript.
 */
function ltu_cls_assi() {
	return array( 'ritmo', 'lingua', 'tono', 'mondo', 'emozione', 'lunghezza', 'sguardo', 'finale' );
}

/** Legge un file JSON dalla cartella data/, filtrabile dal tema. */
function ltu_cls_json( $nome ) {
	$file = LTU_CLS_DIR . 'data/' . $nome . '.json';
	$dati = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
	return apply_filters( 'ltu_cls_' . $nome, is_array( $dati ) ? $dati : array() );
}

/** Impostazioni con valori di default. */
function ltu_cls_opzione( $chiave ) {
	$default = array(
		'amazon_tag'      => '',
		'noindex_parole'  => 250,
		'testo_affiliati' => 'Letteratu.it partecipa al Programma Affiliazione Amazon EU: se acquisti dai link di questa pagina riceviamo una piccola commissione, senza costi aggiuntivi per te.',
		'pagina_test'     => 0,
	);
	$opz = wp_parse_args( (array) get_option( 'ltu_cls_impostazioni', array() ), $default );
	return isset( $opz[ $chiave ] ) ? $opz[ $chiave ] : null;
}

register_activation_hook( __FILE__, 'ltu_cls_attiva' );
function ltu_cls_attiva() {
	LTU_CLS_Esiti::crea_tabella();
	LTU_CLS_Libri::registra();
	LTU_CLS_Libri::importa_csv();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

LTU_CLS_Libri::init();
LTU_CLS_Esiti::init();
LTU_CLS_Frontend::init();
LTU_CLS_Admin::init();
