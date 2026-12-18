/**
 * BotGate admin: presets, switches, filters, live previews, the URL tester,
 * the live robots.txt check, the llms.txt section order and the setup wizard.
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
		// The save bar says so, next to the button that clears it.
		document.querySelectorAll( '.botgate-savebar-status' ).forEach( function ( status ) {
			if ( status.textContent !== ( i18n.unsaved || '' ) ) {
				status.textContent = i18n.unsaved || '';
			}
		} );
	}

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var next = 0;
		return String( text ).replace( /%(?:(\d+)\$)?[sd]/g, function ( match, position ) {
			var value = position ? args[ position - 1 ] : args[ next++ ];
			return undefined === value ? match : String( value );
		} );
	}

	function post( action, nonce, fields ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', nonce );
		Object.keys( fields || {} ).forEach( function ( key ) {
			body.append( key, fields[ key ] );
		} );
		return fetch( data.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( response ) {
			return response.json();
		} );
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
		var summary = document.getElementById( 'botgate-summary' );
		var presetButtons = botsForm.querySelectorAll( '.botgate-preset' );
		var rows = document.getElementById( 'botgate-bot-rows' );
		var pathsInput = document.getElementById( 'botgate-paths' );
		var quickInputs = botsForm.querySelectorAll( 'input[data-quick]' );
		var signalsEnabled = document.getElementById( 'botgate-signals-enabled' );
		var signalSelects = botsForm.querySelectorAll( 'select[data-signal]' );

		var getSwitches = function () {
			return rows.querySelectorAll( '.botgate-switch' );
		};

		var hiddenFor = function ( token ) {
			return rows.querySelector( 'input[type="hidden"][data-bot="' + CSS.escape( token ) + '"]' );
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
		 * Whether a preset blocks a bot. Bots added on this screen are not in
		 * the server map yet, so they follow the rule for their purpose.
		 *
		 * @param {string}  preset Preset key.
		 * @param {Element} button Switch.
		 * @return {boolean} Blocked.
		 */
		var presetBlocks = function ( preset, button ) {
			var map = data.presets[ preset ] || {};
			var token = button.getAttribute( 'data-bot' );
			if ( Object.prototype.hasOwnProperty.call( map, token ) ) {
				return !! map[ token ];
			}
			if ( 'allow_all' === preset ) {
				return false;
			}
			return 'block_all' === preset || 'training' === button.getAttribute( 'data-purpose' );
		};

		/**
		 * Keep in sync with BotGate_Robots::sanitize_paths().
		 *
		 * @param {string[]} lines Paths, one per item.
		 * @return {string[]} Paths.
		 */
		var sanitizePaths = function ( lines ) {
			var paths = [];
			lines.some( function ( path ) {
				path = path.trim();
				if ( '' === path ) {
					return false;
				}
				if ( '/' !== path.charAt( 0 ) ) {
					path = '/' + path;
				}
				path = path.replace( /[^A-Za-z0-9\-._~!$&'()*+,;=:@%/?]/gu, encodeURIComponent ).slice( 0, data.maxPathLength );
				if ( '' !== path.replace( /^[/*]+|[/*]+$/g, '' ) && -1 === paths.indexOf( path ) ) {
					paths.push( path );
				}
				return paths.length >= data.maxPaths;
			} );
			return paths;
		};

		/**
		 * Keep in sync with BotGate_Robots::signals_value().
		 *
		 * @return {string} Content-Signal value, or ''.
		 */
		var signalsValue = function () {
			if ( ! signalsEnabled || ! signalsEnabled.checked ) {
				return '';
			}
			var parts = [];
			signalSelects.forEach( function ( select ) {
				if ( 'yes' === select.value || 'no' === select.value ) {
					parts.push( select.getAttribute( 'data-signal' ).replace( '_', '-' ) + '=' + select.value );
				}
			} );
			return parts.join( ', ' );
		};

		/**
		 * Keep in sync with BotGate_Robots::build_block().
		 *
		 * @return {string} robots.txt block.
		 */
		/**
		 * Quick rule paths first, then the textarea. Keep in sync with BotGate_Robots::get_block_options().
		 *
		 * @return {string[]} Paths.
		 */
		var currentPaths = function () {
			var lines = [];
			quickInputs.forEach( function ( input ) {
				if ( input.checked ) {
					lines = lines.concat( ( data.quickPaths || {} )[ input.getAttribute( 'data-quick' ) ] || [] );
				}
			} );
			if ( pathsInput ) {
				lines = lines.concat( pathsInput.value.split( /\r\n|\r|\n/ ) );
			}
			return sanitizePaths( lines );
		};

		var buildRobots = function () {
			var groups = [];
			var allowed = [];
			var signals = signalsValue();
			var paths = currentPaths();

			if ( '' !== signals ) {
				groups.push( [ 'User-agent: *', 'Content-Signal: ' + signals, 'Disallow:' ] );
			}
			getSwitches().forEach( function ( button ) {
				var line = 'User-agent: ' + button.getAttribute( 'data-bot' );
				if ( 'false' === button.getAttribute( 'aria-checked' ) ) {
					groups.push( [ line, 'Disallow: /' ] );
				} else {
					allowed.push( line );
				}
			} );
			if ( paths.length && allowed.length ) {
				var rules = paths.map( function ( path ) {
					return 'Disallow: ' + path;
				} );
				( data.inherit || [] ).forEach( function ( rule ) {
					if ( -1 === rules.indexOf( rule ) ) {
						rules.push( rule );
					}
				} );
				groups.push( allowed.concat( rules ) );
			}

			var lines = [ data.begin ];
			groups.forEach( function ( group, index ) {
				if ( index > 0 ) {
					lines.push( '' );
				}
				lines = lines.concat( group );
			} );
			if ( ! groups.length ) {
				lines.push( data.empty );
			}
			lines.push( data.end );
			return lines.join( '\n' ) + '\n';
		};

		var refresh = function () {
			var switches = getSwitches();
			var blocked = 0;
			switches.forEach( function ( button ) {
				if ( 'false' === button.getAttribute( 'aria-checked' ) ) {
					blocked++;
				}
			} );
			countBlocked.textContent = blocked.toLocaleString();
			countAllowed.textContent = ( switches.length - blocked ).toLocaleString();
			if ( summary ) {
				summary.style.setProperty( '--botgate-blocked', String( blocked ) );
				summary.style.setProperty( '--botgate-total', String( switches.length ) );
			}
			robotsPreview.innerHTML = highlight( buildRobots(), 'robots' );
			applyFilters();
		};

		/* Filters and bulk actions */

		var filterSearch = document.getElementById( 'botgate-filter-search' );
		var filterCompany = document.getElementById( 'botgate-filter-company' );
		var filterPurpose = document.getElementById( 'botgate-filter-purpose' );
		var filterAccess = document.getElementById( 'botgate-filter-access' );
		var filterCount = document.getElementById( 'botgate-filter-count' );
		var noMatch = document.getElementById( 'botgate-no-match' );

		var visibleSwitches = function () {
			return Array.prototype.filter.call( getSwitches(), function ( button ) {
				return ! button.closest( 'tr' ).hidden;
			} );
		};

		function applyFilters() {
			if ( ! filterSearch ) {
				return;
			}
			var term = filterSearch.value.trim().toLowerCase();
			var company = filterCompany.value;
			var purpose = filterPurpose.value;
			var access = filterAccess.value;
			var all = rows.querySelectorAll( 'tr[data-bot-row]' );
			var shown = 0;

			all.forEach( function ( row ) {
				var button = row.querySelector( '.botgate-switch' );
				var isBlocked = 'false' === button.getAttribute( 'aria-checked' );
				var rowCompany = row.getAttribute( 'data-company' ) || '';
				var match = ( '' === term || ( row.getAttribute( 'data-bot-row' ) + ' ' + rowCompany ).toLowerCase().indexOf( term ) !== -1 ) &&
					( '' === company || ( '__custom__' === company ? '1' === row.getAttribute( 'data-custom' ) : rowCompany === company ) ) &&
					( '' === purpose || row.getAttribute( 'data-purpose' ) === purpose ) &&
					( '' === access || ( 'blocked' === access ) === isBlocked );
				row.hidden = ! match;
				if ( match ) {
					shown++;
				}
			} );

			var filtered = '' !== term || '' !== company || '' !== purpose || '' !== access;
			filterCount.textContent = filtered ? format( i18n.showing, shown, all.length ) : '';
			noMatch.hidden = shown > 0;
		}

		[ filterSearch, filterCompany, filterPurpose, filterAccess ].forEach( function ( field ) {
			if ( field ) {
				field.addEventListener( 'input', applyFilters );
				field.addEventListener( 'change', applyFilters );
			}
		} );
		if ( filterSearch ) {
			filterSearch.addEventListener( 'keydown', function ( event ) {
				// Enter would submit the settings form.
				if ( 'Enter' === event.key ) {
					event.preventDefault();
				}
			} );
		}

		[ [ 'botgate-bulk-block', true ], [ 'botgate-bulk-allow', false ] ].forEach( function ( pair ) {
			var button = document.getElementById( pair[ 0 ] );
			if ( ! button ) {
				return;
			}
			button.addEventListener( 'click', function () {
				var targets = visibleSwitches();
				if ( ! targets.length ) {
					return;
				}
				targets.forEach( function ( sw ) {
					setSwitch( sw, pair[ 1 ] );
				} );
				setPreset( 'custom' );
				refresh();
				markDirty();
			} );
		} );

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
				var signals = ( data.signalPresets || {} )[ preset ] || {};
				getSwitches().forEach( function ( sw ) {
					setSwitch( sw, presetBlocks( preset, sw ) );
				} );
				signalSelects.forEach( function ( select ) {
					var key = select.getAttribute( 'data-signal' );
					if ( Object.prototype.hasOwnProperty.call( signals, key ) ) {
						select.value = signals[ key ];
					}
				} );
				setPreset( preset );
				refresh();
				markDirty();
			} );
		} );

		rows.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.botgate-switch' );
			var remove = event.target.closest( '.botgate-remove-bot' );
			if ( button ) {
				setSwitch( button, 'true' === button.getAttribute( 'aria-checked' ) );
				setPreset( 'custom' );
			} else if ( remove ) {
				var row = remove.closest( 'tr' );
				row.parentNode.removeChild( row );
				document.getElementById( 'botgate-add-bot-status' ).textContent = '';
				document.getElementById( 'botgate-new-bot' ).focus();
			} else {
				return;
			}
			refresh();
			markDirty();
		} );

		[ pathsInput, signalsEnabled ].concat( Array.prototype.slice.call( signalSelects ), Array.prototype.slice.call( quickInputs ) ).forEach( function ( field ) {
			if ( field ) {
				field.addEventListener( 'input', refresh );
				field.addEventListener( 'change', refresh );
			}
		} );
		// The tester and "Add a bot" fields have no name: they are never saved.
		[ 'input', 'change' ].forEach( function ( type ) {
			botsForm.addEventListener( type, function ( event ) {
				if ( event.target.name ) {
					markDirty();
				}
			} );
		} );

		/* Add a bot */

		var addWrap = botsForm.querySelector( '.botgate-add-bot' );
		var template = document.getElementById( 'botgate-bot-row-template' );
		var newBot = document.getElementById( 'botgate-new-bot' );
		var newPurpose = document.getElementById( 'botgate-new-purpose' );
		var addStatus = document.getElementById( 'botgate-add-bot-status' );
		var nextIndex = parseInt( addWrap.getAttribute( 'data-next-index' ), 10 ) || 0;

		var addBot = function () {
			// Keep in sync with BotGate_Bot_List::sanitize_token().
			var token = newBot.value.replace( /[^A-Za-z0-9._\-]/g, '' );
			var exists = Array.prototype.some.call( getSwitches(), function ( sw ) {
				return sw.getAttribute( 'data-bot' ).toLowerCase() === token.toLowerCase();
			} );
			var customCount = rows.querySelectorAll( '.botgate-remove-bot' ).length;

			if ( '' === token ) {
				addStatus.textContent = i18n.botEmpty;
				newBot.focus();
				return;
			}
			if ( exists ) {
				addStatus.textContent = i18n.botExists.replace( '%s', token );
				newBot.focus();
				return;
			}
			if ( customCount >= data.maxCustomBots ) {
				addStatus.textContent = i18n.botLimit.replace( '%d', data.maxCustomBots );
				return;
			}

			var purpose = newPurpose.value;
			var label = newPurpose.options[ newPurpose.selectedIndex ].text;
			// The token only holds [A-Za-z0-9._-], so it is safe in HTML as is.
			var html = template.innerHTML
				.split( '__BOT__' ).join( token )
				.split( '__INDEX__' ).join( String( nextIndex++ ) )
				.split( '__PURPOSE_LABEL__' ).join( escapeHtml( label ) )
				.split( '__PURPOSE__' ).join( escapeHtml( purpose ) );
			var holder = document.createElement( 'tbody' );
			holder.innerHTML = html.trim();
			var row = holder.querySelector( 'tr' );
			rows.appendChild( row );

			var sw = row.querySelector( '.botgate-switch' );
			setSwitch( sw, presetBlocks( presetInput.value, sw ) );

			newBot.value = '';
			addStatus.textContent = i18n.botAdded.replace( '%s', token );
			refresh();
			markDirty();
		};

		document.getElementById( 'botgate-add-bot' ).addEventListener( 'click', addBot );
		newBot.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				addBot();
			}
		} );

		/* Copy and download */

		var copyStatus = document.getElementById( 'botgate-copy-status' );

		document.getElementById( 'botgate-copy-rules' ).addEventListener( 'click', function () {
			var text = buildRobots();
			var done = function () {
				copyStatus.textContent = i18n.copied;
			};
			var fail = function () {
				copyStatus.textContent = i18n.copyError;
				window.getSelection().selectAllChildren( robotsPreview );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then( done, fail );
			} else {
				fail();
			}
		} );

		document.getElementById( 'botgate-download-rules' ).addEventListener( 'click', function () {
			var url = URL.createObjectURL( new Blob( [ buildRobots() ], { type: 'text/plain' } ) );
			var link = document.createElement( 'a' );
			link.href = url;
			link.download = data.downloadName;
			document.body.appendChild( link );
			link.click();
			document.body.removeChild( link );
			window.setTimeout( function () {
				URL.revokeObjectURL( url );
			}, 1000 );
		} );

		/* URL tester */

		var testUrl = document.getElementById( 'botgate-test-url' );
		var testBot = document.getElementById( 'botgate-test-bot' );
		var testResult = document.getElementById( 'botgate-test-result' );
		var testTable = document.getElementById( 'botgate-test-table' );

		var cell = function ( row, tag, text, className ) {
			var node = document.createElement( tag );
			node.textContent = text;
			if ( className ) {
				node.className = className;
			}
			row.appendChild( node );
			return node;
		};

		/**
		 * Results for every bot, blocked first.
		 *
		 * @param {Object[]} results [ { bot, allowed, rule } ].
		 */
		var renderTestTable = function ( results ) {
			var table = document.createElement( 'table' );
			var head = table.createTHead().insertRow();
			var body = table.createTBody();

			cell( head, 'th', i18n.colBot ).scope = 'col';
			cell( head, 'th', i18n.colResult ).scope = 'col';
			results.slice().sort( function ( a, b ) {
				return Number( a.allowed ) - Number( b.allowed );
			} ).forEach( function ( result ) {
				var row = body.insertRow();
				var name = cell( row, 'th', result.bot );
				var outcome = cell( row, 'td', result.allowed ? i18n.allowed : i18n.blocked, result.allowed ? 'is-allowed' : 'is-blocked' );
				name.scope = 'row';
				cell( outcome, 'span', '' === result.rule ? i18n.testNoMatch : result.rule, 'botgate-test-rule' );
			} );
			testTable.textContent = '';
			testTable.appendChild( table );
		};

		var runTest = function () {
			var all = '' === testBot.value;

			testResult.className = 'botgate-test-result';
			testResult.textContent = '';
			testTable.textContent = '';

			post( 'botgate_robots_test', data.testNonce, { bot: testBot.value, url: testUrl.value, all: all ? '1' : '' } )
				.then( function ( json ) {
					if ( ! json || ! json.success ) {
						testResult.textContent = ( json && json.data && json.data.message ) || i18n.testError;
						return;
					}
					var result = json.data;
					var text;
					if ( all ) {
						var allowed = result.results.filter( function ( item ) {
							return item.allowed;
						} ).length;
						text = format( i18n.testSummary, allowed, result.results.length - allowed );
						renderTestTable( result.results );
					} else {
						text = '' === result.rule
							? i18n.testNoRule
							: format( result.allowed ? i18n.testAllowed : i18n.testBlocked, result.rule );
						testResult.classList.add( result.allowed ? 'is-allowed' : 'is-blocked' );
					}
					if ( 'physical' === result.source ) {
						text += ' ' + i18n.testPhysical;
					}
					testResult.textContent = text;
				} )
				.catch( function () {
					testResult.textContent = i18n.testError;
				} );
		};

		document.getElementById( 'botgate-test-run' ).addEventListener( 'click', runTest );
		testUrl.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key ) {
				event.preventDefault();
				runTest();
			}
		} );

		/* Live robots.txt check */

		var liveButton = document.getElementById( 'botgate-live-run' );
		var liveResult = document.getElementById( 'botgate-live-result' );

		var liveItem = function ( status, message, lines ) {
			var item = document.createElement( 'div' );
			item.className = 'botgate-live-item is-' + status;
			cell( item, 'p', message );
			if ( lines && lines.length ) {
				cell( item, 'pre', lines.join( '\n' ), 'botgate-code' );
			}
			liveResult.appendChild( item );
		};

		if ( liveButton ) {
			liveButton.addEventListener( 'click', function () {
				liveButton.disabled = true;
				liveResult.textContent = '';
				cell( liveResult, 'p', i18n.liveChecking, 'botgate-help' );

				post( 'botgate_live_check', data.liveNonce, {} )
					.then( function ( json ) {
						liveResult.textContent = '';
						if ( ! json || ! json.success ) {
							liveItem( 'error', ( json && json.data && json.data.message ) || i18n.liveError );
							return;
						}
						json.data.items.forEach( function ( item ) {
							liveItem( item.status, item.message, item.lines );
						} );
						cell( liveResult, 'p', format( i18n.liveChecked, json.data.url ), 'botgate-help' );
					} )
					.catch( function () {
						liveResult.textContent = '';
						liveItem( 'error', i18n.liveError );
					} )
					.finally( function () {
						liveButton.disabled = false;
					} );
			} );
		}

		applyFilters();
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
		var linksInput = document.getElementById( 'botgate-llms-links' );
		var excludeInput = document.getElementById( 'botgate-llms-exclude' );
		var archivesInput = document.getElementById( 'botgate-llms-archives' );
		var languagesInput = document.getElementById( 'botgate-llms-languages' );
		var sectionList = document.getElementById( 'botgate-llms-sections' );
		var sectionTemplate = document.getElementById( 'botgate-llms-section-template' );
		var sectionsEmpty = document.getElementById( 'botgate-sections-empty' );
		var sectionsStatus = document.getElementById( 'botgate-sections-status' );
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

		/* Section order and headings */

		/**
		 * Sections the current selection produces, in default order.
		 * Keep in sync with BotGate_Llms::build().
		 *
		 * @return {string[]} Section keys.
		 */
		var activeSections = function () {
			var keys = checkedValues( 'input[name$="[pages][]"]' ).length ? [ 'pages' ] : [];
			var cats = checkedValues( 'input[name$="[categories][]"]' );
			cats.forEach( function ( id ) {
				keys.push( 'category-' + id );
			} );
			if ( archivesInput && archivesInput.checked && cats.length ) {
				keys.push( 'archives' );
			}
			checkedValues( 'input[name$="[post_types][]"]' ).forEach( function ( type ) {
				keys.push( 'type-' + type );
			} );
			return keys;
		};

		var sectionName = function ( item ) {
			return item.querySelector( '.botgate-section-name' ).textContent;
		};

		var renumberSections = function () {
			var items = sectionList.querySelectorAll( '.botgate-section' );
			items.forEach( function ( item, index ) {
				item.querySelector( '.botgate-section-key' ).name = item.querySelector( '.botgate-section-key' ).name.replace( /\[sections\]\[[^\]]*\]/, '[sections][' + index + ']' );
				item.querySelector( '.botgate-section-title' ).name = item.querySelector( '.botgate-section-title' ).name.replace( /\[sections\]\[[^\]]*\]/, '[sections][' + index + ']' );
				item.querySelector( '.botgate-section-up' ).disabled = 0 === index;
				item.querySelector( '.botgate-section-down' ).disabled = items.length - 1 === index;
			} );
			sectionsEmpty.hidden = items.length > 0;
		};

		/**
		 * Adds rows for new sections and removes rows for sections that are gone,
		 * keeping the order and headings of the others.
		 */
		var syncSections = function () {
			if ( ! sectionList ) {
				return;
			}
			var keys = activeSections();
			sectionList.querySelectorAll( '.botgate-section' ).forEach( function ( item ) {
				if ( -1 === keys.indexOf( item.getAttribute( 'data-key' ) ) ) {
					sectionList.removeChild( item );
				}
			} );
			keys.forEach( function ( key ) {
				if ( sectionList.querySelector( '.botgate-section[data-key="' + key + '"]' ) ) {
					return;
				}
				var name = ( data.llmsSections || {} )[ key ] || key;
				// Keys only hold [a-z0-9-], so they are safe in HTML as they are.
				var holder = document.createElement( 'ol' );
				holder.innerHTML = sectionTemplate.innerHTML
					.split( '__KEY__' ).join( key )
					.split( '__NAME__' ).join( escapeHtml( name ) )
					.split( '__INDEX__' ).join( '0' )
					.trim();
				sectionList.appendChild( holder.firstElementChild );
			} );
			renumberSections();
		};

		if ( sectionList ) {
			sectionList.addEventListener( 'click', function ( event ) {
				var up = event.target.closest( '.botgate-section-up' );
				var down = event.target.closest( '.botgate-section-down' );
				var button = up || down;
				if ( ! button || button.disabled ) {
					return;
				}
				var item = button.closest( '.botgate-section' );
				if ( up && item.previousElementSibling ) {
					sectionList.insertBefore( item, item.previousElementSibling );
				} else if ( down && item.nextElementSibling ) {
					sectionList.insertBefore( item.nextElementSibling, item );
				}
				renumberSections();
				var items = Array.prototype.slice.call( sectionList.querySelectorAll( '.botgate-section' ) );
				sectionsStatus.textContent = format( i18n.moved, sectionName( item ), items.indexOf( item ) + 1, items.length );
				// Keep focus on the same button, or on the other one when this one is now disabled.
				( button.disabled ? item.querySelector( up ? '.botgate-section-down' : '.botgate-section-up' ) : button ).focus();
				schedulePreview();
			} );
			renumberSections();
		}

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
			checkedValues( 'input[name$="[post_types][]"]' ).forEach( function ( type ) {
				body.append( 'post_types[]', type );
			} );
			if ( linksInput ) {
				body.append( 'links', linksInput.value );
			}
			if ( excludeInput ) {
				body.append( 'exclude', excludeInput.value );
			}
			if ( archivesInput && archivesInput.checked ) {
				body.append( 'category_archives', '1' );
			}
			if ( languagesInput && languagesInput.checked ) {
				body.append( 'languages', '1' );
			}
			if ( sectionList ) {
				sectionList.querySelectorAll( '.botgate-section' ).forEach( function ( item, index ) {
					body.append( 'sections[' + index + '][key]', item.getAttribute( 'data-key' ) );
					body.append( 'sections[' + index + '][title]', item.querySelector( '.botgate-section-title' ).value );
				} );
			}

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

		function schedulePreview() {
			markDirty();
			window.clearTimeout( timer );
			timer = window.setTimeout( fetchPreview, 400 );
		}

		llmsForm.addEventListener( 'input', schedulePreview );
		llmsForm.addEventListener( 'change', function ( event ) {
			if ( 'checkbox' === event.target.type ) {
				syncSections();
			}
			schedulePreview();
		} );
		descInput.addEventListener( 'input', updateCounter );
		updateCounter();
	}

	/* ---------------------------------------------------------------
	 * Screen 4 – Settings
	 * ------------------------------------------------------------- */

	document.querySelectorAll( 'form.botgate-form:not(#botgate-bots-form):not(#botgate-llms-form)' ).forEach( function ( form ) {
		form.addEventListener( 'change', markDirty );
	} );

	var resetForm = document.getElementById( 'botgate-reset-form' );
	if ( resetForm ) {
		resetForm.addEventListener( 'submit', function ( event ) {
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( i18n.resetConfirm ) ) {
				event.preventDefault();
			}
		} );
	}

	/* ---------------------------------------------------------------
	 * Setup wizard: one step at a time
	 * ------------------------------------------------------------- */

	var setupForm = document.getElementById( 'botgate-setup-form' );

	if ( setupForm ) {
		var steps = setupForm.querySelectorAll( '.botgate-step' );
		var stepCount = document.getElementById( 'botgate-step-count' );
		var current = 0;

		var showStep = function ( index, focus ) {
			current = index;
			steps.forEach( function ( step, i ) {
				step.hidden = i !== index;
			} );
			stepCount.textContent = format( i18n.stepOf, index + 1, steps.length );
			stepCount.style.setProperty( '--botgate-progress', String( ( index + 1 ) / steps.length ) );
			if ( focus ) {
				steps[ index ].querySelector( 'h2' ).focus();
			}
		};

		setupForm.classList.add( 'botgate-js' );
		setupForm.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.botgate-step-next' ) && current < steps.length - 1 ) {
				showStep( current + 1, true );
			} else if ( event.target.closest( '.botgate-step-back' ) && current > 0 ) {
				showStep( current - 1, true );
			}
		} );
		showStep( 0, false );
	}
}() );
