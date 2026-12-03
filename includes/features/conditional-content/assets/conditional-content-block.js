/* Membership Content block + "Membership Visibility" panel for core blocks (editor). */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var cfg = window.mfwConditionalContent || { plans: [], rules: {}, panel: false };

	function ruleOptions( withEveryone ) {
		var opts = withEveryone ? [ { label: __( 'Everyone', 'membership-for-woocommerce' ), value: 'everyone' } ] : [];
		Object.keys( cfg.rules ).forEach( function ( k ) {
			opts.push( { label: cfg.rules[ k ], value: k } );
		} );
		return opts;
	}

	function planChecks( selected, onChange ) {
		return cfg.plans.map( function ( p ) {
			return el( c.CheckboxControl, {
				key: p.key,
				label: p.name,
				checked: selected.indexOf( p.key ) !== -1,
				onChange: function ( on ) {
					onChange(
						on
							? selected.concat( [ p.key ] )
							: selected.filter( function ( k ) {
								return k !== p.key;
							} )
					);
				},
			} );
		} );
	}

	/* ---------- Container block ---------- */
	wp.blocks.registerBlockType( 'wps-membership/content', {
		apiVersion: 3,
		title: __( 'Membership Content', 'membership-for-woocommerce' ),
		description: __( 'Show the blocks inside only to the chosen visitors. Checked on the server.', 'membership-for-woocommerce' ),
		category: 'design',
		icon: 'lock',
		keywords: [ 'membership', 'restrict', 'members', 'conditional' ],
		supports: { align: [ 'wide', 'full' ], html: false },
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var label = cfg.rules[ a.rule ] || a.rule;
			return el(
				'div',
				be.useBlockProps( { className: 'mfw-cc-editor', style: { outline: '1px dashed #8c8f94', padding: '8px 12px' } } ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Visibility', 'membership-for-woocommerce' ), initialOpen: true },
						el( c.SelectControl, {
							label: __( 'Show to', 'membership-for-woocommerce' ),
							value: a.rule,
							options: ruleOptions( false ),
							onChange: function ( v ) {
								set( { rule: v } );
							},
						} ),
						'plans' === a.rule && planChecks( a.plans || [], function ( list ) {
							set( { plans: list } );
						} )
					),
					el(
						c.PanelBody,
						{ title: __( 'Fallback for everyone else', 'membership-for-woocommerce' ) },
						el( c.SelectControl, {
							label: __( 'Show instead', 'membership-for-woocommerce' ),
							value: a.fallback,
							options: [
								{ label: __( 'Message', 'membership-for-woocommerce' ), value: 'message' },
								{ label: __( 'Message + login link', 'membership-for-woocommerce' ), value: 'login' },
								{ label: __( 'Message + pricing table', 'membership-for-woocommerce' ), value: 'pricing' },
								{ label: __( 'Nothing', 'membership-for-woocommerce' ), value: 'nothing' },
							],
							onChange: function ( v ) {
								set( { fallback: v } );
							},
						} ),
						'nothing' !== a.fallback &&
							el( c.TextareaControl, {
								label: __( 'Message', 'membership-for-woocommerce' ),
								help: __( 'Leave empty to use the default from Membership Features.', 'membership-for-woocommerce' ),
								value: a.message,
								onChange: function ( v ) {
									set( { message: v } );
								},
							} )
					)
				),
				el( 'div', { style: { fontSize: '12px', opacity: 0.75, marginBottom: '6px' } }, '🔒 ' + __( 'Visible to:', 'membership-for-woocommerce' ) + ' ' + label ),
				el( be.InnerBlocks, null )
			);
		},
		save: function () {
			return el( be.InnerBlocks.Content, null );
		},
	} );

	/* ---------- Visibility panel on core blocks ---------- */
	if ( ! cfg.panel ) {
		return;
	}

	wp.hooks.addFilter( 'blocks.registerBlockType', 'mfw/visibility-attribute', function ( settings, name ) {
		if ( 0 !== name.indexOf( 'core/' ) ) {
			return settings;
		}
		settings.attributes = Object.assign( {}, settings.attributes, {
			mfwVisibility: { type: 'object' },
		} );
		return settings;
	} );

	var withPanel = wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			if ( 0 !== props.name.indexOf( 'core/' ) || ! props.isSelected ) {
				return el( BlockEdit, props );
			}
			var v = props.attributes.mfwVisibility || {};
			var update = function ( patch ) {
				props.setAttributes( { mfwVisibility: Object.assign( {}, v, patch ) } );
			};
			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Membership Visibility', 'membership-for-woocommerce' ), initialOpen: !! v.rule && 'everyone' !== v.rule },
						el( c.SelectControl, {
							label: __( 'Visible to', 'membership-for-woocommerce' ),
							value: v.rule || 'everyone',
							options: ruleOptions( true ),
							onChange: function ( val ) {
								update( { rule: val } );
							},
						} ),
						'plans' === v.rule && planChecks( v.plans || [], function ( list ) {
							update( { plans: list } );
						} )
					)
				)
			);
		};
	}, 'mfwWithVisibilityPanel' );

	wp.hooks.addFilter( 'editor.BlockEdit', 'mfw/visibility-panel', withPanel );
} )( window.wp );
