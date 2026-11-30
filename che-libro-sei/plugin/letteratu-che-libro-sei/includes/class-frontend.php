<?php
/**
 * Shortcode, risorse, scheda del singolo libro e SEO.
 *
 *   [che_libro_sei]                      il test completo
 *   [classifica_libri limite="10" giorni="0" profili="si"]
 *                                        la classifica (giorni: 0 = sempre, oppure 7, 30, 365)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LTU_CLS_Frontend {

	private static $dati_stampati = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'registra_risorse' ) );
		add_shortcode( 'che_libro_sei', array( __CLASS__, 'sc_test' ) );
		add_shortcode( 'classifica_libri', array( __CLASS__, 'sc_classifica' ) );
		add_filter( 'the_content', array( __CLASS__, 'scheda_libro' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_action( 'wp_head', array( __CLASS__, 'json_ld' ) );
	}

	public static function registra_risorse() {
		wp_register_style( 'ltu-cls', LTU_CLS_URL . 'assets/che-libro-sei.css', array(), LTU_CLS_VERSION );
		wp_register_script( 'ltu-cls', LTU_CLS_URL . 'assets/che-libro-sei.js', array(), LTU_CLS_VERSION, true );
		if ( is_singular( LTU_CLS_Libri::CPT ) || is_post_type_archive( LTU_CLS_Libri::CPT ) ) {
			wp_enqueue_style( 'ltu-cls' );
		}
	}

	/** I dati del test vengono stampati una sola volta per pagina, anche con più shortcode. */
	private static function carica( $con_catalogo ) {
		wp_enqueue_style( 'ltu-cls' );
		wp_enqueue_script( 'ltu-cls' );
		if ( self::$dati_stampati ) {
			return;
		}
		self::$dati_stampati = true;
		$pagina_test         = (int) ltu_cls_opzione( 'pagina_test' );
		$dati                = array(
			'rest'       => esc_url_raw( rest_url( LTU_CLS_Esiti::NS ) ),
			'assi'       => ltu_cls_json( 'assi' ),
			'profili'    => ltu_cls_json( 'profili' ),
			'domande'    => ltu_cls_json( 'domande' ),
			'libri'      => $con_catalogo ? LTU_CLS_Libri::catalogo() : array(),
			'paginaTest' => $pagina_test ? get_permalink( $pagina_test ) : '',
			'sito'       => get_bloginfo( 'name' ),
		);
		wp_add_inline_script( 'ltu-cls', 'window.LTU_CLS = ' . wp_json_encode( $dati ) . ';', 'before' );
	}

	public static function sc_test( $atts ) {
		self::carica( true );
		ob_start();
		?>
		<div class="ltu-cls" data-ltu-test>
			<div class="ltu-slip" data-ltu-slip aria-live="polite">
				<noscript><p>Per fare il test serve JavaScript attivo nel browser.</p></noscript>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function sc_classifica( $atts ) {
		$a = shortcode_atts( array( 'limite' => 10, 'giorni' => 0, 'profili' => 'si', 'titolo' => '' ), $atts, 'classifica_libri' );
		self::carica( false );
		$limite  = max( 1, min( 50, (int) $a['limite'] ) );
		$giorni  = (int) $a['giorni'];
		$profili = 'no' !== $a['profili'];
		// Prima stampa lato server (utile per SEO e senza JavaScript), poi il JS la aggiorna dall'endpoint
		// così i numeri restano freschi anche quando la pagina è servita dalla cache.
		$dati = LTU_CLS_Esiti::classifica( $giorni );
		ob_start();
		?>
		<div class="ltu-cls ltu-board<?php echo $profili ? '' : ' ltu-board--solo'; ?>" data-ltu-classifica data-limite="<?php echo esc_attr( $limite ); ?>" data-giorni="<?php echo esc_attr( $giorni ); ?>">
			<?php if ( $a['titolo'] ) : ?>
				<div class="ltu-sez"><h2><?php echo esc_html( $a['titolo'] ); ?></h2></div>
			<?php endif; ?>
			<div class="ltu-board__grid">
				<div data-ltu-rank><?php echo self::html_classifica( array_slice( $dati['libri'], 0, $limite ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php if ( $profili ) : ?>
				<aside class="ltu-board__side">
					<div class="ltu-total"><b data-ltu-totale><?php echo (int) $dati['totale']; ?></b>test completati</div>
					<h4>Profili più frequenti</h4>
					<ul class="ltu-plist" data-ltu-profili>
						<?php if ( empty( $dati['profili'] ) ) : ?>
							<li><span>Ancora nessun profilo</span><span>0</span></li>
						<?php else : foreach ( $dati['profili'] as $p ) : ?>
							<li><span><?php echo esc_html( $p['nome'] ); ?></span><span><?php echo (int) $p['n']; ?></span></li>
						<?php endforeach; endif; ?>
					</ul>
				</aside>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function html_classifica( $libri ) {
		if ( empty( $libri ) ) {
			return '<div class="ltu-empty"><strong>La classifica parte dal tuo test</strong>Completa le quattordici domande: il libro che ti esce sarà il primo in lista.</div>';
		}
		$max = max( 1, (int) $libri[0]['n'] );
		$out = '<ol class="ltu-rank">';
		foreach ( $libri as $i => $l ) {
			$out .= sprintf(
				'<li><span class="ltu-rank__n">%1$d</span>%2$s<div class="ltu-rank__meta"><a class="ltu-rank__t" href="%3$s">%4$s</a><span class="ltu-note">%5$s · <a href="%6$s" target="_blank" rel="sponsored noopener">Amazon</a></span><div class="ltu-bar"><i style="width:%7$d%%"></i></div></div><span class="ltu-rank__c">%8$d</span></li>',
				$i + 1,
				self::copertina( $l, true ),
				esc_url( $l['url'] ),
				esc_html( $l['t'] ),
				esc_html( $l['a'] ),
				esc_url( $l['amazon'] ),
				(int) round( 100 * $l['n'] / $max ),
				(int) $l['n']
			);
		}
		return $out . '</ol>';
	}

	/** Copertina vera se c'è l'immagine in evidenza, altrimenti una copertina tipografica. */
	public static function copertina( $l, $piccola = false ) {
		if ( ! empty( $l['copertina'] ) ) {
			return sprintf( '<img class="ltu-cover%s" src="%s" alt="" loading="lazy">', $piccola ? ' ltu-cover--sm' : '', esc_url( $l['copertina'] ) );
		}
		$h = 0;
		foreach ( str_split( $l['id'] ) as $c ) {
			$h = ( $h * 31 + ord( $c ) ) % 360;
		}
		return sprintf(
			'<div class="ltu-cover%1$s" style="background:linear-gradient(160deg,hsl(%2$d 45%% 42%%),hsl(%3$d 50%% 32%%))" aria-hidden="true"><span class="ltu-cover__t">%4$s</span><span class="ltu-cover__a">%5$s</span></div>',
			$piccola ? ' ltu-cover--sm' : '',
			$h,
			( $h + 30 ) % 360,
			esc_html( $l['t'] ),
			esc_html( $l['a'] )
		);
	}

	/** Aggiunge alla scheda del libro il box con autore, motivo, Amazon e invito al test. */
	public static function scheda_libro( $content ) {
		if ( ! is_singular( LTU_CLS_Libri::CPT ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$d      = LTU_CLS_Libri::dati( get_post() );
		$volte  = LTU_CLS_Esiti::conta_libro( $d['id'] );
		$test   = (int) ltu_cls_opzione( 'pagina_test' );
		ob_start();
		?>
		<div class="ltu-cls ltu-scheda">
			<?php echo self::copertina( $d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div>
				<div class="ltu-k">Dal test «Che libro sei»</div>
				<p class="ltu-scheda__a"><?php echo esc_html( $d['a'] ); ?></p>
				<p class="ltu-scheda__h"><?php echo esc_html( $d['h'] ); ?></p>
				<?php if ( $volte > 0 ) : ?>
					<p class="ltu-note">Consigliato <?php echo (int) $volte; ?> <?php echo 1 === $volte ? 'volta' : 'volte'; ?> dal test.</p>
				<?php endif; ?>
				<div class="ltu-actions">
					<a class="ltu-btn ltu-btn--acc" href="<?php echo esc_url( $d['amazon'] ); ?>" target="_blank" rel="sponsored noopener">Vedi su Amazon</a>
					<?php if ( $test ) : ?>
						<a class="ltu-btn ltu-btn--ghost" href="<?php echo esc_url( get_permalink( $test ) ); ?>">Scopri il tuo libro</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
		$box = ob_get_clean();
		// Un div e non un paragrafo: così il capolettera del tema non lo prende quando la scheda è ancora vuota.
		$nota = '<div class="ltu-cls"><div class="ltu-note ltu-affiliati">' . esc_html( ltu_cls_opzione( 'testo_affiliati' ) ) . '</div></div>';
		return $box . $content . $nota;
	}

	/** Le schede ancora troppo corte restano fuori dall'indice finché la redazione non le scrive. */
	public static function robots( $robots ) {
		if ( is_singular( LTU_CLS_Libri::CPT ) ) {
			$min    = (int) ltu_cls_opzione( 'noindex_parole' );
			$testo  = trim( wp_strip_all_tags( get_post_field( 'post_content', get_queried_object_id() ) ) );
			$parole = '' === $testo ? 0 : count( preg_split( '/\s+/u', $testo ) );
			if ( $min > 0 && $parole < $min ) {
				$robots['noindex'] = true;
				$robots['follow']  = true;
			}
		}
		return $robots;
	}

	public static function json_ld() {
		if ( ! is_singular( LTU_CLS_Libri::CPT ) ) {
			return;
		}
		$d    = LTU_CLS_Libri::dati( get_queried_object() );
		$data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Book',
			'name'        => $d['t'],
			'author'      => array( '@type' => 'Person', 'name' => $d['a'] ),
			'description' => $d['h'],
			'url'         => $d['url'],
		);
		if ( $d['copertina'] ) {
			$data['image'] = $d['copertina'];
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	}
}
