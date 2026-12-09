<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<header class="co2-titre-page">
	<h1>Résultat comparé</h1>
	<p data-champ="route">Chargement du trajet…</p>
	<div class="co2-etiquettes">
		<label class="co2-etiquette co2-etiquette-heure">Partir à <input type="time" data-heure value="08:15" aria-label="Heure de départ"></label>
		<span class="co2-etiquette">Aller simple</span>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" data-action="modifier-trajet-accueil">Modifier le trajet</button>
	</div>
</header>
<section class="co2-grille-resultats" data-resultats aria-live="polite">
	<?php for ( $i = 0; $i < 4; $i++ ) : ?>
		<article class="co2-carte-resultat co2-verre co2-chargement"><div class="co2-squelette"></div><div class="co2-squelette"></div><div class="co2-squelette"></div></article>
	<?php endfor; ?>
</section>
<p class="co2-sources" data-sources></p>
