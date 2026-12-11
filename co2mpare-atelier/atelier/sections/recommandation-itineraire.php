<?php defined( 'ABSPATH' ) || exit; ?>
<p data-champ="route"><?php echo esc_html( $libelle_atelier( 't1', 'Chargement du trajet…' ) ); ?></p>
	<p data-champ="resume"></p>
	<div class="co2-reco" data-reco hidden></div>
	<div class="co2-actions co2-actions-colonne">
		<button type="button" class="co2-bouton co2-bouton-clair" data-action="modifier-trajet"><?php echo esc_html( $libelle_atelier( 't2', 'Modifier mon trajet' ) ); ?></button>
		<button type="button" class="co2-bouton co2-bouton-vert" data-action="enregistrer-favori"><?php echo esc_html( $libelle_atelier( 't3', 'Enregistrer' ) ); ?></button>
	</div>