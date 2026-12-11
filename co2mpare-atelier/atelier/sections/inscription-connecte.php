<?php defined( 'ABSPATH' ) || exit; ?>
<h1><?php echo esc_html( $libelle_atelier( 't1', 'Tu as déjà un compte' ) ); ?></h1>
		<p><?php echo esc_html( $libelle_atelier( 't2', 'Tu es connecté·e en tant que' ) ); ?> <strong><?php echo esc_html( wp_get_current_user()->display_name ); ?></strong>.</p>
		<p class="co2-actions"><a class="co2-bouton co2-bouton-plein" href="<?php echo esc_url( co2mpare_url( 'mon-suivi' ) ); ?>">Voir mes trajets</a></p>