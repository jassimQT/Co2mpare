<?php
/** Point d’entrée pour les personnes qui découvrent WordPress. */
defined( 'ABSPATH' ) || exit;
function atelier_palette() {
	return array( 'encre'=>array('Vert foncé','#143e37'), 'papier'=>array('Texte clair','#f8f9f6'), 'vert'=>array('Accent et sélection','#00d8a2'), 'orange'=>array('Avertissement','#f0a35e'), 'teinte'=>array('Fond des cartes translucides','#f8f9f6') );
}
function atelier_navigation() {
	return array( 'mon-trajet'=>'Mon trajet','pour-moi'=>'Pour moi','tous-ensemble'=>'Tous ensemble','mon-suivi'=>'Mon suivi','mentions-legales'=>'Mentions légales','faq'=>'FAQ','nos-reseaux'=>'Nos réseaux' );
}
add_action( 'wp_enqueue_scripts', static function () {
	$settings = (array) get_option( 'atelier_design', array() );
	$css = '';
	foreach ( atelier_palette() as $key => $unused ) {
		$c = sanitize_hex_color( $settings[ $key ] ?? '' );
		if ( ! $c ) { continue; }
		if ( 'teinte' === $key ) {
			$rgb = implode( ',', sscanf( $c, '#%02x%02x%02x' ) );
			foreach ( array('verre'=>0.16,'verre-fort'=>0.3,'verre-clair'=>0.78) as $var=>$alpha ) { $css .= "--$var:rgba($rgb,$alpha);"; }
		} else { $css .= "--$key:$c;"; }
	}
	if ( $css ) { wp_add_inline_style( 'co2mpare', ':root{' . $css . '}' ); }
}, 30 );
function atelier_menu_lien( $slug, $defaut ) {
	$nav = (array) get_option( 'atelier_navigation', array() );
	return $nav[ $slug ] ?? $defaut;
}
add_action( 'admin_menu', static function () {
	add_menu_page( 'Modifier le site', 'Modifier le site', 'edit_pages', 'atelier-co2mpare', 'atelier_dashboard', 'dashicons-edit-page', 3 );
} );
add_action( 'wp_dashboard_setup', static function () {
	if ( current_user_can( 'edit_pages' ) ) {
		wp_add_dashboard_widget( 'atelier-demarrer', 'Co2mpare Atelier', static function () {
			echo '<p>Choisis la page à modifier ou retrouve le fichier d’une fonctionnalité.</p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=atelier-co2mpare' ) ) . '">Modifier le site</a>';
		} );
	}
} );
function atelier_dashboard() {
	if ( ! current_user_can( 'edit_pages' ) ) { return; }
	if ( isset( $_POST['atelier_enregistrer'] ) && current_user_can( 'edit_theme_options' ) ) {
		check_admin_referer( 'atelier_design' );
		$colors = $nav = array();
		foreach ( atelier_palette() as $k => $spec ) {
			$c = sanitize_hex_color( wp_unslash( $_POST['couleurs'][ $k ] ?? '' ) );
			if ( $c && $c !== $spec[1] ) { $colors[ $k ] = $c; }
		}
		foreach ( atelier_navigation() as $k => $defaut ) {
			$v = sanitize_text_field( wp_unslash( $_POST['navigation'][ $k ] ?? '' ) );
			if ( '' !== $v ) { $nav[ $k ] = $v; }
		}
		update_option( 'atelier_design', $colors );
		update_option( 'atelier_navigation', $nav );
		echo '<div class="notice notice-success"><p>Modifications enregistrées.</p></div>';
	}
	?>
	<div class="wrap"><h1>Modifier le site</h1>
	<p>Ouvre une page, clique sur le texte ou sur une section interactive, puis clique sur <strong>Enregistrer</strong>. Utilise <strong>Aperçu</strong> pour essayer le résultat comme un visiteur.</p>
	<table class="widefat striped" style="max-width:900px"><thead><tr><th>Page</th><th>Modifier</th><th>Voir le résultat</th></tr></thead><tbody>
	<?php foreach ( glob( __DIR__ . '/pages/*.html' ) as $file ) :
		$page = get_page_by_path( str_replace( '--', '/', basename( $file, '.html' ) ) );
		if ( ! $page || 'publish' !== $page->post_status || ! current_user_can( 'edit_post', $page->ID ) ) { continue; } ?>
		<tr><td><?php echo esc_html( $page->post_title ); ?></td><td><a href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>">Modifier la page</a></td><td><a href="<?php echo esc_url( get_permalink( $page ) ); ?>">Voir la page</a></td></tr>
	<?php endforeach; ?></tbody></table>
	<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
	<h2>Apparence du site</h2><p>Pour changer la photo de fond, ouvre la page et choisis une <strong>Image mise en avant</strong> dans ses réglages. La page avec le plan interactif conserve sa carte géographique.</p>
	<p><a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>">Modifier le logo</a></p>
	<form method="post"><?php wp_nonce_field( 'atelier_design' ); $design=(array)get_option('atelier_design',array()); ?>
	<fieldset><legend><strong>Couleurs</strong></legend>
	<?php foreach ( atelier_palette() as $k=>$spec ) : ?><p><label><input type="color" name="couleurs[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($design[$k] ?? $spec[1]); ?>"> <?php echo esc_html($spec[0]); ?></label></p><?php endforeach; ?>
	</fieldset><details><summary>Textes du menu et du pied de page</summary>
	<?php foreach ( atelier_navigation() as $k=>$original ) : ?><p><label><?php echo esc_html($original); ?> <input name="navigation[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr(atelier_menu_lien($k,$original)); ?>"></label></p><?php endforeach; ?></details>
	<?php submit_button('Enregistrer l’apparence','primary','atelier_enregistrer'); ?></form>
	<?php endif; ?>
	<h2>Où trouver le code ?</h2>
	<p>Dans Local WP, choisis <strong>Co2mpare Atelier → Site folder</strong>, puis ouvre <code>app/public/wp-content/themes/co2mpare-atelier</code>.</p>
	<ul><li><code>atelier/sections/</code> — un fichier PHP par section interactive. Clique sur la section dans une page pour voir son nom de fichier.</li>
	<li><code>assets/css/co2mpare.css</code> — disposition, tailles et effet de verre.</li>
	<li><code>assets/js/co2mpare.js</code> — carte, questionnaire et actions des boutons. Cherche <code>ecrans.resultat</code> pour les cartes de comparaison, <code>creerCarte</code> pour le plan et <code>REGLES</code> pour la recommandation.</li>
	<li><code>inc/calcul.php</code> — calculs des trajets et données de transport. <code>inc/api.php</code> — échanges entre la page et WordPress.</li>
	<li><code>inc/pages.php</code> — navigation et formulaire partagé. <code>atelier/editeur.js</code> — champs affichés dans Gutenberg.</li>
	<li><code>atelier/pages/</code> — compositions initiales. Une fois installées, leurs modifications se font dans les pages WordPress.</li></ul>
	<?php if ( current_user_can('manage_options') ) : ?><p><a href="<?php echo esc_url(admin_url('options-general.php?page=co2mpare')); ?>">Modifier les tarifs et paramètres de calcul</a></p><?php endif; ?></div>
	<?php
}
