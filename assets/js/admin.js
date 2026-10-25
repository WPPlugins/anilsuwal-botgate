/**
 * BotGate admin: presets, switches and live previews.
 */
( function () {
	'use strict';

	var data = window.botgateAdmin;
	if ( ! data ) {
		return;
	}

	var i18n = data.i18n || {};
	var dirty = false;

	function escapeHtml( text ) {
		return String( text )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	/**
	 * Keep in sync with BotGate_Admin::highlight().
	 *
	 * @param {string} text Plain text.
	 * @param {string} type 'robots' or 'markdown'.
	 * @return {string} HTML.
	 */
	function highlight( text, type ) {
		return String( text )
			.replace( /\n+$/, '' )
			.split( '\n' )
			.map( function ( line ) {
				if ( 'robots' === type ) {
					if ( 0 === line.indexOf( '#' ) ) {
						return '<span class="botgate-code-comment">' + escapeHtml( line ) + '</span>';
					}
					if ( 0 === line.toLowerCase().indexOf( 'user-agent:' ) ) {
						return 'User-agent: <span class="botgate-code-hl">' + escapeHtml( line.slice( 11 ).trim() ) + '</span>';
					}
					return escapeHtml( line );
				}
				if ( 0 === line.indexOf( '#' ) ) {
					return '<span class="botgate-code-hl">' + escapeHtml( line ) + '</span>';
				}
				if ( 0 === line.indexOf( '>' ) ) {
					return '<span class="botgate-code-comment">' + escapeHtml( line ) + '</span>';
				}
				return escapeHtml( line );
			} )
			.join( '\n' );
	}

	function markDirty() {
		dirty = true;
	}

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = i18n.unsaved || '';
		}
	} );

	document.querySelectorAll( 'form.botgate-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function () {
			dirty = false;
		} );
	} );

	/* ---------------------------------------------------------------
	 * Screen 1 – AI Bots
	 * ------------------------------------------------------------- */

	var botsForm = document.getElementById( 'botgate-bots-form' );

	if ( botsForm ) {
		var presetInput = document.getElementById( 'botgate-preset' );
		var customNote = document.getElementById( 'botgate-custom-note' );
		var robotsPreview = document.getElementById( 'botgate-robots-preview' );
		var countBlocked = document.getElementById( 'botgate-count-blocked' );
		var countAllowed = document.getElementById( 'botgate-count-allowed' );
		var presetButtons = botsForm.querySelectorAll( '.botgate-preset' );
		var switches = botsForm.querySelectorAll( '.botgate-switch' );

		var hiddenFor = function ( token ) {
			return botsForm.querySelector( 'input[type="hidden"][data-bot="' + CSS.escape( token ) + '"]' );
		};

		var setSwitch = function ( button, blocked ) {
			button.setAttribute( 'aria-checked', blocked ? 'false' : 'true' );
			button.querySelector( '.botgate-switch-label' ).textContent = blocked ? i18n.blocked : i18n.allowed;
			var input = hiddenFor( button.getAttribute( 'data-bot' ) );
			if ( input ) {
				input.value = blocked ? '1' : '0';
			}
		};

		/**
		 * Keep in sync with BotGate_Robots::build_block().
		 *
		 * @return {string} robots.txt block.
		 */
		var buildRobots = function () {
			var lines = [ data.begin ];
			var count = 0;
			switches.forEach( function ( button ) {
				if ( 'false' !== button.getAttribute( 'aria-checked' ) ) {
					return;
				}
				if ( count > 0 ) {
					lines.push( '' );
				}
				lines.push( 'User-agent: ' + button.getAttribute( 'data-bot' ) );
				lines.push( 'Disallow: /' );
				count++;
			} );
			if ( 0 === count ) {
				lines.push( data.empty );
			}
			lines.push( data.end );
			return lines.join( '\n' ) + '\n';
		};

		var refresh = function () {
			var blocked = 0;
			switches.forEach( function ( button ) {
				if ( 'false' === button.getAttribute( 'aria-checked' ) ) {
					blocked++;
				}
			} );
			countBlocked.textContent = blocked.toLocaleString();
			countAllowed.textContent = ( switches.length - blocked ).toLocaleString();
			robotsPreview.innerHTML = highlight( buildRobots(), 'robots' );
		};

		var setPreset = function ( preset ) {
			presetInput.value = preset;
			presetButtons.forEach( function ( button ) {
				button.setAttribute( 'aria-pressed', button.getAttribute( 'data-preset' ) === preset ? 'true' : 'false' );
			} );
			customNote.hidden = 'custom' !== preset;
		};

		presetButtons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var preset = button.getAttribute( 'data-preset' );
				var map = data.presets[ preset ] || {};
				switches.forEach( function ( sw ) {
					setSwitch( sw, !! map[ sw.getAttribute( 'data-bot' ) ] );
				} );
				setPreset( preset );
				refresh();
				markDirty();
			} );
		} );

		switches.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				setSwitch( button, 'true' === button.getAttribute( 'aria-checked' ) );
				setPreset( 'custom' );
				refresh();
				markDirty();
			} );
		} );
	}

	/* ---------------------------------------------------------------
	 * Screen 2 – llms.txt
	 * ------------------------------------------------------------- */

	var llmsForm = document.getElementById( 'botgate-llms-form' );

	if ( llmsForm ) {
		var nameInput = document.getElementById( 'botgate-llms-name' );
		var descInput = document.getElementById( 'botgate-llms-desc' );
		var counter = document.getElementById( 'botgate-llms-desc-count' );
		var perCat = document.getElementById( 'botgate-llms-per-cat' );
		var llmsPreview = document.getElementById( 'botgate-llms-preview' );
		var previewStatus = document.getElementById( 'botgate-llms-preview-status' );
		var timer = null;
		var requestId = 0;

		var updateCounter = function () {
			var length = descInput.value.length;
			counter.textContent = ( i18n.chars || '%d' ).replace( '%d', length );
			counter.classList.toggle( 'is-over', length > 300 );
		};

		var checkedValues = function ( selector ) {
			return Array.prototype.map.call( llmsForm.querySelectorAll( selector + ':checked' ), function ( input ) {
				return input.value;
			} );
		};

		var fetchPreview = function () {
			var body = new FormData();
			var current = ++requestId;

			body.append( 'action', 'botgate_llms_preview' );
			body.append( 'nonce', data.nonce );
			body.append( 'site_name', nameInput.value );
			body.append( 'description', descInput.value );
			body.append( 'posts_per_category', perCat ? perCat.value : '10' );
			checkedValues( 'input[name$="[pages][]"]' ).forEach( function ( id ) {
				body.append( 'pages[]', id );
			} );
			checkedValues( 'input[name$="[categories][]"]' ).forEach( function ( id ) {
				body.append( 'categories[]', id );
			} );

			llmsPreview.setAttribute( 'aria-busy', 'true' );

			fetch( data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					if ( current !== requestId ) {
						return;
					}
					if ( ! json || ! json.success ) {
						throw new Error( 'preview' );
					}
					llmsPreview.innerHTML = highlight( json.data.content, 'markdown' );
					previewStatus.textContent = '';
				} )
				.catch( function () {
					if ( current === requestId ) {
						previewStatus.textContent = i18n.previewError;
					}
				} )
				.finally( function () {
					if ( current === requestId ) {
						llmsPreview.removeAttribute( 'aria-busy' );
					}
				} );
		};

		var schedulePreview = function () {
			markDirty();
			window.clearTimeout( timer );
			timer = window.setTimeout( fetchPreview, 400 );
		};

		llmsForm.addEventListener( 'input', schedulePreview );
		llmsForm.addEventListener( 'change', schedulePreview );
		descInput.addEventListener( 'input', updateCounter );
		updateCounter();
	}

	/* ---------------------------------------------------------------
	 * Screen 4 – Settings
	 * ------------------------------------------------------------- */

	document.querySelectorAll( 'form.botgate-form:not(#botgate-bots-form):not(#botgate-llms-form)' ).forEach( function ( form ) {
		form.addEventListener( 'change', markDirty );
	} );
}() );
