/**
 * cO²mpare — interactions du site.
 * Un seul fichier, organisé par écran (voir l’objet `ecrans` en bas).
 * Les données viennent des routes REST du thème : /wp-json/co2mpare/v1/…
 */
( () => {
	'use strict';

	const atelierTexte = (section, champ, defaut) => window.co2AtelierTextes?.[section]?.[champ] ?? defaut;
	const C = window.CO2MPARE || {};
	const $ = ( s, r = document ) => r.querySelector( s );
	const $$ = ( s, r = document ) => Array.from( r.querySelectorAll( s ) );

	/* ------------------------------------------------------------------
	 * Outils
	 * ------------------------------------------------------------------ */

	const esc = ( v ) => String( v ?? '' ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );
	const nombre = ( n, d = 0 ) => Number( n || 0 ).toLocaleString( 'fr-BE', { minimumFractionDigits: d, maximumFractionDigits: d } );
	const fmt = {
		min: ( n ) => ( n >= 60 ? `${ Math.floor( n / 60 ) } h ${ String( Math.round( n % 60 ) ).padStart( 2, '0' ) }` : `${ Math.round( n ) } min` ),
		eur: ( n ) => `${ nombre( n, 2 ) } €`,
		co2: ( g ) => ( g >= 1000 ? `${ nombre( g / 1000, 2 ) } kg` : `${ nombre( g ) } g` ),
		kg: ( g ) => `${ nombre( g / 1000, 2 ) } kg`,
		km: ( n ) => `${ nombre( n, 1 ) } km`,
	};
	const ICONES = {
		voiture: '<path d="M5 17h-2v-5l2.5-5h11l2.5 5v5h-2"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M5 12h14"/>',
		velo: '<circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M15 6h2l1.5 11M5.5 17l3-7m0 0h6l3 7M8.5 10 7 7H5.5"/>',
		transports: '<rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14M8 21l1-4m7 4-1-4"/>',
		combine: '<path d="M20 8V4h-4m4 0L4 20m12 1h4v-4m0 4-6-6M4 4l5 5"/>',
		etoile: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z"/>',
		corbeille: '<path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
	};
	const icone = ( nom ) => `<svg class="co2-icone" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${ ICONES[ nom ] || '' }</svg>`;
	const NOMS_MODES = { voiture: 'Voiture', velo: 'Vélo', transports: 'Transport public', combine: 'Vélo + transport' };

	async function api( chemin, { methode = 'GET', donnees, params } = {} ) {
		const url = new URL( C.api + chemin );
		if ( params ) {
			Object.entries( params ).forEach( ( [ k, v ] ) => v !== undefined && v !== null && url.searchParams.set( k, v ) );
		}
		const rep = await fetch( url, {
			method: methode,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': C.nonce, ...( donnees ? { 'Content-Type': 'application/json' } : {} ) },
			body: donnees ? JSON.stringify( donnees ) : undefined,
		} );
		const json = await rep.json().catch( () => ( {} ) );
		if ( ! rep.ok ) {
			const err = new Error( json.message || 'Le service ne répond pas. Réessaie dans un instant.' );
			err.data = json.data || {};
			err.statut = rep.status;
			throw err;
		}
		return json;
	}

	let minuteurToast;
	function toast( html, duree = 4500 ) {
		let el = $( '.co2-toast' );
		if ( ! el ) {
			el = document.createElement( 'div' );
			el.className = 'co2-toast';
			el.setAttribute( 'role', 'status' );
			document.body.append( el );
		}
		el.innerHTML = html;
		requestAnimationFrame( () => el.classList.add( 'co2-visible' ) );
		clearTimeout( minuteurToast );
		minuteurToast = setTimeout( () => el.classList.remove( 'co2-visible' ), duree );
	}

	const stock = {
		lire( cle, def = null, session = true ) {
			try {
				const v = ( session ? sessionStorage : localStorage ).getItem( cle );
				return v ? JSON.parse( v ) : def;
			} catch ( e ) {
				return def;
			}
		},
		ecrire( cle, v, session = true ) {
			try {
				( session ? sessionStorage : localStorage ).setItem( cle, JSON.stringify( v ) );
			} catch ( e ) { /* stockage indisponible : on continue sans. */ }
		},
		effacer( cle, session = true ) {
			try {
				( session ? sessionStorage : localStorage ).removeItem( cle );
			} catch ( e ) { /* rien */ }
		},
	};

	/* ------------------------------------------------------------------
	 * Trajet courant (URL > stockage de session > exemple)
	 * ------------------------------------------------------------------ */

	const EXEMPLE = {
		depart: { libelle: 'Bruxelles-Midi', lat: 50.8357, lon: 4.3363 },
		arrivee: { libelle: 'ULB Solbosch', lat: 50.8126, lon: 4.3817 },
		mode: 'voiture',
		heure: '08:15',
	};

	function lireTrajet() {
		const p = new URLSearchParams( location.search );
		if ( p.get( 'dlat' ) && p.get( 'alat' ) ) {
			const t = {
				depart: { libelle: p.get( 'de' ) || 'Départ', lat: +p.get( 'dlat' ), lon: +p.get( 'dlon' ) },
				arrivee: { libelle: p.get( 'a' ) || 'Arrivée', lat: +p.get( 'alat' ), lon: +p.get( 'alon' ) },
				mode: p.get( 'mode' ) || 'voiture',
				heure: /^\d{1,2}:\d{2}$/.test( p.get( 'h' ) || '' ) ? p.get( 'h' ) : '08:15',
			};
			stock.ecrire( 'co2mpare-trajet', t );
			return t;
		}
		return stock.lire( 'co2mpare-trajet' ) || { ...EXEMPLE, exemple: true };
	}

	function paramsTrajet( t, extra = {} ) {
		return new URLSearchParams( {
			de: t.depart.libelle, dlat: t.depart.lat, dlon: t.depart.lon,
			a: t.arrivee.libelle, alat: t.arrivee.lat, alon: t.arrivee.lon,
			mode: t.mode || 'voiture', h: t.heure || '08:15', ...extra,
		} );
	}

	const urlTrajet = ( base, t, extra ) => `${ base }?${ paramsTrajet( t, extra ) }`;

	function ecrireTrajet( t ) {
		delete t.exemple;
		stock.ecrire( 'co2mpare-trajet', t );
	}

	async function chargerComparaison( t ) {
		const params = { d: t.depart.libelle, dlat: t.depart.lat, dlon: t.depart.lon, a: t.arrivee.libelle, alat: t.arrivee.lat, alon: t.arrivee.lon, h: t.heure };
		const cle = 'co2cmp:' + JSON.stringify( params );
		const cache = stock.lire( cle );
		if ( cache && Date.now() - cache.t < 10 * 60 * 1000 ) {
			return cache.d;
		}
		const d = await api( 'comparer', { params } );
		stock.ecrire( cle, { t: Date.now(), d } );
		return d;
	}

	const option = ( cmp, cle ) => cmp.options.find( ( o ) => o.cle === cle );

	function libelleRoute( cmp ) {
		return `${ cmp.trajet.depart.libelle } → ${ cmp.trajet.arrivee.libelle } · ${ fmt.km( cmp.trajet.km ) }`;
	}

	function erreurBloc( cible, err ) {
		cible.innerHTML = `<div class="co2-erreur-bloc"><strong>Impossible de calculer ce trajet.</strong><p>${ esc( err.message ) }</p><p class="co2-actions"><button type="button" class="co2-bouton" data-action="recharger">Réessayer</button><a class="co2-bouton" href="${ esc( C.accueil ) }">Saisir un autre trajet</a></p></div>`;
		cible.querySelector( '[data-action="recharger"]' ).addEventListener( 'click', () => location.reload() );
	}

	/* ------------------------------------------------------------------
	 * Enregistrer un trajet (avec reprise après inscription / connexion)
	 * ------------------------------------------------------------------ */

	function donneesTrajet( cmp, opt, favori ) {
		const v = option( cmp, 'voiture' );
		return {
			depart: cmp.trajet.depart, arrivee: cmp.trajet.arrivee, mode: opt.cle, favori,
			km: opt.km, km_voiture: v.km, temps_min: opt.temps_min,
			co2_g: opt.co2_g, co2_voiture_g: v.co2_g, cout: opt.cout, cout_voiture: v.cout,
		};
	}

	async function enregistrer( donnees ) {
		if ( ! C.connecte ) {
			stock.ecrire( 'co2mpare-a-enregistrer', donnees );
			toast( `Crée un compte (ou connecte-toi) pour enregistrer ce trajet. <a href="${ esc( C.urls.inscription ) }">Créer un compte</a> · <a href="${ esc( C.urls.connexion ) }">Se connecter</a>`, 8000 );
			return;
		}
		try {
			await api( 'trajets', { methode: 'POST', donnees } );
			const evite = Math.max( 0, donnees.co2_voiture_g - donnees.co2_g );
			toast( `${ donnees.favori ? 'Trajet ajouté à tes trajets enregistrés' : 'Trajet ajouté à ton historique' } · ${ fmt.co2( evite ) } de CO₂ évités. <a href="${ esc( C.urls.trajets ) }">Voir mes trajets</a>` );
		} catch ( err ) {
			toast( esc( err.message ) );
		}
	}

	async function repriseEnregistrement() {
		const attente = stock.lire( 'co2mpare-a-enregistrer' );
		if ( C.connecte && attente ) {
			stock.effacer( 'co2mpare-a-enregistrer' );
			await enregistrer( attente );
		}
	}

	/* ------------------------------------------------------------------
	 * Champ d’adresse avec suggestions
	 * ------------------------------------------------------------------ */

	function initAdresse( bloc, valeur ) {
		const input = $( 'input', bloc );
		const liste = $( '.co2-suggestions', bloc );
		let resultats = [];
		let actif = -1;
		let minuteur;
		let requete = 0;

		const choisir = ( lieu ) => {
			input.value = lieu.libelle;
			bloc.lieu = { libelle: lieu.libelle, lat: lieu.lat, lon: lieu.lon };
			bloc.classList.remove( 'co2-invalide' );
			fermer();
		};
		const fermer = () => {
			liste.hidden = true;
			input.setAttribute( 'aria-expanded', 'false' );
			actif = -1;
		};
		const afficher = () => {
			liste.innerHTML = resultats.length
				? resultats.map( ( r, i ) => `<li role="option" id="${ liste.id }-${ i }" aria-selected="${ i === actif }" data-i="${ i }">${ esc( r.libelle ) }<small>${ esc( r.detail ) }</small></li>` ).join( '' )
				: '<li class="co2-vide">Aucune adresse trouvée</li>';
			liste.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			input.setAttribute( 'aria-activedescendant', actif >= 0 ? `${ liste.id }-${ actif }` : '' );
		};
		bloc.chercher = async ( q ) => {
			const n = ++requete;
			const res = await api( 'adresses', { params: { q } } ).catch( () => [] );
			if ( n === requete ) {
				resultats = res;
			}
			return res;
		};

		if ( valeur ) {
			input.value = valeur.libelle;
			bloc.lieu = valeur;
		}
		input.addEventListener( 'input', () => {
			bloc.lieu = null;
			clearTimeout( minuteur );
			const q = input.value.trim();
			if ( q.length < 2 ) {
				fermer();
				return;
			}
			minuteur = setTimeout( async () => {
				await bloc.chercher( q );
				actif = -1;
				if ( document.activeElement === input ) {
					afficher();
				}
			}, 250 );
		} );
		input.addEventListener( 'keydown', ( e ) => {
			if ( liste.hidden || ! resultats.length ) {
				return;
			}
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				actif = ( actif + ( e.key === 'ArrowDown' ? 1 : -1 ) + resultats.length ) % resultats.length;
				afficher();
			} else if ( e.key === 'Enter' && actif >= 0 ) {
				e.preventDefault();
				choisir( resultats[ actif ] );
			} else if ( e.key === 'Escape' ) {
				fermer();
			}
		} );
		// mousedown : garde le focus dans le champ ; click : choisit (évite le « clic à travers » quand la liste se ferme).
		liste.addEventListener( 'mousedown', ( e ) => e.preventDefault() );
		liste.addEventListener( 'click', ( e ) => {
			const li = e.target.closest( 'li[data-i]' );
			if ( li ) {
				choisir( resultats[ +li.dataset.i ] );
			}
		} );
		input.addEventListener( 'blur', () => setTimeout( fermer, 120 ) );

		const pos = $( '[data-action="ma-position"]', bloc );
		if ( pos ) {
			pos.addEventListener( 'click', () => {
				if ( ! navigator.geolocation ) {
					toast( 'La géolocalisation n’est pas disponible sur cet appareil.' );
					return;
				}
				input.value = 'Localisation…';
				navigator.geolocation.getCurrentPosition( async ( p ) => {
					const lieu = await api( 'adresse-inverse', { params: { lat: p.coords.latitude, lon: p.coords.longitude } } )
						.catch( () => ( { libelle: 'Ma position', lat: p.coords.latitude, lon: p.coords.longitude } ) );
					choisir( { ...lieu, lat: p.coords.latitude, lon: p.coords.longitude } );
				}, () => {
					input.value = '';
					toast( 'Position refusée ou introuvable. Tape ton adresse de départ.' );
				}, { timeout: 10000 } );
			} );
		}
	}

	/** Formulaire de trajet : valide les deux adresses puis ouvre « Ma recommandation ». */
	function initFormulaireTrajet( form, cible = C.urls.recommandation ) {
		const t = stock.lire( 'co2mpare-trajet' );
		const blocs = {};
		$$( '[data-adresse]', form ).forEach( ( b ) => {
			blocs[ b.dataset.adresse ] = b;
			initAdresse( b, t ? t[ b.dataset.adresse ] : null );
		} );
		const erreur = $( '.co2-erreur-formulaire', form );
		if ( t ) {
			form.mode.value = t.mode || 'voiture';
			if ( form.heure ) {
				form.heure.value = t.heure || '08:15';
			}
		}
		form.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			erreur.hidden = true;
			const bouton = $( 'button[type="submit"]', form );
			bouton.disabled = true;
			bouton.textContent = 'Recherche…';
			try {
				for ( const nom of [ 'depart', 'arrivee' ] ) {
					const b = blocs[ nom ];
					const q = $( 'input', b ).value.trim();
					if ( ! b.lieu && q.length >= 2 ) {
						const res = await b.chercher( q );
						if ( res[ 0 ] ) {
							b.lieu = res[ 0 ];
							$( 'input', b ).value = res[ 0 ].libelle;
						}
					}
					if ( ! b.lieu ) {
						b.classList.add( 'co2-invalide' );
						throw new Error( nom === 'depart' ? 'Indique un point de départ (choisis une adresse dans la liste).' : 'Indique une arrivée (choisis une adresse dans la liste).' );
					}
				}
				const nouveau = {
					depart: blocs.depart.lieu,
					arrivee: blocs.arrivee.lieu,
					mode: form.mode.value,
					heure: form.heure ? form.heure.value : ( t?.heure || '08:15' ),
				};
				ecrireTrajet( nouveau );
				location.href = urlTrajet( cible, nouveau );
			} catch ( err ) {
				erreur.textContent = err.message;
				erreur.hidden = false;
				bouton.disabled = false;
				bouton.textContent = 'Comparer';
			}
		} );
		return blocs;
	}

	/* ------------------------------------------------------------------
	 * Carte (Leaflet)
	 * ------------------------------------------------------------------ */

	function creerCarte() {
		const el = $( '#co2-carte-fond' );
		if ( ! el || ! window.L ) {
			return null;
		}
		const carte = L.map( el, { zoomControl: false, attributionControl: true } ).setView( [ 50.846, 4.352 ], 13 );
		// Fond OpenStreetMap (sans clé). Le style clair de la maquette est obtenu par un filtre CSS (.co2-fond-osm).
		L.tileLayer( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			className: 'co2-fond-osm',
			attribution: '© <a href="https://www.openstreetmap.org/copyright">contributeurs OpenStreetMap</a>',
		} ).addTo( carte );
		carte.attributionControl.setPosition( 'bottomleft' );

		const ctrl = $( '[data-controles-carte]' );
		if ( ctrl ) {
			ctrl.addEventListener( 'click', ( e ) => {
				const b = e.target.closest( 'button' );
				if ( ! b ) {
					return;
				}
				if ( b.dataset.zoom ) {
					b.dataset.zoom === '+' ? carte.zoomIn() : carte.zoomOut();
				} else if ( b.hasAttribute( 'data-localiser' ) ) {
					if ( ! navigator.geolocation ) {
						toast( 'La géolocalisation n’est pas disponible.' );
						return;
					}
					navigator.geolocation.getCurrentPosition( ( p ) => {
						const ll = [ p.coords.latitude, p.coords.longitude ];
						carte.moi?.remove();
						carte.moi = L.marker( ll, { icon: marqueur( 'moi' ), title: 'Ma position' } ).addTo( carte );
						carte.setView( ll, 15 );
					}, () => toast( 'Impossible d’obtenir ta position.' ), { timeout: 10000 } );
				}
			} );
		}
		return carte;
	}

	const marqueur = ( type, texte = '' ) => L.divIcon( { className: '', html: `<span class="co2-marqueur co2-marqueur-${ type }">${ texte }</span>`, iconSize: null } );

	const STYLES_SEGMENTS = {
		CAR: { color: '#5f6f6a', weight: 5, opacity: .75 },
		BIKE: { color: '#1aa37a', weight: 5, dashArray: '8 8' },
		WALK: { color: '#143e37', weight: 3, dashArray: '2 7', opacity: .8 },
	};

	function dessinerOption( carte, groupe, opt, { attenue = false } = {} ) {
		const lignes = [];
		opt.segments.forEach( ( s ) => {
			if ( ! s.points || s.points.length < 2 ) {
				return;
			}
			const style = STYLES_SEGMENTS[ s.mode ] || { color: '#143e37', weight: 7 };
			const ligne = L.polyline( s.points, { ...style, opacity: attenue ? .35 : ( style.opacity || 1 ), lineCap: 'round' } );
			ligne.addTo( groupe );
			lignes.push( ligne );
		} );
		return lignes;
	}

	function cadrer( carte, points ) {
		if ( ! points.length ) {
			return;
		}
		const large = window.innerWidth > 780;
		// Sur mobile, le tracé doit tenir dans la bande de carte laissée libre par le panneau.
		let haut = 130;
		let bas = 20;
		const r = ! large && $( '.co2-panneau' )?.getBoundingClientRect();
		if ( r ) {
			if ( r.top < window.innerHeight * 0.3 ) {
				haut = Math.min( r.bottom + 12, window.innerHeight * 0.65 );
			} else {
				bas = Math.max( 20, window.innerHeight - r.top + 12 );
			}
		}
		carte.fitBounds( L.latLngBounds( points ), {
			paddingTopLeft: large ? [ 440, 90 ] : [ 20, haut ],
			paddingBottomRight: large ? [ 80, $( '.co2-cartes-modes' ) ? 200 : 60 ] : [ 20, bas ],
			maxZoom: 16,
		} );
	}

	function marqueursExtremites( groupe, cmp ) {
		const d = cmp.trajet.depart;
		const a = cmp.trajet.arrivee;
		L.marker( [ d.lat, d.lon ], { icon: marqueur( 'depart' ), title: d.libelle } ).bindPopup( `<strong>Départ</strong><br>${ esc( d.libelle ) }` ).addTo( groupe );
		L.marker( [ a.lat, a.lon ], { icon: marqueur( 'arrivee' ), title: a.libelle } ).bindPopup( `<strong>Arrivée</strong><br>${ esc( a.libelle ) }` ).addTo( groupe );
	}

	/* ------------------------------------------------------------------
	 * Questionnaire (arbre de décision)
	 * ------------------------------------------------------------------ */

	const QUESTIONS = [
		{ id: 'motif', q: atelierTexte("questions","motif_q","Pour quel trajet veux-tu une recommandation ?"), aide: atelierTexte("questions","motif_aide","On adapte les conseils à ton quotidien."), options: [ [ 'ecole', atelierTexte("questions","motif_ecole_nom","Domicile – école"), atelierTexte("questions","motif_ecole_aide","Cours, université, stage") ], [ 'travail', atelierTexte("questions","motif_travail_nom","Domicile – travail"), atelierTexte("questions","motif_travail_aide","Job étudiant ou emploi") ], [ 'loisirs', atelierTexte("questions","motif_loisirs_nom","Loisirs"), atelierTexte("questions","motif_loisirs_aide","Sport, sorties, visites") ] ] },
		{ id: 'distance', q: atelierTexte("questions","distance_q","Quelle distance parcours-tu habituellement ?"), aide: atelierTexte("questions","distance_aide","Pense à ton trajet domicile–école ou domicile–travail, en aller simple."), options: [ [ 'moins3', atelierTexte("questions","distance_moins3_nom","Moins de 3 km"), atelierTexte("questions","distance_moins3_aide","Un trajet de proximité") ], [ '3a8', atelierTexte("questions","distance_3a8_nom","Entre 3 et 8 km"), atelierTexte("questions","distance_3a8_aide","Un trajet court") ], [ '8a15', atelierTexte("questions","distance_8a15_nom","Entre 8 et 15 km"), atelierTexte("questions","distance_8a15_aide","Un trajet moyen") ], [ 'plus15', atelierTexte("questions","distance_plus15_nom","Plus de 15 km"), atelierTexte("questions","distance_plus15_aide","Un trajet plus long") ] ] },
		{ id: 'actuel', q: atelierTexte("questions","actuel_q","Comment te déplaces-tu aujourd’hui ?"), aide: atelierTexte("questions","actuel_aide","Ton mode principal, la plupart du temps."), options: [ [ 'voiture', atelierTexte("questions","actuel_voiture_nom","En voiture"), atelierTexte("questions","actuel_voiture_aide","Seul·e ou en covoiturage") ], [ 'transports', atelierTexte("questions","actuel_transports_nom","En transports en commun"), atelierTexte("questions","actuel_transports_aide","Bus, tram, métro, train") ], [ 'velo', atelierTexte("questions","actuel_velo_nom","À vélo"), atelierTexte("questions","actuel_velo_aide","Perso ou partagé") ], [ 'pied', atelierTexte("questions","actuel_pied_nom","À pied"), atelierTexte("questions","actuel_pied_aide","La marche avant tout") ] ] },
		{ id: 'priorite', q: atelierTexte("questions","priorite_q","Qu’est-ce qui compte le plus pour toi ?"), aide: atelierTexte("questions","priorite_aide","Choisis ce qui pèse le plus dans ta décision."), options: [ [ 'temps', atelierTexte("questions","priorite_temps_nom","Gagner du temps"), atelierTexte("questions","priorite_temps_aide","Arriver vite") ], [ 'cout', atelierTexte("questions","priorite_cout_nom","Dépenser moins"), atelierTexte("questions","priorite_cout_aide","Un budget serré") ], [ 'co2', atelierTexte("questions","priorite_co2_nom","Réduire mon impact"), atelierTexte("questions","priorite_co2_aide","Moins de CO₂") ], [ 'confort', atelierTexte("questions","priorite_confort_nom","Le confort"), atelierTexte("questions","priorite_confort_aide","Être assis·e, au sec") ] ] },
		{ id: 'velo', q: atelierTexte("questions","velo_q","As-tu accès à un vélo ?"), aide: atelierTexte("questions","velo_aide","Un vélo à toi, ou un abonnement de vélo partagé."), options: [ [ 'perso', atelierTexte("questions","velo_perso_nom","Oui, un vélo perso"), atelierTexte("questions","velo_perso_aide","Classique ou électrique") ], [ 'villo', atelierTexte("questions","velo_villo_nom","Abonnement Villo!"), atelierTexte("questions","velo_villo_aide","Ou prêt·e à en prendre un") ], [ 'non', atelierTexte("questions","velo_non_nom","Non"), atelierTexte("questions","velo_non_aide","Pas de vélo pour l’instant") ] ] },
		{ id: 'effort', q: atelierTexte("questions","effort_q","Pédaler une vingtaine de minutes, ça te va ?"), aide: atelierTexte("questions","effort_aide","Il n’y a pas de mauvaise réponse."), options: [ [ 'oui', atelierTexte("questions","effort_oui_nom","Sans problème"), atelierTexte("questions","effort_oui_aide","J’aime bouger") ], [ 'parfois', atelierTexte("questions","effort_parfois_nom","Parfois"), atelierTexte("questions","effort_parfois_aide","Quand il fait beau") ], [ 'non', atelierTexte("questions","effort_non_nom","Je préfère éviter"), atelierTexte("questions","effort_non_aide","Effort physique limité") ] ] },
		{ id: 'arret', q: atelierTexte("questions","arret_q","As-tu un arrêt de transport à moins de 10 minutes à pied ?"), aide: atelierTexte("questions","arret_aide","Métro, tram, bus ou gare, près de chez toi."), options: [ [ 'oui', atelierTexte("questions","arret_oui_nom","Oui"), atelierTexte("questions","arret_oui_aide","Un arrêt tout proche") ], [ 'loin', atelierTexte("questions","arret_loin_nom","Pas vraiment"), atelierTexte("questions","arret_loin_aide","L’arrêt le plus proche est loin") ], [ 'nsp', atelierTexte("questions","arret_nsp_nom","Je ne sais pas"), atelierTexte("questions","arret_nsp_aide","On vérifiera avec ton trajet") ] ] },
		{ id: 'contrainte', q: atelierTexte("questions","contrainte_q","As-tu une contrainte particulière ?"), aide: atelierTexte("questions","contrainte_aide","Elle peut changer le mode le plus adapté."), options: [ [ 'aucune', atelierTexte("questions","contrainte_aucune_nom","Aucune"), atelierTexte("questions","contrainte_aucune_aide","Je suis flexible") ], [ 'charge', atelierTexte("questions","contrainte_charge_nom","Je transporte des affaires"), atelierTexte("questions","contrainte_charge_aide","Sac lourd, matériel, courses") ], [ 'horaires', atelierTexte("questions","contrainte_horaires_nom","Horaires décalés"), atelierTexte("questions","contrainte_horaires_aide","Tôt le matin ou tard le soir") ], [ 'accompagne', atelierTexte("questions","contrainte_accompagne_nom","J’accompagne quelqu’un"), atelierTexte("questions","contrainte_accompagne_aide","Enfant, frère ou sœur…") ] ] },
	];

	// Points attribués à chaque mode selon les réponses (et raison affichée).
	const REGLES = {
		distance: { moins3: { velo: 3, transports: 1, r: 'ton trajet est court : idéal à vélo' }, '3a8': { velo: 2, combine: 2, transports: 2, r: 'sur 3 à 8 km, vélo et transports rivalisent avec la voiture' }, '8a15': { transports: 3, combine: 2, r: 'sur une distance moyenne, les transports (ou vélo + transport) sont efficaces' }, plus15: { transports: 3, combine: 1, voiture: 1, velo: -2, r: 'au-delà de 15 km, le train ou le métro sont les plus adaptés' } },
		priorite: { temps: { combine: 2, velo: 1, voiture: 1, r: 'tu veux gagner du temps' }, cout: { velo: 3, transports: 1, voiture: -2, r: 'tu veux dépenser moins' }, co2: { velo: 3, transports: 2, combine: 2, voiture: -3, r: 'tu veux réduire ton impact' }, confort: { transports: 2, voiture: 2, velo: -1, r: 'le confort compte pour toi' } },
		velo: { perso: { velo: 2, combine: 2, r: 'tu as un vélo' }, villo: { velo: 1, combine: 1, r: 'tu peux utiliser Villo!' }, non: { velo: -3, combine: -2 } },
		effort: { oui: { velo: 2, combine: 1, r: 'pédaler ne te fait pas peur' }, parfois: { combine: 1, transports: 1 }, non: { velo: -3, combine: -1, transports: 1 } },
		arret: { oui: { transports: 2, combine: 1, r: 'un arrêt est tout proche de chez toi' }, loin: { transports: -1, combine: 2, velo: 1, r: 'le vélo peut t’amener jusqu’à l’arrêt' }, nsp: {} },
		contrainte: { charge: { voiture: 2, transports: 1, velo: -1 }, horaires: { velo: 1, voiture: 2, transports: -1 }, accompagne: { voiture: 2, velo: -1 }, aucune: {} },
		actuel: { velo: { velo: 1 }, transports: { transports: 1 }, voiture: {}, pied: { transports: 1 } },
	};

	function recommander( reponses ) {
		const scores = { velo: 0, transports: 0, combine: 0, voiture: -2 };
		const raisons = { velo: [], transports: [], combine: [], voiture: [] };
		Object.entries( reponses ).forEach( ( [ q, r ] ) => {
			const regle = REGLES[ q ]?.[ r ];
			if ( ! regle ) {
				return;
			}
			Object.keys( scores ).forEach( ( m ) => {
				if ( regle[ m ] ) {
					scores[ m ] += regle[ m ];
					if ( regle[ m ] > 0 && regle.r ) {
						raisons[ m ].push( regle.r );
					}
				}
			} );
		} );
		const mode = Object.keys( scores ).sort( ( a, b ) => scores[ b ] - scores[ a ] )[ 0 ];
		return { mode, scores, raisons: raisons[ mode ].slice( 0, 3 ) };
	}

	/* ------------------------------------------------------------------
	 * Écrans
	 * ------------------------------------------------------------------ */

	const ecrans = {};

	ecrans.accueil = () => {
		const form = $( '[data-formulaire-trajet]' );
		const blocs = initFormulaireTrajet( form );
		$( '[data-action="exemple"]' )?.addEventListener( 'click', () => {
			blocs.depart.lieu = EXEMPLE.depart;
			blocs.arrivee.lieu = EXEMPLE.arrivee;
			$( 'input', blocs.depart ).value = EXEMPLE.depart.libelle;
			$( 'input', blocs.arrivee ).value = EXEMPLE.arrivee.libelle;
			form.requestSubmit();
		} );
	};

	ecrans.recommandation = async () => {
		const t = lireTrajet();
		const carte = creerCarte();
		const groupe = carte ? L.layerGroup().addTo( carte ) : null;
		const dlg = $( '[data-dialogue="trajet"]' );
		initFormulaireTrajet( $( 'form', dlg ) );
		$( '[data-action="modifier-trajet"]' ).addEventListener( 'click', () => dlg.showModal() );
		$( '[data-fermer]', dlg ).addEventListener( 'click', () => dlg.close() );

		const prefs = stock.lire( 'co2mpare-preferences', null, false );
		const zone = $( '[data-cartes-modes]' );
		let cmp;
		try {
			cmp = await chargerComparaison( t );
		} catch ( err ) {
			$( '[data-champ="route"]' ).textContent = `${ t.depart.libelle } → ${ t.arrivee.libelle }`;
			erreurBloc( zone, err );
			return;
		}
		$( '[data-champ="route"]' ).textContent = `${ cmp.trajet.depart.libelle } → ${ cmp.trajet.arrivee.libelle }`;
		$( '[data-champ="resume"]' ).textContent = `${ fmt.km( cmp.trajet.km ) } • Aller simple • départ ${ cmp.trajet.heure }${ t.exemple ? ' (exemple)' : '' }`;

		// Mode recommandé : réponses au questionnaire, sinon « meilleur équilibre ».
		const equilibre = cmp.options.find( ( o ) => o.vedette ) || option( cmp, 'transports' );
		const recoCle = prefs && option( cmp, prefs.mode ) ? prefs.mode : equilibre?.cle;
		const reco = option( cmp, recoCle );
		const boite = $( '[data-reco]' );
		if ( reco ) {
			boite.hidden = false;
			const gain = option( cmp, 'voiture' ).co2_g - reco.co2_g;
			boite.innerHTML = prefs
				? `<strong>Pour toi : ${ esc( reco.titre ) }</strong>${ esc( prefs.raisons?.[ 0 ] ? 'Parce que ' + prefs.raisons[ 0 ] + '.' : '' ) } ${ gain > 0 ? esc( fmt.co2( gain ) + ' de CO₂ en moins qu’en voiture.' ) : '' } <a href="${ esc( C.urls.questions ) }">Refaire le questionnaire</a>`
				: `<strong>Meilleur équilibre : ${ esc( reco.titre ) }</strong>${ esc( fmt.min( reco.temps_min ) + ' · ' + fmt.eur( reco.cout ) + ' · ' + fmt.co2( reco.co2_g ) ) }. <a href="${ esc( C.urls.questions ) }">Réponds à 8 questions</a> pour une recommandation personnalisée.`;
		}

		// L’option recommandée a toujours sa carte (ex. « Combiné », absent des trois cartes de base).
		const cles = [ 'voiture', 'velo', 'transports' ];
		if ( recoCle && ! cles.includes( recoCle ) ) {
			cles.push( recoCle );
		}
		const affiche = cles.map( ( c ) => option( cmp, c ) ).filter( Boolean );
		const choisir = ( cle ) => {
			$$( '.co2-carte-mode', zone ).forEach( ( c ) => c.setAttribute( 'aria-pressed', String( c.dataset.option === cle ) ) );
			if ( ! carte ) {
				return;
			}
			groupe.clearLayers();
			const voiture = option( cmp, 'voiture' );
			const sel = option( cmp, cle );
			if ( cle !== 'voiture' ) {
				dessinerOption( carte, groupe, voiture, { attenue: true } );
			}
			const lignes = dessinerOption( carte, groupe, sel );
			marqueursExtremites( groupe, cmp );
			cadrer( carte, lignes.flatMap( ( l ) => l.getLatLngs() ) );
			 
		};
		zone.innerHTML = affiche.map( ( o ) => `
			<button type="button" class="co2-carte-mode co2-verre-clair" data-option="${ o.cle }" aria-pressed="false">
				<h2>${ esc( { transports: 'Transport public', velo: 'Vélo', voiture: 'Voiture', combine: 'Combiné' }[ o.cle ] || o.titre ) }${ o.cle === recoCle ? '<small>Recommandé</small>' : '' }</h2>
				<dl><div><dt>Temps</dt><dd>${ fmt.min( o.temps_min ) }</dd></div><div><dt>Coût</dt><dd>${ fmt.eur( o.cout ) }</dd></div><div><dt>CO₂</dt><dd>${ fmt.kg( o.co2_g ) }</dd></div></dl>
			</button>` ).join( '' );
		zone.addEventListener( 'click', ( e ) => {
			const b = e.target.closest( '[data-option]' );
			if ( b ) {
				choisir( b.dataset.option );
			}
		} );
		const modeInitial = ! t.exemple && affiche.some( ( o ) => o.cle === t.mode ) ? t.mode : recoCle;
		choisir( affiche.some( ( o ) => o.cle === modeInitial ) ? modeInitial : 'transports' );

		$( '[data-action="enregistrer-favori"]' ).addEventListener( 'click', () => {
			const sel = $( '.co2-carte-mode[aria-pressed="true"]' )?.dataset.option || recoCle;
			const opt = option( cmp, sel ) || reco;
			enregistrer( donneesTrajet( cmp, opt, true ) );
		} );
	};

	ecrans.questions = () => {
		const boite = $( '[data-qcm]' );
		// Le questionnaire peut être fourni par l'extension Eco IA : rien à faire ici.
		if ( ! boite ) return;
		const reponses = stock.lire( 'co2mpare-reponses', {}, false );
		let i = 0;

		const afficherQuestion = () => {
			const q = QUESTIONS[ i ];
			boite.innerHTML = `
				<p class="co2-qcm-etape">Question ${ i + 1 } sur ${ QUESTIONS.length }</p>
				<div class="co2-qcm-progression"><span style="width:${ ( i / QUESTIONS.length ) * 100 }%"></span></div>
				<h2 id="co2-q">${ esc( q.q ) }</h2>
				<p>${ esc( q.aide ) }</p>
				<fieldset class="co2-qcm-options" aria-labelledby="co2-q">
					${ q.options.map( ( [ v, titre, sous ] ) => `<label class="co2-qcm-option"><input type="radio" name="${ q.id }" value="${ v }"${ reponses[ q.id ] === v ? ' checked' : '' }><strong>${ esc( titre ) }</strong><span>${ esc( sous ) }</span></label>` ).join( '' ) }
				</fieldset>
				<div class="co2-qcm-nav">
					<button type="button" class="co2-bouton" data-qcm="retour"${ i === 0 ? ' disabled' : '' }>← Retour</button>
					<button type="button" class="co2-bouton co2-bouton-plein" data-qcm="suivant"${ reponses[ q.id ] ? '' : ' disabled' }>${ i === QUESTIONS.length - 1 ? 'Voir ma recommandation' : 'Question suivante' } →</button>
				</div>`;
			$( 'input:checked, input', boite )?.focus( { preventScroll: true } );
		};

		const afficherResultat = () => {
			const res = recommander( reponses );
			const noms = { velo: 'Le vélo (perso ou Villo!)', transports: 'Les transports en commun', combine: 'Vélo + transports en commun', voiture: 'La voiture… ou le covoiturage' };
			const max = Math.max( 1, ...Object.values( res.scores ) );
			stock.ecrire( 'co2mpare-preferences', { mode: res.mode, raisons: res.raisons, date: Date.now() }, false );
			if ( C.connecte ) {
				api( 'preferences', { methode: 'POST', donnees: { reponses, recommandation: res.mode } } ).catch( () => {} );
			}
			const t = stock.lire( 'co2mpare-trajet' );
			boite.innerHTML = `
				<p class="co2-qcm-etape">Ta recommandation</p>
				<div class="co2-qcm-progression"><span style="width:100%"></span></div>
				<div class="co2-qcm-resultat">
					<h2>${ esc( noms[ res.mode ] ) }</h2>
					<p>${ res.raisons.length ? 'Parce que ' + esc( res.raisons.join( ', ' ) ) + '.' : 'C’est l’option qui correspond le mieux à tes réponses.' }</p>
					<div class="co2-qcm-scores">${ Object.entries( res.scores ).sort( ( a, b ) => b[ 1 ] - a[ 1 ] ).map( ( [ m, s ] ) => `<div><span>${ esc( NOMS_MODES[ m ] ) }</span><div class="co2-barre"><span style="width:${ Math.max( 3, ( Math.max( 0, s ) / max ) * 100 ) }%"></span></div><b>${ Math.max( 0, s ) } pt</b></div>` ).join( '' ) }</div>
					<div class="co2-qcm-nav">
						<button type="button" class="co2-bouton" data-qcm="recommencer">Recommencer</button>
						<a class="co2-bouton co2-bouton-plein" href="${ esc( t ? urlTrajet( C.urls.recommandation, t ) : C.accueil ) }">${ t ? 'Voir sur mon trajet →' : 'Saisir mon trajet →' }</a>
					</div>
				</div>`;
		};

		boite.addEventListener( 'change', ( e ) => {
			if ( e.target.name ) {
				reponses[ e.target.name ] = e.target.value;
				stock.ecrire( 'co2mpare-reponses', reponses, false );
				$( '[data-qcm="suivant"]', boite ).disabled = false;
			}
		} );
		boite.addEventListener( 'click', ( e ) => {
			const action = e.target.closest( '[data-qcm]' )?.dataset.qcm;
			if ( action === 'suivant' ) {
				i++;
				i >= QUESTIONS.length ? afficherResultat() : afficherQuestion();
			} else if ( action === 'retour' && i > 0 ) {
				i--;
				afficherQuestion();
			} else if ( action === 'recommencer' ) {
				i = 0;
				afficherQuestion();
			}
		} );
		boite.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Enter' && e.target.type === 'radio' ) {
				$( '[data-qcm="suivant"]', boite )?.click();
			}
		} );
		afficherQuestion();
	};

	function formulaireCompte( form, route, apres ) {
		const erreur = $( '.co2-erreur-formulaire', form );
		form.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			erreur.hidden = true;
			$$( '[data-erreur]', form ).forEach( ( el ) => ( el.textContent = '' ) );
			$$( '.co2-invalide', form ).forEach( ( el ) => el.classList.remove( 'co2-invalide' ) );
			const bouton = $( 'button[type="submit"]', form );
			const texte = bouton.textContent;
			bouton.disabled = true;
			bouton.textContent = 'Un instant…';
			try {
				const donnees = Object.fromEntries( new FormData( form ) );
				await api( route, { methode: 'POST', donnees } );
				location.href = apres();
			} catch ( err ) {
				Object.entries( err.data?.champs || {} ).forEach( ( [ champ, msg ] ) => {
					const el = $( `[data-erreur="${ champ }"]`, form );
					if ( el ) {
						el.textContent = msg;
					}
					form[ champ ]?.closest( '.co2-champ' )?.classList.add( 'co2-invalide' );
				} );
				erreur.textContent = err.message;
				erreur.hidden = false;
				bouton.disabled = false;
				bouton.textContent = texte;
			}
		} );
	}

	const apresConnexion = () => new URLSearchParams( location.search ).get( 'retour' ) || ( stock.lire( 'co2mpare-a-enregistrer' ) ? C.urls.trajets : C.urls.trajets );

	ecrans.inscription = () => {
		const form = $( '[data-formulaire="inscription"]' );
		if ( form ) {
			formulaireCompte( form, 'inscription', apresConnexion );
		}
	};

	ecrans.connexion = () => {
		const form = $( '[data-formulaire="connexion"]' );
		if ( form ) {
			formulaireCompte( form, 'connexion', apresConnexion );
		}
	};

	ecrans.resultat = async () => {
		const t = lireTrajet();
		const grille = $( '[data-resultats]' );
		const heure = $( '[data-heure]' );
		heure.value = t.heure || '08:15';
		heure.addEventListener( 'change', () => {
			if ( ! heure.value ) {
				return;
			}
			t.heure = heure.value;
			ecrireTrajet( t );
			location.href = urlTrajet( C.urls.resultat, t );
		} );
		$( '[data-action="modifier-trajet-accueil"]' ).addEventListener( 'click', () => ( location.href = C.accueil ) );

		let cmp;
		try {
			cmp = await chargerComparaison( t );
		} catch ( err ) {
			$( '[data-champ="route"]' ).textContent = `${ t.depart.libelle } → ${ t.arrivee.libelle }`;
			erreurBloc( grille, err );
			return;
		}
		$( '[data-champ="route"]' ).textContent = libelleRoute( cmp ) + ( t.exemple ? ' (exemple)' : '' );
		const mesure = ( o, champ, libelle, valeur, note ) => `
			<div class="co2-mesure${ o.jauges[ champ ].alerte ? ' co2-alerte' : '' }">
				<dt>${ libelle }</dt><dd class="co2-valeur">${ valeur }</dd>
				<dd class="co2-jauge" aria-hidden="true"><span style="--part:${ o.jauges[ champ ].part }"></span></dd>
				<dd class="co2-note">${ esc( note ) }</dd>
			</div>`;
		grille.innerHTML = cmp.options.map( ( o ) => `
			<article class="co2-carte-resultat co2-verre${ o.vedette ? ' co2-vedette' : '' }">
				<div class="co2-carte-titre">${ icone( o.cle ) }<div><h2>${ esc( atelierTexte('resultat-cartes', o.cle, o.titre) ) }</h2><p>${ esc( o.sous_titre ) }</p></div></div>
				<p class="co2-badge${ o.cle === 'voiture' ? ' co2-badge-reference' : '' }">${ esc( o.badge || ( o.cle === 'voiture' ? 'Référence' : 'Alternative' ) ) }</p>
				<dl class="co2-mesures">
					${ mesure( o, 'temps_min', esc( atelierTexte("resultat-cartes","temps","Temps") ), fmt.min( o.temps_min ), o.note_temps ) }
					${ mesure( o, 'cout', esc( atelierTexte("resultat-cartes","cout","Coût") ), fmt.eur( o.cout ), o.note_cout ) }
					${ mesure( o, 'co2_g', esc( atelierTexte("resultat-cartes","co2","CO₂") ), fmt.co2( o.co2_g ), o.note_co2 ) }
				</dl>
				<a class="co2-bouton" href="${ esc( urlTrajet( C.urls.detail, t, { option: o.cle } ) ) }">${ esc( atelierTexte("resultat-cartes","detail","Voir le détail") ) }</a>
			</article>` ).join( '' );
		if ( cmp.erreurs?.length ) {
			grille.insertAdjacentHTML( 'beforeend', `<p class="co2-erreur-bloc">Certaines options n’ont pas pu être calculées : ${ esc( cmp.erreurs.join( ' ' ) ) }</p>` );
		}
		$( '[data-sources]' ).textContent = `Départ ${ cmp.trajet.heure } (${ cmp.trajet.jour }). Sources : ${ Object.values( cmp.sources ).join( ' · ' ) }. Coûts estimés, à vérifier auprès des opérateurs.`;
	};

	ecrans.carte = async () => {
		const t = lireTrajet();
		const carte = creerCarte();
		if ( ! carte ) {
			return;
		}
		const groupeRoute = L.layerGroup().addTo( carte );
		const groupeArrets = L.layerGroup();
		const message = $( '[data-message-calque]' );
		const params = new URLSearchParams( location.search );
		let choix = params.get( 'option' ) || 'transports';
		let cmp;
		try {
			cmp = await chargerComparaison( t );
		} catch ( err ) {
			$( '[data-champ="route"]' ).textContent = err.message;
			return;
		}
		$( '[data-champ="route"]' ).textContent = `${ cmp.trajet.depart.libelle } → ${ cmp.trajet.arrivee.libelle }`;
		const onglets = $$( '[data-choix-option] [data-option]' );
		onglets.forEach( ( b ) => {
			const o = option( cmp, b.dataset.option );
			$( 'span', b ).textContent = o ? fmt.min( o.temps_min ) : 'indisponible';
			b.disabled = ! o;
		} );
		if ( ! option( cmp, choix ) || choix === 'voiture' ) {
			choix = option( cmp, 'transports' ) ? 'transports' : 'velo';
		}

		const afficher = ( cle ) => {
			choix = cle;
			const o = option( cmp, cle );
			groupeRoute.clearLayers();
			groupeArrets.clearLayers();
			const lignes = dessinerOption( carte, groupeRoute, o );
			marqueursExtremites( groupeRoute, cmp );
			( o.arrets || [] ).forEach( ( a ) => L.marker( [ a.lat, a.lon ], { icon: marqueur( 'arret' ), title: a.nom } ).bindPopup( esc( a.nom ) ).addTo( groupeArrets ) );
			( o.stations || [] ).forEach( ( s ) => L.marker( [ s.lat, s.lon ], { icon: marqueur( 'villo', 'V' ), title: s.nom } ).bindPopup( `<strong>Villo! ${ esc( s.nom ) }</strong><br>${ s.velos } vélos · ${ s.places } places` ).addTo( groupeArrets ) );
			cadrer( carte, lignes.flatMap( ( l ) => l.getLatLngs() ) );
			onglets.forEach( ( b ) => b.setAttribute( 'aria-selected', String( b.dataset.option === cle ) ) );
			$( '[data-lien-detail]' ).href = urlTrajet( C.urls.detail, t, { option: cle } );
			history.replaceState( null, '', urlTrajet( C.urls.carte, t, { option: cle } ) );
		};
		onglets.forEach( ( b ) => b.addEventListener( 'click', () => afficher( b.dataset.option ) ) );
		afficher( choix );

		// Calques.
		const calques = {
			pistes: () => L.tileLayer( 'https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm-lite/{z}/{x}/{y}.png', { maxZoom: 19, opacity: .9, attribution: 'Pistes : <a href="https://www.cyclosm.org">CyclOSM</a>' } ),
			rail: () => L.tileLayer( 'https://{s}.tiles.openrailwaymap.org/standard/{z}/{x}/{y}.png', { maxZoom: 19, opacity: .65, attribution: 'Rail : <a href="https://www.openrailwaymap.org">OpenRailwayMap</a>' } ),
			trafic: () => L.tileLayer( `https://{s}.api.tomtom.com/traffic/map/4/tile/flow/relative0/{z}/{x}/{y}.png?key=${ encodeURIComponent( window.CO2MPARE_TOMTOM || '' ) }`, { subdomains: 'abcd', maxZoom: 19, attribution: 'Trafic : TomTom' } ),
			arrets: () => groupeArrets,
			villo: async () => {
				const stations = await api( 'villo' );
				const g = L.layerGroup();
				if ( ! carte.getPane( 'co2-villo' ) ) {
					carte.createPane( 'co2-villo' ).style.zIndex = 350; // sous le tracé (overlayPane = 400)
				}
				// Petits points pour tout le réseau : les stations utilisées par l'itinéraire gardent leur grand marqueur.
				stations.forEach( ( s ) => L.circleMarker( [ s.lat, s.lon ], { pane: 'co2-villo', radius: 3.5, weight: 1, color: '#fff', fillColor: '#e2001a', fillOpacity: s.velos ? .9 : .35 } )
					.bindPopup( `<strong>Villo! ${ esc( s.nom ) }</strong><br>${ s.velos } vélo${ s.velos > 1 ? 's' : '' } disponible${ s.velos > 1 ? 's' : '' } · ${ s.places } place${ s.places > 1 ? 's' : '' } libre${ s.places > 1 ? 's' : '' }<br><small>${ esc( s.adresse ) }</small>` ).addTo( g ) );
				return g;
			},
			parkings: async () => {
				const liste = await api( 'parkings' );
				const g = L.layerGroup();
				liste.forEach( ( p ) => L.marker( [ p.lat, p.lon ], { icon: marqueur( 'pr', 'P' ), title: p.nom } ).bindPopup( `<strong>${ esc( p.nom ) }</strong>${ p.places ? `<br>${ esc( p.places ) } places` : '' }` ).addTo( g ) );
				return g;
			},
		};
		const actifs = {};
		const basculer = async ( cle, on ) => {
			message.textContent = '';
			if ( ! on ) {
				actifs[ cle ] && carte.removeLayer( actifs[ cle ] );
				return;
			}
			try {
				actifs[ cle ] = actifs[ cle ] || await calques[ cle ]();
				actifs[ cle ].addTo( carte );
			} catch ( err ) {
				message.textContent = err.message;
				$( `[data-calque="${ cle }"]` ).checked = false;
			}
		};
		$$( '[data-calque]' ).forEach( ( c ) => {
			c.addEventListener( 'change', () => basculer( c.dataset.calque, c.checked ) );
			if ( c.checked ) {
				basculer( c.dataset.calque, true );
			}
		} );
	};

	ecrans.detail = async () => {
		const t = lireTrajet();
		const params = new URLSearchParams( location.search );
		let choix = params.get( 'option' ) || 'transports';
		let cmp;
		try {
			cmp = await chargerComparaison( t );
		} catch ( err ) {
			erreurBloc( $( '[data-etapes]' ), err );
			return;
		}
		const onglets = $$( '[data-choix-option] [data-option]' );
		onglets.forEach( ( b ) => ( b.hidden = ! option( cmp, b.dataset.option ) ) );
		if ( ! option( cmp, choix ) ) {
			choix = cmp.options[ 1 ]?.cle || 'voiture';
		}
		const afficher = ( cle ) => {
			choix = cle;
			const o = option( cmp, cle );
			const v = option( cmp, 'voiture' );
			$( '[data-champ="titre-option"]' ).textContent = o.titre;
			$( '[data-champ="route"]' ).textContent = `${ cmp.trajet.depart.libelle } → ${ cmp.trajet.arrivee.libelle } · départ ${ o.depart || cmp.trajet.heure } · ${ cmp.trajet.jour }`;
			$( '[data-etapes]' ).innerHTML = o.etapes.map( ( e ) => `
				<li class="co2-type-${ e.type }"${ e.ligne ? ` style="--couleur:${ esc( e.ligne.couleur ) }"` : '' }>
					<time>${ esc( e.heure ) }</time><span class="co2-point"></span>
					<div><strong>${ e.ligne ? `<span class="co2-ligne" style="background:${ esc( e.ligne.couleur ) };color:${ esc( e.ligne.texte ) }">${ esc( e.ligne.nom ) }</span>` : '' }${ esc( e.titre ) }</strong><p>${ esc( e.texte ) }</p></div>
				</li>` ).join( '' );
			const evite = v.co2_g - o.co2_g;
			$( '[data-chiffres]' ).innerHTML = [
				[ fmt.min( o.temps_min ), 'durée' + ( o.arrivee ? ` · arrivée ${ o.arrivee }` : '' ) ],
				[ fmt.eur( o.cout ), o.note_cout ],
				[ fmt.co2( o.co2_g ), 'de CO₂' + ( cle !== 'voiture' && evite > 0 ? ` · ${ fmt.co2( evite ) } évités` : '' ) ],
				[ fmt.km( o.km ), 'distance parcourue' ],
			].map( ( [ a, b ] ) => `<div class="co2-chiffre co2-verre"><strong>${ esc( a ) }</strong><span>${ esc( b ) }</span></div>` ).join( '' );
			onglets.forEach( ( b ) => b.setAttribute( 'aria-selected', String( b.dataset.option === cle ) ) );
			const lien = $( '[data-lien-carte]' );
			lien.hidden = cle === 'voiture';
			lien.href = urlTrajet( C.urls.carte, t, { option: cle } );
			history.replaceState( null, '', urlTrajet( C.urls.detail, t, { option: cle } ) );
		};
		onglets.forEach( ( b ) => b.addEventListener( 'click', () => afficher( b.dataset.option ) ) );
		afficher( choix );
		$( '[data-action="enregistrer-trajet"]' ).addEventListener( 'click', () => enregistrer( donneesTrajet( cmp, option( cmp, choix ), false ) ) );
	};

	function histogramme( el, mois, { valeurs = false } = {} ) {
		const max = Math.max( 0.1, ...mois.map( ( m ) => m.kg ) );
		el.innerHTML = mois.map( ( m ) => `<div class="co2-colonne" title="${ esc( m.libelle ) } : ${ nombre( m.kg, 1 ) } kg">${ valeurs ? `<b>${ nombre( m.kg, m.kg < 10 ? 1 : 0 ) } kg</b>` : '' }<span class="co2-barre-verticale" style="--part:${ m.kg / max }"${ m.kg === 0 ? ' hidden' : '' }></span><small>${ esc( m.libelle ) }</small></div>` ).join( '' );
	}

	const champ = ( racine, nom, texte ) => {
		const el = $( `[data-champ="${ nom }"]`, racine );
		if ( el ) {
			el.textContent = texte;
		}
		return el;
	};

	ecrans.compteur = async () => {
		const r = $( '[data-compteur]' );
		try {
			const s = await api( 'stats/communaute' );
			champ( r, 'kg', nombre( s.kg, s.kg < 100 ? 1 : 0 ) );
			champ( r, 'verts', nombre( s.verts ) );
			const prog = champ( r, 'progression', s.progression !== null ? `↗ + ${ s.progression } % ce mois` : '' );
			prog.hidden = s.progression === null;
			champ( r, 'equivalents', s.trajets
				? `Soit ≈ ${ nombre( s.km_evites ) } km en voiture évités et ${ fmt.eur( s.economie ) } économisés, grâce à ${ s.membres } membre${ s.membres > 1 ? 's' : '' }. Des économies qui s’accumulent chaque jour.`
				: 'Aucun trajet enregistré pour l’instant : enregistre le premier depuis « Pour moi » !' );
			histogramme( $( '[data-histogramme]', r ), s.mois, { valeurs: true } );
		} catch ( err ) {
			r.insertAdjacentHTML( 'afterbegin', `<p class="co2-erreur-bloc">${ esc( err.message ) }</p>` );
		}
	};

	ecrans.moi = async () => {
		const r = $( '[data-moi]' );
		if ( ! r ) {
			return;
		}
		try {
			const s = await api( 'stats/moi' );
			champ( r, 'kg', nombre( s.total.kg, s.total.kg < 10 ? 1 : 0 ) );
			champ( r, 'part', `${ nombre( s.part, 1 ) } % des ${ nombre( s.communaute.kg ) } kg évités par la communauté` );
			$( '[data-barre="part"]', r ).style.width = `${ Math.min( 100, Math.max( s.part, s.total.kg ? 1 : 0 ) ) }%`;
			champ( r, 'km', `${ nombre( s.total.km_evites ) } km` );
			champ( r, 'economie', fmt.eur( s.total.economie ) );
			champ( r, 'verts-mois', String( s.ce_mois.n ) );
			const lignes = [
				[ 'CO₂ évité', s.ce_mois.kg, s.moyenne.kg, ( v ) => `${ nombre( v, 1 ) } kg` ],
				[ 'Trajets verts', s.ce_mois.n, s.moyenne.n, ( v ) => nombre( v, v % 1 ? 1 : 0 ) ],
				[ 'Économies', s.ce_mois.economie, s.moyenne.economie, ( v ) => fmt.eur( v ) ],
			];
			let mieux = 0;
			$( '[data-comparaisons]', r ).innerHTML = lignes.map( ( [ titre, toi, moy, f ] ) => {
				const max = Math.max( toi, moy, 0.001 );
				if ( toi > moy ) {
					mieux++;
				}
				return `<div class="co2-comparaison"><h3>${ titre }</h3>
					<div><span>Toi</span><div class="co2-barre"><span style="width:${ ( toi / max ) * 100 }%"></span></div><b>${ f( toi ) }</b></div>
					<div><span>Moyenne</span><div class="co2-barre"><span class="co2-moyenne" style="width:${ ( moy / max ) * 100 }%"></span></div><b>${ f( moy ) }</b></div></div>`;
			} ).join( '' );
			champ( r, 'verdict', s.total.trajets === 0
				? 'Enregistre ton premier trajet pour te comparer à la communauté.'
				: mieux === 3 ? 'Tu fais mieux que la moyenne sur les 3 indicateurs. Bravo !'
					: mieux ? `Tu fais mieux que la moyenne sur ${ mieux } indicateur${ mieux > 1 ? 's' : '' } sur 3.`
						: 'Ce mois-ci, tu es en dessous de la moyenne : un trajet à vélo ou en transports et ça remonte !' );
		} catch ( err ) {
			r.innerHTML = `<p class="co2-erreur-bloc">${ esc( err.message ) }</p>`;
		}
	};

	function carteTrajet( tr ) {
		const t = { depart: tr.depart, arrivee: tr.arrivee, mode: 'voiture', heure: '08:15' };
		const lien = tr.depart.lat ? urlTrajet( C.urls.resultat, t ) : '';
		return `
			<article class="co2-carte-trajet co2-verre" data-id="${ tr.id }" data-lien="${ esc( lien ) }" tabindex="0" aria-label="${ esc( tr.depart.libelle + ' vers ' + tr.arrivee.libelle ) }">
				<div class="co2-carte-trajet-tete">
					<span class="co2-mode">${ icone( tr.mode === 'combine' ? 'combine' : tr.mode ) } ${ esc( NOMS_MODES[ tr.mode ] || tr.mode ) }</span>
					<span class="co2-outils-trajet">
						<span>${ esc( tr.date ) }</span>
						<button type="button" data-favori aria-pressed="${ tr.favori }" title="${ tr.favori ? 'Retirer des trajets enregistrés' : 'Ajouter aux trajets enregistrés' }" aria-label="Trajet favori">${ icone( 'etoile' ) }</button>
						<button type="button" data-supprimer title="Supprimer ce trajet" aria-label="Supprimer ce trajet">${ icone( 'corbeille' ) }</button>
					</span>
				</div>
				<div class="co2-lieux"><span>${ esc( tr.depart.libelle ) }</span><span>${ esc( tr.arrivee.libelle ) }</span></div>
				<div class="co2-carte-trajet-pied"><span>${ fmt.km( tr.km ) }</span><b>−${ nombre( tr.co2_evite_g / 1000, 1 ) } kg CO₂</b></div>
			</article>`;
	}

	ecrans.trajets = () => {
		const favoris = $( '[data-liste="favoris"]' );
		const histo = $( '[data-liste="historique"]' );
		if ( ! favoris ) {
			return;
		}
		let page = 1;
		const plus = $( '[data-action="voir-plus"]' );
		const vide = ( texte ) => `<p class="co2-vide-liste">${ texte }</p>`;

		const chargerFavoris = async () => {
			const r = await api( 'trajets', { params: { favori: 1, par_page: 50 } } );
			champ( favoris, 'nb-favoris', `${ r.total } trajet${ r.total > 1 ? 's' : '' }` );
			$( '[data-grille]', favoris ).innerHTML = r.trajets.length ? r.trajets.map( carteTrajet ).join( '' ) : vide( 'Aucun trajet enregistré. Utilise « Enregistrer » sur « Ma recommandation » ou l’étoile d’un trajet de ton historique.' );
		};
		const chargerHisto = async ( ajouter = false ) => {
			const r = await api( 'trajets', { params: { page, par_page: 6 } } );
			champ( histo, 'nb-historique', r.trajets[ 0 ] ? r.trajets[ 0 ].mois.replace( /^./, ( c ) => c.toUpperCase() ) : '' );
			const html = r.trajets.map( carteTrajet ).join( '' );
			const grille = $( '[data-grille]', histo );
			if ( ajouter ) {
				grille.insertAdjacentHTML( 'beforeend', html );
			} else {
				grille.innerHTML = html || vide( `Ton historique est vide. <a href="${ esc( C.accueil ) }">Compare un trajet</a> puis « Enregistrer ce trajet » dans le détail de l’itinéraire.` );
			}
			plus.hidden = page >= r.pages;
		};
		const tout = () => Promise.all( [ chargerFavoris(), chargerHisto() ] ).catch( ( err ) => toast( esc( err.message ) ) );

		plus.addEventListener( 'click', () => {
			page++;
			chargerHisto( true );
		} );
		document.addEventListener( 'click', async ( e ) => {
			const carte = e.target.closest( '.co2-carte-trajet' );
			if ( ! carte ) {
				return;
			}
			const id = carte.dataset.id;
			if ( e.target.closest( '[data-favori]' ) ) {
				const b = e.target.closest( '[data-favori]' );
				await api( `trajets/${ id }`, { methode: 'POST', donnees: { favori: b.getAttribute( 'aria-pressed' ) !== 'true' } } ).catch( ( err ) => toast( esc( err.message ) ) );
				page = 1;
				tout();
			} else if ( e.target.closest( '[data-supprimer]' ) ) {
				if ( window.confirm( 'Supprimer ce trajet de ton historique ?' ) ) {
					await api( `trajets/${ id }`, { methode: 'DELETE' } ).catch( ( err ) => toast( esc( err.message ) ) );
					toast( 'Trajet supprimé.' );
					page = 1;
					tout();
				}
			} else if ( carte.dataset.lien ) {
				location.href = carte.dataset.lien;
			}
		} );
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Enter' && e.target.matches?.( '.co2-carte-trajet' ) && e.target.dataset.lien ) {
				location.href = e.target.dataset.lien;
			}
		} );
		tout();
	};

	ecrans.bilan = async () => {
		const r = $( '[data-bilan]' );
		if ( ! r ) {
			return;
		}
		const dlg = $( '[data-dialogue="objectif"]' );
		let s;
		const rendre = () => {
			const tot = s.total;
			champ( r, 'economie', nombre( tot.economie, tot.economie < 100 ? 2 : 0 ) );
			champ( r, 'par-trajet', tot.trajets ? `≈ ${ fmt.eur( tot.economie / tot.trajets ) } par trajet par rapport à la voiture.` : 'Enregistre un trajet pour commencer ton bilan.' );
			champ( r, 'kg', nombre( tot.kg, tot.kg < 10 ? 1 : 0 ) );
			champ( r, 'km', `≈ ${ nombre( tot.km_evites ) } km en voiture évités, sur ${ tot.trajets } trajet${ tot.trajets > 1 ? 's' : '' }.` );
			const pct = Math.round( ( s.ce_mois.kg / s.objectif_kg ) * 100 );
			champ( r, 'pourcentage', `${ pct } %` );
			champ( r, 'objectif', `de l’objectif\n${ s.objectif_kg } kg en ${ s.ce_mois.libelle.toLowerCase() }` );
			$( '[data-anneau]', r ).style.strokeDashoffset = String( 314.16 * ( 1 - Math.min( 1, pct / 100 ) ) );

			const couleurs = { velo: '#00d8a2', transports: '#f8f9f6', combine: '#7fd1ff', voiture: '#f0a35e' };
			const total = s.modes.reduce( ( a, m ) => a + m.n, 0 ) || 1;
			$( '[data-barre-modes]', r ).innerHTML = s.modes.map( ( m ) => `<span style="width:${ ( m.n / total ) * 100 }%;background:${ couleurs[ m.mode ] || '#ccc' }" title="${ esc( m.nom ) }"></span>` ).join( '' );
			$( '[data-legende-modes]', r ).innerHTML = s.modes.length
				? s.modes.map( ( m ) => `<li><span class="co2-pastille-couleur" style="--couleur:${ couleurs[ m.mode ] || '#ccc' }"></span><span>${ esc( m.nom ) }</span><span>${ m.n } trajet${ m.n > 1 ? 's' : '' } · ${ nombre( m.kg, 1 ) } kg</span></li>` ).join( '' )
				: '<li>Pas encore de trajet enregistré.</li>';

			histogramme( $( '[data-histogramme]', r ), s.mois.slice( -5 ), { valeurs: true } );
			const prog = champ( r, 'progression', s.progression !== null ? `↗ ${ s.progression >= 0 ? '+' : '' }${ s.progression } % par rapport à ${ s.mois_precedent.toLowerCase() }` : '' );
			prog.hidden = s.progression === null;
		};
		try {
			s = await api( 'stats/moi' );
			rendre();
		} catch ( err ) {
			r.innerHTML = `<p class="co2-erreur-bloc">${ esc( err.message ) }</p>`;
			return;
		}
		$( '[data-action="objectif"]', r ).addEventListener( 'click', () => {
			dlg.querySelector( 'input' ).value = s.objectif_kg;
			dlg.showModal();
		} );
		dlg.addEventListener( 'close', async () => {
			if ( dlg.returnValue !== 'ok' ) {
				return;
			}
			try {
				const res = await api( 'objectif', { methode: 'POST', donnees: { kg: +dlg.querySelector( 'input' ).value } } );
				s.objectif_kg = res.objectif_kg;
				rendre();
				toast( `Objectif mis à jour : ${ res.objectif_kg } kg ce mois-ci.` );
			} catch ( err ) {
				toast( esc( err.message ) );
			}
		} );
	};

	ecrans.reseaux = () => {
		const url = C.accueil;
		$( '[data-action="partager"]' )?.addEventListener( 'click', async () => {
			if ( navigator.share ) {
				navigator.share( { title: 'cO²mpare', text: 'Compare tes trajets : temps, coût et CO₂.', url } ).catch( () => {} );
			} else {
				await navigator.clipboard?.writeText( url );
				toast( 'Lien copié : colle-le où tu veux !' );
			}
		} );
		$( '[data-action="copier-lien"]' )?.addEventListener( 'click', async () => {
			try {
				await navigator.clipboard.writeText( url );
				toast( 'Lien copié dans le presse-papiers.' );
			} catch ( e ) {
				toast( url );
			}
		} );
	};

	/* ------------------------------------------------------------------
	 * Commun à toutes les pages
	 * ------------------------------------------------------------------ */

	function commun() {
		// Ferme les menus déroulants au clic extérieur ou avec Échap.
		document.addEventListener( 'click', ( e ) => {
			$$( '.co2-profil[open], .co2-burger[open]' ).forEach( ( d ) => ! d.contains( e.target ) && d.removeAttribute( 'open' ) );
		} );
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'Escape' ) {
				$$( '.co2-profil[open], .co2-burger[open]' ).forEach( ( d ) => d.removeAttribute( 'open' ) );
			}
		} );
		// Les liens de navigation gardent le trajet en cours.
		const t = stock.lire( 'co2mpare-trajet' );
		if ( t ) {
			$$( 'a[data-lien-trajet]' ).forEach( ( a ) => {
				const cible = a.getAttribute( 'href' );
				if ( [ C.urls.recommandation, C.urls.resultat, C.urls.carte, C.urls.detail ].includes( cible ) ) {
					const opt = new URLSearchParams( location.search ).get( 'option' );
					a.href = urlTrajet( cible, t, opt && cible !== C.urls.resultat ? { option: opt } : {} );
				}
			} );
		}
		repriseEnregistrement();
	}

	const demarrer = () => {
		commun();
		const ecran = $( '[data-ecran]' )?.dataset.ecran;
		if ( ecrans[ ecran ] ) {
			ecrans[ ecran ]();
		}
	};
	document.readyState === 'loading' ? document.addEventListener( 'DOMContentLoaded', demarrer ) : demarrer();
} )();
