<?php defined( 'ABSPATH' ) || exit; ?>
<h1 data-champ="titre-option"><?php echo esc_html( $libelle_atelier( 't1', 'Détail de l’itinéraire' ) ); ?></h1>
	<p data-champ="route"><?php echo esc_html( $libelle_atelier( 't2', 'Chargement du trajet…' ) ); ?></p>
	<div class="co2-etiquettes" role="tablist" aria-label="<?php echo esc_attr( $libelle_atelier( 't3', 'Mode affiché' ) ); ?>" data-choix-option>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="transports"><?php echo esc_html( $libelle_atelier( 't4', 'Transports' ) ); ?></button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="velo"><?php echo esc_html( $libelle_atelier( 't5', 'Vélo' ) ); ?></button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="combine"><?php echo esc_html( $libelle_atelier( 't6', 'Combiné' ) ); ?></button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="voiture"><?php echo esc_html( $libelle_atelier( 't7', 'Voiture' ) ); ?></button>
	</div>