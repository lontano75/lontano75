<?php
/**
 * Esiti dei test: tabella dedicata ed endpoint REST.
 * Non salva dati personali: solo libro, profilo e data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LTU_CLS_Esiti {

	const NS = 'ltu/v1';

	public static function tabella() {
		global $wpdb;
		return $wpdb->prefix . 'ltu_esiti';
	}

	public static function crea_tabella() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t       = self::tabella();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE $t (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				libro varchar(200) NOT NULL,
				profilo varchar(40) NOT NULL,
				creato datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY libro (libro),
				KEY creato (creato)
			) $charset;"
		);
		update_option( 'ltu_cls_db', LTU_CLS_VERSION );
	}

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'rotte' ) );
	}

	public static function rotte() {
		register_rest_route(
			self::NS,
			'/esito',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'salva' ),
				// Endpoint pubblico: i visitatori non sono loggati e le pagine possono essere in cache,
				// quindi niente nonce. La protezione è la validazione + un limite per IP.
				'permission_callback' => '__return_true',
				'args'                => array(
					'libro'   => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_title' ),
					'profilo' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/classifica',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'classifica_rest' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'limite' => array( 'type' => 'integer', 'default' => 10, 'minimum' => 1, 'maximum' => 50 ),
					'giorni' => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0, 'maximum' => 3650 ),
				),
			)
		);
	}

	public static function salva( WP_REST_Request $req ) {
		global $wpdb;
		$libro   = $req->get_param( 'libro' );
		$profilo = $req->get_param( 'profilo' );

		$profili_validi = wp_list_pluck( ltu_cls_json( 'profili' ), 'chiave' );
		$post           = get_page_by_path( $libro, OBJECT, LTU_CLS_Libri::CPT );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $profilo, $profili_validi, true ) ) {
			return new WP_Error( 'ltu_cls_dati', 'Libro o profilo non validi.', array( 'status' => 400 ) );
		}

		// Massimo 20 esiti all'ora per IP. L'IP non viene salvato: serve solo come chiave
		// di un transient che scade da solo, ed è passato per un hash con il salt del sito.
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$chiave = 'ltu_cls_ip_' . substr( wp_hash( $ip ), 0, 20 );
		$n      = (int) get_transient( $chiave );
		if ( $n >= 20 ) {
			return new WP_Error( 'ltu_cls_limite', 'Troppi test in poco tempo, riprova più tardi.', array( 'status' => 429 ) );
		}
		set_transient( $chiave, $n + 1, HOUR_IN_SECONDS );

		$wpdb->insert(
			self::tabella(),
			array( 'libro' => $libro, 'profilo' => $profilo, 'creato' => current_time( 'mysql', true ) ),
			array( '%s', '%s', '%s' )
		);
		self::svuota_cache();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function svuota_cache() {
		foreach ( array( 0, 7, 30, 365 ) as $g ) {
			delete_transient( 'ltu_cls_classifica_' . $g );
		}
	}

	public static function classifica_rest( WP_REST_Request $req ) {
		$dati           = self::classifica( (int) $req->get_param( 'giorni' ) );
		$dati['libri']  = array_slice( $dati['libri'], 0, (int) $req->get_param( 'limite' ) );
		$res            = rest_ensure_response( $dati );
		$res->header( 'Cache-Control', 'public, max-age=60' );
		return $res;
	}

	/** Conteggi aggregati, in cache per 5 minuti (svuotata a ogni nuovo esito). */
	public static function classifica( $giorni = 0 ) {
		global $wpdb;
		$giorni = in_array( $giorni, array( 0, 7, 30, 365 ), true ) ? $giorni : 0;
		$cache  = get_transient( 'ltu_cls_classifica_' . $giorni );
		if ( is_array( $cache ) ) {
			return $cache;
		}
		$t     = self::tabella();
		$where = $giorni ? $wpdb->prepare( 'WHERE creato >= %s', gmdate( 'Y-m-d H:i:s', time() - $giorni * DAY_IN_SECONDS ) ) : '';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $t e $where sono costruiti sopra.
		$righe   = $wpdb->get_results( "SELECT libro, COUNT(*) AS n FROM $t $where GROUP BY libro ORDER BY n DESC LIMIT 50" );
		$profili = $wpdb->get_results( "SELECT profilo, COUNT(*) AS n FROM $t $where GROUP BY profilo ORDER BY n DESC" );
		$totale  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t $where" );
		// phpcs:enable

		$nomi = array();
		foreach ( ltu_cls_json( 'profili' ) as $p ) {
			$nomi[ $p['chiave'] ] = $p['nome'];
		}

		$libri = array();
		foreach ( (array) $righe as $r ) {
			$post = get_page_by_path( $r->libro, OBJECT, LTU_CLS_Libri::CPT );
			if ( ! $post || 'publish' !== $post->post_status ) {
				continue;
			}
			$d          = LTU_CLS_Libri::dati( $post );
			$libri[]    = array(
				'id'        => $d['id'],
				't'         => $d['t'],
				'a'         => $d['a'],
				'url'       => $d['url'],
				'amazon'    => $d['amazon'],
				'copertina' => $d['copertina'],
				'n'         => (int) $r->n,
			);
		}
		$out_profili = array();
		foreach ( (array) $profili as $p ) {
			if ( isset( $nomi[ $p->profilo ] ) ) {
				$out_profili[] = array( 'chiave' => $p->profilo, 'nome' => $nomi[ $p->profilo ], 'n' => (int) $p->n );
			}
		}
		$out = array( 'totale' => $totale, 'libri' => $libri, 'profili' => $out_profili );
		set_transient( 'ltu_cls_classifica_' . $giorni, $out, 5 * MINUTE_IN_SECONDS );
		return $out;
	}

	public static function conta_libro( $slug ) {
		global $wpdb;
		$t = self::tabella();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE libro = %s", $slug ) );
	}
}
