<?php defined( 'ABSPATH' ) || exit; ?>
<?php if ( ! is_user_logged_in() ) : ?>
	<?php echo co2mpare_invitation( 'Crée un compte et enregistre tes trajets pour voir ta part du CO₂ évité par la communauté.' ); // phpcs:ignore ?>
<?php else : ?>
<div class="co2-grille-stats co2-grille-deux" data-moi>
	<article class="co2-verre co2-bloc">
		<h2><?php echo esc_html( $libelle_atelier( 't1', 'Ma part' ) ); ?></h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="kg">…</strong> <span><?php echo esc_html( $libelle_atelier( 't2', 'kg' ) ); ?> <small><?php echo esc_html( $libelle_atelier( 't3', 'de CO₂ évités' ) ); ?></small></span></p>
		<p><?php echo esc_html( $libelle_atelier( 't4', 'depuis ton inscription' ) ); ?></p>
		<p class="co2-petit" data-champ="part"></p>
		<div class="co2-barre"><span data-barre="part"></span></div>
		<div class="co2-mini-chiffres">
			<div class="co2-chiffre-mini"><strong data-champ="km">…</strong><span><?php echo esc_html( $libelle_atelier( 't5', 'en voiture évités (environ)' ) ); ?></span></div>
			<div class="co2-chiffre-mini"><strong data-champ="economie">…</strong><span><?php echo esc_html( $libelle_atelier( 't6', 'économisés' ) ); ?></span></div>
			<div class="co2-chiffre-mini"><strong data-champ="verts-mois">…</strong><span><?php echo esc_html( $libelle_atelier( 't7', 'trajets verts ce mois' ) ); ?></span></div>
		</div>
	</article>
	<article class="co2-verre co2-bloc">
		<h2><?php echo esc_html( $libelle_atelier( 't8', 'Comparaison' ) ); ?></h2>
		<p><?php echo esc_html( $libelle_atelier( 't9', 'Ce mois-ci, toi face à la moyenne de la communauté.' ) ); ?></p>
		<div class="co2-comparaisons" data-comparaisons></div>
		<p class="co2-encart" data-champ="verdict"></p>
	</article>
</div>
<?php endif; ?>