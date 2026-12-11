<?php
/**
 * Thème enfant cO²mpare (parent : Twenty Twenty-Five).
 *
 * Chaque fichier de inc/ a un rôle précis :
 * - installation.php : pages du site, type de contenu « trajet », réglages.
 * - calcul.php       : appels aux API (itinéraires, transports, Villo!, CO₂) et calcul des comparaisons.
 * - api.php          : routes REST utilisées par le JavaScript du thème.
 * - pages.php        : en-tête, pied de page et écrans (codes courts).
 * - chargement.php   : feuilles de style et scripts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CO2MPARE_VERSION', '1.0.0' );

// Nombres JSON courts (ex. 50.8357 au lieu de 50.835700000000003).
ini_set( 'serialize_precision', '-1' );

require_once __DIR__ . '/inc/installation.php';
require_once __DIR__ . '/inc/calcul.php';
require_once __DIR__ . '/inc/api.php';
require_once __DIR__ . '/inc/pages.php';
require_once __DIR__ . '/inc/chargement.php';

require_once __DIR__ . '/atelier/edition.php';
