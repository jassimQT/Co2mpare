<?php
/** Blocs, affichage des pages et accès à l’atelier. */
defined( 'ABSPATH' ) || exit;

function atelier_sections() {
	static $sections;
	$sections ??= json_decode( file_get_contents( __DIR__ . '/sections.json' ), true );
	return $sections;
}
function atelier_rendre_section( $attrs ) {
	$cle = $attrs['section'] ?? '';
	$section = atelier_sections()[ $cle ] ?? null;
	if ( ! $section ) { return ''; }
	$valeurs = array_map( 'sanitize_text_field', array_intersect_key( (array) ( $attrs['valeurs'] ?? array() ), $section['fields'] ) );
	$libelle_atelier = static fn( $id, $defaut ) => $valeurs[ $id ] ?? $defaut;
	if ( $valeurs ) {
		$GLOBALS['atelier_libelles'][ $cle ] = $valeurs;
	}
	ob_start();
	include __DIR__ . '/sections/' . $cle . '.php';
	return ob_get_clean();
}
add_action( 'init', static function () {
	register_block_type( 'co2mpare/section-interactive', array(
		'api_version' => 3, 'attributes' => array( 'section' => array( 'type' => 'string' ), 'valeurs' => array( 'type' => 'object' ) ),
		'render_callback' => 'atelier_rendre_section',
	) );
	register_block_type( 'co2mpare/etat-session', array(
		'api_version' => 3, 'attributes' => array( 'member' => array( 'type' => 'boolean', 'default' => false ) ),
		'render_callback' => static fn( $a, $html ) => is_user_logged_in() === $a['member'] ? $html : '',
	) );
} );
add_action( 'wp_footer', static function () {
	if ( ! empty( $GLOBALS['atelier_libelles'] ) ) {
		wp_add_inline_script( 'co2mpare', 'window.co2AtelierTextes = ' . wp_json_encode( $GLOBALS['atelier_libelles'], JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}
}, 1 );
add_action( 'enqueue_block_editor_assets', static function () {
	wp_enqueue_script( 'atelier-editeur', get_theme_file_uri( '/atelier/editeur.js' ), array( 'wp-blocks','wp-block-editor','wp-components','wp-element' ), '1', true );
	wp_localize_script( 'atelier-editeur', 'atelierSections', atelier_sections() );
} );
function atelier_installer_pages() {
	foreach ( glob( __DIR__ . '/pages/*.html' ) as $file ) {
		$path = str_replace( '--', '/', basename( $file, '.html' ) );
		$page = get_page_by_path( $path );
		if ( 'accueil' === $path && ! $page ) {
			$id = wp_insert_post( array( 'post_type'=>'page','post_status'=>'publish','post_title'=>'Accueil','post_name'=>'accueil' ), true );
			if ( is_wp_error( $id ) ) { continue; }
			$page = get_post( $id );
		}
		if ( ! $page || 'publish' !== $page->post_status ) { continue; }
		if ( ! get_post_meta( $page->ID, '_atelier_page', true ) ) {
			if ( trim( $page->post_content ) ) { wp_save_post_revision( $page->ID ); }
			$result = wp_update_post( wp_slash( array( 'ID'=>$page->ID,'post_content'=>file_get_contents( $file ) ) ), true );
			if ( is_wp_error( $result ) ) { continue; }
			update_post_meta( $page->ID, '_atelier_page', 1 );
		}
		if ( 'accueil' === $path ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $page->ID );
		}
	}
}
add_action( 'after_switch_theme', 'atelier_installer_pages' );
add_filter( 'pre_do_shortcode_tag', static function ( $out, $tag ) {
	if ( 'co2mpare_visuel' === $tag && is_page() && has_post_thumbnail() && 'recommandation' !== co2mpare_ecran_courant() ) {
		return '<div class="co2-fond">' . get_the_post_thumbnail( get_queried_object_id(), 'full', array( 'class'=>'co2-fond-image' ) ) . '</div>';
	}
	if ( 'co2mpare_ecran' !== $tag || ! is_page() || ! get_post_meta( get_queried_object_id(), '_atelier_page', true ) ) { return $out; }
	$page = get_queried_object();
	$ecran = co2mpare_ecran_courant();
	return '<div class="co2-ecran co2-ecran-' . esc_attr( $ecran ) . '" data-ecran="' . esc_attr( $ecran ) . '">' . co2mpare_onglets( $ecran ) . ( post_password_required( $page ) ? get_the_password_form( $page ) : do_blocks( $page->post_content ) ) . '</div>';
}, 10, 2 );
add_action( 'after_setup_theme', static function () { add_theme_support( 'post-thumbnails' ); add_theme_support( 'custom-logo' ); } );
add_filter( 'do_shortcode_tag', static function ( $out, $tag ) {
	if ( 'co2mpare_entete' === $tag && has_custom_logo() ) {
		$out = preg_replace_callback( '~(<a class="co2-marque"[^>]*>).*?(</a>)~s', static fn( $m ) => $m[1] . wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'medium', false, array( 'style'=>'max-width:126px;height:auto' ) ) . $m[2], $out, 1 );
	}
	return $out;
}, 10, 2 );
require __DIR__ . '/tableau-de-bord.php';
