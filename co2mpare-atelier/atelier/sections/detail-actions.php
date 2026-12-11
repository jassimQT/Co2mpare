<?php defined( 'ABSPATH' ) || exit; ?>
<div class="co2-actions co2-actions-fin">
	<a class="co2-bouton" href="<?php echo esc_url( co2mpare_url( 'pour-moi/carte' ) ); ?>" data-lien-carte>Voir sur la carte</a>
	<button type="button" class="co2-bouton co2-bouton-plein" data-action="enregistrer-trajet"><?php echo esc_html( $libelle_atelier( 't1', 'Enregistrer ce trajet' ) ); ?></button>
</div>