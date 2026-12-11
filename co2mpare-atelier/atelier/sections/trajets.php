<?php defined( 'ABSPATH' ) || exit; ?>
<?php if ( ! is_user_logged_in() ) : ?>
	<?php echo co2mpare_invitation( 'Tes trajets enregistrés et ton historique apparaissent ici une fois connecté·e.' ); // phpcs:ignore ?>
<?php else : ?>
<section class="co2-liste-trajets" data-liste="favoris">
	<div class="co2-entete-liste"><h2><?php echo esc_html( $libelle_atelier( 't1', 'Trajets enregistrés' ) ); ?></h2><span data-champ="nb-favoris"></span></div>
	<div class="co2-grille-trajets" data-grille></div>
</section>
<section class="co2-liste-trajets" data-liste="historique">
	<div class="co2-entete-liste"><h2><?php echo esc_html( $libelle_atelier( 't2', 'Historique' ) ); ?></h2><span data-champ="nb-historique"></span></div>
	<div class="co2-grille-trajets" data-grille></div>
	<p class="co2-actions co2-centre"><button type="button" class="co2-bouton" data-action="voir-plus" hidden><?php echo esc_html( $libelle_atelier( 't3', 'Voir plus' ) ); ?></button></p>
</section>
<?php endif; ?>