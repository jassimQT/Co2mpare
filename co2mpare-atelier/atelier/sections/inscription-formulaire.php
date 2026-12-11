<?php defined( 'ABSPATH' ) || exit; ?>
<form class="co2-formulaire" data-formulaire="inscription" novalidate>
			<label class="co2-champ"><?php echo co2mpare_icone( 'utilisateur' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't1', 'Nom d’utilisateur' ) ); ?></span><input name="identifiant" placeholder="<?php echo esc_attr( $libelle_atelier( 't1', 'Nom d’utilisateur' ) ); ?>" autocomplete="username" required minlength="3" maxlength="60"></label>
			<small class="co2-erreur-champ" data-erreur="identifiant"></small>
			<label class="co2-champ"><?php echo co2mpare_icone( 'arobase' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't2', 'Adresse e-mail' ) ); ?></span><input name="email" type="email" placeholder="<?php echo esc_attr( $libelle_atelier( 't3', 'e-mail@exemple.be' ) ); ?>" autocomplete="email" required></label>
			<small class="co2-erreur-champ" data-erreur="email"></small>
			<div class="co2-deux-colonnes">
				<div>
					<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't4', 'Mot de passe' ) ); ?></span><input name="mdp" type="password" placeholder="<?php echo esc_attr( $libelle_atelier( 't4', 'Mot de passe' ) ); ?>" autocomplete="new-password" required minlength="8"></label>
					<small class="co2-erreur-champ" data-erreur="mdp"></small>
				</div>
				<div>
					<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text"><?php echo esc_html( $libelle_atelier( 't5', 'Confirmer le mot de passe' ) ); ?></span><input name="mdp2" type="password" placeholder="<?php echo esc_attr( $libelle_atelier( 't5', 'Confirmer le mot de passe' ) ); ?>" autocomplete="new-password" required></label>
					<small class="co2-erreur-champ" data-erreur="mdp2"></small>
				</div>
			</div>
			<button type="submit" class="co2-bouton co2-bouton-plein co2-bouton-large"><?php echo esc_html( $libelle_atelier( 't6', 'Créer un compte' ) ); ?></button>
			<p class="co2-erreur-formulaire" role="alert" hidden></p>
			<p class="co2-petit">Déjà inscrit·e ? <a href="<?php echo esc_url( co2mpare_url( 'connexion' ) ); ?>">Se connecter</a></p>
		</form>