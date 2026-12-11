<?php defined( 'ABSPATH' ) || exit; ?>
<dialog class="co2-dialogue" data-dialogue="trajet" aria-labelledby="co2-titre-modifier">
	<div class="co2-dialogue-tete">
		<h2 id="co2-titre-modifier"><?php echo esc_html( $libelle_atelier( 't1', 'Modifier mon trajet' ) ); ?></h2>
		<button type="button" class="co2-icone-bouton" data-fermer aria-label="<?php echo esc_attr( $libelle_atelier( 't2', 'Fermer' ) ); ?>"><?php echo co2mpare_icone( 'fermer' ); // phpcs:ignore ?></button>
	</div>
	<?php echo co2mpare_formulaire_trajet( true, $valeurs ); // phpcs:ignore ?>
</dialog>