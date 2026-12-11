<?php defined( 'ABSPATH' ) || exit; ?>
<section class="co2-cartes-modes" data-cartes-modes aria-live="polite">
	<?php foreach ( array( 'Voiture', 'Vélo', 'Transport public' ) as $titre ) : ?>
		<div class="co2-carte-mode co2-verre-clair co2-chargement"><h2><?php echo esc_html( $titre ); ?></h2><dl><div><dt><?php echo esc_html( $libelle_atelier( 't1', 'Temps' ) ); ?></dt><dd>…</dd></div><div><dt><?php echo esc_html( $libelle_atelier( 't2', 'Coût' ) ); ?></dt><dd>…</dd></div><div><dt><?php echo esc_html( $libelle_atelier( 't3', 'CO₂' ) ); ?></dt><dd>…</dd></div></dl></div>
	<?php endforeach; ?>
</section>