<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<header class="co2-titre-page">
	<h1>Mes statistiques personnelles</h1>
	<p>Découvre ton impact positif.</p>
</header>
<?php if ( ! is_user_logged_in() ) : ?>
	<?php echo co2mpare_invitation( 'Crée un compte et enregistre tes trajets pour voir ta part du CO₂ évité par la communauté.' ); // phpcs:ignore ?>
<?php else : ?>
<div class="co2-grille-stats co2-grille-deux" data-moi>
	<article class="co2-verre co2-bloc">
		<h2>Ma part</h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="kg">…</strong> <span>kg <small>de CO₂ évités</small></span></p>
		<p>depuis ton inscription</p>
		<p class="co2-petit" data-champ="part"></p>
		<div class="co2-barre"><span data-barre="part"></span></div>
		<div class="co2-mini-chiffres">
			<div class="co2-chiffre-mini"><strong data-champ="km">…</strong><span>en voiture évités (environ)</span></div>
			<div class="co2-chiffre-mini"><strong data-champ="economie">…</strong><span>économisés</span></div>
			<div class="co2-chiffre-mini"><strong data-champ="verts-mois">…</strong><span>trajets verts ce mois</span></div>
		</div>
	</article>
	<article class="co2-verre co2-bloc">
		<h2>Comparaison</h2>
		<p>Ce mois-ci, toi face à la moyenne de la communauté.</p>
		<div class="co2-comparaisons" data-comparaisons></div>
		<p class="co2-encart" data-champ="verdict"></p>
	</article>
</div>
<?php endif; ?>
