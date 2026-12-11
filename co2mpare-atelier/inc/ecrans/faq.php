<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$questions = array(
	'Comment le temps de trajet est-il calculé ?' => 'Les temps en voiture et à vélo viennent d’un calcul d’itinéraire sur les données OpenStreetMap. Pour la voiture, nous ajoutons le temps de recherche d’une place et un ralentissement aux heures de pointe. Pour les transports en commun, nous utilisons les horaires réels de la STIB, de la SNCB, du TEC et de De Lijn, à l’heure de départ que tu choisis.',
	'D’où viennent les chiffres de CO₂ ?' => 'Nous utilisons les facteurs d’émission de l’ADEME (Impact CO₂) : grammes de CO₂ par kilomètre et par passager, pour chaque mode (voiture thermique, métro, tram, bus, train). Le CO₂ « évité » d’un trajet est la différence entre la voiture et le mode que tu as choisi.',
	'Les prix sont-ils exacts ?' => 'Ce sont des estimations : consommation moyenne d’une voiture essence, prix du carburant, usure et stationnement, et prix d’un ticket à l’unité. Les tarifs changent souvent ; vérifie-les sur les sites officiels avant de décider.',
	'Comment fonctionne la recommandation ?' => 'Dans « Mes questions », tu réponds à huit questions (distance, priorités, accès à un vélo, contraintes…). Un arbre de décision attribue un score à chaque mode et te propose celui qui te correspond le mieux, avec la raison principale.',
	'Pourquoi créer un compte ?' => 'Le compte te permet d’enregistrer tes trajets, de suivre ton bilan CO₂ et ton argent économisé, et de te comparer à la moyenne de la communauté.',
	'Comment supprimer un trajet ou mon compte ?' => 'Dans « Mon suivi › Mes trajets », chaque carte a un bouton de suppression. Pour supprimer ton compte, contacte le responsable du site (voir Mentions légales).',
	'Le site fonctionne-t-il hors de Bruxelles ?' => 'Oui, partout en Belgique : la recherche d’adresses et les horaires couvrent tout le pays. Les stations Villo! ne concernent que la Région de Bruxelles-Capitale.',
);
?>
<article class="co2-verre co2-texte">
	<h1>Questions fréquentes</h1>
	<div class="co2-accordeon">
		<?php foreach ( $questions as $q => $r ) : ?>
			<details><summary><?php echo esc_html( $q ); ?></summary><p><?php echo esc_html( $r ); ?></p></details>
		<?php endforeach; ?>
	</div>
</article>
