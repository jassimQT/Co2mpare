<?php defined( 'ABSPATH' ) || exit; ?>
<div class="co2-grille-stats co2-grille-compteur" data-compteur>
	<article class="co2-verre co2-bloc co2-bloc-impact">
		<h2><?php echo esc_html( $libelle_atelier( 't1', 'Notre impact collectif' ) ); ?></h2>
		<p><?php echo esc_html( $libelle_atelier( 't2', 'Total de CO₂ évité par les trajets enregistrés' ) ); ?></p>
		<p class="co2-geant"><strong data-champ="kg">…</strong> <span><?php echo esc_html( $libelle_atelier( 't3', 'kg' ) ); ?> <small><?php echo esc_html( $libelle_atelier( 't4', 'de CO₂ évités' ) ); ?></small></span></p>
		<p class="co2-pilule-fonce" data-champ="progression" hidden></p>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-concret">
		<h2><?php echo esc_html( $libelle_atelier( 't5', 'Concrètement, ça représente…' ) ); ?></h2>
		<p class="co2-geant"><strong data-champ="verts">…</strong> <span><?php echo esc_html( $libelle_atelier( 't6', 'trajets' ) ); ?> <small><?php echo esc_html( $libelle_atelier( 't7', 'en voiture évités' ) ); ?></small></span></p>
		<p data-champ="equivalents"><?php echo esc_html( $libelle_atelier( 't8', 'Des économies qui s’accumulent chaque jour.' ) ); ?></p>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-progression">
		<h2><?php echo esc_html( $libelle_atelier( 't9', 'Progression de la communauté' ) ); ?></h2>
		<p><?php echo esc_html( $libelle_atelier( 't10', 'Évolution sur les 6 derniers mois (kg de CO₂ évités)' ) ); ?></p>
		<div class="co2-histogramme" data-histogramme role="img" aria-label="<?php echo esc_attr( $libelle_atelier( 't11', 'Histogramme du CO₂ évité par mois' ) ); ?>"></div>
	</article>
</div>