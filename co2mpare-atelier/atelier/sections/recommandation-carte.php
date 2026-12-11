<?php defined( 'ABSPATH' ) || exit; ?>
<div class="co2-controles-carte" data-controles-carte>
	<button type="button" data-zoom="+" aria-label="<?php echo esc_attr( $libelle_atelier( 't1', 'Zoomer' ) ); ?>"><?php echo co2mpare_icone( 'plus' ); // phpcs:ignore ?></button>
	<button type="button" data-zoom="-" aria-label="<?php echo esc_attr( $libelle_atelier( 't2', 'Dézoomer' ) ); ?>"><?php echo co2mpare_icone( 'moins' ); // phpcs:ignore ?></button>
	<button type="button" data-localiser aria-label="<?php echo esc_attr( $libelle_atelier( 't3', 'Me localiser' ) ); ?>"><?php echo co2mpare_icone( 'cible' ); // phpcs:ignore ?></button>
</div>