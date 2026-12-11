<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<header class="co2-titre-page">
	<h1>Mon bilan CO₂</h1>
	<p>Ce que tes trajets enregistrés ont déjà changé.</p>
</header>
<?php if ( ! is_user_logged_in() ) : ?>
	<?php echo co2mpare_invitation( 'Ton bilan (argent économisé, CO₂ évité, objectif du mois) se calcule à partir des trajets que tu enregistres.' ); // phpcs:ignore ?>
<?php else : ?>
<div class="co2-grille-stats co2-grille-bilan" data-bilan>
	<article class="co2-verre co2-bloc">
		<h2>Sous économisés</h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="economie">…</strong> <span>€</span></p>
		<p data-champ="par-trajet"></p>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-objectif">
		<h2>CO₂ économisé</h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="kg">…</strong> <span>kg</span></p>
		<p data-champ="km"></p>
		<button type="button" class="co2-anneau" data-action="objectif" title="Modifier mon objectif du mois">
			<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50" class="co2-anneau-fond"/><circle cx="60" cy="60" r="50" class="co2-anneau-valeur" data-anneau/></svg>
			<strong data-champ="pourcentage">…</strong>
			<small data-champ="objectif"></small>
		</button>
	</article>
	<article class="co2-verre co2-bloc">
		<h2>Par moyen de transport</h2>
		<div class="co2-barre-modes" data-barre-modes></div>
		<ul class="co2-legende-modes" data-legende-modes></ul>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-evolution">
		<div class="co2-bloc-tete"><h2>Évolution mensuelle</h2><p class="co2-pilule-fonce" data-champ="progression" hidden></p></div>
		<p>CO₂ évité chaque mois</p>
		<div class="co2-histogramme co2-histogramme-bas" data-histogramme role="img" aria-label="CO₂ évité chaque mois"></div>
	</article>
</div>
<dialog class="co2-dialogue" data-dialogue="objectif" aria-labelledby="co2-titre-objectif">
	<form method="dialog" class="co2-formulaire" data-formulaire="objectif">
		<h2 id="co2-titre-objectif">Mon objectif du mois</h2>
		<p>Combien de kg de CO₂ veux-tu éviter ce mois-ci ?</p>
		<label class="co2-champ"><input type="number" name="kg" min="1" max="1000" step="1" required aria-label="Objectif en kg"> <span>kg</span></label>
		<p class="co2-actions"><button class="co2-bouton" value="annuler" formnovalidate>Annuler</button><button class="co2-bouton co2-bouton-plein" value="ok">Enregistrer</button></p>
	</form>
</dialog>
<?php endif; ?>
