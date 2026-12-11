<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$calques = array(
	'pistes'   => array( 'Pistes cyclables', '#1aa37a', true, '' ),
	'rail'     => array( 'Métro, tram, train', '#c2187a', true, '' ),
	'trafic'   => array( 'Trafic dense', '#e04b4b', false, co2mpare_reglage( 'tomtom_cle' ) ? '' : 'Ajoute une clé TomTom dans Réglages › cO²mpare pour afficher le trafic en temps réel.' ),
	'villo'    => array( 'Stations Villo!', '#e2001a', true, '' ),
	'parkings' => array( 'Parkings P+R', '#1f6fd1', false, '' ),
	'arrets'   => array( 'Arrêts clés', '#143e37', true, '' ),
);
?>
<section class="co2-panneau co2-verre-clair co2-panneau-carte">
	<h1>Itinéraire alternatif</h1>
	<p data-champ="route">Chargement du trajet…</p>
	<div class="co2-choix-option" role="tablist" aria-label="Itinéraire affiché" data-choix-option>
		<button type="button" role="tab" data-option="velo" aria-selected="false"><strong>Vélo</strong><span>…</span></button>
		<button type="button" role="tab" data-option="transports" aria-selected="true"><strong>Transports</strong><span>…</span></button>
		<button type="button" role="tab" data-option="combine" aria-selected="false"><strong>Combiné</strong><span>…</span></button>
	</div>
	<fieldset class="co2-calques">
		<legend>Afficher sur la carte</legend>
		<?php foreach ( $calques as $cle => list( $libelle, $couleur, $actif, $desactive ) ) : ?>
			<label class="co2-case"<?php echo $desactive ? ' title="' . esc_attr( $desactive ) . '"' : ''; ?>>
				<input type="checkbox" data-calque="<?php echo esc_attr( $cle ); ?>"<?php checked( $actif && ! $desactive ); ?><?php disabled( (bool) $desactive ); ?>>
				<span class="co2-trait" style="--couleur: <?php echo esc_attr( $couleur ); ?>"></span>
				<?php echo esc_html( $libelle ); ?>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<p class="co2-message-calque" data-message-calque role="status"></p>
	<a class="co2-bouton co2-bouton-fonce co2-bouton-large" href="<?php echo esc_url( co2mpare_url( 'pour-moi/detail' ) ); ?>" data-lien-detail>Voir le détail de l’itinéraire →</a>
</section>

<div class="co2-controles-carte" data-controles-carte>
	<button type="button" data-zoom="+" aria-label="Zoomer"><?php echo co2mpare_icone( 'plus' ); // phpcs:ignore ?></button>
	<button type="button" data-zoom="-" aria-label="Dézoomer"><?php echo co2mpare_icone( 'moins' ); // phpcs:ignore ?></button>
	<button type="button" data-localiser aria-label="Me localiser"><?php echo co2mpare_icone( 'cible' ); // phpcs:ignore ?></button>
</div>
<script>window.CO2MPARE_TOMTOM = <?php echo wp_json_encode( (string) co2mpare_reglage( 'tomtom_cle' ) ); ?>;</script>
