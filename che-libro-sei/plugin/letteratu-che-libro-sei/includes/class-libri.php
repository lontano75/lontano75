<?php
/**
 * Tipo di contenuto "Libro": scheda pubblica, punteggi sugli 8 assi, ASIN Amazon.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LTU_CLS_Libri {

	const CPT = 'ltu_libro';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'registra' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'salva_meta' ), 10, 2 );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'colonne' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'colonna' ), 10, 2 );
	}

	public static function registra() {
		register_post_type(
			self::CPT,
			array(
				'labels'       => array(
					'name'          => 'Libri del test',
					'singular_name' => 'Libro',
					'add_new_item'  => 'Aggiungi libro',
					'edit_item'     => 'Modifica libro',
					'all_items'     => 'Tutti i libri',
					'menu_name'     => 'Che libro sei',
				),
				'public'       => true,
				'has_archive'  => 'libri-consigliati',
				'rewrite'      => array( 'slug' => 'libri-consigliati', 'with_front' => false ),
				'menu_icon'    => 'dashicons-book-alt',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
				'show_in_rest' => true,
			)
		);

		$meta = array( 'ltu_autore' => 'string', 'ltu_asin' => 'string', 'ltu_perche' => 'string' );
		foreach ( ltu_cls_assi() as $asse ) {
			$meta[ 'ltu_' . $asse ] = 'integer';
		}
		foreach ( $meta as $chiave => $tipo ) {
			register_post_meta(
				self::CPT,
				$chiave,
				array(
					'type'          => $tipo,
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}

	/** Importa data/libri.csv. Salta i libri il cui slug esiste già, quindi si può rilanciare senza duplicati. */
	public static function importa_csv() {
		$file = LTU_CLS_DIR . 'data/libri.csv';
		if ( ! file_exists( $file ) ) {
			return 0;
		}
		$h = fopen( $file, 'r' );
		if ( ! $h ) {
			return 0;
		}
		$intestazione = fgetcsv( $h );
		$creati       = 0;
		while ( ( $riga = fgetcsv( $h ) ) !== false ) {
			if ( count( $riga ) !== count( $intestazione ) ) {
				continue;
			}
			$r = array_combine( $intestazione, $riga );
			if ( get_page_by_path( $r['slug'], OBJECT, self::CPT ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => self::CPT,
					'post_status'  => 'publish',
					'post_title'   => $r['titolo'],
					'post_name'    => $r['slug'],
					'post_excerpt' => $r['perche'],
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, 'ltu_autore', $r['autore'] );
			update_post_meta( $id, 'ltu_perche', $r['perche'] );
			update_post_meta( $id, 'ltu_asin', $r['asin'] );
			foreach ( ltu_cls_assi() as $asse ) {
				update_post_meta( $id, 'ltu_' . $asse, max( 0, min( 4, (int) $r[ $asse ] ) ) );
			}
			$creati++;
		}
		fclose( $h );
		delete_transient( 'ltu_cls_catalogo' );
		return $creati;
	}

	/** Catalogo compatto per il JavaScript del test, in cache finché un libro non cambia. */
	public static function catalogo() {
		$cache = get_transient( 'ltu_cls_catalogo' );
		if ( is_array( $cache ) ) {
			return $cache;
		}
		$libri = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$out = array();
		foreach ( $libri as $p ) {
			$out[] = self::dati( $p );
		}
		set_transient( 'ltu_cls_catalogo', $out, DAY_IN_SECONDS );
		return $out;
	}

	/** Dati pubblici di un libro. */
	public static function dati( $p ) {
		$v = array();
		foreach ( ltu_cls_assi() as $asse ) {
			$v[] = (int) get_post_meta( $p->ID, 'ltu_' . $asse, true );
		}
		$perche = get_post_meta( $p->ID, 'ltu_perche', true );
		return array(
			'id'          => $p->post_name,
			't'           => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'a'           => (string) get_post_meta( $p->ID, 'ltu_autore', true ),
			'v'           => $v,
			'h'           => $perche ? $perche : wp_strip_all_tags( $p->post_excerpt ),
			'url'         => get_permalink( $p ),
			'amazon'      => self::link_amazon( $p ),
			'copertina'   => get_the_post_thumbnail_url( $p, 'medium' ) ? get_the_post_thumbnail_url( $p, 'medium' ) : '',
		);
	}

	/** Link diretto se c'è l'ASIN, altrimenti ricerca su Amazon.it. */
	public static function link_amazon( $p ) {
		$tag  = ltu_cls_opzione( 'amazon_tag' );
		$asin = preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) get_post_meta( $p->ID, 'ltu_asin', true ) ) );
		if ( $asin ) {
			$url = 'https://www.amazon.it/dp/' . $asin;
		} else {
			$q   = get_the_title( $p ) . ' ' . get_post_meta( $p->ID, 'ltu_autore', true );
			$url = 'https://www.amazon.it/s?k=' . rawurlencode( html_entity_decode( $q, ENT_QUOTES, 'UTF-8' ) ) . '&i=stripbooks';
		}
		return $tag ? add_query_arg( 'tag', rawurlencode( $tag ), $url ) : $url;
	}

	public static function meta_box() {
		add_meta_box( 'ltu_cls_scheda', 'Dati per il test', array( __CLASS__, 'render_meta_box' ), self::CPT, 'normal', 'high' );
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'ltu_cls_salva', 'ltu_cls_nonce' );
		$assi = ltu_cls_json( 'assi' );
		?>
		<p>
			<label for="ltu_autore"><strong>Autore</strong></label><br>
			<input type="text" class="widefat" id="ltu_autore" name="ltu_autore" value="<?php echo esc_attr( get_post_meta( $post->ID, 'ltu_autore', true ) ); ?>">
		</p>
		<p>
			<label for="ltu_perche"><strong>Perché leggerlo</strong> (una frase, compare nel risultato del test)</label><br>
			<textarea class="widefat" rows="2" id="ltu_perche" name="ltu_perche"><?php echo esc_textarea( get_post_meta( $post->ID, 'ltu_perche', true ) ); ?></textarea>
		</p>
		<p>
			<label for="ltu_asin"><strong>ASIN Amazon</strong> (es. 8845292614; se vuoto il link porta a una ricerca)</label><br>
			<input type="text" id="ltu_asin" name="ltu_asin" value="<?php echo esc_attr( get_post_meta( $post->ID, 'ltu_asin', true ) ); ?>">
		</p>
		<p><strong>Punteggi da 0 a 4</strong></p>
		<table class="form-table" role="presentation"><tbody>
		<?php foreach ( $assi as $a ) : $k = 'ltu_' . $a['chiave']; ?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $a['nome'] ); ?></label></th>
				<td>
					<?php echo esc_html( $a['min'] ); ?>
					<input type="range" min="0" max="4" step="1" id="<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( (int) get_post_meta( $post->ID, $k, true ) ); ?>" oninput="this.nextElementSibling.nextElementSibling.textContent=this.value">
					<?php echo esc_html( $a['max'] ); ?>
					<strong><?php echo (int) get_post_meta( $post->ID, $k, true ); ?></strong>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php
	}

	public static function salva_meta( $post_id, $post ) {
		if ( ! isset( $_POST['ltu_cls_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ltu_cls_nonce'] ), 'ltu_cls_salva' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		foreach ( array( 'ltu_autore', 'ltu_asin' ) as $k ) {
			if ( isset( $_POST[ $k ] ) ) {
				update_post_meta( $post_id, $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) );
			}
		}
		if ( isset( $_POST['ltu_perche'] ) ) {
			update_post_meta( $post_id, 'ltu_perche', sanitize_textarea_field( wp_unslash( $_POST['ltu_perche'] ) ) );
		}
		foreach ( ltu_cls_assi() as $asse ) {
			$k = 'ltu_' . $asse;
			if ( isset( $_POST[ $k ] ) ) {
				update_post_meta( $post_id, $k, max( 0, min( 4, (int) $_POST[ $k ] ) ) );
			}
		}
		delete_transient( 'ltu_cls_catalogo' );
		delete_transient( 'ltu_cls_classifica_0' );
	}

	public static function colonne( $c ) {
		$c['ltu_autore'] = 'Autore';
		$c['ltu_asin']   = 'ASIN';
		$c['ltu_esiti']  = 'Volte consigliato';
		return $c;
	}

	public static function colonna( $col, $post_id ) {
		if ( 'ltu_autore' === $col || 'ltu_asin' === $col ) {
			$v = get_post_meta( $post_id, $col, true );
			echo $v ? esc_html( $v ) : '<span style="color:#b32d2e">mancante</span>';
		} elseif ( 'ltu_esiti' === $col ) {
			echo (int) LTU_CLS_Esiti::conta_libro( get_post_field( 'post_name', $post_id ) );
		}
	}
}
