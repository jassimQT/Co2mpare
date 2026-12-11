<?php defined( 'ABSPATH' ) || exit; ?>
<form class="co2-formulaire" data-formulaire="connexion" novalidate>
			<label class="co2-champ"><?php echo co2mpare_icone( 'utilisateur' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't1', 'Nom d’utilisateur ou e-mail' ) ); ?></span><input name="identifiant" placeholder="<?php echo esc_attr( $libelle_atelier( 't1', 'Nom d’utilisateur ou e-mail' ) ); ?>" autocomplete="username" required></label>
			<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't2', 'Mot de passe' ) ); ?></span><input name="mdp" type="password" placeholder="<?php echo esc_attr( $libelle_atelier( 't2', 'Mot de passe' ) ); ?>" autocomplete="current-password" required></label>
			<label class="co2-case"><input type="checkbox" name="souvenir" value="1"> <?php echo esc_html( $libelle_atelier( 't3', 'Rester connecté·e' ) ); ?></label>
			<button type="submit" class="co2-bouton co2-bouton-plein co2-bouton-large"><?php echo esc_html( $libelle_atelier( 't4', 'Se connecter' ) ); ?></button>
			<p class="co2-erreur-formulaire" role="alert" hidden></p>
			<p class="co2-petit"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Mot de passe oublié ?</a> · <a href="<?php echo esc_url( co2mpare_url( 'mon-trajet/inscription' ) ); ?>">Créer un compte</a></p>
		</form>