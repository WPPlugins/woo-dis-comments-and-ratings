/**
 * Loads the Disqus comment thread on a product page.
 *
 * Reads woo_disqus_config_settings, sent by the plugin: url, identifier and
 * title of the page, the Disqus shortname, and custom_detail_placement (a CSS
 * selector to put the thread into, or false).
 *
 * Loaded in the footer, so the page is already there.
 */
( function () {
	'use strict';

	var settings = window.woo_disqus_config_settings;
	if ( ! settings || ! settings.shortname ) {
		return;
	}

	window.disqus_config = function () {
		this.page.url = settings.url;
		this.page.identifier = settings.identifier;
		this.page.title = settings.title;
		this.callbacks.onNewComment = [
			function () {
				// The comment counts are only on the page when the paid add-on put them there.
				if ( window.DISQUSWIDGETS && typeof window.DISQUSWIDGETS.getCount === 'function' ) {
					window.DISQUSWIDGETS.getCount( { reset: true } );
				}
			},
		];
	};

	// One thread per page: when the page drew more than one thread element (the Product comments block in the
	// template and in the product's content), the first stays and the others go, with their block (since 4.1.2).
	var threads = document.querySelectorAll( '#disqus_thread' );
	for ( var index = 1; index < threads.length; index++ ) {
		var extraThread = threads[ index ];
		var extraBlock = extraThread.closest ? extraThread.closest( '.wp-block-zamartz-product-comments' ) : null;
		var toRemove = extraBlock && ! extraBlock.contains( threads[ 0 ] ) ? extraBlock : extraThread;
		if ( toRemove.parentElement ) {
			toRemove.parentElement.removeChild( toRemove );
		}
	}

	// The thread goes where the page drew it; a custom target gets one thread element added at its end.
	if ( ! document.getElementById( 'disqus_thread' ) && settings.custom_detail_placement ) {
		var target = null;
		try {
			target = document.querySelector( settings.custom_detail_placement );
		} catch ( error ) {
			target = null;
		}
		if ( target ) {
			var thread = document.createElement( 'div' );
			thread.id = 'disqus_thread';
			target.appendChild( thread );
		}
	}

	var script = document.createElement( 'script' );
	script.src = 'https://' + encodeURIComponent( settings.shortname ) + '.disqus.com/embed.js';
	script.setAttribute( 'data-timestamp', String( Date.now() ) );
	script.async = true;
	( document.head || document.body ).appendChild( script );
} )();
