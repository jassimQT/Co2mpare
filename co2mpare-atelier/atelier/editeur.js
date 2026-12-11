/* Champs visibles en cliquant sur une section interactive dans une page. */
( function () {
	const el = wp.element.createElement;
	const editor = wp.blockEditor;
	wp.blocks.registerBlockType( 'co2mpare/section-interactive', {
		apiVersion: 3, title: 'Section interactive Co2mpare', category: 'widgets', icon: 'location-alt',
		attributes: { section: { type: 'string' }, valeurs: { type: 'object' } },
		supports: { html: false, inserter: false, multiple: true },
		edit: function ( props ) {
			const key = props.attributes.section;
			const section = atelierSections[ key ];
			const values = props.attributes.valeurs || {};
			const entries = Object.entries( section.fields );
			const [query, setQuery] = wp.element.useState( '' );
			function field( [id, original] ) {
				return el( wp.components.TextControl, {
					key: id, label: section.labels?.[id] || original, value: values[id] ?? original,
					onChange: function ( value ) {
						const next = { ...values, [id]: value };
						if ( value === original ) { delete next[id]; }
						props.setAttributes( { valeurs: next } );
					}
				} );
			}
			return el( 'section', editor.useBlockProps( { style: { background: '#f1f6f3', color: '#143e37', border: '1px solid #8da49e', borderRadius: 10, padding: 16 } } ),
				el( 'strong', null, section.title ),
				entries.length ? ( props.isSelected ? el( 'div', null,
					entries.length > 10 && el( wp.components.TextControl, {label:'Rechercher un texte',value:query,onChange:setQuery} ),
					entries.filter( ([id, original]) => (original+' '+(section.labels?.[id]||'')+' '+(values[id]||'')).toLocaleLowerCase().includes(query.toLocaleLowerCase()) ).map( field ) ) :
					el( 'p', null, 'Clique ici pour modifier les textes.' ) ) : el( 'p', null, 'Les valeurs de cette section sont calculées pour le trajet.' ),
				props.isSelected && el( 'small', null, 'Fichier du composant · atelier/sections/'+key+'.php' )
			);
		}, save: () => null
	} );
	wp.blocks.registerBlockType( 'co2mpare/etat-session', {
		apiVersion: 3, title: 'Visibilité selon la connexion', category: 'widgets', icon: 'groups',
		attributes: { member: { type: 'boolean', default: false } }, supports: { html: false, inserter: false },
		edit: props => el( 'section', editor.useBlockProps(), el( 'strong', null, props.attributes.member ? 'Personne connectée' : 'Visiteur' ), el( editor.InnerBlocks ) ),
		save: () => el( editor.InnerBlocks.Content )
	} );
} )();
