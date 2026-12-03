/* Membership Pricing Table block (editor). No build step: plain wp.element. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var plans = ( window.mfwPricingTable && window.mfwPricingTable.plans ) || [];

	function planName( key ) {
		for ( var i = 0; i < plans.length; i++ ) {
			if ( plans[ i ].key === key ) {
				return plans[ i ].name;
			}
		}
		return key;
	}

	function move( list, index, delta ) {
		var copy = list.slice();
		var target = index + delta;
		if ( target < 0 || target >= copy.length ) {
			return copy;
		}
		var item = copy.splice( index, 1 )[ 0 ];
		copy.splice( target, 0, item );
		return copy;
	}

	wp.blocks.registerBlockType( 'wps-membership/pricing-table', {
		apiVersion: 3,
		title: __( 'Membership Pricing Table', 'membership-for-woocommerce' ),
		description: __( 'Pricing / comparison table built from your membership plans or levels.', 'membership-for-woocommerce' ),
		category: 'widgets',
		icon: 'id-alt',
		keywords: [ 'membership', 'pricing', 'plans', 'compare' ],
		supports: { align: [ 'wide', 'full' ], html: false },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var selected = a.plans || [];
			var shown = selected.length ? selected : plans.map( function ( p ) {
				return p.key;
			} );
			var features = a.features || [];

			var planPanel = el(
				c.PanelBody,
				{ title: __( 'Plans / levels', 'membership-for-woocommerce' ), initialOpen: true },
				el( 'p', { className: 'components-base-control__help' }, __( 'None checked = all plans, in default order.', 'membership-for-woocommerce' ) ),
				plans.map( function ( p ) {
					return el( c.CheckboxControl, {
						key: p.key,
						label: p.name,
						checked: selected.indexOf( p.key ) !== -1,
						onChange: function ( on ) {
							set( {
								plans: on
									? selected.concat( [ p.key ] )
									: selected.filter( function ( k ) {
										return k !== p.key;
									} ),
							} );
						},
					} );
				} ),
				selected.length > 1 &&
					el(
						'div',
						{ className: 'mfw-pt-order' },
						el( 'strong', null, __( 'Order', 'membership-for-woocommerce' ) ),
						selected.map( function ( key, i ) {
							return el(
								'div',
								{ key: key, style: { display: 'flex', alignItems: 'center', gap: '4px' } },
								el( 'span', { style: { flex: 1 } }, planName( key ) ),
								el( c.Button, { icon: 'arrow-up-alt2', label: __( 'Move up', 'membership-for-woocommerce' ), disabled: 0 === i, onClick: function () {
									set( { plans: move( selected, i, -1 ) } );
								} } ),
								el( c.Button, { icon: 'arrow-down-alt2', label: __( 'Move down', 'membership-for-woocommerce' ), disabled: i === selected.length - 1, onClick: function () {
									set( { plans: move( selected, i, 1 ) } );
								} } )
							);
						} )
					)
			);

			var displayPanel = el(
				c.PanelBody,
				{ title: __( 'Display', 'membership-for-woocommerce' ) },
				el( c.SelectControl, {
					label: __( 'Layout', 'membership-for-woocommerce' ),
					value: a.layout,
					options: [
						{ label: __( 'Cards', 'membership-for-woocommerce' ), value: 'cards' },
						{ label: __( 'Comparison table', 'membership-for-woocommerce' ), value: 'table' },
					],
					onChange: function ( v ) {
						set( { layout: v } );
					},
				} ),
				el( c.SelectControl, {
					label: __( 'Highlight ("Most popular")', 'membership-for-woocommerce' ),
					value: a.highlight,
					options: [ { label: __( 'None', 'membership-for-woocommerce' ), value: '' } ].concat(
						shown.map( function ( k ) {
							return { label: planName( k ), value: k };
						} )
					),
					onChange: function ( v ) {
						set( { highlight: v } );
					},
				} ),
				el( c.ToggleControl, {
					label: __( 'Show automatic benefits', 'membership-for-woocommerce' ),
					help: __( 'Discount, free shipping, members-only content count.', 'membership-for-woocommerce' ),
					checked: !! a.showBenefits,
					onChange: function ( v ) {
						set( { showBenefits: v } );
					},
				} ),
				el( c.TextControl, {
					label: __( 'Button text', 'membership-for-woocommerce' ),
					value: a.ctaText,
					placeholder: __( 'Join now', 'membership-for-woocommerce' ),
					onChange: function ( v ) {
						set( { ctaText: v } );
					},
				} )
			);

			var featurePanel = el(
				c.PanelBody,
				{ title: __( 'Custom feature rows', 'membership-for-woocommerce' ), initialOpen: false },
				features.map( function ( row, i ) {
					var update = function ( patch ) {
						var copy = features.slice();
						copy[ i ] = Object.assign( {}, row, patch );
						set( { features: copy } );
					};
					return el(
						'div',
						{ key: i, style: { borderBottom: '1px solid #ddd', paddingBottom: '8px', marginBottom: '8px' } },
						el( c.TextControl, {
							label: __( 'Feature', 'membership-for-woocommerce' ) + ' ' + ( i + 1 ),
							value: row.label || '',
							onChange: function ( v ) {
								update( { label: v } );
							},
						} ),
						shown.map( function ( k ) {
							var on = ( row.plans || [] ).indexOf( k ) !== -1;
							return el( c.CheckboxControl, {
								key: k,
								label: '✓ ' + planName( k ),
								checked: on,
								onChange: function ( v ) {
									var list = ( row.plans || [] ).filter( function ( x ) {
										return x !== k;
									} );
									update( { plans: v ? list.concat( [ k ] ) : list } );
								},
							} );
						} ),
						el( c.Button, { isDestructive: true, variant: 'link', onClick: function () {
							set( { features: features.filter( function ( _, j ) {
								return j !== i;
							} ) } );
						} }, __( 'Remove row', 'membership-for-woocommerce' ) )
					);
				} ),
				el( c.Button, { variant: 'secondary', onClick: function () {
					set( { features: features.concat( [ { label: '', plans: [] } ] ) } );
				} }, __( 'Add feature row', 'membership-for-woocommerce' ) )
			);

			return el(
				'div',
				be.useBlockProps(),
				el( be.InspectorControls, null, planPanel, displayPanel, featurePanel ),
				el( ServerSideRender, { block: 'wps-membership/pricing-table', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
