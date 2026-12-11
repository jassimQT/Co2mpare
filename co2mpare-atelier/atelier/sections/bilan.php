<?php defined( 'ABSPATH' ) || exit; ?>
<?php if ( ! is_user_logged_in() ) : ?>
	<?php echo co2mpare_invitation( 'Ton bilan (argent économisé, CO₂ évité, objectif du mois) se calcule à partir des trajets que tu enregistres.' ); // phpcs:ignore ?>
<?php else : ?>
<div class="co2-grille-stats co2-grille-bilan" data-bilan>
	<article class="co2-verre co2-bloc">
		<h2><?php echo esc_html( $libelle_atelier( 't1', 'Sous économisés' ) ); ?></h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="economie">…</strong> <span>€</span></p>
		<p data-champ="par-trajet"></p>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-objectif">
		<h2><?php echo esc_html( $libelle_atelier( 't2', 'CO₂ économisé' ) ); ?></h2>
		<p class="co2-geant co2-geant-xl"><strong data-champ="kg">…</strong> <span><?php echo esc_html( $libelle_atelier( 't3', 'kg' ) ); ?></span></p>
		<p data-champ="km"></p>
		<button type="button" class="co2-anneau" data-action="objectif" title="<?php echo esc_attr( $libelle_atelier( 't4', 'Modifier mon objectif du mois' ) ); ?>">
			<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50" class="co2-anneau-fond"/><circle cx="60" cy="60" r="50" class="co2-anneau-valeur" data-anneau/></svg>
			<strong data-champ="pourcentage">…</strong>
			<small data-champ="objectif"></small>
		</button>
	</article>
	<article class="co2-verre co2-bloc">
		<h2><?php echo esc_html( $libelle_atelier( 't5', 'Par moyen de transport' ) ); ?></h2>
		<div class="co2-barre-modes" data-barre-modes></div>
		<ul class="co2-legende-modes" data-legende-modes></ul>
	</article>
	<article class="co2-verre co2-bloc co2-bloc-evolution">
		<div class="co2-bloc-tete"><h2><?php echo esc_html( $libelle_atelier( 't6', 'Évolution mensuelle' ) ); ?></h2><p class="co2-pilule-fonce" data-champ="progression" hidden></p></div>
		<p><?php echo esc_html( $libelle_atelier( 't7', 'CO₂ évité chaque mois' ) ); ?></p>
		<div class="co2-histogramme co2-histogramme-bas" data-histogramme role="img" aria-label="<?php echo esc_attr( $libelle_atelier( 't7', 'CO₂ évité chaque mois' ) ); ?>"></div>
	</article>
</div>
<dialog class="co2-dialogue" data-dialogue="objectif" aria-labelledby="co2-titre-objectif">
	<form method="dialog" class="co2-formulaire" data-formulaire="objectif">
		<h2 id="co2-titre-objectif"><?php echo esc_html( $libelle_atelier( 't8', 'Mon objectif du mois' ) ); ?></h2>
		<p><?php echo esc_html( $libelle_atelier( 't9', 'Combien de kg de CO₂ veux-tu éviter ce mois-ci ?' ) ); ?></p>
		<label class="co2-champ"><input type="number" name="kg" min="1" max="1000" step="1" required aria-label="<?php echo esc_attr( $libelle_atelier( 't10', 'Objectif en kg' ) ); ?>"> <span><?php echo esc_html( $libelle_atelier( 't3', 'kg' ) ); ?></span></label>
		<p class="co2-actions"><button class="co2-bouton" value="annuler" formnovalidate><?php echo esc_html( $libelle_atelier( 't11', 'Annuler' ) ); ?></button><button class="co2-bouton co2-bouton-plein" value="ok"><?php echo esc_html( $libelle_atelier( 't12', 'Enregistrer' ) ); ?></button></p>
	</form>
</dialog>
<?php endif; ?>