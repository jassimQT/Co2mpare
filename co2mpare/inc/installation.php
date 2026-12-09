<?php
/**
 * Pages du site, type de contenu « trajet », réglages et données de démonstration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Réglages (Réglages > cO²mpare)
 * ---------------------------------------------------------------------- */

function co2mpare_reglages_defaut() {
	return array(
		'conso_l_100'      => 6.5,   // Consommation moyenne d’une voiture essence (L/100 km).
		'prix_carburant'   => 1.75,  // Prix de l’essence (€/L) — à mettre à jour.
		'usure_km'         => 0.07,  // Usure, entretien, pneus (€/km).
		'parking'          => 2.00,  // Stationnement à destination (€).
		'recherche_place'  => 8,     // Minutes pour trouver une place.
		'ticket_transport' => 2.40,  // Ticket STIB/Brupass à l’unité (€) — à vérifier sur stib.brussels.
		'train_km'         => 0.16,  // Train SNCB hors Bruxelles, estimation (€/km, 2e classe) — à vérifier sur sncb.be.
		'ticket_regional'  => 2.60,  // Ticket TEC ou De Lijn à l’unité, estimation (€) — à vérifier sur letec.be / delijn.be.
		'objectif_kg'      => 50,    // Objectif mensuel de CO₂ évité proposé par défaut (kg).
		'tomtom_cle'       => '',    // Clé TomTom (facultative) pour le calque « trafic dense ».
		'geoapify_cle'     => '',
	);
}

function co2mpare_reglage( $cle ) {
	$valeurs = wp_parse_args( (array) get_option( 'co2mpare_reglages', array() ), co2mpare_reglages_defaut() );
	return $valeurs[ $cle ] ?? null;
}

add_action( 'admin_menu', function () {
	add_options_page( 'cO²mpare', 'cO²mpare', 'manage_options', 'co2mpare', 'co2mpare_page_reglages' );
} );

add_action( 'admin_init', function () {
	register_setting( 'co2mpare', 'co2mpare_reglages', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $entree ) {
			$propre = array();
			foreach ( co2mpare_reglages_defaut() as $cle => $defaut ) {
				$valeur         = $entree[ $cle ] ?? $defaut;
				$propre[ $cle ] = is_string( $defaut ) ? sanitize_text_field( $valeur ) : (float) str_replace( ',', '.', (string) $valeur );
			}
			return $propre;
		},
	) );
} );

function co2mpare_page_reglages() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$libelles = array(
		'conso_l_100'      => 'Consommation voiture (L/100 km)',
		'prix_carburant'   => 'Prix du carburant (€/L)',
		'usure_km'         => 'Usure et entretien (€/km)',
		'parking'          => 'Stationnement à destination (€)',
		'recherche_place'  => 'Recherche d’une place (minutes)',
		'ticket_transport' => 'Ticket STIB / Brupass à l’unité (€)',
		'train_km'         => 'Train SNCB hors Bruxelles (€/km, estimation)',
		'ticket_regional'  => 'Ticket TEC ou De Lijn à l’unité (€, estimation)',
		'objectif_kg'      => 'Objectif mensuel par défaut (kg de CO₂ évités)',
		'tomtom_cle'       => 'Clé API TomTom (facultative, calque trafic)',
		'geoapify_cle'     => 'Clé API Geoapify (test local)',
	);
	$message = '';
	if ( isset( $_POST['co2mpare_demo'] ) && check_admin_referer( 'co2mpare_demo' ) ) {
		if ( 'creer' === $_POST['co2mpare_demo'] ) {
			$nombre  = co2mpare_generer_demo();
			$message = sprintf( '%d trajets de démonstration créés.', $nombre );
		} else {
			$nombre  = co2mpare_supprimer_demo();
			$message = sprintf( '%d éléments de démonstration supprimés.', $nombre );
		}
	}
	?>
	<div class="wrap">
		<h1>Réglages cO²mpare</h1>
		<?php if ( $message ) : ?><div class="notice notice-success"><p><?php echo esc_html( $message ); ?></p></div><?php endif; ?>
		<p>Ces valeurs servent à calculer le coût et le temps de la voiture. Les prix changent souvent : vérifie-les auprès des sources officielles (SPF Économie pour les carburants, STIB, SNCB, TEC et De Lijn pour les tickets).</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'co2mpare' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $libelles as $cle => $libelle ) : ?>
					<tr>
						<th scope="row"><label for="co2-<?php echo esc_attr( $cle ); ?>"><?php echo esc_html( $libelle ); ?></label></th>
						<td><input type="<?php echo 'geoapify_cle' === $cle ? 'password' : 'text'; ?>" autocomplete="off" class="regular-text" id="co2-<?php echo esc_attr( $cle ); ?>" name="co2mpare_reglages[<?php echo esc_attr( $cle ); ?>]" value="<?php echo esc_attr( (string) co2mpare_reglage( $cle ) ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr>
		<h2>Données de démonstration</h2>
		<p>Crée quelques comptes fictifs (« demo-… ») et leurs trajets sur six mois, pour que les pages « Tous ensemble » ne soient pas vides pendant une présentation. Ces données sont marquées et peuvent être supprimées à tout moment.</p>
		<form method="post">
			<?php wp_nonce_field( 'co2mpare_demo' ); ?>
			<button class="button" name="co2mpare_demo" value="creer">Générer des données de démonstration</button>
			<button class="button" name="co2mpare_demo" value="supprimer">Supprimer les données de démonstration</button>
		</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Type de contenu « trajet » (un trajet enregistré par un utilisateur)
 * ---------------------------------------------------------------------- */

add_action( 'init', function () {
	register_post_type( 'co2_trajet', array(
		'labels'       => array(
			'name'          => 'Trajets',
			'singular_name' => 'Trajet',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-location-alt',
		'supports'     => array( 'title', 'author' ),
	) );
} );

/**
 * Enregistre un trajet pour un utilisateur.
 *
 * @param int   $user_id Auteur.
 * @param array $d       depart, arrivee (libellé, lat, lon), mode, km, temps_min, co2_g, co2_voiture_g, cout, cout_voiture, favori.
 * @param string|null $date Date MySQL (facultatif, pour les données de démonstration).
 */
function co2mpare_enregistrer_trajet( $user_id, $d, $date = null ) {
	$evite    = max( 0, (float) $d['co2_voiture_g'] - (float) $d['co2_g'] );
	$economie = max( 0, (float) $d['cout_voiture'] - (float) $d['cout'] );
	$post     = array(
		'post_type'   => 'co2_trajet',
		'post_status' => 'publish',
		'post_author' => $user_id,
		'post_title'  => $d['depart']['libelle'] . ' → ' . $d['arrivee']['libelle'],
	);
	if ( $date ) {
		$post['post_date']     = $date;
		$post['post_date_gmt'] = get_gmt_from_date( $date );
	}
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	update_post_meta( $id, '_co2_mode', $d['mode'] );
	update_post_meta( $id, '_co2_km', round( (float) $d['km'], 2 ) );
	update_post_meta( $id, '_co2_evite_g', round( $evite ) );
	update_post_meta( $id, '_co2_economie', round( $economie, 2 ) );
	update_post_meta( $id, '_co2_km_voiture', round( (float) ( $d['km_voiture'] ?? $d['km'] ), 2 ) );
	update_post_meta( $id, '_co2_favori', empty( $d['favori'] ) ? 0 : 1 );
	// wp_slash : update_post_meta retire les « \ », ce qui casserait le JSON (ex. « Eug\u00e8ne »).
	update_post_meta( $id, '_co2_details', wp_slash( wp_json_encode( array(
		'depart'    => $d['depart'],
		'arrivee'   => $d['arrivee'],
		'temps_min' => (int) $d['temps_min'],
		'co2_g'     => round( (float) $d['co2_g'] ),
		'cout'      => round( (float) $d['cout'], 2 ),
	), JSON_UNESCAPED_UNICODE ) ) );
	return $id;
}

/* -------------------------------------------------------------------------
 * Pages du site (créées une seule fois, puis à chaque nouvelle version)
 * ---------------------------------------------------------------------- */

function co2mpare_pages() {
	return array(
		'mon-trajet'        => array( 'Ma recommandation', '' ),
		'questions'         => array( 'Mes questions', 'mon-trajet' ),
		'inscription'       => array( 'Inscription', 'mon-trajet' ),
		'pour-moi'          => array( 'Résultat comparé', '' ),
		'carte'             => array( 'Carte', 'pour-moi' ),
		'detail'            => array( 'Détail itinéraire', 'pour-moi' ),
		'tous-ensemble'     => array( 'Compteur', '' ),
		'moi-et-les-autres' => array( 'Moi et les autres', 'tous-ensemble' ),
		'mon-suivi'         => array( 'Mes trajets', '' ),
		'bilan'             => array( 'Mon bilan CO₂', 'mon-suivi' ),
		'connexion'         => array( 'Connexion', '' ),
		'mentions-legales'  => array( 'Mentions légales', '' ),
		'faq'               => array( 'FAQ', '' ),
		'nos-reseaux'       => array( 'Nos réseaux', '' ),
	);
}

add_action( 'init', function () {
	if ( get_option( 'co2mpare_pages_version' ) === CO2MPARE_VERSION ) {
		return;
	}
	$ids = array();
	foreach ( co2mpare_pages() as $slug => list( $titre, $parent ) ) {
		$chemin   = $parent ? $parent . '/' . $slug : $slug;
		$existant = get_page_by_path( $chemin );
		if ( $existant ) {
			$ids[ $slug ] = $existant->ID;
			continue;
		}
		$ids[ $slug ] = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $titre,
			'post_name'    => $slug,
			'post_parent'  => $parent ? (int) ( $ids[ $parent ] ?? 0 ) : 0,
			'post_content' => '',
		) );
	}
	if ( ! empty( $ids['mentions-legales'] ) ) {
		update_option( 'wp_page_for_privacy_policy', (int) $ids['mentions-legales'] );
	}
	update_option( 'co2mpare_pages_version', CO2MPARE_VERSION );
	flush_rewrite_rules( false );
}, 20 );

// L’ancienne page du prototype renvoie vers « Pour moi » en gardant le trajet saisi.
add_action( 'template_redirect', function () {
	if ( is_page( 'resultats' ) ) {
		$cible = add_query_arg( array_map( 'rawurlencode', wp_unslash( $_GET ) ), home_url( '/pour-moi/' ) );
		wp_safe_redirect( $cible, 301 );
		exit;
	}
} );

/* -------------------------------------------------------------------------
 * Données de démonstration
 * ---------------------------------------------------------------------- */

function co2mpare_generer_demo() {
	$lieux = array(
		array( 'Bruxelles-Midi', 50.8357, 4.3363 ),
		array( 'ULB Solbosch', 50.8126, 4.3817 ),
		array( 'Ixelles', 50.8333, 4.3667 ),
		array( 'Gare Centrale', 50.8455, 4.3571 ),
		array( 'Schaerbeek', 50.8676, 4.3737 ),
		array( 'ISFSC', 50.8466, 4.3809 ),
		array( 'Etterbeek', 50.8361, 4.3864 ),
		array( 'Sablon', 50.8402, 4.3557 ),
		array( 'Saint-Gilles', 50.8270, 4.3459 ),
		array( 'Flagey', 50.8275, 4.3721 ),
		array( 'Uccle', 50.8018, 4.3373 ),
		array( 'Louise', 50.8366, 4.3584 ),
	);
	$prenoms = array( 'demo-alex', 'demo-sam', 'demo-noa', 'demo-lou', 'demo-yanis', 'demo-ines' );
	$total   = 0;
	foreach ( $prenoms as $login ) {
		$user = get_user_by( 'login', $login );
		$uid  = $user ? $user->ID : wp_insert_user( array(
			'user_login' => $login,
			'user_pass'  => wp_generate_password( 24 ),
			'user_email' => $login . '@exemple.invalid',
			'role'       => 'subscriber',
		) );
		if ( is_wp_error( $uid ) ) {
			continue;
		}
		update_user_meta( $uid, '_co2mpare_demo', 1 );
		// Six mois de trajets, en progression (la communauté grandit).
		for ( $mois = 5; $mois >= 0; $mois-- ) {
			$nb = wp_rand( 1, 3 ) + ( 5 - $mois );
			for ( $i = 0; $i < $nb; $i++ ) {
				list( $a, $b ) = array_rand( $lieux, 2 );
				$km    = co2mpare_distance_km( $lieux[ $a ][1], $lieux[ $a ][2], $lieux[ $b ][1], $lieux[ $b ][2] ) * 1.3;
				$mode  = wp_rand( 0, 1 ) ? 'velo' : 'transports';
				$fact  = co2mpare_facteurs();
				$co2v  = $km * $fact['voiture'];
				$co2   = 'velo' === $mode ? 0 : $km * $fact['tram'];
				$coutv = co2mpare_cout_voiture( $km )['total'];
				$cout  = 'velo' === $mode ? 0 : (float) co2mpare_reglage( 'ticket_transport' );
				$jour  = wp_rand( 1, 27 );
				$date  = gmdate( 'Y-m-d H:i:s', strtotime( sprintf( 'first day of -%d month', $mois ) ) + ( $jour * DAY_IN_SECONDS ) + wp_rand( 7, 19 ) * HOUR_IN_SECONDS );
				if ( strtotime( $date ) > time() ) {
					$date = gmdate( 'Y-m-d H:i:s', time() - wp_rand( 1, 72 ) * HOUR_IN_SECONDS );
				}
				$id = co2mpare_enregistrer_trajet( $uid, array(
					'depart'        => array( 'libelle' => $lieux[ $a ][0], 'lat' => $lieux[ $a ][1], 'lon' => $lieux[ $a ][2] ),
					'arrivee'       => array( 'libelle' => $lieux[ $b ][0], 'lat' => $lieux[ $b ][1], 'lon' => $lieux[ $b ][2] ),
					'mode'          => $mode,
					'km'            => $km,
					'km_voiture'    => $km,
					'temps_min'     => (int) round( $km / ( 'velo' === $mode ? 15 : 18 ) * 60 ),
					'co2_g'         => $co2,
					'co2_voiture_g' => $co2v,
					'cout'          => $cout,
					'cout_voiture'  => $coutv,
					'favori'        => 0,
				), $date );
				if ( ! is_wp_error( $id ) ) {
					update_post_meta( $id, '_co2mpare_demo', 1 );
					$total++;
				}
			}
		}
	}
	co2mpare_vider_cache_stats();
	return $total;
}

function co2mpare_supprimer_demo() {
	$total = 0;
	$posts = get_posts( array( 'post_type' => 'co2_trajet', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_co2mpare_demo', 'post_status' => 'any' ) );
	foreach ( $posts as $id ) {
		wp_delete_post( $id, true );
		$total++;
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( get_users( array( 'meta_key' => '_co2mpare_demo', 'fields' => 'ID' ) ) as $uid ) {
		wp_delete_user( (int) $uid );
		$total++;
	}
	co2mpare_vider_cache_stats();
	return $total;
}
