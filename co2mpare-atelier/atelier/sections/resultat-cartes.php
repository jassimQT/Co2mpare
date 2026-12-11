<?php defined( 'ABSPATH' ) || exit; ?>
<section class="co2-grille-resultats" data-resultats aria-live="polite">
	<?php for ( $i = 0; $i < 4; $i++ ) : ?>
		<article class="co2-carte-resultat co2-verre co2-chargement"><div class="co2-squelette"></div><div class="co2-squelette"></div><div class="co2-squelette"></div></article>
	<?php endfor; ?>
</section>
<p class="co2-sources" data-sources></p>