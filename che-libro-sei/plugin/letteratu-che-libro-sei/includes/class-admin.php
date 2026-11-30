<?php
/**
 * Pagina "Che libro sei → Impostazioni".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LTU_CLS_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'registra' ) );
		add_action( 'admin_post_ltu_cls_importa', array( __CLASS__, 'importa' ) );
		add_action( 'admin_post_ltu_cls_azzera', array( __CLASS__, 'azzera' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'aggiorna_db' ) );
	}

	/** Ricrea la tabella se il plugin è stato aggiornato senza riattivarlo. */
	public static function aggiorna_db() {
		if ( get_option( 'ltu_cls_db' ) !== LTU_CLS_VERSION ) {
			LTU_CLS_Esiti::crea_tabella();
		}
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . LTU_CLS_Libri::CPT, 'Impostazioni del test', 'Impostazioni', 'manage_options', 'ltu-cls', array( __CLASS__, 'pagina' ) );
	}

	public static function registra() {
		register_setting(
			'ltu_cls',
			'ltu_cls_impostazioni',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $v ) {
					return array(
						'amazon_tag'      => sanitize_text_field( $v['amazon_tag'] ?? '' ),
						'noindex_parole'  => max( 0, (int) ( $v['noindex_parole'] ?? 250 ) ),
						'testo_affiliati' => sanitize_textarea_field( $v['testo_affiliati'] ?? '' ),
						'pagina_test'     => (int) ( $v['pagina_test'] ?? 0 ),
					);
				},
			)
		);
	}

	public static function pagina() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = 'ltu_cls_impostazioni';
		delete_transient( 'ltu_cls_catalogo' );
		?>
		<div class="wrap">
			<h1>Che libro sei · Impostazioni</h1>
			<?php if ( isset( $_GET['ltu_msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['ltu_msg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'ltu_cls' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="ltu_tag">Tag affiliato Amazon</label></th>
						<td><input id="ltu_tag" name="<?php echo esc_attr( $o ); ?>[amazon_tag]" value="<?php echo esc_attr( ltu_cls_opzione( 'amazon_tag' ) ); ?>" placeholder="letteratu-21" class="regular-text"></td>
					</tr>
					<tr>
						<th><label for="ltu_pag">Pagina che contiene il test</label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => $o . '[pagina_test]',
									'id'                => 'ltu_pag',
									'selected'          => (int) ltu_cls_opzione( 'pagina_test' ),
									'show_option_none'  => '— scegli —',
									'option_none_value' => 0,
								)
							);
							?>
							<p class="description">Serve per il bottone «Scopri il tuo libro» nelle schede dei libri.</p>
						</td>
					</tr>
					<tr>
						<th><label for="ltu_noindex">Parole minime per indicizzare una scheda</label></th>
						<td><input id="ltu_noindex" type="number" min="0" name="<?php echo esc_attr( $o ); ?>[noindex_parole]" value="<?php echo esc_attr( ltu_cls_opzione( 'noindex_parole' ) ); ?>" class="small-text">
						<p class="description">Sotto questa soglia la scheda è in noindex. 0 disattiva il controllo.</p></td>
					</tr>
					<tr>
						<th><label for="ltu_aff">Avviso link affiliati</label></th>
						<td><textarea id="ltu_aff" name="<?php echo esc_attr( $o ); ?>[testo_affiliati]" rows="3" class="large-text"><?php echo esc_textarea( ltu_cls_opzione( 'testo_affiliati' ) ); ?></textarea></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2>Dati</h2>
			<p>Test completati finora: <strong><?php echo (int) LTU_CLS_Esiti::classifica( 0 )['totale']; ?></strong></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:12px">
				<input type="hidden" name="action" value="ltu_cls_importa">
				<?php wp_nonce_field( 'ltu_cls_importa' ); ?>
				<?php submit_button( 'Importa i libri mancanti dal CSV', 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block" onsubmit="return confirm('Cancellare tutti i risultati dei test? La classifica ripartirà da zero.');">
				<input type="hidden" name="action" value="ltu_cls_azzera">
				<?php wp_nonce_field( 'ltu_cls_azzera' ); ?>
				<?php submit_button( 'Azzera la classifica', 'delete', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	private static function torna( $msg ) {
		wp_safe_redirect( add_query_arg( array( 'post_type' => LTU_CLS_Libri::CPT, 'page' => 'ltu-cls', 'ltu_msg' => rawurlencode( $msg ) ), admin_url( 'edit.php' ) ) );
		exit;
	}

	public static function importa() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ltu_cls_importa' ) ) {
			wp_die( 'Permesso negato.' );
		}
		$n = LTU_CLS_Libri::importa_csv();
		self::torna( sprintf( 'Importati %d libri nuovi.', $n ) );
	}

	public static function azzera() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ltu_cls_azzera' ) ) {
			wp_die( 'Permesso negato.' );
		}
		$wpdb->query( 'TRUNCATE TABLE ' . LTU_CLS_Esiti::tabella() ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		LTU_CLS_Esiti::svuota_cache();
		self::torna( 'Classifica azzerata.' );
	}
}
