<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<section class="co2-boite-formulaire co2-verre">
	<?php if ( is_user_logged_in() ) : ?>
		<h1>Tu as déjà un compte</h1>
		<p>Tu es connecté·e en tant que <strong><?php echo esc_html( wp_get_current_user()->display_name ); ?></strong>.</p>
		<p class="co2-actions"><a class="co2-bouton co2-bouton-plein" href="<?php echo esc_url( co2mpare_url( 'mon-suivi' ) ); ?>">Voir mes trajets</a></p>
	<?php else : ?>
		<h1>Formulaire d’inscription</h1>
		<p class="co2-sous-titre">En créant ton compte, tu peux enregistrer tes trajets et suivre le CO₂ que tu évites.</p>
		<form class="co2-formulaire" data-formulaire="inscription" novalidate>
			<label class="co2-champ"><?php echo co2mpare_icone( 'utilisateur' ); // phpcs:ignore ?><span class="screen-reader-text">Nom d’utilisateur</span><input name="identifiant" placeholder="Nom d’utilisateur" autocomplete="username" required minlength="3" maxlength="60"></label>
			<small class="co2-erreur-champ" data-erreur="identifiant"></small>
			<label class="co2-champ"><?php echo co2mpare_icone( 'arobase' ); // phpcs:ignore ?><span class="screen-reader-text">Adresse e-mail</span><input name="email" type="email" placeholder="e-mail@exemple.be" autocomplete="email" required></label>
			<small class="co2-erreur-champ" data-erreur="email"></small>
			<div class="co2-deux-colonnes">
				<div>
					<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text">Mot de passe</span><input name="mdp" type="password" placeholder="Mot de passe" autocomplete="new-password" required minlength="8"></label>
					<small class="co2-erreur-champ" data-erreur="mdp"></small>
				</div>
				<div>
					<label class="co2-champ"><?php echo co2mpare_icone( 'cadenas' ); // phpcs:ignore ?><span class="screen-reader-text">Confirmer le mot de passe</span><input name="mdp2" type="password" placeholder="Confirmer le mot de passe" autocomplete="new-password" required></label>
					<small class="co2-erreur-champ" data-erreur="mdp2"></small>
				</div>
			</div>
			<button type="submit" class="co2-bouton co2-bouton-plein co2-bouton-large">Créer un compte</button>
			<p class="co2-erreur-formulaire" role="alert" hidden></p>
			<p class="co2-petit">Déjà inscrit·e ? <a href="<?php echo esc_url( co2mpare_url( 'connexion' ) ); ?>">Se connecter</a></p>
		</form>
	<?php endif; ?>
</section>
