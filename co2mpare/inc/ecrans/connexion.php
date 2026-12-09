<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<section class="co2-boite-formulaire co2-verre">
	<?php if ( is_user_logged_in() ) : ?>
		<h1>Bonjour <?php echo esc_html( wp_get_current_user()->display_name ); ?> !</h1>
		<p>Tu es connecté·e.</p>
		<p class="co2-actions">
			<a class="co2-bouton co2-bouton-plein" href="<?php echo esc_url( co2mpare_url( 'mon-suivi' ) ); ?>">Mes trajets</a>
			<a class="co2-bouton" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Se déconnecter</a>
		</p>
	<?php else : ?>
		<h1>Connexion</h1>
		<p class="co2-sous-titre">Retrouve tes trajets enregistrés et ton bilan CO₂.</p>
		<form class="co2-formulaire" data-formulaire="connexion" novalidate>
			<label class="co2-champ"><?php echo co2mpare_icone( 'utilisateur' ); // phpcs:ignore ?><span class="screen-reader-text">Nom d’utilisateur ou e-mail</span><input name="identifiant" placeholder="Nom d’utilisateur ou e-mail" autocomplete="username" required></label>
			<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text">Mot de passe</span><input name="mdp" type="password" placeholder="Mot de passe" autocomplete="current-password" required></label>
			<label class="co2-case"><input type="checkbox" name="souvenir" value="1"> Rester connecté·e</label>
			<button type="submit" class="co2-bouton co2-bouton-plein co2-bouton-large">Se connecter</button>
			<p class="co2-erreur-formulaire" role="alert" hidden></p>
			<p class="co2-petit"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Mot de passe oublié ?</a> · <a href="<?php echo esc_url( co2mpare_url( 'mon-trajet/inscription' ) ); ?>">Créer un compte</a></p>
		</form>
	<?php endif; ?>
</section>
