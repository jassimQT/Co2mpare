<?php
/**
 * Appels aux services externes et calcul des comparaisons.
 *
 * Sources (toutes gratuites, sans clé) :
 * - Itinéraires voiture / vélo / marche : OSRM sur routing.openstreetmap.de (données OpenStreetMap).
 * - Transports en commun STIB, SNCB, TEC, De Lijn : Transitous (api.transitous.org, moteur MOTIS, horaires GTFS).
 * - Stations Villo! en temps réel : CityBikes (api.citybik.es).
 * - Facteurs d’émission : Impact CO₂ de l’ADEME (impactco2.fr), avec des valeurs de secours.
 * - Recherche d’adresses : Photon (photon.komoot.io).
 * - Parkings P+R : Overpass (OpenStreetMap).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CO2MPARE_UA = 'cO2mpare/1.0 (prototype etudiant; WordPress)';

/**
 * GET JSON avec cache (transient). Renvoie un tableau ou WP_Error.
 */
function co2mpare_http_json( $url, $ttl = 300, $args = array() ) {
	$cle    = 'co2_' . md5( $url . wp_json_encode( $args ) );
	$cache  = get_transient( $cle );
	if ( false !== $cache ) {
		return $cache;
	}
	$args     = wp_parse_args( $args, array( 'timeout' => 20, 'headers' => array() ) );
	$args['headers']['User-Agent'] = CO2MPARE_UA;
	$args['headers']['Accept']     = 'application/json';
	$methode  = $args['method'] ?? 'GET';
	$reponse  = 'POST' === $methode ? wp_remote_post( $url, $args ) : wp_remote_get( $url, $args );
	if ( is_wp_error( $reponse ) ) {
		return $reponse;
	}
	$code = wp_remote_retrieve_response_code( $reponse );
	$json = json_decode( wp_remote_retrieve_body( $reponse ), true );
	if ( $code >= 400 || ! is_array( $json ) ) {
		return new WP_Error( 'co2_http', sprintf( 'Service indisponible (%s, code %d).', wp_parse_url( $url, PHP_URL_HOST ), $code ) );
	}
	if ( $ttl > 0 ) {
		set_transient( $cle, $json, $ttl );
	}
	return $json;
}

function co2mpare_distance_km( $lat1, $lon1, $lat2, $lon2 ) {
	$r    = 6371;
	$dlat = deg2rad( $lat2 - $lat1 );
	$dlon = deg2rad( $lon2 - $lon1 );
	$a    = sin( $dlat / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $dlon / 2 ) ** 2;
	return 2 * $r * asin( min( 1, sqrt( $a ) ) );
}

function co2mpare_longueur_km( $points ) {
	$total = 0;
	for ( $i = 1, $n = count( $points ); $i < $n; $i++ ) {
		$total += co2mpare_distance_km( $points[ $i - 1 ][0], $points[ $i - 1 ][1], $points[ $i ][0], $points[ $i ][1] );
	}
	return $total;
}

/** Décode une polyline encodée (format Google, précision 5 à 7). */
function co2mpare_polyline( $texte, $precision = 7 ) {
	$points = array();
	$index  = 0;
	$lat    = 0;
	$lon    = 0;
	$fact   = 10 ** $precision;
	$len    = strlen( $texte );
	while ( $index < $len ) {
		foreach ( array( 'lat', 'lon' ) as $axe ) {
			$res   = 0;
			$shift = 0;
			do {
				$b      = ord( $texte[ $index++ ] ) - 63;
				$res   |= ( $b & 0x1f ) << $shift;
				$shift += 5;
			} while ( $b >= 0x20 && $index < $len );
			$delta = ( $res & 1 ) ? ~( $res >> 1 ) : ( $res >> 1 );
			$$axe += $delta;
		}
		$points[] = array( round( $lat / $fact, 6 ), round( $lon / $fact, 6 ) );
	}
	return $points;
}

/* -------------------------------------------------------------------------
 * Facteurs et coûts
 * ---------------------------------------------------------------------- */

/** Facteurs d’émission en g de CO₂e par km et par passager. */
function co2mpare_facteurs() {
	static $memo = null;
	if ( $memo ) {
		return $memo;
	}
	// Valeurs de secours (ADEME, novembre 2026), utilisées si l’API ne répond pas.
	$f    = array( 'voiture' => 110.6, 'velo' => 0, 'vae' => 2.2, 'tram' => 3.8, 'metro' => 4.2, 'bus' => 113.5, 'train' => 22.9, 'source' => 'valeurs ADEME enregistrées' );
	$data = co2mpare_http_json( 'https://impactco2.fr/api/v1/transport?km=100&displayAll=1&ignoreRadiativeForcing=1', WEEK_IN_SECONDS );
	if ( ! is_wp_error( $data ) && ! empty( $data['data'] ) ) {
		$ids = array( 4 => 'voiture', 7 => 'velo', 8 => 'vae', 10 => 'tram', 11 => 'metro', 9 => 'bus', 15 => 'train' );
		foreach ( $data['data'] as $ligne ) {
			if ( isset( $ids[ $ligne['id'] ] ) ) {
				$f[ $ids[ $ligne['id'] ] ] = round( (float) $ligne['value'] * 10, 2 ); // kg pour 100 km → g/km.
			}
		}
		$f['source'] = 'API Impact CO₂ (ADEME)';
	}
	return $memo = $f;
}

function co2mpare_facteur_mode_transit( $mode ) {
	$f = co2mpare_facteurs();
	switch ( $mode ) {
		case 'SUBWAY':
		case 'METRO':
			return $f['metro'];
		case 'TRAM':
			return $f['tram'];
		case 'BUS':
		case 'COACH':
			return $f['bus'];
		case 'WALK':
		case 'BIKE':
		case 'RENTAL':
			return 0;
		default:
			return $f['train']; // RAIL, REGIONAL_RAIL, SUBURBAN, HIGHSPEED_RAIL…
	}
}

function co2mpare_cout_voiture( $km ) {
	$carburant = $km * (float) co2mpare_reglage( 'conso_l_100' ) / 100 * (float) co2mpare_reglage( 'prix_carburant' );
	$usure     = $km * (float) co2mpare_reglage( 'usure_km' );
	$parking   = (float) co2mpare_reglage( 'parking' );
	return array(
		'carburant' => round( $carburant, 2 ),
		'usure'     => round( $usure, 2 ),
		'parking'   => round( $parking, 2 ),
		'total'     => round( $carburant + $usure + $parking, 2 ),
	);
}

/* -------------------------------------------------------------------------
 * Services
 * ---------------------------------------------------------------------- */

/** Itinéraire OSRM. $profil : car, bike ou foot. */
function co2mpare_osrm( $profil, $a, $b ) {
	$url  = sprintf(
		'https://routing.openstreetmap.de/routed-%s/route/v1/driving/%F,%F;%F,%F?overview=full&geometries=geojson',
		$profil, $a['lon'], $a['lat'], $b['lon'], $b['lat']
	);
	$data = co2mpare_http_json( $url, DAY_IN_SECONDS );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	if ( empty( $data['routes'][0] ) ) {
		return new WP_Error( 'co2_osrm', 'Aucun itinéraire trouvé.' );
	}
	$route  = $data['routes'][0];
	$points = array_map( function ( $c ) {
		return array( round( $c[1], 6 ), round( $c[0], 6 ) );
	}, $route['geometry']['coordinates'] );
	return array(
		'duree_s' => (float) $route['duration'],
		'km'      => (float) $route['distance'] / 1000,
		'points'  => $points,
	);
}

/** Stations Villo! (mise à jour toutes les 2 minutes). */
function co2mpare_villo_stations() {
	$data = co2mpare_http_json( 'https://api.citybik.es/v2/networks/villo?fields=stations', 120 );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$stations = array();
	foreach ( $data['network']['stations'] ?? array() as $s ) {
		$stations[] = array(
			'nom'    => ucwords( strtolower( preg_replace( '#\s*/.*$#', '', $s['name'] ) ) ),
			'lat'    => (float) $s['latitude'],
			'lon'    => (float) $s['longitude'],
			'velos'  => (int) $s['free_bikes'],
			'places' => (int) $s['empty_slots'],
			'adresse'=> $s['extra']['address'] ?? '',
		);
	}
	return $stations;
}

/**
 * Station Villo! la plus proche, à moins de $max_km à vol d’oiseau (≈ 13 min à pied pour 1 km).
 * Au-delà, Villo! n’a pas de sens (ex. arrivée à Namur : la station « la plus proche » est à Bruxelles).
 */
function co2mpare_villo_proche( $lat, $lon, $champ, $max_km = 1.0 ) {
	$stations = co2mpare_villo_stations();
	if ( is_wp_error( $stations ) ) {
		return null;
	}
	$meilleure = null;
	foreach ( $stations as $s ) {
		if ( $s[ $champ ] < 1 ) {
			continue;
		}
		$d = co2mpare_distance_km( $lat, $lon, $s['lat'], $s['lon'] );
		if ( $d <= $max_km && ( ! $meilleure || $d < $meilleure['km'] ) ) {
			$meilleure = $s + array( 'km' => $d );
		}
	}
	return $meilleure;
}

/** Minutes à pied pour une distance à vol d’oiseau (détour de 30 %, 4,5 km/h). */
function co2mpare_minutes_marche( $km ) {
	return (int) max( 1, round( $km * 1.3 / 4.5 * 60 ) );
}

/** Prochain départ à l’heure demandée (jour ouvrable), en UTC ISO 8601. */
function co2mpare_horaire( $heure ) {
	$tz = new DateTimeZone( 'Europe/Brussels' );
	if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', (string) $heure, $m ) ) {
		$m = array( '', 8, 15 );
	}
	$d = new DateTime( 'now', $tz );
	$d->setTime( (int) $m[1], (int) $m[2] );
	if ( $d->getTimestamp() < time() ) {
		$d->modify( '+1 day' );
	}
	while ( (int) $d->format( 'N' ) >= 6 ) {
		$d->modify( '+1 day' );
	}
	return $d;
}

/**
 * Meilleur itinéraire en transports en commun (Transitous).
 * $avant : WALK (à pied jusqu’à l’arrêt) ou BIKE (vélo jusqu’à l’arrêt).
 */
function co2mpare_transitous( $a, $b, DateTime $quand, $avant = 'WALK' ) {
	$url  = add_query_arg( array(
		'fromPlace'        => sprintf( '%F,%F', $a['lat'], $a['lon'] ),
		'toPlace'          => sprintf( '%F,%F', $b['lat'], $b['lon'] ),
		'time'             => gmdate( 'Y-m-d\TH:i:s\Z', $quand->getTimestamp() ),
		'preTransitModes'  => $avant,
		'postTransitModes' => 'WALK',
		'numItineraries'   => 5,
	), 'https://api.transitous.org/api/v1/plan' );
	$data = co2mpare_http_json( $url, 30 * MINUTE_IN_SECONDS, array( 'timeout' => 25 ) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	$meilleur       = null;
	$meilleur_score = 0;
	foreach ( $data['itineraries'] ?? array() as $it ) {
		$transit = array_filter( $it['legs'], function ( $l ) {
			return ! in_array( $l['mode'], array( 'WALK', 'BIKE', 'RENTAL', 'CAR' ), true );
		} );
		if ( ! $transit ) {
			continue;
		}
		if ( 'BIKE' === $avant && ! array_filter( $it['legs'], function ( $l ) { return 'BIKE' === $l['mode']; } ) ) {
			continue;
		}
		// Arrivée la plus tôt, avec 5 min de pénalité par correspondance (on préfère un trajet direct à peine plus long).
		$score = strtotime( $it['endTime'] ) + ( count( $transit ) - 1 ) * 5 * MINUTE_IN_SECONDS;
		if ( ! $meilleur || $score < $meilleur_score ) {
			$meilleur       = $it;
			$meilleur_score = $score;
		}
	}
	if ( ! $meilleur ) {
		return new WP_Error( 'co2_transit', 'Aucun itinéraire en transports en commun trouvé.' );
	}
	$legs = array();
	foreach ( $meilleur['legs'] as $l ) {
		$geo    = $l['legGeometry'] ?? array();
		$points = ! empty( $geo['points'] ) ? co2mpare_polyline( $geo['points'], (int) ( $geo['precision'] ?? 7 ) ) : array();
		$km     = ! empty( $l['distance'] ) ? $l['distance'] / 1000 : co2mpare_longueur_km( $points );
		$legs[] = array(
			'mode'      => $l['mode'],
			'ligne'     => $l['routeShortName'] ?? ( $l['displayName'] ?? '' ),
			'couleur'   => ! empty( $l['routeColor'] ) ? '#' . $l['routeColor'] : '',
			'texte'     => ! empty( $l['routeTextColor'] ) ? '#' . $l['routeTextColor'] : '#ffffff',
			'direction' => $l['headsign'] ?? '',
			'agence'    => $l['agencyName'] ?? '',
			'de'        => array( 'nom' => $l['from']['name'], 'lat' => $l['from']['lat'], 'lon' => $l['from']['lon'] ),
			'a'         => array( 'nom' => $l['to']['name'], 'lat' => $l['to']['lat'], 'lon' => $l['to']['lon'] ),
			'debut'     => strtotime( $l['startTime'] ),
			'fin'       => strtotime( $l['endTime'] ),
			'duree_s'   => (int) $l['duration'],
			'km'        => $km,
			'arrets'    => count( $l['intermediateStops'] ?? array() ) + 1,
			'points'    => $points,
		);
	}
	return array(
		'debut' => strtotime( $meilleur['startTime'] ),
		'fin'   => strtotime( $meilleur['endTime'] ),
		'legs'  => $legs,
	);
}

/** Parkings P+R de la région bruxelloise (Overpass, cache d’une semaine, serveurs de secours). */
function co2mpare_parkings_pr() {
	$cache = get_transient( 'co2_parkings_pr' );
	if ( false !== $cache ) {
		return $cache;
	}
	$requete = '[out:json][timeout:25];nwr["amenity"="parking"]["park_ride"]["park_ride"!="no"](50.74,4.20,50.95,4.52);out center 200;';
	$serveurs = array( 'https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://overpass.private.coffee/api/interpreter' );
	foreach ( $serveurs as $serveur ) {
		$data = co2mpare_http_json( $serveur, 0, array( 'method' => 'POST', 'body' => array( 'data' => $requete ), 'timeout' => 30 ) );
		if ( is_wp_error( $data ) || ! isset( $data['elements'] ) ) {
			continue;
		}
		$liste = array();
		foreach ( $data['elements'] as $e ) {
			$lat = $e['lat'] ?? ( $e['center']['lat'] ?? null );
			$lon = $e['lon'] ?? ( $e['center']['lon'] ?? null );
			if ( null === $lat ) {
				continue;
			}
			$liste[] = array(
				'nom'    => $e['tags']['name'] ?? 'Parking P+R',
				'lat'    => (float) $lat,
				'lon'    => (float) $lon,
				'places' => $e['tags']['capacity'] ?? '',
			);
		}
		set_transient( 'co2_parkings_pr', $liste, WEEK_IN_SECONDS );
		return $liste;
	}
	return new WP_Error( 'co2_overpass', 'Les serveurs OpenStreetMap (Overpass) sont saturés. Réessaie dans quelques minutes.' );
}

/* -------------------------------------------------------------------------
 * Comparaison complète
 * ---------------------------------------------------------------------- */

function co2mpare_euros( $v ) {
	return number_format( (float) $v, 2, ',', ' ' ) . ' €';
}

/** « mercredi 9 décembre » (indépendant de la langue du site). */
function co2mpare_jour( DateTime $d ) {
	$jours = array( 1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche' );
	$mois  = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	return $jours[ (int) $d->format( 'N' ) ] . ' ' . $d->format( 'j' ) . ' ' . $mois[ (int) $d->format( 'n' ) ];
}

function co2mpare_heure( $ts ) {
	return wp_date( 'H:i', $ts, new DateTimeZone( 'Europe/Brussels' ) );
}

/** Option « transports » ou « combinée » à partir d’un itinéraire Transitous. */
function co2mpare_option_transit( $cle, $it, $voiture, $dep, $arr ) {
	$co2   = 0;
	$km    = 0;
	$marche = 0;
	$velo  = 0;
	$lignes = array();
	$segments = array();
	$etapes   = array();
	$arrets   = array();
	foreach ( $it['legs'] as $i => $l ) {
		$km  += $l['km'];
		$co2 += $l['km'] * co2mpare_facteur_mode_transit( $l['mode'] );
		if ( 'WALK' === $l['mode'] ) {
			$marche += $l['duree_s'];
		} elseif ( 'BIKE' === $l['mode'] ) {
			$velo += $l['duree_s'];
		} else {
			$lignes[] = $l;
			$arrets[] = $l['de'];
			$arrets[] = $l['a'];
		}
		$segments[] = array( 'mode' => $l['mode'], 'couleur' => $l['couleur'], 'points' => $l['points'] );

		$nom_depart = 0 === $i ? $dep['libelle'] : $l['de']['nom'];
		$prec_leg   = $it['legs'][ $i - 1 ] ?? null;
		if ( 'WALK' === $l['mode'] || 'BIKE' === $l['mode'] ) {
			$verbe    = 'WALK' === $l['mode'] ? 'Marche' : 'Vélo (perso ou Villo!)';
			$dernier  = $i + 1 === count( $it['legs'] );
			$sur_place = ! $dernier && 0 !== $i && $l['de']['nom'] === $l['a']['nom'];
			$suite    = $dernier ? ' jusqu’à destination' : ( $sur_place ? ' (correspondance)' : ' jusqu’à « ' . $l['a']['nom'] . ' »' );
			$etapes[] = array( 'heure' => co2mpare_heure( $l['debut'] ), 'titre' => $nom_depart, 'texte' => $verbe . ' ' . max( 1, round( $l['duree_s'] / 60 ) ) . ' min' . $suite, 'type' => 0 === $i ? 'depart' : 'arret' );
		} else {
			$fin_prec = $prec_leg ? $prec_leg['fin'] : $it['debut'];
			$attente  = (int) max( 0, round( ( $l['debut'] - $fin_prec ) / 60 ) );
			$a_pied   = $prec_leg && in_array( $prec_leg['mode'], array( 'WALK', 'BIKE' ), true );
			if ( $a_pied && $prec_leg['de']['nom'] === $prec_leg['a']['nom'] && $etapes ) {
				// Correspondance dans la même station : l’attente complète l’étape précédente.
				if ( $attente ) {
					$etapes[ count( $etapes ) - 1 ]['texte'] .= ' · attente ≈ ' . $attente . ' min';
				}
			} else {
				$etapes[] = array(
					'heure' => co2mpare_heure( $fin_prec ),
					'titre' => ( $a_pied || ! $prec_leg ? 'Arrêt ' : 'Correspondance à ' ) . $l['de']['nom'],
					'texte' => $attente ? 'Attente ≈ ' . $attente . ' min' : 'Montée immédiate',
					'type'  => 'arret',
				);
			}
			$etapes[] = array(
				'heure' => co2mpare_heure( $l['debut'] ),
				'titre' => 'direction ' . ucwords( strtolower( $l['direction'] ) ),
				'texte' => $l['arrets'] . ' arrêt' . ( $l['arrets'] > 1 ? 's' : '' ) . ' · ' . max( 1, round( $l['duree_s'] / 60 ) ) . ' min · ' . $l['agence'],
				'type'  => 'ligne',
				'ligne' => array( 'nom' => co2mpare_nom_mode( $l['mode'] ) . ' ' . $l['ligne'], 'couleur' => $l['couleur'] ?: '#143e37', 'texte' => $l['texte'] ),
			);
		}
	}
	$fin      = end( $it['legs'] );
	$etapes[] = array( 'heure' => co2mpare_heure( $it['fin'] ), 'titre' => $arr['libelle'], 'texte' => 'Arrivée', 'type' => 'arrivee' );

	$duree    = ( $it['fin'] - $it['debut'] ) / 60;
	$roulage  = array_sum( array_map( function ( $l ) { return $l['duree_s']; }, $lignes ) ) / 60;
	$attente  = max( 0, $duree - $roulage - $marche / 60 - $velo / 60 );
	$agences  = array_values( array_unique( array_map( function ( $l ) { return $l['agence']; }, $lignes ) ) );
	$noms     = array_map( function ( $l ) { return co2mpare_nom_mode( $l['mode'] ) . ' ' . $l['ligne']; }, $lignes );
	list( $ticket, $explication_cout ) = co2mpare_cout_transit( $lignes );
	$reduction = $voiture['co2_g'] > 0 ? round( ( 1 - $co2 / $voiture['co2_g'] ) * 100 ) : 0;

	if ( 'combine' === $cle ) {
		$titre      = 'Option combinée';
		$sous_titre = 'Vélo / Villo! + ' . implode( ' + ', $noms );
		$note_temps = sprintf( 'dont %d min à vélo et %d min d’attente', round( $velo / 60 ), round( $attente ) );
		$note_cout  = $explication_cout . ' ; vélo perso ou Villo! inclus';
	} else {
		$titre      = 'Transports en commun';
		$sous_titre = implode( ' · ', $agences ? $agences : array( 'STIB' ) ) . ' — ' . implode( ' + ', $noms );
		$note_temps = sprintf( 'dont %d min de marche et d’attente', round( $marche / 60 + $attente ) );
		$note_cout  = $explication_cout;
	}

	return array(
		'cle'        => $cle,
		'titre'      => $titre,
		'sous_titre' => $sous_titre,
		'temps_min'  => (int) round( $duree ),
		'note_temps' => $note_temps,
		'cout'       => $ticket,
		'note_cout'  => $note_cout,
		'co2_g'      => (int) round( $co2 ),
		'note_co2'   => $reduction > 0 ? $reduction . ' % de moins que la voiture' : 'proche de la voiture',
		'km'         => round( $km, 1 ),
		'depart'     => co2mpare_heure( $it['debut'] ),
		'arrivee'    => co2mpare_heure( $it['fin'] ),
		'segments'   => $segments,
		'etapes'     => $etapes,
		'arrets'     => $arrets,
	);
}

/** Le point est-il (à peu près) dans la Région bruxelloise ? Cercle de 8 km autour de la Grand-Place. */
function co2mpare_a_bruxelles( $lieu ) {
	return co2mpare_distance_km( 50.8467, 4.3525, (float) $lieu['lat'], (float) $lieu['lon'] ) <= 8;
}

/**
 * Coût d’un trajet en transports, opérateur par opérateur (estimation) :
 * - STIB : un ticket (correspondances comprises) ;
 * - train SNCB : au km, sauf s’il reste dans Bruxelles (le ticket Brupass le couvre) ;
 * - TEC, De Lijn… : un ticket par opérateur.
 * Renvoie array( montant, texte d’explication ).
 */
function co2mpare_cout_transit( $lignes ) {
	$trains   = array( 'RAIL', 'REGIONAL_RAIL', 'SUBURBAN', 'HIGHSPEED_RAIL', 'LONG_DISTANCE', 'REGIONAL_FAST_RAIL' );
	$km_train = 0;
	$stib     = false;
	$autres   = array();
	foreach ( $lignes as $l ) {
		$agence = $l['agence'];
		if ( in_array( $l['mode'], $trains, true ) || preg_match( '/SNCB|NMBS/i', $agence ) ) {
			if ( co2mpare_a_bruxelles( $l['de'] ) && co2mpare_a_bruxelles( $l['a'] ) ) {
				$stib = true; // Train dans Bruxelles : couvert par le ticket Brupass.
			} else {
				$km_train += $l['km'];
			}
		} elseif ( '' === $agence || preg_match( '/STIB|MIVB/i', $agence ) ) {
			$stib = true;
		} else {
			$autres[ $agence ] = true;
		}
	}
	$total  = 0;
	$textes = array();
	if ( $stib ) {
		$total   += (float) co2mpare_reglage( 'ticket_transport' );
		$textes[] = 'ticket STIB';
	}
	if ( $km_train > 0 ) {
		$total   += max( (float) co2mpare_reglage( 'ticket_transport' ), $km_train * (float) co2mpare_reglage( 'train_km' ) );
		$textes[] = 'train SNCB (' . round( $km_train ) . ' km)';
	}
	foreach ( array_keys( $autres ) as $agence ) {
		$total   += (float) co2mpare_reglage( 'ticket_regional' );
		$textes[] = 'ticket ' . $agence;
	}
	return array( round( $total, 2 ), $textes ? implode( ' + ', $textes ) . ', estimation' : 'ticket à l’unité' );
}

function co2mpare_nom_mode( $mode ) {
	$noms = array( 'SUBWAY' => 'Métro', 'METRO' => 'Métro', 'TRAM' => 'Tram', 'BUS' => 'Bus', 'COACH' => 'Car', 'RAIL' => 'Train', 'REGIONAL_RAIL' => 'Train', 'SUBURBAN' => 'Train S', 'HIGHSPEED_RAIL' => 'Train', 'LONG_DISTANCE' => 'Train', 'REGIONAL_FAST_RAIL' => 'Train' );
	return $noms[ $mode ] ?? 'Ligne';
}

/**
 * Compare voiture, vélo, transports et option combinée.
 *
 * @param array  $dep   libelle, lat, lon.
 * @param array  $arr   libelle, lat, lon.
 * @param string $heure HH:MM (heure de départ).
 */
function co2mpare_comparer( $dep, $arr, $heure = '08:15' ) {
	$quand  = co2mpare_horaire( $heure );
	$h      = (int) $quand->format( 'G' ) + (int) $quand->format( 'i' ) / 60;
	$pointe = ( $h >= 7 && $h <= 9.5 ) || ( $h >= 16 && $h <= 19 );
	$fact   = co2mpare_facteurs();
	$erreurs = array();

	// Voiture (référence).
	$car = co2mpare_osrm( 'car', $dep, $arr );
	if ( is_wp_error( $car ) ) {
		return $car;
	}
	$place     = (int) co2mpare_reglage( 'recherche_place' );
	$conduite  = $car['duree_s'] / 60 * ( $pointe ? 1.35 : 1.1 );
	$cout_v    = co2mpare_cout_voiture( $car['km'] );
	$voiture   = array(
		'cle'        => 'voiture',
		'titre'      => 'Voiture personnelle',
		'sous_titre' => 'Ton trajet habituel',
		'temps_min'  => (int) round( $conduite + $place ),
		'note_temps' => sprintf( 'dont ≈ %d min pour trouver une place%s', $place, $pointe ? ' (heure de pointe)' : '' ),
		'cout'       => $cout_v['total'],
		'note_cout'  => sprintf( 'essence %s + usure %s + parking %s', co2mpare_euros( $cout_v['carburant'] ), co2mpare_euros( $cout_v['usure'] ), co2mpare_euros( $cout_v['parking'] ) ),
		'co2_g'      => (int) round( $car['km'] * $fact['voiture'] ),
		'note_co2'   => 'référence de comparaison',
		'km'         => round( $car['km'], 1 ),
		'segments'   => array( array( 'mode' => 'CAR', 'couleur' => '', 'points' => $car['points'] ) ),
	);
	$voiture['etapes'] = array(
		array( 'heure' => $quand->format( 'H:i' ), 'titre' => $dep['libelle'], 'texte' => sprintf( 'Conduite ≈ %d min · %s km', round( $conduite ), number_format( $car['km'], 1, ',', '' ) ), 'type' => 'depart' ),
		array( 'heure' => wp_date( 'H:i', $quand->getTimestamp() + (int) $conduite * 60, $quand->getTimezone() ), 'titre' => 'Recherche d’une place', 'texte' => '≈ ' . $place . ' min · parking ' . co2mpare_euros( $cout_v['parking'] ), 'type' => 'arret' ),
		array( 'heure' => wp_date( 'H:i', $quand->getTimestamp() + $voiture['temps_min'] * 60, $quand->getTimezone() ), 'titre' => $arr['libelle'], 'texte' => 'Arrivée', 'type' => 'arrivee' ),
	);
	$options = array( $voiture );

	// Vélo / Villo!.
	$bike = co2mpare_osrm( 'bike', $dep, $arr );
	if ( ! is_wp_error( $bike ) ) {
		$s1     = co2mpare_villo_proche( $dep['lat'], $dep['lon'], 'velos' );
		$s2     = co2mpare_villo_proche( $arr['lat'], $arr['lon'], 'places' );
		if ( ! $s1 || ! $s2 ) {
			// Il faut une station pour prendre le vélo ET une pour le déposer ; sinon : vélo perso uniquement.
			$s1 = null;
			$s2 = null;
		}
		$m1     = $s1 ? co2mpare_minutes_marche( $s1['km'] ) : 0;
		$m2     = $s2 ? co2mpare_minutes_marche( $s2['km'] ) : 0;
		$rouler = $bike['duree_s'] / 60;
		$t0     = $quand->getTimestamp();
		$etapes = array( array( 'heure' => $quand->format( 'H:i' ), 'titre' => $dep['libelle'], 'texte' => $s1 ? 'Marche ' . $m1 . ' min jusqu’à la station Villo! « ' . $s1['nom'] . ' » (' . $s1['velos'] . ' vélos libres)' : 'Départ à vélo', 'type' => 'depart' ) );
		if ( $s1 ) {
			$etapes[] = array( 'heure' => wp_date( 'H:i', $t0 + $m1 * 60, $quand->getTimezone() ), 'titre' => 'Station Villo! ' . $s1['nom'], 'texte' => 'Vélo ' . round( $rouler ) . ' min · ' . number_format( $bike['km'], 1, ',', '' ) . ' km', 'type' => 'ligne', 'ligne' => array( 'nom' => 'Villo!', 'couleur' => '#e2001a', 'texte' => '#ffffff' ) );
		}
		if ( $s2 ) {
			$etapes[] = array( 'heure' => wp_date( 'H:i', $t0 + ( $m1 + $rouler ) * 60, $quand->getTimezone() ), 'titre' => 'Station Villo! ' . $s2['nom'], 'texte' => 'Dépôt du vélo (' . $s2['places'] . ' places libres) · marche ' . $m2 . ' min', 'type' => 'arret' );
		}
		$total    = (int) round( $m1 + $rouler + $m2 );
		$etapes[] = array( 'heure' => wp_date( 'H:i', $t0 + $total * 60, $quand->getTimezone() ), 'titre' => $arr['libelle'], 'texte' => 'Arrivée', 'type' => 'arrivee' );
		$options[] = array(
			'cle'        => 'velo',
			'titre'      => 'Vélo / Villo!',
			'sous_titre' => 'Vélo perso ou vélo partagé',
			'temps_min'  => $total,
			'note_temps' => $s1 ? sprintf( 'en Villo!, dont %d min à pied jusqu’aux stations (%d min à vélo perso)', $m1 + $m2, round( $rouler ) ) : 'à vélo perso (pas de station Villo! à proximité)',
			'cout'       => 0,
			'note_cout'  => $s1 ? 'vélo perso, ou inclus dans l’abonnement Villo!' : 'vélo perso',
			'co2_g'      => (int) round( $bike['km'] * $fact['velo'] ),
			'note_co2'   => 'aucune émission',
			'km'         => round( $bike['km'], 1 ),
			'segments'   => array( array( 'mode' => 'BIKE', 'couleur' => '', 'points' => $bike['points'] ) ),
			'etapes'     => $etapes,
			'stations'   => array_values( array_filter( array( $s1, $s2 ) ) ),
		);
	} else {
		$erreurs[] = $bike->get_error_message();
	}

	// Transports en commun.
	$tc = co2mpare_transitous( $dep, $arr, $quand, 'WALK' );
	if ( ! is_wp_error( $tc ) ) {
		$options[] = co2mpare_option_transit( 'transports', $tc, $voiture, $dep, $arr );
	} else {
		$erreurs[] = $tc->get_error_message();
	}

	// Option combinée : vélo jusqu’à un arrêt, puis transports.
	$comb = co2mpare_transitous( $dep, $arr, $quand, 'BIKE' );
	if ( ! is_wp_error( $comb ) ) {
		$options[] = co2mpare_option_transit( 'combine', $comb, $voiture, $dep, $arr );
	}

	co2mpare_badges( $options );

	return array(
		'trajet'  => array(
			'depart'  => $dep,
			'arrivee' => $arr,
			'heure'   => $quand->format( 'H:i' ),
			'jour'    => co2mpare_jour( $quand ),
			'km'      => round( $car['km'], 1 ),
		),
		'options' => $options,
		'erreurs' => $erreurs,
		'sources' => array(
			'co2'    => $fact['source'],
			'routes' => 'OSRM / OpenStreetMap',
			'tc'     => 'Transitous (horaires STIB, SNCB, TEC, De Lijn)',
			'villo'  => 'CityBikes (temps réel)',
		),
	);
}

/** Badges, jauges et couleurs d’alerte des cartes de résultat. */
function co2mpare_badges( &$options ) {
	$autres = array_filter( array_keys( $options ), function ( $i ) use ( $options ) {
		return 'voiture' !== $options[ $i ]['cle'];
	} );
	$max = array(
		'temps_min' => max( array_column( $options, 'temps_min' ) ) ?: 1,
		'cout'      => max( array_column( $options, 'cout' ) ) ?: 1,
		'co2_g'     => max( array_column( $options, 'co2_g' ) ) ?: 1,
	);
	$min = array(
		'temps_min' => min( array_column( $options, 'temps_min' ) ),
		'cout'      => min( array_column( $options, 'cout' ) ),
		'co2_g'     => min( array_column( $options, 'co2_g' ) ),
	);
	foreach ( $options as &$o ) {
		$o['jauges'] = array();
		foreach ( $max as $champ => $m ) {
			$o['jauges'][ $champ ] = array(
				'part'   => max( 0.03, round( $o[ $champ ] / $m, 3 ) ),
				'alerte' => $o[ $champ ] == $m && $max[ $champ ] != $min[ $champ ], // phpcs:ignore Universal.Operators.StrictComparisons
			);
		}
		$o['badge']  = '';
		$o['vedette'] = false;
	}
	unset( $o );

	$restants = $autres;
	$choisir  = function ( $critere ) use ( &$restants, $options ) {
		$meilleur = null;
		foreach ( $restants as $i ) {
			if ( null === $meilleur || $critere( $options[ $i ] ) < $critere( $options[ $meilleur ] ) ) {
				$meilleur = $i;
			}
		}
		if ( null !== $meilleur ) {
			$restants = array_diff( $restants, array( $meilleur ) );
		}
		return $meilleur;
	};
	$voiture = $options[0];

	$eco = $choisir( function ( $o ) { return $o['co2_g'] * 1000 + $o['temps_min']; } );
	if ( null !== $eco ) {
		$options[ $eco ]['badge'] = 'Le plus écologique';
	}
	$rapide = $choisir( function ( $o ) { return $o['temps_min']; } );
	if ( null !== $rapide ) {
		$options[ $rapide ]['badge'] = $options[ $rapide ]['temps_min'] < $voiture['temps_min'] ? 'Plus rapide que la voiture' : 'Le plus rapide après la voiture';
	}

	// Meilleur équilibre (temps + coût + CO₂) : comparé à TOUTES les alternatives, pas seulement à celles
	// restées sans badge. Sinon il revient par élimination à une option moins bonne sur les trois critères.
	// C’est l’option mise en avant (« Recommandé ») ; son badge remplace celui qu’elle avait reçu.
	// Chaque critère est rapporté à la voiture (le trajet habituel) : une option 2× plus lente compte 2.
	// Rapporter au maximum ne marche pas : un vélo de 7 h sur 33 km devenait la référence de temps et gagnait.
	$ref       = array(
		'temps_min' => max( 1, $voiture['temps_min'] ),
		'cout'      => max( 0.01, $voiture['cout'] ),
		'co2_g'     => max( 1, $voiture['co2_g'] ),
	);
	$equilibre = null;
	foreach ( $autres as $i ) {
		$score = $options[ $i ]['temps_min'] / $ref['temps_min'] + $options[ $i ]['cout'] / $ref['cout'] + $options[ $i ]['co2_g'] / $ref['co2_g'];
		if ( null === $equilibre || $score < $meilleur_score ) {
			$equilibre      = $i;
			$meilleur_score = $score;
		}
	}
	if ( null !== $equilibre ) {
		$options[ $equilibre ]['badge']   = 'Meilleur équilibre';
		$options[ $equilibre ]['vedette'] = true;
	}
	$options[0]['badge'] = 'Référence';
}
