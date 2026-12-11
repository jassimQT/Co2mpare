<?php defined( 'ABSPATH' ) || exit; ?>
<p data-champ="route"><?php echo esc_html( $libelle_atelier( 't1', 'Chargement du trajet…' ) ); ?></p>
	<div class="co2-etiquettes">
		<label class="co2-etiquette co2-etiquette-heure"><?php echo esc_html( $libelle_atelier( 't2', 'Partir à' ) ); ?> <input type="time" data-heure value="08:15" aria-label="<?php echo esc_attr( $libelle_atelier( 't3', 'Heure de départ' ) ); ?>"></label>
		<span class="co2-etiquette"><?php echo esc_html( $libelle_atelier( 't4', 'Aller simple' ) ); ?></span>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" data-action="modifier-trajet-accueil"><?php echo esc_html( $libelle_atelier( 't5', 'Modifier le trajet' ) ); ?></button>
	</div>