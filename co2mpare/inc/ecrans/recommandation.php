<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<section class="co2-panneau co2-verre-clair co2-panneau-reco">
	<h1>Compare tes trajets</h1>
	<p data-champ="route">Chargement du trajet…</p>
	<p data-champ="resume"></p>
	<div class="co2-reco" data-reco hidden></div>
	<div class="co2-actions co2-actions-colonne">
		<button type="button" class="co2-bouton co2-bouton-clair" data-action="modifier-trajet">Modifier mon trajet</button>
		<button type="button" class="co2-bouton co2-bouton-vert" data-action="enregistrer-favori">Enregistrer</button>
	</div>
</section>

<div class="co2-controles-carte" data-controles-carte>
	<button type="button" data-zoom="+" aria-label="Zoomer"><?php echo co2mpare_icone( 'plus' ); // phpcs:ignore ?></button>
	<button type="button" data-zoom="-" aria-label="Dézoomer"><?php echo co2mpare_icone( 'moins' ); // phpcs:ignore ?></button>
	<button type="button" data-localiser aria-label="Me localiser"><?php echo co2mpare_icone( 'cible' ); // phpcs:ignore ?></button>
</div>

<section class="co2-cartes-modes" data-cartes-modes aria-live="polite">
	<?php foreach ( array( 'Voiture', 'Vélo', 'Transport public' ) as $titre ) : ?>
		<div class="co2-carte-mode co2-verre-clair co2-chargement"><h2><?php echo esc_html( $titre ); ?></h2><dl><div><dt>Temps</dt><dd>…</dd></div><div><dt>Coût</dt><dd>…</dd></div><div><dt>CO₂</dt><dd>…</dd></div></dl></div>
	<?php endforeach; ?>
</section>

<dialog class="co2-dialogue" data-dialogue="trajet" aria-labelledby="co2-titre-modifier">
	<div class="co2-dialogue-tete">
		<h2 id="co2-titre-modifier">Modifier mon trajet</h2>
		<button type="button" class="co2-icone-bouton" data-fermer aria-label="Fermer"><?php echo co2mpare_icone( 'fermer' ); // phpcs:ignore ?></button>
	</div>
	<?php echo co2mpare_formulaire_trajet( true ); // phpcs:ignore ?>
</dialog>
