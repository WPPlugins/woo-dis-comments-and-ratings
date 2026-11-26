/**
 * The Product comments block in the editor.
 *
 * Plain JavaScript on WordPress's own scripts (the wp globals listed in
 * index.asset.php), with no build step. The block is drawn on the site by
 * render.php, so it saves nothing (save returns null). The title, icon,
 * attributes and supports come from block.json, registered on the server.
 *
 * In the editor it shows the optional heading, editable in place, and a plain
 * placeholder where the Disqus thread goes on the product page. It never loads
 * the thread itself.
 *
 * @package Wp_Woo_Dis_Comments_And_Ratings
 */
( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var createElement = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var sprintf = i18n.sprintf;

	// The text domain is written out in every __() call, so translation tools can read the strings.
	var HEADING_LEVELS = [ 2, 3, 4, 5, 6 ];

	/**
	 * A heading level from 2 to 6; anything else becomes 2.
	 *
	 * @param {*} level The saved level.
	 * @return {number} The level to use.
	 */
	function getHeadingLevel( level ) {
		var number = parseInt( level, 10 );
		if ( isNaN( number ) ) {
			return 2;
		}
		return Math.min( 6, Math.max( 2, number ) );
	}

	/**
	 * The heading level control for the block toolbar: core's own drop-down
	 * (the one on the Heading block) when WordPress provides it, otherwise a
	 * drop-down menu with the same labels.
	 *
	 * @param {Object}   properties          The control's properties.
	 * @param {number}   properties.level    The current level.
	 * @param {Function} properties.onChange Called with the chosen level.
	 * @return {Object} The control.
	 */
	function HeadingLevelControl( properties ) {
		if ( blockEditor.HeadingLevelDropdown ) {
			return createElement( blockEditor.HeadingLevelDropdown, {
				options: HEADING_LEVELS,
				value: properties.level,
				onChange: properties.onChange,
			} );
		}
		return createElement( components.ToolbarDropdownMenu, {
			icon: 'heading',
			label: __( 'Change level', 'woo-dis-comments-and-ratings' ),
			controls: HEADING_LEVELS.map( function ( level ) {
				return {
					/* translators: %d: the heading level, 2 to 6. */
					title: sprintf( __( 'Heading %d', 'woo-dis-comments-and-ratings' ), level ),
					isActive: level === properties.level,
					onClick: function () {
						properties.onChange( level );
					},
				};
			} ),
		} );
	}

	/**
	 * The block in the editor.
	 *
	 * @param {Object} properties The block's properties from the editor.
	 * @return {Object} The block's editor view.
	 */
	function ProductCommentsEdit( properties ) {
		var attributes = properties.attributes;
		var setAttributes = properties.setAttributes;
		var level = getHeadingLevel( attributes.headingLevel );
		var blockProperties = blockEditor.useBlockProps( { className: 'zm-product-comments' } );

		return createElement(
			Fragment,
			null,
			createElement(
				blockEditor.BlockControls,
				{ group: 'block' },
				createElement( HeadingLevelControl, {
					level: level,
					onChange: function ( newLevel ) {
						setAttributes( { headingLevel: getHeadingLevel( newLevel ) } );
					},
				} )
			),
			createElement(
				'div',
				blockProperties,
				createElement( blockEditor.RichText, {
					identifier: 'heading',
					tagName: 'h' + level,
					className: 'zm-product-comments__heading',
					value: attributes.heading,
					allowedFormats: [],
					disableLineBreaks: true,
					placeholder: __( 'Add a heading (optional)', 'woo-dis-comments-and-ratings' ),
					onChange: function ( newHeading ) {
						setAttributes( { heading: newHeading } );
					},
				} ),
				// A plain box, not core's Placeholder: Placeholder paints its own white background and
				// dark text, so the block's colours would show only around the heading in the editor
				// while the product page shows them behind the whole thread. This box takes the
				// block's own background, text colour and font, as the thread area does on the page.
				createElement(
					'div',
					{
						className: 'zm-product-comments__placeholder',
						style: { border: '1px dashed currentColor', padding: '1em', minHeight: '6em' },
					},
					__( 'The Disqus comment thread shows here on the product page.', 'woo-dis-comments-and-ratings' )
				)
			)
		);
	}

	blocks.registerBlockType( 'zamartz/product-comments', {
		edit: ProductCommentsEdit,
		save: function () {
			return null;
		},
	} );
}( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n ) );
