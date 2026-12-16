<?php
/**
 * En-tête, pied de page, fond et écrans du site (codes courts utilisés dans les modèles de blocs).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Les codes courts seuls dans un bloc HTML sont rendus tels quels (sans balise <p> ajoutée).
add_filter( 'pre_render_block', function ( $rendu, $bloc ) {
	$contenu = trim( $bloc['innerHTML'] ?? '' );
	if ( null === $rendu && 'core/html' === $bloc['blockName'] && preg_match( '/^\[co2mpare_\w+(?: [^\]]+)?\]$/D', $contenu ) ) {
		return do_shortcode( $contenu );
	}
	return $rendu;
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Aides
 * ---------------------------------------------------------------------- */

function co2mpare_image( $fichier, $alt = '', $classe = '' ) {
	// Version WebP allégée de la médiathèque si elle existe, sinon l'image du thème.
	$url_image = get_theme_file_uri( '/assets/images/' . $fichier );
	$webp      = '/uploads/2026/12/' . preg_replace( '/\.jpg$/', '.webp', $fichier );
	if ( '.jpg' === substr( $fichier, -4 ) && file_exists( WP_CONTENT_DIR . $webp ) ) {
		$url_image = content_url( $webp );
	}
	return sprintf(
		'<img src="%s" alt="%s" class="%s"%s>',
		esc_url( $url_image ),
		esc_attr( $alt ),
		esc_attr( $classe ),
		'' === $alt ? ' aria-hidden="true"' : ''
	);
}

/** Icônes SVG en ligne (traits en couleur du texte). */
function co2mpare_icone( $nom ) {
	$chemins = array(
		'voiture'    => '<path d="M5 17h-2v-5l2.5-5h11l2.5 5v5h-2"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M5 12h14"/>',
		'velo'       => '<circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M15 6h2l1.5 11M5.5 17l3-7m0 0h6l3 7M8.5 10 7 7H5.5"/>',
		'transports' => '<rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14M8 21l1-4m7 4-1-4"/>',
		'combine'    => '<path d="M20 8V4h-4m4 0L4 20m12 1h4v-4m0 4-6-6M4 4l5 5"/>',
		'depart'     => '<path d="M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 0 1 14 0Z"/><circle cx="12" cy="10" r="2.5"/>',
		'arrivee'    => '<path d="M5 21V4c2.7-1.7 5.3-1.7 8 0s4.7 1.7 6 0v9c-2.7 1.7-5.3 1.7-8 0s-4.7-1.7-6 0"/>',
		'utilisateur'=> '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
		'arobase'    => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
		'cadenas'    => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'chevron'    => '<path d="m6 9 6 6 6-6"/>',
		'plus'       => '<path d="M12 5v14M5 12h14"/>',
		'moins'      => '<path d="M5 12h14"/>',
		'cible'      => '<circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/>',
		'fleche'     => '<path d="M7 17 17 7m0 0H9m8 0v8"/>',
		'etoile'     => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z"/>',
		'corbeille'  => '<path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'menu'       => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'fermer'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'horloge'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'partage'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
	);
	return '<svg class="co2-icone" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ( $chemins[ $nom ] ?? '' ) . '</svg>';
}

/** Écran courant, déduit du chemin de la page (ex. « pour-moi/carte »). */
function co2mpare_ecran_courant() {
	if ( is_front_page() ) {
		return 'accueil';
	}
	if ( ! is_page() ) {
		return 'introuvable'; // 404, archives, recherche : page « introuvable » aux couleurs du site.
	}
	$chemin = get_page_uri( get_queried_object_id() );
	$ecrans = array(
		'mon-trajet'                      => 'recommandation',
		'mon-trajet/questions'            => 'questions',
		'mon-trajet/inscription'          => 'inscription',
		'pour-moi'                        => 'resultat',
		'pour-moi/carte'                  => 'carte',
		'pour-moi/detail'                 => 'detail',
		'tous-ensemble'                   => 'compteur',
		'tous-ensemble/moi-et-les-autres' => 'moi',
		'mon-suivi'                       => 'trajets',
		'mon-suivi/bilan'                 => 'bilan',
		'connexion'                       => 'connexion',
		'mentions-legales'                => 'mentions',
		'faq'                             => 'faq',
		'nos-reseaux'                     => 'reseaux',
	);
	return $ecrans[ $chemin ] ?? 'contenu';
}

function co2mpare_section( $ecran ) {
	$sections = array(
		'accueil' => 'mon-trajet', 'recommandation' => 'mon-trajet', 'questions' => 'mon-trajet', 'inscription' => 'mon-trajet',
		'resultat' => 'pour-moi', 'carte' => 'pour-moi', 'detail' => 'pour-moi',
		'compteur' => 'tous-ensemble', 'moi' => 'tous-ensemble',
		'trajets' => 'mon-suivi', 'bilan' => 'mon-suivi',
	);
	return $sections[ $ecran ] ?? '';
}

function co2mpare_url( $chemin = '' ) {
	return home_url( '/' . ( $chemin ? trailingslashit( $chemin ) : '' ) );
}

/* -------------------------------------------------------------------------
 * Fond, en-tête, pied de page
 * ---------------------------------------------------------------------- */

add_shortcode( 'co2mpare_visuel', function () {
	$ecran = co2mpare_ecran_courant();
	if ( in_array( $ecran, array( 'recommandation', 'carte' ), true ) ) {
		return '<div class="co2-fond co2-fond-carte" aria-hidden="true"><div id="co2-carte-fond" class="co2-carte"></div></div>';
	}
	// Une image par section, comme sur la maquette Figma V2 (les autres pages gardent celle de l’accueil).
	$images = array(
		'resultat' => 'montagne-brume.jpg',   // Pour moi.
		'detail'   => 'montagne-brume.jpg',
		'compteur' => 'montagne-rochers.jpg', // Tous ensemble.
		'moi'      => 'montagne-rochers.jpg',
		'trajets'  => 'foret-vue.jpg',        // Mon suivi.
		'bilan'    => 'foret-vue.jpg',
	);
	$alt    = array(
		'montagne-brume.jpg'   => 'Montagne et forêt de sapins dans la brume.',
		'montagne-rochers.jpg' => 'Versant rocheux couvert de sapins sous un ciel brumeux.',
		'foret-vue.jpg'        => 'Vue aérienne d’une forêt de conifères.',
		'accueil.webp'         => 'Collines verdoyantes et plantations au milieu de la brume matinale.',
	);
	$image  = $images[ $ecran ] ?? 'accueil.webp';
	return '<div class="co2-fond">' . co2mpare_image( $image, $alt[ $image ], 'co2-fond-image' ) . '</div>';
} );

add_shortcode( 'co2mpare_entete', function () {
	$section = co2mpare_section( co2mpare_ecran_courant() );
	$liens   = array(
		'mon-trajet'    => 'Mon trajet',
		'pour-moi'      => 'Pour moi',
		'tous-ensemble' => 'Tous ensemble',
		'mon-suivi'     => 'Mon suivi',
	);
	$nav = '';
	foreach ( $liens as $slug => $libelle ) {
		$nav .= sprintf(
			'<a href="%s" data-lien-trajet%s>%s</a>',
			esc_url( 'mon-trajet' === $slug && 'mon-trajet' !== $section ? co2mpare_url( 'mon-trajet' ) : co2mpare_url( $slug ) ),
			$section === $slug ? ' aria-current="page"' : '',
			esc_html( atelier_menu_lien( $slug, $libelle ) )
		);
	}

	if ( is_user_logged_in() ) {
		$user   = wp_get_current_user();
		$profil = '<p class="co2-profil-nom">Connecté·e : <strong>' . esc_html( $user->display_name ) . '</strong></p>'
			. '<a href="' . esc_url( co2mpare_url( 'mon-suivi' ) ) . '">Mes trajets</a>'
			. '<a href="' . esc_url( co2mpare_url( 'mon-suivi/bilan' ) ) . '">Mon bilan CO₂</a>'
			. '<a href="' . esc_url( co2mpare_url( 'mon-trajet/questions' ) ) . '">Mes préférences</a>'
			. ( current_user_can( 'manage_options' ) ? '<a href="' . esc_url( admin_url( 'options-general.php?page=co2mpare' ) ) . '">Réglages du site</a>' : '' )
			. '<a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Se déconnecter</a>';
	} else {
		$profil = '<a href="' . esc_url( co2mpare_url( 'connexion' ) ) . '">Se connecter</a>'
			. '<a href="' . esc_url( co2mpare_url( 'mon-trajet/inscription' ) ) . '">Créer un compte</a>';
	}

	return '<div class="co2-entete">'
		. '<a class="co2-marque" aria-label="Co2mpare, accueil" href="' . esc_url( home_url( '/' ) ) . '"><svg xmlns="http://www.w3.org/2000/svg" width="126" height="29" viewBox="0 0 471.43 109.53" fill="currentColor" aria-hidden="true" focusable="false" style="display:block;max-width:100%;height:auto">
			<path d="M36.7,86.92c-7.13,0-13.45-1.77-18.97-5.31-5.53-3.54-9.87-8.57-13.01-15.08C1.57,60.01,0,52.34,0,43.52s1.57-16.55,4.72-23.06c3.14-6.51,7.47-11.55,13.01-15.11C23.25,1.78,29.57,0,36.7,0c4.5,0,8.66.7,12.47,2.1s7.17,3.36,10.09,5.88c2.91,2.52,5.31,5.46,7.18,8.83s3.16,7.01,3.84,10.91h-8.07c-.61-2.92-1.65-5.6-3.12-8.04s-3.34-4.57-5.57-6.39c-2.24-1.82-4.76-3.23-7.59-4.23-2.82-1-5.9-1.51-9.23-1.51-5.31,0-10.14,1.38-14.52,4.15s-7.86,6.82-10.45,12.16c-2.59,5.34-3.89,11.89-3.89,19.66s1.31,14.32,3.92,19.66,6.1,9.37,10.48,12.1,9.2,4.09,14.46,4.09c3.33,0,6.41-.5,9.23-1.51,2.82-1,5.35-2.41,7.59-4.23,2.23-1.82,4.09-3.96,5.57-6.42s2.52-5.13,3.12-8.01h8.07c-.65,3.86-1.91,7.47-3.78,10.82-1.87,3.35-4.27,6.3-7.18,8.83-2.92,2.54-6.28,4.52-10.09,5.94s-7.98,2.13-12.52,2.13Z"/>
			<path d="M103.6,87.15c-5.53,0-10.4-1.39-14.6-4.18s-7.5-6.65-9.88-11.59c-2.39-4.94-3.58-10.62-3.58-17.01s1.19-12.24,3.58-17.18,5.68-8.81,9.88-11.59,9.07-4.18,14.6-4.18,10.35,1.39,14.58,4.18c4.22,2.78,7.52,6.65,9.91,11.59s3.58,10.67,3.58,17.18-1.18,12.07-3.55,17.01c-2.37,4.94-5.66,8.81-9.88,11.59-4.23,2.78-9.1,4.18-14.63,4.18ZM103.6,80.16c4.36,0,8.05-1.17,11.08-3.52,3.04-2.35,5.33-5.47,6.91-9.37,1.57-3.9,2.35-8.2,2.35-12.9s-.8-9.06-2.39-12.98-3.9-7.06-6.93-9.43c-3.03-2.37-6.7-3.55-11.02-3.55s-7.98,1.18-10.99,3.55-5.32,5.51-6.91,9.43c-1.59,3.92-2.39,8.25-2.39,12.98s.79,9,2.36,12.9c1.57,3.9,3.86,7.02,6.87,9.37s6.7,3.52,11.05,3.52Z"/>
			<path d="M129.12,97.42c5.82-4.11,10.75-7.87,14.78-11.28,4.03-3.41,7.26-6.67,9.66-9.77,2.4-3.1,4.15-6.15,5.23-9.13s1.63-6.07,1.63-9.25c0-2.95-.41-4.96-1.23-6.05-.81-1.08-2-1.63-3.55-1.63-1.79,0-3.29.72-4.54,2.15-1.24,1.44-2.19,3.26-2.85,5.47-.67,2.21-.99,4.52-.99,6.92h-9.54c0-3.72.85-6.87,2.56-9.42,1.7-2.56,4.01-4.52,6.92-5.88,2.91-1.36,6.14-2.04,9.71-2.04,4.34,0,7.68.95,10.01,2.85,2.32,1.9,3.49,4.64,3.49,8.2,0,2.56-.64,5.14-1.92,7.73-1.28,2.6-3.12,5.22-5.53,7.86-2.4,2.64-5.29,5.29-8.67,7.97-3.38,2.67-7.19,5.41-11.46,8.2l-13.73,7.1ZM159.25,99.4c-2.56,0-4.85-.28-6.86-.82-2.02-.54-4-1.09-5.93-1.63-1.94-.54-4.2-.82-6.75-.82-1.79,0-3.29.25-4.54.75s-2.52,1.22-3.84,2.15c-.54-.16-1.03-.45-1.45-.87s-.68-.68-.76-.76l14.54-9.42c2.8.15,5.05.62,6.75,1.4s3.12,1.63,4.24,2.56c1.13.93,2.15,1.72,3.08,2.38.93.66,1.98.99,3.14.99,1.24,0,2.13-.37,2.68-1.1.54-.74.81-1.57.81-2.5,0-1.09-.31-2.05-.93-2.91-.62-.85-1.28-1.55-1.98-2.09.39-.54,1.09-1.01,2.09-1.4,1.09.78,2.01,1.74,2.79,2.91.77,1.16,1.12,2.56,1.05,4.19-.08,2.02-.88,3.68-2.39,5s-3.43,1.98-5.76,1.98Z"/>
			<path d="M180.61,85.78V22.27h7.5l.06,14.49h-.85c.87-3.56,2.27-6.48,4.2-8.75s4.2-3.98,6.78-5.11c2.6-1.14,5.26-1.7,7.99-1.7,4.66,0,8.49,1.44,11.5,4.32s4.93,6.74,5.77,11.59h-1.25c.75-3.29,2.12-6.13,4.09-8.49,1.96-2.37,4.37-4.2,7.21-5.48s5.94-1.93,9.32-1.93c3.78,0,7.17.82,10.14,2.47,2.98,1.65,5.32,4.09,7.04,7.33,1.73,3.24,2.59,7.24,2.59,12.02v42.78h-7.67v-42.55c0-5.11-1.36-8.88-4.09-11.31s-6.08-3.64-10.06-3.64c-3.04,0-5.71.65-8.01,1.93-2.31,1.29-4.12,3.1-5.43,5.45s-1.96,5.09-1.96,8.24v41.87h-7.67v-43.23c0-4.39-1.28-7.87-3.84-10.42s-5.86-3.83-9.91-3.83c-2.84,0-5.45.66-7.84,1.99s-4.3,3.22-5.74,5.68c-1.44,2.46-2.16,5.45-2.16,8.98v40.85h-7.73Z"/>
			<path d="M271.65,109.53V22.27h7.5v12.21h.85c.83-1.93,2.04-3.9,3.6-5.91,1.57-2.01,3.64-3.7,6.19-5.08s5.79-2.07,9.69-2.07c5.19,0,9.73,1.36,13.63,4.09,3.9,2.73,6.95,6.55,9.15,11.48,2.19,4.92,3.29,10.66,3.29,17.21s-1.09,12.36-3.27,17.3c-2.17,4.94-5.22,8.79-9.11,11.53-3.9,2.75-8.46,4.12-13.69,4.12-3.79,0-6.98-.69-9.58-2.07-2.59-1.38-4.67-3.1-6.25-5.14-1.57-2.05-2.79-4.05-3.66-6.02h-.62v35.62h-7.73ZM298.47,80.16c4.16,0,7.68-1.16,10.53-3.47,2.86-2.31,5.04-5.43,6.53-9.37,1.5-3.94,2.25-8.33,2.25-13.18s-.74-9.21-2.22-13.09-3.66-6.96-6.53-9.23c-2.88-2.27-6.4-3.41-10.57-3.41s-7.56,1.1-10.43,3.29c-2.86,2.2-5.03,5.23-6.53,9.09-1.49,3.86-2.24,8.31-2.24,13.35s.75,9.52,2.27,13.44c1.51,3.92,3.7,7,6.56,9.23,2.86,2.24,6.31,3.35,10.37,3.35Z"/>
			<path d="M351.42,87.2c-3.86,0-7.38-.74-10.54-2.22-3.16-1.48-5.68-3.66-7.56-6.53-1.87-2.88-2.81-6.36-2.81-10.45,0-3.14.58-5.79,1.76-7.92,1.17-2.14,2.86-3.9,5.06-5.28,2.19-1.38,4.78-2.47,7.75-3.27,2.98-.8,6.26-1.42,9.86-1.87,3.52-.45,6.51-.84,8.98-1.16,2.46-.32,4.34-.84,5.65-1.56s1.96-1.87,1.96-3.47v-1.48c0-2.84-.58-5.28-1.74-7.33-1.15-2.05-2.84-3.62-5.06-4.72s-4.91-1.65-8.09-1.65c-2.99,0-5.62.46-7.9,1.39s-4.16,2.14-5.66,3.64c-1.49,1.5-2.62,3.13-3.38,4.91l-7.39-2.5c1.4-3.45,3.37-6.21,5.91-8.29,2.53-2.08,5.4-3.61,8.58-4.57s6.4-1.45,9.66-1.45c2.5,0,5.07.33,7.73.99,2.65.66,5.11,1.78,7.39,3.35s4.11,3.73,5.51,6.48c1.4,2.75,2.1,6.22,2.1,10.42v43.12h-7.56v-10.06h-.57c-.91,1.93-2.26,3.78-4.03,5.54-1.79,1.76-3.97,3.19-6.57,4.29-2.59,1.1-5.62,1.65-9.06,1.65ZM352.56,80.33c3.86,0,7.21-.85,10.06-2.56s5.03-4,6.59-6.87c1.55-2.88,2.33-6.04,2.33-9.49v-9.03c-.57.53-1.5,1-2.78,1.42-1.29.42-2.76.78-4.41,1.08s-3.3.57-4.97.8c-1.67.23-3.12.42-4.37.57-3.52.42-6.54,1.1-9.07,2.05-2.52.95-4.43,2.24-5.74,3.86s-1.96,3.69-1.96,6.19.62,4.69,1.87,6.48,2.95,3.14,5.11,4.09,4.6,1.42,7.33,1.42Z"/>
			<path d="M388.15,85.78V22.27h7.5v9.88h.57c1.29-3.26,3.5-5.86,6.62-7.81s6.67-2.93,10.65-2.93c.65,0,1.33,0,2.05.03.72.02,1.35.05,1.87.09v7.73c-.26-.08-.83-.16-1.7-.26-.87-.09-1.82-.14-2.84-.14-3.25,0-6.17.7-8.75,2.1-2.57,1.4-4.59,3.32-6.05,5.74-1.46,2.42-2.19,5.21-2.19,8.35v40.73h-7.73Z"/>
			<path d="M445.58,87.15c-5.94,0-11.09-1.39-15.42-4.18-4.34-2.78-7.69-6.64-10.06-11.56-2.37-4.92-3.55-10.59-3.55-16.99s1.17-12.08,3.5-17.04c2.33-4.96,5.58-8.86,9.77-11.7,4.18-2.84,9.04-4.26,14.57-4.26,3.49,0,6.84.63,10.06,1.9,3.22,1.27,6.12,3.2,8.69,5.79,2.58,2.59,4.6,5.88,6.08,9.86s2.22,8.66,2.22,14.03v3.35h-49.82v-6.65h45.67l-3.52,2.5c0-4.54-.77-8.61-2.33-12.21-1.55-3.6-3.77-6.44-6.65-8.52-2.87-2.08-6.34-3.12-10.4-3.12s-7.52,1.06-10.53,3.18c-3.01,2.12-5.36,4.92-7.04,8.41-1.69,3.49-2.53,7.31-2.53,11.48v3.98c0,4.96.88,9.31,2.61,13.04,1.74,3.73,4.21,6.63,7.42,8.69,3.2,2.07,6.98,3.1,11.33,3.1,2.95,0,5.56-.47,7.82-1.42,2.25-.95,4.15-2.21,5.68-3.78s2.68-3.29,3.43-5.14l7.33,2.33c-.98,2.65-2.56,5.11-4.74,7.39-2.18,2.27-4.92,4.1-8.21,5.48s-7.08,2.07-11.36,2.07Z"/>
		</svg></a>'
		. '<nav class="co2-nav" aria-label="Navigation principale">' . $nav . '</nav>'
		. '<details class="co2-profil"><summary>Profil</summary><div class="co2-menu">' . $profil . '</div></details>'
		. '<details class="co2-burger"><summary aria-label="Ouvrir le menu">' . co2mpare_icone( 'menu' ) . '</summary>'
		. '<div class="co2-menu"><nav aria-label="Navigation principale (mobile)">' . $nav . '</nav><hr>' . $profil . '</div></details>'
		. '</div>';
} );

add_shortcode( 'co2mpare_pied', function () {
	return '<div class="co2-pied">'
		. '<a href="' . esc_url( co2mpare_url( 'mentions-legales' ) ) . '">' . esc_html( atelier_menu_lien( 'mentions-legales', 'Mentions légales' ) ) . '</a>'
		. '<a href="' . esc_url( co2mpare_url( 'faq' ) ) . '">' . esc_html( atelier_menu_lien( 'faq', 'FAQ' ) ) . '</a>'
		. '<a href="' . esc_url( co2mpare_url( 'nos-reseaux' ) ) . '">' . esc_html( atelier_menu_lien( 'nos-reseaux', 'Nos réseaux' ) ) . '</a>'
		. '</div>';
} );

/** Onglets secondaires d’une section. */
function co2mpare_onglets( $ecran ) {
	if ( 'accueil' === $ecran ) {
		return '';
	}

	$groupes = array(
		'mon-trajet'    => array( 'recommandation' => array( 'mon-trajet', 'Ma recommandation' ), 'questions' => array( 'mon-trajet/questions', 'Mes questions' ), 'inscription' => array( 'mon-trajet/inscription', 'Inscription' ) ),
		'pour-moi'      => array( 'resultat' => array( 'pour-moi', 'Résultat comparé' ), 'carte' => array( 'pour-moi/carte', 'Carte' ), 'detail' => array( 'pour-moi/detail', 'Détail itinéraire' ) ),
		'tous-ensemble' => array( 'compteur' => array( 'tous-ensemble', 'Compteur' ), 'moi' => array( 'tous-ensemble/moi-et-les-autres', 'Moi et les autres' ) ),
		'mon-suivi'     => array( 'trajets' => array( 'mon-suivi', 'Mes trajets' ), 'bilan' => array( 'mon-suivi/bilan', 'Mon bilan CO₂' ) ),
	);
	$section = co2mpare_section( $ecran );
	if ( empty( $groupes[ $section ] ) ) {
		return '';
	}
	$html = '';
	foreach ( $groupes[ $section ] as $cle => list( $chemin, $libelle ) ) {
		if ( 'inscription' === $cle && is_user_logged_in() ) {
			continue;
		}
		$html .= sprintf( '<a class="co2-pastille" href="%s" data-lien-trajet%s>%s</a>', esc_url( co2mpare_url( $chemin ) ), $cle === $ecran ? ' aria-current="page"' : '', esc_html( $libelle ) );
	}
	return '<nav class="co2-onglets" aria-label="Sous-sections">' . $html . '</nav>';
}

/** Champ d’adresse avec suggestions (Photon). */
function co2mpare_champ_adresse( $nom, $placeholder, $icone, $position = false ) {
	$id = 'co2-' . $nom . '-' . wp_rand( 100, 999 );
	ob_start();
	?>
	<div class="co2-champ co2-champ-adresse" data-adresse="<?php echo esc_attr( $nom ); ?>">
		<?php echo co2mpare_icone( $icone ); // phpcs:ignore ?>
		<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $nom ); ?>" type="text" placeholder="<?php echo esc_attr( $placeholder ); ?>" aria-label="<?php echo esc_attr( $placeholder ); ?>" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-liste" required maxlength="140">
		<?php if ( $position ) : ?>
			<button type="button" class="co2-icone-bouton" data-action="ma-position" title="Utiliser ma position" aria-label="Utiliser ma position"><?php echo co2mpare_icone( 'cible' ); // phpcs:ignore ?></button>
		<?php endif; ?>
		<ul class="co2-suggestions" id="<?php echo esc_attr( $id ); ?>-liste" role="listbox" hidden></ul>
	</div>
	<?php
	return ob_get_clean();
}

/** Formulaire de saisie du trajet (accueil et « Modifier mon trajet »). */
function co2mpare_formulaire_trajet( $avec_heure = false, $libelles = array() ) {
	ob_start();
	?>
	<form class="co2-formulaire-trajet co2-verre" data-formulaire-trajet novalidate>
		<?php echo co2mpare_champ_adresse( 'depart', $libelles['depart'] ?? 'Point de départ', 'depart', true ); // phpcs:ignore ?>
		<?php echo co2mpare_champ_adresse( 'arrivee', $libelles['arrivee'] ?? 'Arrivée', 'arrivee' ); // phpcs:ignore ?>
		<label class="co2-champ co2-champ-mode">
			<?php echo co2mpare_icone( 'voiture' ); // phpcs:ignore ?>
			<span class="screen-reader-text">Mode habituel</span>
			<select name="mode">
				<option value="voiture"><?php echo esc_html( $libelles['voiture'] ?? 'Voiture' ); ?></option>
				<option value="velo"><?php echo esc_html( $libelles['velo'] ?? 'Vélo' ); ?></option>
				<option value="transports"><?php echo esc_html( $libelles['transports'] ?? 'Transports' ); ?></option>
			</select>
			<?php echo co2mpare_icone( 'chevron' ); // phpcs:ignore ?>
		</label>
		<?php if ( $avec_heure ) : ?>
			<label class="co2-champ co2-champ-heure">
				<?php echo co2mpare_icone( 'horloge' ); // phpcs:ignore ?>
				<span class="screen-reader-text">Heure de départ</span>
				<input type="time" name="heure" value="08:15" required>
			</label>
		<?php endif; ?>
		<button type="submit" class="co2-bouton co2-bouton-plein"><?php echo esc_html( $libelles['comparer'] ?? 'Comparer' ); ?></button>
		<p class="co2-erreur-formulaire" role="alert" hidden></p>
	</form>
	<?php
	return ob_get_clean();
}

/** Encart pour les visiteurs non connectés. */
function co2mpare_invitation( $texte ) {
	return '<div class="co2-verre co2-invitation"><h2>Connecte-toi pour continuer</h2><p>' . esc_html( $texte ) . '</p>'
		. '<p class="co2-actions"><a class="co2-bouton co2-bouton-plein" href="' . esc_url( co2mpare_url( 'mon-trajet/inscription' ) ) . '">Créer un compte</a>'
		. '<a class="co2-bouton" href="' . esc_url( co2mpare_url( 'connexion' ) ) . '">J’ai déjà un compte</a></p></div>';
}

/* -------------------------------------------------------------------------
 * Écrans
 * ---------------------------------------------------------------------- */

add_shortcode( 'co2mpare_ecran', function () {
	$ecran   = co2mpare_ecran_courant();
	$fichier = get_theme_file_path( '/inc/ecrans/' . $ecran . '.php' );
	ob_start();
	echo '<div class="co2-ecran co2-ecran-' . esc_attr( $ecran ) . '" data-ecran="' . esc_attr( $ecran ) . '">';
	echo co2mpare_onglets( $ecran ); // phpcs:ignore WordPress.Security.EscapeOutput
	if ( file_exists( $fichier ) ) {
		include $fichier;
	} else {
		echo '<article class="co2-verre co2-texte"><h1>' . esc_html( get_the_title() ) . '</h1>' . apply_filters( 'the_content', get_post_field( 'post_content', get_queried_object_id() ) ) . '</article>'; // phpcs:ignore
	}
	echo '</div>';
	return ob_get_clean();
} );

/** Classe ajoutée au <body> : thème clair (carte) ou sombre (photo). */
add_filter( 'body_class', function ( $classes ) {
	$ecran     = co2mpare_ecran_courant();
	$classes[] = 'co2-page-' . ( $ecran ?: 'autre' );
	$classes[] = in_array( $ecran, array( 'recommandation', 'carte' ), true ) ? 'co2-clair' : 'co2-sombre';
	return $classes;
} );
