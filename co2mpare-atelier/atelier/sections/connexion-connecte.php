<?php defined( 'ABSPATH' ) || exit; ?>
<h1><?php echo esc_html( $libelle_atelier( 't1', 'Bonjour' ) ); ?> <?php echo esc_html( wp_get_current_user()->display_name ); ?> !</h1>
		<p><?php echo esc_html( $libelle_atelier( 't2', 'Tu es connecté·e.' ) ); ?></p>
		<p class="co2-actions">
			<a class="co2-bouton co2-bouton-plein" href="<?php echo esc_url( co2mpare_url( 'mon-suivi' ) ); ?>">Mes trajets</a>
			<a class="co2-bouton" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Se déconnecter</a>
		</p>