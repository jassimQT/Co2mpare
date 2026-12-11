<?php
/** Feuilles de style et scripts du thème. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	$v     = CO2MPARE_VERSION . '.' . filemtime( get_theme_file_path( '/assets/js/co2mpare.js' ) );
	$ecran = co2mpare_ecran_courant();
	$carte = in_array( $ecran, array( 'recommandation', 'carte' ), true );

	wp_enqueue_style( 'co2mpare', get_theme_file_uri( '/assets/css/co2mpare.css' ), array(), CO2MPARE_VERSION . '.' . filemtime( get_theme_file_path( '/assets/css/co2mpare.css' ) ) );

	$page_carte = get_page_by_path( 'pour-moi/carte' );
	if ( ! $page_carte || 'publish' !== $page_carte->post_status ) {
		wp_add_inline_style( 'co2mpare', '.co2-page a[href*="/pour-moi/carte/"] { display: none; }' );
	}

	$deps = array();
	if ( $carte ) {
		wp_enqueue_style( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
		wp_enqueue_script( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', array( 'in_footer' => true ) );
		$deps[] = 'leaflet';
	}
	wp_enqueue_script( 'co2mpare', get_theme_file_uri( '/assets/js/co2mpare.js' ), $deps, $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'co2mpare', 'window.CO2MPARE = ' . wp_json_encode( array(
		'api'       => esc_url_raw( rest_url( 'co2mpare/v1/' ) ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'connecte'  => is_user_logged_in(),
		'ecran'     => $ecran,
		'accueil'   => home_url( '/' ),
		'urls'      => array(
			'recommandation' => co2mpare_url( 'mon-trajet' ),
			'questions'      => co2mpare_url( 'mon-trajet/questions' ),
			'inscription'    => co2mpare_url( 'mon-trajet/inscription' ),
			'resultat'       => co2mpare_url( 'pour-moi' ),
			'carte'          => co2mpare_url( 'pour-moi/carte' ),
			'detail'         => co2mpare_url( 'pour-moi/detail' ),
			'trajets'        => co2mpare_url( 'mon-suivi' ),
			'bilan'          => co2mpare_url( 'mon-suivi/bilan' ),
			'connexion'      => co2mpare_url( 'connexion' ),
		),
	) ) . ';', 'before' );
} );

// Le thème parent charge sa propre feuille ; on garde seulement la nôtre sur le site.
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'twentytwentyfive-style' );
}, 20 );
