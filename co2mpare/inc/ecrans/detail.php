<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<header class="co2-titre-page">
	<h1 data-champ="titre-option">Détail de l’itinéraire</h1>
	<p data-champ="route">Chargement du trajet…</p>
	<div class="co2-etiquettes" role="tablist" aria-label="Mode affiché" data-choix-option>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="transports">Transports</button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="velo">Vélo</button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="combine">Combiné</button>
		<button type="button" class="co2-etiquette co2-etiquette-bouton" role="tab" data-option="voiture">Voiture</button>
	</div>
</header>
<div class="co2-detail">
	<ol class="co2-frise" data-etapes aria-live="polite">
		<li class="co2-chargement"><div class="co2-squelette"></div></li>
	</ol>
	<div class="co2-chiffres" data-chiffres>
		<?php for ( $i = 0; $i < 4; $i++ ) : ?><div class="co2-chiffre co2-verre co2-chargement"><div class="co2-squelette"></div></div><?php endfor; ?>
	</div>
</div>
<div class="co2-actions co2-actions-fin">
	<a class="co2-bouton" href="<?php echo esc_url( co2mpare_url( 'pour-moi/carte' ) ); ?>" data-lien-carte>Voir sur la carte</a>
	<button type="button" class="co2-bouton co2-bouton-plein" data-action="enregistrer-trajet">Enregistrer ce trajet</button>
</div>
