<?php
/**
 * Routes REST du thème : /wp-json/co2mpare/v1/…
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CO2MPARE_MOIS = array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );

function co2mpare_mois( $n, $court = false ) {
	$i = ( (int) $n - 1 ) % 12;
	if ( $court ) {
		$courts = array( 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
		return $courts[ $i ];
	}
	return CO2MPARE_MOIS[ $i ];
}

function co2mpare_vider_cache_stats() {
	delete_transient( 'co2_stats_communaute_reels' );
}

function co2mpare_lieu( $req, $prefixe ) {
	$lat = (float) $req->get_param( $prefixe . 'lat' );
	$lon = (float) $req->get_param( $prefixe . 'lon' );
	if ( $lat < 49 || $lat > 52 || $lon < 2 || $lon > 7 ) {
		return new WP_Error( 'co2_lieu', 'Choisis une adresse en Belgique dans la liste proposée.', array( 'status' => 400 ) );
	}
	return array(
		'libelle' => sanitize_text_field( (string) $req->get_param( $prefixe ) ) ?: sprintf( '%.4f, %.4f', $lat, $lon ),
		'lat'     => round( $lat, 6 ),
		'lon'     => round( $lon, 6 ),
	);
}

function co2mpare_connecte() {
	return is_user_logged_in() ? true : new WP_Error( 'co2_connexion', 'Connecte-toi pour utiliser cette fonction.', array( 'status' => 401 ) );
}

/*
 * Sécurité : par défaut, WordPress liste publiquement les comptes sur /wp-json/wp/v2/users
 * (dont l’identifiant de l’administrateur). On réserve cette liste aux personnes connectées.
 */
add_filter( 'rest_pre_dispatch', function ( $resultat, $serveur, $req ) {
	if ( null === $resultat && 0 === strpos( $req->get_route(), '/wp/v2/users' ) && ! is_user_logged_in() ) {
		return new WP_Error( 'rest_forbidden', 'Accès réservé.', array( 'status' => 401 ) );
	}
	return $resultat;
}, 10, 3 );

add_action( 'rest_api_init', function () {
	$ns = 'co2mpare/v1';

	/* --- Adresses (Photon) ------------------------------------------------ */
	register_rest_route( $ns, '/adresses', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			$q = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
			if ( mb_strlen( $q ) < 2 ) {
				return array();
			}
			$cle_geoapify = (string) co2mpare_reglage( 'geoapify_cle' );
			if ( '' !== $cle_geoapify ) {
				$geoapify_url = add_query_arg( array(
					'text'   => rawurlencode( str_replace( '’', "'", $q ) ),
					'filter' => 'countrycode:be',
					'bias'   => 'proximity:4.352,50.846',
					'lang'   => 'fr',
					'format' => 'json',
					'limit'  => 6,
					'apiKey' => rawurlencode( $cle_geoapify ),
				), 'https://api.geoapify.com/v1/geocode/autocomplete' );
				$geoapify = co2mpare_http_json( $geoapify_url, DAY_IN_SECONDS, array( 'timeout' => 5 ) );
				$commune = sanitize_title( trim( explode( ',', $q, 2 )[1] ?? '' ) );
				$prioritaires = array();
				$suggestions = array();
				if ( ! is_wp_error( $geoapify ) ) {
					foreach ( $geoapify['results'] ?? array() as $adresse ) {
						$nom = $adresse['address_line1'] ?? '';
						if ( ! $nom || ! is_numeric( $adresse['lat'] ?? null ) || ! is_numeric( $adresse['lon'] ?? null ) ) {
							continue;
						}
						$lieu = array(
							'libelle' => $nom,
							'detail'  => $adresse['address_line2'] ?? '',
							'lat'     => (float) $adresse['lat'],
							'lon'     => (float) $adresse['lon'],
						);
						if ( $commune && in_array( $commune, array_map( 'sanitize_title', array( $adresse['city'] ?? '', $adresse['municipality'] ?? '', $adresse['district'] ?? '' ) ), true ) ) {
							$prioritaires[] = $lieu;
						} else {
							$suggestions[] = $lieu;
						}
					}
				}
				if ( $prioritaires || $suggestions ) {
					return array_merge( $prioritaires, $suggestions );
				}
			}
			$url  = add_query_arg( array( 'q' => $q, 'lat' => 50.846, 'lon' => 4.352, 'limit' => 12, 'lang' => 'fr', 'bbox' => '2.5,49.45,6.45,51.55' ), 'https://photon.komoot.io/api/' );
			$data = co2mpare_http_json( $url, DAY_IN_SECONDS );
			if ( is_wp_error( $data ) ) {
				return new WP_Error( 'co2_adresses', 'Recherche d’adresse indisponible pour le moment.', array( 'status' => 502 ) );
			}
			return co2mpare_formater_photon( $data['features'] ?? array() );
		},
	) );

	register_rest_route( $ns, '/adresse-inverse', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			$url  = add_query_arg( array( 'lat' => (float) $req['lat'], 'lon' => (float) $req['lon'], 'lang' => 'fr' ), 'https://photon.komoot.io/reverse' );
			$data = co2mpare_http_json( $url, DAY_IN_SECONDS );
			$res  = is_wp_error( $data ) ? array() : co2mpare_formater_photon( $data['features'] ?? array() );
			return $res ? $res[0] : array( 'libelle' => 'Ma position', 'detail' => '', 'lat' => (float) $req['lat'], 'lon' => (float) $req['lon'] );
		},
	) );

	/* --- Comparaison ----------------------------------------------------- */
	register_rest_route( $ns, '/comparer', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			$dep = co2mpare_lieu( $req, 'd' );
			$arr = co2mpare_lieu( $req, 'a' );
			if ( is_wp_error( $dep ) ) {
				return $dep;
			}
			if ( is_wp_error( $arr ) ) {
				return $arr;
			}
			if ( co2mpare_distance_km( $dep['lat'], $dep['lon'], $arr['lat'], $arr['lon'] ) < 0.2 ) {
				return new WP_Error( 'co2_court', 'Le départ et l’arrivée sont presque au même endroit.', array( 'status' => 400 ) );
			}
			$heure = preg_match( '/^\d{1,2}:\d{2}$/', (string) $req['h'] ) ? $req['h'] : '08:15';
			$cle   = 'co2_cmp_' . md5( wp_json_encode( array( $dep, $arr, $heure, co2mpare_horaire( $heure )->format( 'Y-m-d' ), get_option( 'co2mpare_reglages' ) ) ) );
			$cache = get_transient( $cle );
			if ( false !== $cache ) {
				return $cache;
			}
			$res = co2mpare_comparer( $dep, $arr, $heure );
			if ( is_wp_error( $res ) ) {
				$res->add_data( array( 'status' => 502 ) );
				return $res;
			}
			set_transient( $cle, $res, 15 * MINUTE_IN_SECONDS );
			return $res;
		},
	) );

	/* --- Calques de carte ------------------------------------------------ */
	register_rest_route( $ns, '/villo', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$s = co2mpare_villo_stations();
			return is_wp_error( $s ) ? new WP_Error( 'co2_villo', 'Stations Villo! indisponibles pour le moment.', array( 'status' => 502 ) ) : $s;
		},
	) );

	register_rest_route( $ns, '/parkings', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$p = co2mpare_parkings_pr();
			if ( is_wp_error( $p ) ) {
				$p->add_data( array( 'status' => 503 ) );
			}
			return $p;
		},
	) );

	/* --- Comptes --------------------------------------------------------- */
	register_rest_route( $ns, '/inscription', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'co2mpare_api_inscription',
	) );

	register_rest_route( $ns, '/connexion', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			$champs = array();
			if ( '' === trim( (string) $req['identifiant'] ) ) {
				$champs['identifiant'] = 'Indique ton nom d’utilisateur ou ton e-mail.';
			}
			if ( '' === (string) $req['mdp'] ) {
				$champs['mdp'] = 'Indique ton mot de passe.';
			}
			if ( $champs ) {
				return new WP_Error( 'co2_connexion_vide', 'Remplis ton identifiant et ton mot de passe.', array( 'status' => 400, 'champs' => $champs ) );
			}
			$user = wp_signon( array(
				'user_login'    => sanitize_text_field( (string) $req['identifiant'] ),
				'user_password' => (string) $req['mdp'],
				'remember'      => (bool) $req['souvenir'],
			), is_ssl() );
			if ( is_wp_error( $user ) ) {
				return new WP_Error( 'co2_connexion', 'Identifiant ou mot de passe incorrect.', array( 'status' => 403 ) );
			}
			return array( 'ok' => true, 'nom' => $user->display_name );
		},
	) );

	/* --- Trajets enregistrés -------------------------------------------- */
	register_rest_route( $ns, '/trajets', array(
		array(
			'methods'             => 'GET',
			'permission_callback' => 'co2mpare_connecte',
			'callback'            => 'co2mpare_api_lister_trajets',
		),
		array(
			'methods'             => 'POST',
			'permission_callback' => 'co2mpare_connecte',
			'callback'            => 'co2mpare_api_creer_trajet',
		),
	) );

	register_rest_route( $ns, '/trajets/(?P<id>\d+)', array(
		array(
			'methods'             => 'POST',
			'permission_callback' => 'co2mpare_connecte',
			'callback'            => function ( WP_REST_Request $req ) {
				$post = co2mpare_trajet_a_moi( (int) $req['id'] );
				if ( is_wp_error( $post ) ) {
					return $post;
				}
				update_post_meta( $post->ID, '_co2_favori', $req['favori'] ? 1 : 0 );
				return co2mpare_formater_trajet( $post );
			},
		),
		array(
			'methods'             => 'DELETE',
			'permission_callback' => 'co2mpare_connecte',
			'callback'            => function ( WP_REST_Request $req ) {
				$post = co2mpare_trajet_a_moi( (int) $req['id'] );
				if ( is_wp_error( $post ) ) {
					return $post;
				}
				wp_delete_post( $post->ID, true );
				co2mpare_vider_cache_stats();
				return array( 'ok' => true );
			},
		),
	) );

	/* --- Statistiques ---------------------------------------------------- */
	register_rest_route( $ns, '/stats/communaute', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'co2mpare_stats_communaute',
	) );

	register_rest_route( $ns, '/stats/moi', array(
		'methods'             => 'GET',
		'permission_callback' => 'co2mpare_connecte',
		'callback'            => 'co2mpare_stats_moi',
	) );

	register_rest_route( $ns, '/objectif', array(
		'methods'             => 'POST',
		'permission_callback' => 'co2mpare_connecte',
		'callback'            => function ( WP_REST_Request $req ) {
			$kg = max( 1, min( 1000, (int) $req['kg'] ) );
			update_user_meta( get_current_user_id(), '_co2mpare_objectif', $kg );
			return array( 'objectif_kg' => $kg );
		},
	) );

	register_rest_route( $ns, '/preferences', array(
		'methods'             => 'POST',
		'permission_callback' => 'co2mpare_connecte',
		'callback'            => function ( WP_REST_Request $req ) {
			$prefs = array(
				'reponses'       => array_map( 'sanitize_key', (array) $req['reponses'] ),
				'recommandation' => sanitize_key( (string) $req['recommandation'] ),
			);
			update_user_meta( get_current_user_id(), '_co2mpare_preferences', $prefs );
			return $prefs;
		},
	) );
} );

function co2mpare_formater_photon( $features ) {
	$res = array();
	foreach ( $features as $f ) {
		$p      = $f['properties'];
		$nom    = $p['name'] ?? trim( ( $p['street'] ?? '' ) . ' ' . ( $p['housenumber'] ?? '' ) );
		if ( '' === $nom ) {
			continue;
		}
		$rue    = isset( $p['name'], $p['street'] ) ? trim( $p['street'] . ' ' . ( $p['housenumber'] ?? '' ) ) : '';
		$ville  = $p['city'] ?? ( $p['district'] ?? ( $p['county'] ?? '' ) );
		$detail = implode( ', ', array_filter( array( $rue, trim( ( $p['postcode'] ?? '' ) . ' ' . $ville ) ) ) );
		$lat = (float) $f['geometry']['coordinates'][1];
		$lon = (float) $f['geometry']['coordinates'][0];
		// Photon renvoie souvent plusieurs objets OSM pour un même lieu (gare, arrêt, quai…) : on n'en garde qu'un.
		foreach ( $res as $deja ) {
			if ( $deja['libelle'] === $nom && ( $deja['detail'] === $detail || co2mpare_distance_km( $deja['lat'], $deja['lon'], $lat, $lon ) < 0.4 ) ) {
				continue 2;
			}
		}
		$res[] = array(
			'libelle' => $nom,
			'detail'  => $detail,
			'lat'     => $lat,
			'lon'     => $lon,
		);
	}
	return array_slice( $res, 0, 6 );
}

function co2mpare_api_inscription( WP_REST_Request $req ) {
	$login = sanitize_user( (string) $req['identifiant'], true );
	$email = sanitize_email( (string) $req['email'] );
	$mdp   = (string) $req['mdp'];
	$erreurs = array();
	if ( mb_strlen( $login ) < 3 ) {
		$erreurs['identifiant'] = 'Au moins 3 caractères (lettres, chiffres, - ou _).';
	} elseif ( username_exists( $login ) ) {
		$erreurs['identifiant'] = 'Ce nom d’utilisateur est déjà pris.';
	}
	if ( ! is_email( $email ) ) {
		$erreurs['email'] = 'Adresse e-mail invalide.';
	} elseif ( email_exists( $email ) ) {
		$erreurs['email'] = 'Un compte existe déjà avec cette adresse.';
	}
	if ( strlen( $mdp ) < 8 ) {
		$erreurs['mdp'] = 'Au moins 8 caractères.';
	}
	if ( $mdp !== (string) $req['mdp2'] ) {
		$erreurs['mdp2'] = 'Les deux mots de passe ne correspondent pas.';
	}
	if ( $erreurs ) {
		return new WP_Error( 'co2_inscription', 'Vérifie les champs indiqués.', array( 'status' => 400, 'champs' => $erreurs ) );
	}
	$uid = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => $mdp,
		'display_name' => $login,
		'role'         => 'subscriber',
	) );
	if ( is_wp_error( $uid ) ) {
		return new WP_Error( 'co2_inscription', $uid->get_error_message(), array( 'status' => 400 ) );
	}
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true, is_ssl() );
	return array( 'ok' => true, 'nom' => $login );
}

/* -------------------------------------------------------------------------
 * Trajets
 * ---------------------------------------------------------------------- */

function co2mpare_trajet_a_moi( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'co2_trajet' !== $post->post_type || (int) $post->post_author !== get_current_user_id() ) {
		return new WP_Error( 'co2_introuvable', 'Trajet introuvable.', array( 'status' => 404 ) );
	}
	return $post;
}

function co2mpare_formater_trajet( $post ) {
	$d    = json_decode( (string) get_post_meta( $post->ID, '_co2_details', true ), true ) ?: array();
	$ts   = strtotime( $post->post_date );
	return array(
		'id'          => $post->ID,
		'date'        => (int) gmdate( 'j', $ts ) . ' ' . co2mpare_mois( gmdate( 'n', $ts ), true ),
		'mois'        => co2mpare_mois( gmdate( 'n', $ts ) ) . ' ' . gmdate( 'Y', $ts ),
		'mode'        => get_post_meta( $post->ID, '_co2_mode', true ),
		'km'          => (float) get_post_meta( $post->ID, '_co2_km', true ),
		'co2_evite_g' => (int) get_post_meta( $post->ID, '_co2_evite_g', true ),
		'economie'    => (float) get_post_meta( $post->ID, '_co2_economie', true ),
		'favori'      => (bool) get_post_meta( $post->ID, '_co2_favori', true ),
		'depart'      => $d['depart'] ?? array( 'libelle' => '' ),
		'arrivee'     => $d['arrivee'] ?? array( 'libelle' => '' ),
		'temps_min'   => $d['temps_min'] ?? 0,
	);
}

function co2mpare_api_lister_trajets( WP_REST_Request $req ) {
	$args = array(
		'post_type'      => 'co2_trajet',
		'author'         => get_current_user_id(),
		'posts_per_page' => min( 50, max( 1, (int) ( $req['par_page'] ?: 6 ) ) ),
		'paged'          => max( 1, (int) $req['page'] ),
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $req['favori'] ) {
		$args['meta_query'] = array( array( 'key' => '_co2_favori', 'value' => 1 ) );
	}
	$q = new WP_Query( $args );
	return array(
		'trajets' => array_map( 'co2mpare_formater_trajet', $q->posts ),
		'total'   => (int) $q->found_posts,
		'pages'   => (int) $q->max_num_pages,
	);
}

function co2mpare_api_creer_trajet( WP_REST_Request $req ) {
	$lieu = function ( $v ) {
		$v = (array) $v;
		return array(
			'libelle' => sanitize_text_field( (string) ( $v['libelle'] ?? '' ) ),
			'lat'     => (float) ( $v['lat'] ?? 0 ),
			'lon'     => (float) ( $v['lon'] ?? 0 ),
		);
	};
	$mode = sanitize_key( (string) $req['mode'] );
	if ( ! in_array( $mode, array( 'voiture', 'velo', 'transports', 'combine' ), true ) ) {
		return new WP_Error( 'co2_mode', 'Mode de transport inconnu.', array( 'status' => 400 ) );
	}
	$borne = function ( $v, $max ) {
		return max( 0, min( $max, (float) $v ) );
	};
	$donnees = array(
		'depart'        => $lieu( $req['depart'] ),
		'arrivee'       => $lieu( $req['arrivee'] ),
		'mode'          => $mode,
		'km'            => $borne( $req['km'], 500 ),
		'km_voiture'    => $borne( $req['km_voiture'], 500 ),
		'temps_min'     => $borne( $req['temps_min'], 1440 ),
		'co2_g'         => $borne( $req['co2_g'], 200000 ),
		'co2_voiture_g' => $borne( $req['co2_voiture_g'], 200000 ),
		'cout'          => $borne( $req['cout'], 1000 ),
		'cout_voiture'  => $borne( $req['cout_voiture'], 1000 ),
		'favori'        => (bool) $req['favori'],
	);
	if ( '' === $donnees['depart']['libelle'] || '' === $donnees['arrivee']['libelle'] ) {
		return new WP_Error( 'co2_trajet', 'Trajet incomplet.', array( 'status' => 400 ) );
	}
	$id = co2mpare_enregistrer_trajet( get_current_user_id(), $donnees );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	co2mpare_vider_cache_stats();
	return co2mpare_formater_trajet( get_post( $id ) );
}

/* -------------------------------------------------------------------------
 * Statistiques
 * ---------------------------------------------------------------------- */

/** Totaux par mois (clé AAAA-MM) pour un utilisateur ou pour tous. */
function co2mpare_totaux_mensuels( $user_id = 0, $mois = 6 ) {
	global $wpdb;
	$depuis = gmdate( 'Y-m-01 00:00:00', strtotime( sprintf( 'first day of -%d month', $mois - 1 ) ) );
	$auteur = $user_id ? $wpdb->prepare( ' AND p.post_author = %d', $user_id ) : '';
	$lignes = $wpdb->get_results( $wpdb->prepare(
		"SELECT DATE_FORMAT(p.post_date, '%%Y-%%m') AS mois, COUNT(*) AS n, SUM(e.meta_value) AS evite, SUM(s.meta_value) AS economie
		 FROM {$wpdb->posts} p
		 JOIN {$wpdb->postmeta} e ON e.post_id = p.ID AND e.meta_key = '_co2_evite_g'
		 JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_co2_economie'
		 WHERE p.post_type = 'co2_trajet' AND p.post_status = 'publish' AND p.post_date >= %s {$auteur}
		 AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} demo
		  WHERE demo.post_id = p.ID AND demo.meta_key = '_co2mpare_demo' AND demo.meta_value = '1' )
		 GROUP BY mois",
		$depuis
	), OBJECT_K ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$res = array();
	for ( $i = $mois - 1; $i >= 0; $i-- ) {
		$ts    = strtotime( sprintf( 'first day of -%d month', $i ) );
		$cle   = gmdate( 'Y-m', $ts );
		$res[] = array(
			'cle'      => $cle,
			'libelle'  => ucfirst( co2mpare_mois( gmdate( 'n', $ts ) ) ),
			'n'        => (int) ( $lignes[ $cle ]->n ?? 0 ),
			'kg'       => round( (float) ( $lignes[ $cle ]->evite ?? 0 ) / 1000, 1 ),
			'economie' => round( (float) ( $lignes[ $cle ]->economie ?? 0 ), 2 ),
		);
	}
	return $res;
}

function co2mpare_totaux( $user_id = 0 ) {
	global $wpdb;
	$auteur = $user_id ? $wpdb->prepare( ' AND p.post_author = %d', $user_id ) : '';
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$r = $wpdb->get_row(
		"SELECT COUNT(*) AS n, COALESCE(SUM(e.meta_value),0) AS evite, COALESCE(SUM(s.meta_value),0) AS economie,
		        COALESCE(SUM(CASE WHEN m.meta_value <> 'voiture' THEN k.meta_value ELSE 0 END),0) AS km_evites,
		        SUM(CASE WHEN m.meta_value <> 'voiture' THEN 1 ELSE 0 END) AS verts,
		        COUNT(DISTINCT p.post_author) AS membres
		 FROM {$wpdb->posts} p
		 JOIN {$wpdb->postmeta} e ON e.post_id = p.ID AND e.meta_key = '_co2_evite_g'
		 JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_co2_economie'
		 JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_co2_mode'
		 JOIN {$wpdb->postmeta} k ON k.post_id = p.ID AND k.meta_key = '_co2_km_voiture'
		 WHERE p.post_type = 'co2_trajet' AND p.post_status = 'publish' {$auteur}
		 AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} demo
		  WHERE demo.post_id = p.ID AND demo.meta_key = '_co2mpare_demo' AND demo.meta_value = '1' )"
	);
	return array(
		'trajets'   => (int) $r->n,
		'verts'     => (int) $r->verts,
		'kg'        => round( (float) $r->evite / 1000, 1 ),
		'economie'  => round( (float) $r->economie, 2 ),
		'km_evites' => round( (float) $r->km_evites ),
		'membres'   => (int) $r->membres,
	);
}

function co2mpare_stats_communaute() {
	$cache = get_transient( 'co2_stats_communaute_reels' );
	if ( false !== $cache ) {
		return $cache;
	}
	$tot  = co2mpare_totaux();
	$mois = co2mpare_totaux_mensuels( 0, 6 );
	$ce_mois = end( $mois )['kg'];
	$avant   = $tot['kg'] - $ce_mois;
	$res  = $tot + array(
		'mois'          => $mois,
		'progression'   => $avant > 0 ? round( $ce_mois / $avant * 100 ) : null,
		'arbres'        => (int) round( $tot['kg'] / 25 ), // ≈ 25 kg de CO₂ absorbés par arbre et par an (ordre de grandeur).
	);
	set_transient( 'co2_stats_communaute_reels', $res, 5 * MINUTE_IN_SECONDS );
	return $res;
}

function co2mpare_stats_moi() {
	global $wpdb;
	$uid  = get_current_user_id();
	$moi  = co2mpare_totaux( $uid );
	$com  = co2mpare_stats_communaute();
	$mois = co2mpare_totaux_mensuels( $uid, 6 );
	$ce   = end( $mois );
	$prec = $mois[ count( $mois ) - 2 ];

	// Moyenne du mois par membre actif.
	$debut = gmdate( 'Y-m-01 00:00:00' );
	$moy   = $wpdb->get_row( $wpdb->prepare(
		"SELECT AVG(t.evite) AS evite, AVG(t.n) AS n, AVG(t.economie) AS economie FROM (
			SELECT p.post_author, SUM(e.meta_value) AS evite, COUNT(*) AS n, SUM(s.meta_value) AS economie
			FROM {$wpdb->posts} p
			JOIN {$wpdb->postmeta} e ON e.post_id = p.ID AND e.meta_key = '_co2_evite_g'
			JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_co2_economie'
			WHERE p.post_type = 'co2_trajet' AND p.post_status = 'publish' AND p.post_date >= %s
			AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} demo
		  WHERE demo.post_id = p.ID AND demo.meta_key = '_co2mpare_demo' AND demo.meta_value = '1' )
			GROUP BY p.post_author
		) t",
		$debut
	) );

	// Répartition par mode.
	$modes = $wpdb->get_results( $wpdb->prepare(
		"SELECT m.meta_value AS mode, COUNT(*) AS n, SUM(e.meta_value) AS evite
		 FROM {$wpdb->posts} p
		 JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_co2_mode'
		 JOIN {$wpdb->postmeta} e ON e.post_id = p.ID AND e.meta_key = '_co2_evite_g'
		 WHERE p.post_type = 'co2_trajet' AND p.post_status = 'publish' AND p.post_author = %d
		 GROUP BY m.meta_value ORDER BY n DESC",
		$uid
	) );

	$objectif = (int) get_user_meta( $uid, '_co2mpare_objectif', true ) ?: (int) co2mpare_reglage( 'objectif_kg' );
	$noms     = array( 'velo' => 'Vélo', 'transports' => 'Transport public', 'combine' => 'Vélo + transport', 'voiture' => 'Voiture' );

	return array(
		'nom'          => wp_get_current_user()->display_name,
		'total'        => $moi,
		'part'         => $com['kg'] > 0 ? round( $moi['kg'] / $com['kg'] * 100, 1 ) : 0,
		'communaute'   => array( 'kg' => $com['kg'] ),
		'mois'         => $mois,
		'ce_mois'      => $ce,
		'progression'  => $prec['kg'] > 0 ? round( ( $ce['kg'] - $prec['kg'] ) / $prec['kg'] * 100 ) : null,
		'mois_precedent' => $prec['libelle'],
		'moyenne'      => array(
			'kg'       => round( (float) ( $moy->evite ?? 0 ) / 1000, 1 ),
			'n'        => round( (float) ( $moy->n ?? 0 ), 1 ),
			'economie' => round( (float) ( $moy->economie ?? 0 ), 2 ),
		),
		'modes'        => array_map( function ( $m ) use ( $noms ) {
			return array( 'mode' => $m->mode, 'nom' => $noms[ $m->mode ] ?? $m->mode, 'n' => (int) $m->n, 'kg' => round( (float) $m->evite / 1000, 1 ) );
		}, $modes ),
		'objectif_kg'  => $objectif,
	);
}
