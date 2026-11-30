<?php
/**
 * Template Name: Che libro sei
 *
 * ESEMPIO da copiare nel child theme "letteratu-child" (facoltativo).
 * Impagina la pagina del test con le classi già presenti nel tema
 * (.w, .apre, .sez, .ad...). La logica resta nel plugin: se il tema cambia,
 * basta una pagina normale con gli shortcode e il test continua a funzionare.
 *
 * Uso: in WordPress, Pagine → la pagina del test → Attributi pagina → Template "Che libro sei".
 * Il titolo della pagina diventa l'H1, l'estratto il sommario, il contenuto la sezione sul metodo.
 */

get_header();
?>
<style>
	/* L'apertura del tema dà più spazio alla prima colonna (1.9fr / 1fr): qui serve il contrario,
	   perché il test ha bisogno di larghezza. Sotto i 1080px il tema passa già a una colonna. */
	@media (min-width:1081px){ .che-libro-sei .apre .g{grid-template-columns:minmax(0,1fr) minmax(0,1.2fr)} }
</style>
<?php
while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="che-libro-sei">

		<section class="apre">
			<div class="w g">
				<div>
					<div class="k">Test di lettura</div>
					<h1><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="som"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
				<div>
					<?php echo do_shortcode( '[che_libro_sei]' ); ?>
				</div>
			</div>
		</section>

		<div class="fascia-ad">
			<div class="ad ad-lb">Pubblicità<small>970×120</small></div>
		</div>

		<section class="storie">
			<div class="w">
				<?php echo do_shortcode( '[classifica_libri titolo="I libri usciti più spesso" limite="10"]' ); ?>
			</div>
		</section>

		<section>
			<div class="w">
				<div class="sez"><h2>Come scegliamo il tuo libro</h2></div>
				<div class="testo">
					<?php the_content(); ?>
				</div>
			</div>
		</section>

	</main>
	<?php
endwhile;

get_footer();
